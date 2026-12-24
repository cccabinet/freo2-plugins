<?php

// 設定ファイルを読み込み
import('app/config.php');
import('plugins/order/config.php');

// コードカバレッジの記録を開始
if (!isset($_GET['_test'])) {
    service('coverage.php');
    service_coverage_start();
}

// ライブラリを読み込み（プラグインのモデルとサービスは自動で読み込まれない）
model('logs.php');
import('plugins/order/app/models/order_records.php');
import('plugins/order/app/models/order_record_items.php');
import('plugins/order/app/models/order_specs.php');
import('plugins/order/app/models/order_products.php');
import('plugins/order/app/models/order_stocks.php');
import('plugins/order/app/services/order_record.php');

// リクエスト情報を用意
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'freo/2';

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'order_records;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'order_record_items;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// 正常データ（宛先の検証を通る必要がないダウンロード販売にする）
$data_order_record = [
    'provide'       => 'download',
    'payment_id'    => 1,
    'payment_fee'   => 0,
    'delivery_cost' => 0,
    'discount'      => 0,
    'status'        => 'order',
    'email'         => 'testorder@example.com',
];

// トランザクションを開始
db_transaction();

// 正常登録テスト
{
    // データ
    $test_order_record = $data_order_record;

    // 登録（明細も同時に登録する。規格を指定しない直接入力の明細）
    $test_order_record = model('normalize_order_records', $test_order_record);
    $warnings          = model('validate_order_records', $test_order_record);
    if (empty($warnings)) {
        service_order_record_insert([
            'values' => $test_order_record,
        ], [
            'items' => [
                [
                    'order_spec_id' => '',
                    'name'          => 'テスト商品',
                    'selling_price' => 1200,
                    'quantity'      => 2,
                ],
            ],
        ]);
    } else {
        debug($warnings);
    }

    // 結果
    $order_records = model('select_order_records', [
        'select'   => 'provide, status, email',
        'order_by' => 'id DESC',
        'limit'    => 10,
    ]);

    $inserted_data = array_shift($order_records);
    $test_data     = [
        $inserted_data,
    ];
    test_array_subset('insert order_record', $test_data, [
        'provide' => $test_order_record['provide'],
        'status'  => $test_order_record['status'],
        'email'   => $test_order_record['email'],
    ]);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'order_by' => 'id DESC',
    ]);

    test_equals('insert order_record log', count($logs), 1);
    test_equals('insert order_record log model', $logs[0]['model'], 'order_records');
    test_equals('insert order_record log exec', $logs[0]['exec'], 'insert');
    test_equals('insert order_record log ip', $logs[0]['ip'], '127.0.0.1');
}

// 登録した注文記録のIDを取得
$order_records = model('select_order_records', [
    'select'   => 'id',
    'order_by' => 'id DESC',
    'limit'    => 1,
]);
$inserted_id = intval($order_records[0]['id']);

// 登録と同時の明細登録テスト
{
    // 結果（サービス経由でも明細が登録されること）
    $order_record_items = model('select_order_record_items', [
        'where' => 'record_id = ' . $inserted_id,
    ]);

    test_equals('insert order_record (items)', count($order_record_items), 1);
    test_equals('insert order_record (items name)', $order_record_items[0]['name'], 'テスト商品');
}

// 更新テスト
{
    // 更新
    service_order_record_update([
        'set'   => [
            'status' => 'paid',
        ],
        'where' => [
            'id = :id',
            [
                'id' => $inserted_id,
            ],
        ],
    ]);

    // 結果
    $order_records = model('select_order_records', [
        'select' => 'status',
        'where'  => 'id = ' . $inserted_id,
    ]);

    test_equals('update order_record', $order_records[0]['status'], 'paid');

    // 結果（明細を渡していないので、明細はそのまま残ること）
    $order_record_items = model('select_order_record_items', [
        'where' => 'record_id = ' . $inserted_id,
    ]);

    test_equals('update order_record (items keep)', count($order_record_items), 1);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => [
            'exec = :exec',
            [
                'exec' => 'update',
            ],
        ],
        'order_by' => 'id DESC',
    ]);

    test_equals('update order_record log', count($logs), 1);
    test_equals('update order_record log model', $logs[0]['model'], 'order_records');
}

// 更新と同時の明細登録テスト
{
    // 更新
    service_order_record_update([
        'set'   => [
            'status' => 'completed',
        ],
        'where' => [
            'id = :id',
            [
                'id' => $inserted_id,
            ],
        ],
    ], [
        'id'    => $inserted_id,
        'items' => [
            [
                'order_spec_id' => '',
                'name'          => 'テスト商品（変更）',
                'selling_price' => 1500,
                'quantity'      => 1,
            ],
        ],
    ]);

    // 結果（明細が入れ替わること）
    $order_record_items = model('select_order_record_items', [
        'where' => 'record_id = ' . $inserted_id,
    ]);

    test_equals('update order_record (items)', count($order_record_items), 1);
    test_equals('update order_record (items name)', $order_record_items[0]['name'], 'テスト商品（変更）');
}

