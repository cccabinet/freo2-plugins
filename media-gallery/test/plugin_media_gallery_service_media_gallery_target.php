<?php

// 設定ファイルを読み込み
import('app/config.php');
import('plugins/media-gallery/config.php');

// コードカバレッジの記録を開始
if (!isset($_GET['_test'])) {
    service('coverage.php');
    service_coverage_start();
}

// ライブラリを読み込み（プラグインのモデルとサービスは自動で読み込まれない）
model('logs.php');
import('plugins/media-gallery/app/models/media_gallery_targets.php');
import('plugins/media-gallery/app/services/media_gallery_target.php');

// リクエスト情報を用意
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'freo/2';

// 設定を固定（末尾で戻す）
$backup_config    = $GLOBALS['config'];
$backup_setting   = $GLOBALS['setting']                  ?? null;
$backup_authority = $GLOBALS['authority']                ?? null;
$backup_passwords = $_SESSION['media_gallery_passwords'] ?? null;

$GLOBALS['config']['storage_type']             = 'file';
$GLOBALS['config']['storage_url']              = 'http://example.com';
$GLOBALS['config']['file_target']['media']     = 'files/temps/test_media_gallery/medias/';
$GLOBALS['config']['file_target']['thumbnail'] = 'files/temps/test_media_gallery/thumbnails/';

$GLOBALS['setting'] = [
    'restricted_password_title' => '要認証: ',
    'restricted_password_text'  => '認証してください。',
];
unset($GLOBALS['authority'], $_SESSION['media_gallery_passwords']);

service_storage_init();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'media_gallery_targets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// トランザクションを開始
db_transaction();

// 画像の取得テスト
{
    // データ（画像の中身は見ないので、空のファイルでよい）
    $files = [
        'medias/material/top10.png',
        'medias/material/top2.JPG',
        'medias/material/readme.txt',
        'medias/material/line/a b.gif',
        'medias/material/icon-set/star.png',
        'medias/material/icon-set/deep/hidden.png',
        'medias/material/empty/memo.txt',
        'thumbnails/medias/material/top2.JPG',
        'thumbnails/medias/material/icon-set/star.png',
    ];
    foreach ($files as $file) {
        if (!is_dir(dirname('files/temps/test_media_gallery/' . $file))) {
            mkdir(dirname('files/temps/test_media_gallery/' . $file), 0777, true);
        }
        file_put_contents('files/temps/test_media_gallery/' . $file, '');
    }

    // 確認
    $image_sets = service_media_gallery_target_images('material');

    // 結果（直下 → フォルダの名前順。画像の無いフォルダは出ないこと）
    test_equals('images names', array_column($image_sets, 'name'), [null, 'icon-set', 'line']);

    // 結果（画像だけが自然順に並ぶこと）
    test_equals('images top', array_column($image_sets[0]['images'], 'name'), ['top2', 'top10']);

    // 結果（2階層下の画像は含まれないこと）
    test_equals('images directory', array_column($image_sets[1]['images'], 'name'), ['star']);

    // 結果（サムネイルがあれば使い、無ければ元の画像になること）
    test_equals('images url', $image_sets[0]['images'][0]['url'], 'http://example.com/files/temps/test_media_gallery/medias/material/top2.JPG');
    test_equals('images thumbnail', $image_sets[0]['images'][0]['thumbnail'], 'http://example.com/files/temps/test_media_gallery/thumbnails/medias/material/top2.JPG');
    test_equals('images thumbnail (none)', $image_sets[0]['images'][1]['thumbnail'], $image_sets[0]['images'][1]['url']);
    test_equals('images thumbnail (directory)', $image_sets[1]['images'][0]['thumbnail'], 'http://example.com/files/temps/test_media_gallery/thumbnails/medias/material/icon-set/star.png');
    test_contains('images url (encode)', $image_sets[2]['images'][0]['url'], 'line/a%20b.gif');

    // 結果（下の階層のフォルダも指定できること）
    test_equals('images nested', array_column(service_media_gallery_target_images('material/icon-set'), 'name'), [null, 'deep']);

    // 結果（存在しないフォルダは空になること）
    test_equals('images not found', service_media_gallery_target_images('nothing'), []);

    directory_rmdir('files/temps/test_media_gallery/');
}

// 登録テスト
{
    // データ（公開範囲ごとと、無効・公開期間の前後）
    $values = [
        ['all', 1, 'all', null, null],
        ['user', 1, 'user', null, null],
        ['password', 1, 'password', null, null],
        ['none', 1, 'none', null, null],
        ['disabled', 0, 'all', null, null],
        ['before', 1, 'all', '2999-01-01 00:00:00', null],
        ['after', 1, 'all', null, '2000-01-01 00:00:00'],
        ['period', 1, 'all', '2000-01-01 00:00:00', '2999-01-01 00:00:00'],
    ];
    foreach ($values as $index => $value) {
        service_media_gallery_target_insert([
            'values' => [
                'enabled'      => $value[1],
                'public'       => $value[2],
                'public_begin' => $value[3],
                'public_end'   => $value[4],
                'password'     => 'secret',
                'code'         => $value[0],
                'title'        => $value[0],
                'target'       => 'test',
                'text'         => "<b>1</b>\n2",
                'sort'         => $index + 1,
            ],
        ]);
    }

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', []);

    test_equals('insert media_gallery_target log', [$logs[0]['model'], $logs[0]['exec']], ['media_gallery_targets', 'insert']);
}

