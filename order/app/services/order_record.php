<?php

import('app/services/log.php');
import('app/services/mail.php');
import('plugins/order/app/services/order_delivery.php');

/**
 * 注文の金額の計算
 *
 * 注文の確認画面と登録、管理画面の「送料を計算」で、同じ金額になるように使う
 *
 * @param array       $items           商品（order_spec_id と quantity の配列。selling_price があれば、規格の価格ではなくそれを使う）
 * @param array       $order_spec_sets 規格（IDをキーにした配列）
 * @param array|null  $order_delivery  配送方法（配送しない注文なら null）
 * @param array|null  $order_payment   支払方法
 * @param string|null $prefecture      届け先の都道府県
 *
 * @return array subtotal（商品合計金額）・quantity（商品の数の合計）・delivery_cost（送料）・payment_fee（手数料）・total（合計金額）
 */
function service_order_record_amount($items, $order_spec_sets, $order_delivery, $order_payment, $prefecture = null)
{
    $subtotal = 0;
    $quantity = 0;
    foreach ($items as $item) {
        if (isset($item['selling_price'])) {
            // 直接入力の商品・登録済みの注文明細（注文したときの価格）
            $selling_price = $item['selling_price'];
        } elseif (!empty($item['order_spec_id']) && isset($order_spec_sets[$item['order_spec_id']])) {
            $selling_price = $order_spec_sets[$item['order_spec_id']]['selling_price'];
        } else {
            continue;
        }
        $subtotal += $selling_price * $item['quantity'];
        $quantity += $item['quantity'];
    }

    $delivery_cost = service_order_delivery_cost($order_delivery, $subtotal, $quantity, $prefecture);
    $payment_fee   = intval($order_payment['fee'] ?? 0);

    return [
        'subtotal'      => $subtotal,
        'quantity'      => $quantity,
        'delivery_cost' => $delivery_cost,
        'payment_fee'   => $payment_fee,
        'total'         => $subtotal + $delivery_cost + $payment_fee,
    ];
}

/**
 * 管理画面の注文登録で送られた商品の行を、注文明細の形にする
 *
 * 規格を選んだ行は規格のID、直接入力の行は名前と価格を持つ。何も選んでいない行と、名前の無い直接入力の行は使わない
 *
 * @param array $spec_ids   規格のID（直接入力は __custom__）
 * @param array $names      直接入力の名前
 * @param array $prices     直接入力の価格
 * @param array $quantities 数
 *
 * @return array
 */
function service_order_record_form_items($spec_ids, $names, $prices, $quantities)
{
    $items = [];
    if (!is_array($spec_ids)) {
        return $items;
    }
    $names      = is_array($names)      ? $names      : [];
    $prices     = is_array($prices)     ? $prices     : [];
    $quantities = is_array($quantities) ? $quantities : [];

    foreach ($spec_ids as $key => $spec_id) {
        if (empty($spec_id)) {
            continue;
        }

        $quantity = max(1, intval($quantities[$key] ?? 1));

        if ($spec_id === '__custom__') {
            // 直接入力
            $name = trim($names[$key] ?? '');
            if ($name === '') {
                continue;
            }

            $items[] = [
                'order_spec_id' => null,
                'name'          => $name,
                'selling_price' => max(0, intval($prices[$key] ?? 0)),
                'quantity'      => $quantity,
            ];
            continue;
        }

        $items[] = [
            'order_spec_id' => $spec_id,
            'quantity'      => $quantity,
        ];
    }

    return $items;
}

/**
 * 注文のダウンロード案内
 *
 * 注文明細の規格に使う在庫のうち、ダウンロード案内があるものを「【在庫の名前】案内」の形でまとめる
 * 管理画面の注文編集での表示と、ダウンロード案内のメールで使う
 *
 * @param int $record_id 注文記録のID
 *
 * @return string ダウンロード案内（無ければ空文字）
 */
