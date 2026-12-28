<?php

/*******************************************************************************

 設定ファイル

*******************************************************************************/

/* プラグインコード */
$GLOBALS['plugin']['media-gallery']['code'] = 'media-gallery';

/* プラグイン名 */
$GLOBALS['plugin']['media-gallery']['name'] = 'メディアギャラリー';

/* プラグイン概要 */
$GLOBALS['plugin']['media-gallery']['description'] = 'メディアのフォルダ内の画像からギャラリーを作成します。';

/* プラグイン詳細 */
$GLOBALS['plugin']['media-gallery']['detail'] = <<< EOM
管理画面から表示対象のフォルダを登録し、メディア管理に登録されている画像をギャラリーとして表示します。
フォルダの中にフォルダがあれば、1階層に限り、フォルダごとに分けて表示します。
EOM;

/* プラグインバージョン */
$GLOBALS['plugin']['media-gallery']['version'] = '0.0.0';

/* プラグイン更新日 */
$GLOBALS['plugin']['media-gallery']['updated'] = '2026-12-28';

/* プラグイン製作者 */
$GLOBALS['plugin']['media-gallery']['author'] = 'refirio';

/* プラグインURL */
$GLOBALS['plugin']['media-gallery']['link'] = 'https://refirio.org/';

/* HTML出力で出力するページ（URLの一覧を返す関数。app/bootstrap.php で定義する） */
$GLOBALS['plugin']['media-gallery']['export'] = 'plugin_media_gallery_export_urls';

/* オプション項目 */
$GLOBALS['plugin']['media-gallery']['option'] = [
    'media_gallery_target' => [
        // 有効
        'enabled' => [
            1 => '有効',
            0 => '無効',
        ],
        // 公開
        'public' => [
            'all'      => '公開',
            'user'     => '登録ユーザーに公開',
            'password' => 'パスワード認証で公開',
            'none'     => '非公開',
        ],
    ],
];
