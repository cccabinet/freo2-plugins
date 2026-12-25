<?php

import('plugins/order/app/services/order_spec.php');

// ワンタイムトークン
if (!token('check')) {
    error('不正な操作が検出されました。送信内容を確認して再度実行してください。');
}

// アクセス元
if (empty($_SERVER['HTTP_REFERER']) || !preg_match('/^' . preg_quote($GLOBALS['config']['http_url'], '/') . '/', $_SERVER['HTTP_REFERER'])) {
    error('不正なアクセスです。');
}

if (!empty($_POST['id'])) {
    // トランザクションを開始
    db_transaction();

    // 注文がある規格は削除できない（販売をやめるときは無効にする）
    if (!empty(service_order_spec_ordered([$_POST['id']]))) {
        error('この規格には注文があるため、削除できません。販売をやめるときは、無効にしてください。');
    }

    // 規格を削除（製品も一緒に削除する）
    $resource = service_order_spec_delete([
        'where' => [
            'order_specs.id = :id',
            [
                'id' => $_POST['id'],
            ],
        ],
    ], [
        'product' => true,
    ]);
    if (!$resource) {
        error('データを削除できません。');
    }

    // トランザクションを終了
    db_commit();

    // リダイレクト
    redirect('/admin/spec?entry_id=' . $_POST['entry_id'] . '&ok=delete');
} else {
    // リダイレクト
    redirect('/admin/spec?entry_id=' . $_POST['entry_id'] . '&warning=delete');
}