// 公開範囲テスト
{
    // 確認（ユーザー登録なし・ゲスト・管理者）
    $codes = [];
    foreach ([null, 0, 3] as $power) {
        if ($power === null) {
            unset($GLOBALS['authority']);
        } else {
            $GLOBALS['authority'] = ['power' => $power];
        }
        $codes[] = array_column(service_media_gallery_target_select_published(['order_by' => 'sort, id']), 'code');
    }
    unset($GLOBALS['authority']);

    // 結果（非公開・無効・期間外は、管理者にも出ないこと）
    test_equals('published (none)', $codes[0], ['all', 'password', 'period']);
    test_equals('published (guest)', $codes[1], ['all', 'user', 'password', 'period']);
    test_equals('published (admin)', $codes[2], ['all', 'user', 'password', 'period']);

    // 結果（呼び出し側の条件に OR があっても、公開範囲の判定が外れないこと）
    test_equals('published (or)', array_column(service_media_gallery_target_select_published(['where' => 'code = \'none\' OR code = \'all\'']), 'code'), ['all']);
}

// パスワード認証テスト
{
    // データ
    $queries = [
        'where' => [
            'code = :code',
            [
                'code' => 'password',
            ],
        ],
    ];

    // 結果（認証の前は伏せること）
    $media_gallery_targets = service_media_gallery_target_select_published($queries);

    test_equals('password locked', $media_gallery_targets[0]['locked'], true);
    test_equals('password title', $media_gallery_targets[0]['title'], '要認証: password');
    test_equals('password text', $media_gallery_targets[0]['text'], '認証してください。');

    // 結果（パスワードが違うと認証されないこと。パスワードが未設定なら、空欄でも通らないこと）
    test_equals('password (invalid)', service_media_gallery_target_password($media_gallery_targets[0], 'wrong'), false);
    test_equals('password (empty)', service_media_gallery_target_password(['id' => 0, 'password' => null], ''), false);
    test_equals('password (valid)', service_media_gallery_target_password($media_gallery_targets[0], 'secret'), true);

    // 結果（認証の後は本来の内容になり、テキストはエスケープされること）
    $media_gallery_targets = service_media_gallery_target_select_published($queries);

    test_equals('password unlocked', $media_gallery_targets[0]['locked'], false);
    test_equals('password title (unlocked)', $media_gallery_targets[0]['title'], 'password');
    test_contains('password text (unlocked)', $media_gallery_targets[0]['text'], '<p>&lt;b&gt;1&lt;/b&gt;');
}

// 並び順の一括変更テスト
{
    // 更新（IDや並び順が不正なものは無視されること）
    $ids = array_column(model('select_media_gallery_targets', ['order_by' => 'sort, id']), 'id', 'code');

    service_media_gallery_target_sort([
        $ids['all']    => 100,
        $ids['period'] => 'あ',
        'あ'           => 1,
    ]);

    // 結果
    test_equals('sort media_gallery_targets', array_column(service_media_gallery_target_select_published(['order_by' => 'sort, id']), 'code'), ['password', 'period', 'all']);
}

// 削除テスト
{
    // 削除
    service_media_gallery_target_delete([
        'where' => [
            'media_gallery_targets.id = :id',
            [
                'id' => $ids['all'],
            ],
        ],
    ]);

    // 結果
    test_equals('delete media_gallery_target', count(model('select_media_gallery_targets', [])), count($values) - 1);

    // 結果（登録・更新・削除の操作ログが、1件ずつ記録されること）
    $logs = model('select_logs', [
        'order_by' => 'id',
    ]);

    test_equals('media_gallery_target logs', array_column($logs, 'exec'), ['insert', 'update', 'delete']);
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'media_gallery_targets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// 設定を戻す
$GLOBALS['config'] = $backup_config;
if ($backup_setting === null) {
    unset($GLOBALS['setting']);
} else {
    $GLOBALS['setting'] = $backup_setting;
}
if ($backup_authority !== null) {
    $GLOBALS['authority'] = $backup_authority;
}
if ($backup_passwords === null) {
    unset($_SESSION['media_gallery_passwords']);
} else {
    $_SESSION['media_gallery_passwords'] = $backup_passwords;
}

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    $coverages = service_coverage_end();

    service_coverage_output($coverages, [
        'plugins/media-gallery/app/services/media_gallery_target.php',
    ]);
}