// 最終編集日時の確認テスト
{
    // 更新（編集開始後に更新されていないので、競合とは判定されない）
    service_order_record_update([
        'set'   => [
            'memo' => '確認済み',
        ],
        'where' => [
            'id = :id',
            [
                'id' => $inserted_id,
            ],
        ],
    ], [
        'id'     => $inserted_id,
        'update' => localdate('Y-m-d H:i:s'),
    ]);

    // 結果
    $order_records = model('select_order_records', [
        'select' => 'memo',
        'where'  => 'id = ' . $inserted_id,
    ]);

    test_equals('update order_record (modified check)', $order_records[0]['memo'], '確認済み');
}

// 操作ログの重複抑止テスト
{
    // 結果（service_log_record() は同じ model と exec の組み合わせを1リクエストにつき1回しか記録しない）
    $logs = model('select_logs', [
        'order_by' => 'id DESC',
    ]);

    test_equals('record order_record log once', count($logs), 2);
}

// 削除テスト
{
    // 削除（管理画面と同じく、関連する明細も消す）
    service_order_record_delete([
        'where' => [
            'id = :id',
            [
                'id' => $inserted_id,
            ],
        ],
    ], [
        'record_item' => true,
    ]);

    // 結果
    $order_records = model('select_order_records', [
        'order_by' => 'id DESC',
        'limit'    => 10,
    ]);

    test_equals('delete order_record', count($order_records), 0);

    // 結果（ひも付く明細も消えること）
    $order_record_items = model('select_order_record_items', [
        'where' => 'record_id = ' . $inserted_id,
    ]);

    test_equals('delete order_record (order_record_items)', count($order_record_items), 0);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => [
            'exec = :exec',
            [
                'exec' => 'delete',
            ],
        ],
        'order_by' => 'id DESC',
    ]);

    test_equals('delete order_record log', count($logs), 1);
    test_equals('delete order_record log model', $logs[0]['model'], 'order_records');
}

// 注文の金額の計算テスト
{
    // データ（1,000円の規格を2つと、300円の規格を1つ。カートに無い規格は数えない）
    $test_items = [
        ['order_spec_id' => 1, 'quantity' => 2],
        ['order_spec_id' => 2, 'quantity' => 1],
        ['order_spec_id' => 99, 'quantity' => 5],
    ];
    $test_order_spec_sets = [
        1 => ['id' => 1, 'selling_price' => 1000],
        2 => ['id' => 2, 'selling_price' => 300],
    ];
    $test_order_delivery = [
        'calculate'  => 'order',
        'cost'       => 500,
        'surcharge'  => '{"01":800}',
        'threshold'  => null,
        'discounted' => null,
    ];
    $test_order_payment = [
        'fee' => 330,
    ];

    // 確認
    $amount = service_order_record_amount($test_items, $test_order_spec_sets, $test_order_delivery, $test_order_payment, '01');

    // 結果（商品 2,300円 + 送料 500円 + 上乗せ 800円 + 手数料 330円）
    test_equals('order_record amount subtotal', $amount['subtotal'], 2300);
    test_equals('order_record amount quantity', $amount['quantity'], 3);
    test_equals('order_record amount delivery_cost', $amount['delivery_cost'], 1300);
    test_equals('order_record amount payment_fee', $amount['payment_fee'], 330);
    test_equals('order_record amount total', $amount['total'], 3930);

    // 確認（配送しない注文・支払方法が無いとき）
    $amount = service_order_record_amount($test_items, $test_order_spec_sets, null, [], '01');

    // 結果
    test_equals('order_record amount no delivery', $amount['delivery_cost'], 0);
    test_equals('order_record amount no payment', $amount['payment_fee'], 0);
    test_equals('order_record amount no delivery total', $amount['total'], 2300);

    // データ（価格を持つ商品は、規格の価格ではなくその価格を使う。直接入力・登録済みの注文明細）
    $test_items = [
        ['order_spec_id' => 1, 'selling_price' => 800, 'quantity' => 2],
        ['order_spec_id' => null, 'name' => '直接入力', 'selling_price' => 500, 'quantity' => 1],
    ];

    // 確認
    $amount = service_order_record_amount($test_items, $test_order_spec_sets, $test_order_delivery, null, '13');

    // 結果（商品 2,100円 + 送料 500円。東京都に上乗せは無い）
    test_equals('order_record amount selling_price subtotal', $amount['subtotal'], 2100);
    test_equals('order_record amount selling_price quantity', $amount['quantity'], 3);
    test_equals('order_record amount selling_price delivery_cost', $amount['delivery_cost'], 500);
}