function service_order_record_download_text($record_id)
{
    $order_record_items = model('select_order_record_items', [
        'where' => [
            'record_id = :record_id',
            [
                'record_id' => $record_id,
            ],
        ],
        'order_by' => 'id',
    ]);
    $spec_ids = array_values(array_filter(array_map('intval', array_column($order_record_items, 'spec_id'))));
    if (empty($spec_ids)) {
        return '';
    }

    $order_products = model('select_order_products', [
        'where' => 'spec_id IN(' . implode(',', $spec_ids) . ')',
    ], [
        'associate' => true,
    ]);

    $texts = [];
    foreach ($order_products as $order_product) {
        if (!empty($order_product['order_stock_download'])) {
            $texts[] = '【' . $order_product['order_stock_name'] . '】' . "\n" . $order_product['order_stock_download'];
        }
    }

    return implode("\n\n", $texts);
}

/**
 * ダウンロード案内の送信
 *
 * 注文のメールアドレスにダウンロード案内を送り、状況を「ダウンロード提供済み」にする
 * 送れないとき（案内が無い・メールアドレスが無い・送信の失敗）は error() で止める
 *
 * @param array $order_record 注文記録
 *
 * @return void
 */
function service_order_record_download_send($order_record)
{
    global $_view;

    if (($order_record['provide'] ?? null) !== 'download') {
        error('ダウンロード販売の注文ではありません。');
    }
    if (empty($order_record['email'])) {
        error('メールアドレスが登録されていないため、ダウンロード案内を送れません。');
    }

    $download_text = service_order_record_download_text($order_record['id']);
    if ($download_text === '') {
        error('ダウンロード案内が登録されていないため、送れません。');
    }

    // メールを送信
    $_view['order_record']  = $order_record;
    $_view['download_text'] = $download_text;

    $to      = $order_record['email'];
    $subject = ($GLOBALS['plugin']['order']['setting']['mail_download_subject'] ?? '') ?: $GLOBALS['plugin']['order']['setting_default']['mail_download_subject']; // この設定を足す前にインストールした環境と、空欄のときは初期値
    $message = view('../../plugins/order/app/views/mail/order/download.php', true);
    $headers = [
        'From' => $GLOBALS['setting']['mail_from'],
    ];

    if (service_mail_send($to, $subject, $message, $headers) === false) {
        error('メールを送信できません。');
    }

    // 状況を「ダウンロード提供済み」にする
    service_order_record_update([
        'set'   => [
            'status' => 'provided',
        ],
        'where' => [
            'id = :id',
            [
                'id' => $order_record['id'],
            ],
        ],
    ]);
}

/**
 * 注文記録の登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_order_record_insert($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'order_records', 'insert');

    // 注文記録を登録
    $resource = model('insert_order_records', $queries, $options);
    if (!$resource) {
        error('データを登録できません。');
    }

    return $resource;
}

/**
 * 注文記録の編集
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_order_record_update($queries, $options = [])
{
    $options = [
        'id'     => $options['id']     ?? null,
        'update' => $options['update'] ?? null,
        'items'  => $options['items']  ?? null,
    ];

    // 最終編集日時を確認
    if (isset($options['id']) && isset($options['update']) && (!isset($queries['set']['modified']) || $queries['set']['modified'] !== false)) {
        $order_records = model('select_order_records', [
            'where' => [
                'id = :id AND modified > :update',
                [
                    'id'     => $options['id'],
                    'update' => $options['update'],
                ],
            ],
        ]);
        if (!empty($order_records)) {
            error('編集開始後にデータが更新されています。');
        }
    }

    // 操作ログの記録
    service_log_record(null, 'order_records', 'update');

    // 注文記録を編集
    $resource = model('update_order_records', $queries, $options);
    if (!$resource) {
        error('データを編集できません。');
    }

    return $resource;
}

/**
 * 注文記録の削除
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_order_record_delete($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'order_records', 'delete');

    // 注文記録を削除
    $resource = model('delete_order_records', $queries, $options);
    if (!$resource) {
        error('データを削除できません。');
    }

    return $resource;
}
