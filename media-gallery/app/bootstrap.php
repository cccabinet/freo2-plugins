<?php

// モデルを読み込み
import('plugins/media-gallery/app/models/media_gallery_targets.php');

// メニューを追加
$menu_contents = [];
foreach ($GLOBALS['menu_contents']['admin']['contents'] as $key => $value) {
    $menu_contents[$key] = $value;
    if ($key === 'media') {
        $menu_contents['media-gallery'] = [
            'name'   => 'メディアギャラリー管理',
            'link'   => '/admin/media-gallery',
            'active' => '/^media-gallery(_|$)/',
            'icon'   => '#symbol-list-ul',
            'show'   => isset($GLOBALS['authority']) && $GLOBALS['authority']['power'] >= 3,
        ];
    }
}
$GLOBALS['menu_contents']['admin']['contents'] = $menu_contents;

/**
 * HTML出力で出力するページのURLを取得
 *
 * 一覧と、「公開」のギャラリー
 *
 * @return array
 */
function plugin_media_gallery_export_urls()
{
    import('plugins/media-gallery/app/services/media_gallery_target.php');

    $urls = ['/media-gallery/'];

    $media_gallery_targets = service_media_gallery_target_select_published([
        'where'    => 'public = ' . db_escape('all'),
        'order_by' => 'sort, id',
    ]);
    foreach ($media_gallery_targets as $media_gallery_target) {
        $urls[] = '/media-gallery/' . $media_gallery_target['code'];
    }

    return $urls;
}
