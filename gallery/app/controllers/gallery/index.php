<?php

import('app/services/entry.php');
import('app/services/category.php');

// エントリーを取得
$entries = service_entry_select_published('gallery', [
    'order_by' => 'entries.sort DESC, entries.code, entries.id',
]);
$_view['entry_sets'] = [];
foreach ($entries as $entry) {
    // 複数のカテゴリーが付いているときは、いちばん深い階層のカテゴリーに並べる（同じ作品を何度も出さない）
    $category_id = 0;
    $depth       = -1;
    foreach ($entry['category_sets'] as $category_set) {
        if (substr_count($category_set['category_code'], '/') > $depth) {
            $category_id = $category_set['category_id'];
            $depth       = substr_count($category_set['category_code'], '/');
        }
    }

    $_view['entry_sets'][$category_id][] = $entry;
}

// カテゴリーを取得（親の直後に子を並べ、depth に階層の深さを入れる）
$_view['categories'] = service_category_tree(model('select_categories', [
    'where'    => 'types.code = ' .  db_escape('gallery'),
    'order_by' => 'categories.sort, categories.id',
], [
    'associate' => true,
]));

// 子孫のカテゴリーも含めた作品の数（「登録されていません」は、子孫にも作品が無いときだけ出す）
$counts = [];
foreach (array_reverse($_view['categories']) as $category) {
    $counts[$category['code']] = (isset($counts[$category['code']]) ? $counts[$category['code']] : 0) + (isset($_view['entry_sets'][$category['id']]) ? count($_view['entry_sets'][$category['id']]) : 0);
    if ($category['parent'] !== null) {
        $counts[$category['parent']] = (isset($counts[$category['parent']]) ? $counts[$category['parent']] : 0) + $counts[$category['code']];
    }
}
foreach ($_view['categories'] as $index => $category) {
    $_view['categories'][$index]['count'] = $counts[$category['code']];
}

array_unshift($_view['categories'], [
    'id' => 0,
]);

// タイトル
$_view['title'] = 'ギャラリー';
