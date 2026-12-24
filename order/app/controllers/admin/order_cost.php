<?php

import('plugins/order/app/services/order_record.php');

// 注文の入力画面の「送料を計算」から、_type=json で受け取る
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_REQUEST['_type'] ?? null) !== 'json') {
    error('不正なアクセスです。');
}

// ワンタイムトークン
if (!token('check')) {
    error('不正な操作が検出されました。送信内容を確認して再度実行してください。');
}

// アクセス元
if (empty($_SERVER['HTTP_REFERER']) || !preg_match('/^' . preg_quote($GLOBALS['config']['http_url'], '/') . '/', $_SERVER['HTTP_REFERER'])) {
    error('不正なアクセスです。');
}

// 配送方法を取得（入力画面と同じく、無効なものも選べる）
$order_delivery = null;
if (!empty($_POST['delivery_id'])) {
    $order_deliveries = model('select_order_deliveries', [
        'where' => [
            'id = :id',
            [
                'id' => $_POST['delivery_id'],
            ],
        ],
    ]);
    if (!empty($order_deliveries)) {
        $order_delivery = $order_deliveries[0];
    }
}
if ($order_delivery === null) {
    warning(['delivery_id' => '配送方法を選択してください。']);
}

// 商品を取得（編集は登録済みの注文明細を注文したときの価格で、新規登録は入力中の行を使う）
if (!empty($_POST['id'])) {
    $order_record_items = model('select_order_record_items', [
        'where' => [
            'record_id = :record_id',
            [
                'record_id' => $_POST['id'],
            ],
        ],
    ]);

    $items = [];
    foreach ($order_record_items as $order_record_item) {
        $items[] = [
            'order_spec_id' => $order_record_item['spec_id'],
            'selling_price' => $order_record_item['selling_price'],
            'quantity'      => $order_record_item['quantity'],
        ];
    }
} else {
    $items = service_order_record_form_items($_POST['spec_id'] ?? [], $_POST['item_name'] ?? [], $_POST['item_price'] ?? [], $_POST['quantity'] ?? []);
}
if (empty($items)) {
    warning(['spec_id' => '商品が選択されていません。']);
}

// 規格の価格を取得
$order_spec_sets = [];
$spec_ids        = array_filter(array_column($items, 'order_spec_id'));
if (!empty($spec_ids)) {
    $order_specs = model('select_order_specs', [
        'where' => 'id IN(' . implode(',', array_map('db_escape', $spec_ids)) . ')',
    ]);
    foreach ($order_specs as $order_spec) {
        $order_spec_sets[$order_spec['id']] = $order_spec;
    }
}

// 送料を計算（公開側の注文と同じ計算）
$amount = service_order_record_amount($items, $order_spec_sets, $order_delivery, null, $_POST['prefecture'] ?? null);

ok('送料を計算しました。', [
    'delivery_cost' => $amount['delivery_cost'],
    'subtotal'      => $amount['subtotal'],
    'quantity'      => $amount['quantity'],
]);
