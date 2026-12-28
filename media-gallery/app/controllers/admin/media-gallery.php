<?php

// 表示対象を取得
$_view['media_gallery_targets'] = model('select_media_gallery_targets', [
    'order_by' => 'sort, id',
]);

// タイトル
$_view['title'] = 'メディアギャラリー管理';
