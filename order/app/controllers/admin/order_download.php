<?php

import('plugins/order/app/services/order_record.php');

// 注文編集の「ダウンロード案内を送信」から、POSTで受け取る
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

// 注文記録を取得
$order_records = model('select_order_records', [
    'where' => [
        'id = :id',
        [
            'id' => $_POST['id'] ?? 0,
        ],
    ],
]);
if (empty($order_records)) {
    error('注文が見つかりません。');
}
$order_record = $order_records[0];

// トランザクションを開始
db_transaction();

// ダウンロード案内を送り、状況を「ダウンロード提供済み」にする
service_order_record_download_send($order_record);

// トランザクションを終了
db_commit();

// リダイレクト
redirect('/admin/order_form?id=' . intval($order_record['id']) . '&ok=download');
