<?php

import('app/services/entry.php');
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
    // 注文がある商品は削除できない（販売をやめるときは非公開にする）
    if (!empty(service_order_spec_ordered_entries([$_POST['id']]))) {
        error('この商品には注文があるため、削除できません。販売をやめるときは、非公開にしてください。');
    }

    // トランザクションを開始
    db_transaction();

    // エントリーを削除
    $resource = service_entry_delete_typed('catalog', $_POST['id']);
    if (!$resource) {
        error('データを削除できません。');
    }

    // 規格と製品を削除
    service_order_spec_delete([
        'where' => 'order_specs.entry_id = ' . intval($_POST['id']) . ' AND order_specs.deleted IS NULL',
    ], [
        'product' => true,
    ]);

    // トランザクションを終了
    db_commit();

    // リダイレクト
    redirect('/admin/catalog?ok=delete');
} elseif (!empty($_POST['list'])) {
    // 注文がある商品が含まれていれば、どれも削除しない
    $ordered_entry_ids = service_order_spec_ordered_entries($_POST['list']);
    if (!empty($ordered_entry_ids)) {
        error('注文がある商品が含まれているため、削除できません（ID ' . implode('・', $ordered_entry_ids) . '）。販売をやめるときは、非公開にしてください。');
    }

    // トランザクションを開始
    db_transaction();

    // エントリーを削除
    $resource = service_entry_delete_typed('catalog', $_POST['list']);
    if (!$resource) {
        error('データを削除できません。');
    }

    // 規格と製品を削除
    $entry_ids = array_values(array_filter(array_map('intval', (array)$_POST['list'])));
    if (!empty($entry_ids)) {
        service_order_spec_delete([
            'where' => 'order_specs.entry_id IN(' . implode(',', $entry_ids) . ') AND order_specs.deleted IS NULL',
        ], [
            'product' => true,
        ]);
    }

    // トランザクションを終了
    db_commit();

    // 一括処理セッションを初期化（この型の選択だけ）
    service_entry_bulk_clear('catalog');

    // リダイレクト
    redirect('/admin/catalog?ok=delete');
} else {
    // リダイレクト
    redirect('/admin/catalog?warning=delete');
}
