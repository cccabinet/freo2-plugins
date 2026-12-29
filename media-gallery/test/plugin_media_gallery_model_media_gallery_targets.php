<?php

// 設定ファイルを読み込み
import('app/config.php');
import('plugins/media-gallery/config.php');

// コードカバレッジの記録を開始
if (!isset($_GET['_test'])) {
    service('coverage.php');
    service_coverage_start();
}

// ライブラリを読み込み（プラグインのモデルは自動で読み込まれない）
import('plugins/media-gallery/app/models/media_gallery_targets.php');

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'media_gallery_targets;');

// 正常データ（画面と同じく id を空で渡す）
$data_media_gallery_target = [
    'id'           => '',
    'enabled'      => 1,
    'public'       => 'all',
    'public_begin' => '',
    'public_end'   => '',
    'password'     => '',
    'code'         => 'test1',
    'title'        => 'テスト1',
    'target'       => 'test',
    'text'         => '',
    'memo'         => '',
];

// トランザクションを開始
db_transaction();

// 初期値テスト
{
    // 結果（初期値のキーが、テーブルの列と一致すること）
    $columns = array_column(db_result(db_query('SHOW COLUMNS FROM ' . DATABASE_PREFIX . 'media_gallery_targets')), 'Field');

    test_equals('default media_gallery_target keys', array_keys(model('default_media_gallery_targets')), $columns);
}

// 正常登録テスト
{
    // 登録
    $test_media_gallery_target = model('normalize_media_gallery_targets', $data_media_gallery_target);
    $warnings                  = model('validate_media_gallery_targets', $test_media_gallery_target);

    // 結果
    test_equals('validate media_gallery_target', $warnings, []);
    test_equals('normalize media_gallery_target sort (first)', intval($test_media_gallery_target['sort']), 1);

    unset($test_media_gallery_target['id']);
    model('insert_media_gallery_targets', [
        'values' => $test_media_gallery_target,
    ]);

    $media_gallery_targets = model('select_media_gallery_targets', []);

    test_equals('insert media_gallery_target', count($media_gallery_targets), 1);
    test_equals('insert media_gallery_target target', $media_gallery_targets[0]['target'], 'test');
    test_equals('insert media_gallery_target public_begin', $media_gallery_targets[0]['public_begin'], null);

    $inserted_id = intval($media_gallery_targets[0]['id']);
}

// 正規化テスト
{
    // 確認
    $test_media_gallery_target = model('normalize_media_gallery_targets', [
        'id'           => $inserted_id,
        'public_begin' => '2026-01-01 10:00',
        'public_end'   => '２０２６-01-02 10:00',
        'target'       => ' /material/icon/ ',
    ]);

    // 結果
    test_equals('normalize media_gallery_target public_begin', $test_media_gallery_target['public_begin'], '2026-01-01 10:00:00');
    test_equals('normalize media_gallery_target public_end (zenkaku)', $test_media_gallery_target['public_end'], '2026-01-02 10:00:00');
    test_equals('normalize media_gallery_target target', $test_media_gallery_target['target'], 'material/icon');
    test_array_not_haskey('normalize media_gallery_target sort (edit)', $test_media_gallery_target, 'sort');

    // 結果（編集画面では秒を外して表示すること）
    $test_media_gallery_target = model('view_media_gallery_targets', $test_media_gallery_target);

    test_equals('view media_gallery_target public_begin', $test_media_gallery_target['public_begin'], '2026-01-01 10:00');
}

// 検証（通る値）テスト
{
    // データ（上限ちょうどの値と、選択肢のすべて）
    $valid_values = [
        ['enabled', 0],
        ['public', 'user'],
        ['public', 'password'],
        ['public', 'none'],
        ['public_begin', '2026-01-01 10:00'],
        ['public_end', '2026-01-01 10:00'],
        ['password', str_repeat('a', 20)],
        ['code', str_repeat('a', 80)],
        ['code', 'test-2_a'],
        ['title', str_repeat('あ', 100)],
        ['target', str_repeat('a', 200)],
        ['target', 'material/icon-set/v1.0'],
        ['target', 'photo..old'],
        ['text', str_repeat('あ', 5000)],
        ['memo', str_repeat('あ', 5000)],
        ['sort', '11111'],
    ];

    foreach ($valid_values as list($key, $value)) {
        // 確認（ほかの項目に巻き込まれないよう、コードは登録済みの値と変える）
        $test_media_gallery_target = array_merge($data_media_gallery_target, ['code' => 'test2'], [$key => $value]);
        $test_media_gallery_target = model('normalize_media_gallery_targets', $test_media_gallery_target);

        // 結果
        test_equals('validate media_gallery_target ' . $key . ' (valid: ' . truncate($value, 30) . ')', array_keys(model('validate_media_gallery_targets', $test_media_gallery_target)), []);
    }
}