// 管理画面の商品の行のテスト
{
    // データ（規格・直接入力・未選択・名前の無い直接入力・数の不正）
    $test_spec_ids   = ['3', '__custom__', '', '__custom__', '5'];
    $test_names      = ['', ' 送料込みセット ', '', ' ', ''];
    $test_prices     = ['', '1200', '', '300', ''];
    $test_quantities = ['2', '1', '1', '1', '0'];

    // 確認
    $items = service_order_record_form_items($test_spec_ids, $test_names, $test_prices, $test_quantities);

    // 結果（未選択と名前の無い直接入力は使わず、数は1以上にする）
    test_equals('order_record form items count', count($items), 3);
    test_equals('order_record form items spec', $items[0], ['order_spec_id' => '3', 'quantity' => 2]);
    test_equals('order_record form items custom', $items[1], ['order_spec_id' => null, 'name' => '送料込みセット', 'selling_price' => 1200, 'quantity' => 1]);
    test_equals('order_record form items quantity', $items[2], ['order_spec_id' => '5', 'quantity' => 1]);

    // 結果（配列でないものは空にする）
    test_equals('order_record form items not array', service_order_record_form_items('3', [], [], []), []);
}

// ダウンロード案内のテスト
{
    // 設定を固定（プラグインの設定は画面からしか入らない。明細の登録が在庫管理の設定を見る）
    $setting_backup = $GLOBALS['plugin']['order']['setting'] ?? null;
    $GLOBALS['plugin']['order']['setting']['use_stock'] = false;

    // データ（規格1はダウンロード案内のある在庫と無い在庫を1つずつ使い、規格2は案内のある在庫を使う。直接入力の明細もある）
    $now = localdate('Y-m-d H:i:s');

    $test_stock_ids = [];
    foreach ([['testdl1', '電子書籍', 'https://example.com/book'], ['testdl2', '特典カード', null], ['testdl3', '壁紙', 'https://example.com/wallpaper']] as $value) {
        db_insert([
            'insert_into' => DATABASE_PREFIX . 'order_stocks',
            'values'      => ['created' => $now, 'modified' => $now, 'code' => $value[0], 'name' => $value[1], 'kind' => 'digital', 'download' => $value[2]],
        ]);
        $test_stock_ids[] = intval(db_last_insert_id());
    }

    $test_spec_ids = [];
    foreach (['testdlspec1', 'testdlspec2'] as $index => $code) {
        db_insert([
            'insert_into' => DATABASE_PREFIX . 'order_specs',
            'values'      => ['created' => $now, 'modified' => $now, 'entry_id' => 1, 'code' => $code, 'enabled' => 1, 'name' => $code, 'provide' => 'download', 'selling_price' => 500, 'sort' => $index + 1],
        ]);
        $test_spec_ids[] = intval(db_last_insert_id());
    }

    foreach ([[0, 0], [0, 1], [1, 2]] as $index => $value) {
        db_insert([
            'insert_into' => DATABASE_PREFIX . 'order_products',
            'values'      => ['created' => $now, 'modified' => $now, 'spec_id' => $test_spec_ids[$value[0]], 'stock_id' => $test_stock_ids[$value[1]], 'quantity' => 1, 'sort' => $index + 1],
        ]);
    }

    service_order_record_insert([
        'values' => $data_order_record,
    ], [
        'items' => [
            ['order_spec_id' => $test_spec_ids[0], 'quantity' => 1],
            ['order_spec_id' => null, 'name' => '直接入力', 'selling_price' => 100, 'quantity' => 1],
        ],
    ]);
    // 登録した注文記録のIDを取得（明細も登録するので、db_last_insert_id() は明細のIDになる）
    $order_records  = model('select_order_records', [
        'select'   => 'id',
        'order_by' => 'id DESC',
        'limit'    => 1,
    ]);
    $test_record_id = intval($order_records[0]['id']);

    // 確認
    $download_text = service_order_record_download_text($test_record_id);

    // 結果（注文した規格の在庫のうち、案内のあるものだけ。注文していない規格2の案内は入らない）
    test_equals('order_record download text', $download_text, '【電子書籍】' . "\n" . 'https://example.com/book');

    // 確認（明細の無い注文）
    $download_text = service_order_record_download_text(0);

    // 結果
    test_equals('order_record download text (no items)', $download_text, '');

    // 設定を戻す
    if ($setting_backup === null) {
        unset($GLOBALS['plugin']['order']['setting']);
    } else {
        $GLOBALS['plugin']['order']['setting'] = $setting_backup;
    }
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'order_records;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'order_record_items;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    $coverages = service_coverage_end();

    service_coverage_output($coverages, [
        'plugins/order/app/services/order_record.php',
    ]);
}
