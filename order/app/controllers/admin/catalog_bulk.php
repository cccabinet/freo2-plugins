<?php

import('app/services/entry.php');
import('plugins/order/app/services/order_spec.php');

if (isset($_POST['_type']) && $_POST['_type'] === 'json') {
    // 処理対象を保持（型ごとに分ける）
    service_entry_bulk_select('catalog', $_POST);

    ok();
} else {
    // 処理対象を取得（選んだもののうち、この型のものだけ）
    $_view['entries'] = service_entry_bulk_entries('catalog');
    if (!empty($_view['entries'])) {
        $_view['entry_bulks'] = array_column($_view['entries'], 'id');
    }

    // 注文がある商品（含まれていれば、削除できない）
    $_view['ordered_entry_ids'] = service_order_spec_ordered_entries($_view['entry_bulks'] ?? []);
}

// タイトル
$_view['title'] = '商品一括削除';