// 検証（通らない値）テスト
{
    // データ
    $invalid_values = [
        ['enabled', 'あ'],
        ['public', ''],
        ['public', 'attribute'],
        ['public_begin', '2026-01-01 25:00'],
        ['public_end', 'あ'],
        ['password', 'あ'],
        ['password', str_repeat('a', 21)],
        ['code', ''],
        ['code', 'テスト'],
        ['code', 'test/a'],
        ['code', str_repeat('a', 81)],
        ['code', 'test1'],
        ['title', ''],
        ['title', str_repeat('あ', 101)],
        ['target', ''],
        ['target', '/'],
        ['target', str_repeat('a', 201)],
        ['target', 'テスト'],
        ['target', 'a//b'],
        ['target', '..'],
        ['target', '../entries'],
        ['target', 'test/../../entries'],
        ['target', './test'],
        ['text', str_repeat('あ', 5001)],
        ['memo', str_repeat('あ', 5001)],
        ['sort', 'あ'],
        ['sort', '111111'],
    ];

    foreach ($invalid_values as list($key, $value)) {
        // 確認
        $test_media_gallery_target = array_merge($data_media_gallery_target, ['code' => 'test2'], [$key => $value]);
        $test_media_gallery_target = model('normalize_media_gallery_targets', $test_media_gallery_target);

        // 結果（その項目だけに警告が出ること）
        test_equals('validate media_gallery_target ' . $key . ' (invalid: ' . truncate($value, 30) . ')', array_keys(model('validate_media_gallery_targets', $test_media_gallery_target)), [$key]);
    }
}

// コードの重複（編集）テスト
{
    // 結果（自分自身とは重複しないこと）
    $test_media_gallery_target = array_merge($data_media_gallery_target, ['id' => $inserted_id]);

    test_equals('validate media_gallery_target code (self)', count(model('validate_media_gallery_targets', $test_media_gallery_target)), 0);
}

// 更新テスト
{
    // 更新
    model('update_media_gallery_targets', [
        'set'   => [
            'title' => 'テスト2',
        ],
        'where' => 'id = ' . $inserted_id,
    ]);

    // 結果
    $media_gallery_targets = model('select_media_gallery_targets', [
        'where' => 'id = ' . $inserted_id,
    ]);

    test_equals('update media_gallery_target', $media_gallery_targets[0]['title'], 'テスト2');
}

// 削除と再登録テスト
{
    // 削除
    model('delete_media_gallery_targets', [
        'where' => 'media_gallery_targets.id = ' . $inserted_id,
    ]);

    // 結果
    test_equals('delete media_gallery_target', count(model('select_media_gallery_targets', [])), 0);

    $media_gallery_targets = db_select([
        'select' => 'code',
        'from'   => DATABASE_PREFIX . 'media_gallery_targets',
        'where'  => 'id = ' . $inserted_id,
    ]);

    test_regexp('delete media_gallery_target (code)', $media_gallery_targets[0]['code'], '^DELETED \d{14} test1$');

    // 結果（削除したものと同じコードで登録し直せること。コードは UNIQUE なので、書き換えないと失敗する）
    $test_media_gallery_target = model('normalize_media_gallery_targets', $data_media_gallery_target);

    test_equals('validate media_gallery_target code (deleted)', count(model('validate_media_gallery_targets', $test_media_gallery_target)), 0);

    unset($test_media_gallery_target['id']);
    model('insert_media_gallery_targets', [
        'values' => $test_media_gallery_target,
    ]);

    test_equals('insert media_gallery_target (deleted)', count(model('select_media_gallery_targets', [])), 1);
}

// 物理削除テスト
{
    // 削除
    model('delete_media_gallery_targets', [
        'where' => 'code = \'test1\'',
    ], [
        'softdelete' => false,
    ]);

    // 結果
    $media_gallery_targets = db_select([
        'select' => 'id',
        'from'   => DATABASE_PREFIX . 'media_gallery_targets',
    ]);

    test_equals('delete media_gallery_target (physical)', count($media_gallery_targets), 1);
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'media_gallery_targets;');

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    $coverages = service_coverage_end();

    service_coverage_output($coverages, [
        'plugins/media-gallery/app/models/media_gallery_targets.php',
    ]);
}
