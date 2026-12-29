<?php

import('app/services/log.php');
import('app/services/storage.php');
import('app/services/media.php');

/**
 * 公開側で表示できる表示対象の取得
 *
 * 有効・公開範囲・公開期間で判定する。パスワード認証の前は、タイトルとテキストを伏せて locked を true にする
 *
 * @param array $queries
 *
 * @return array
 */
function service_media_gallery_target_select_published($queries)
{
    $authority_power = $GLOBALS['authority']['power'] ?? null;

    // 呼び出し側の条件
    if (empty($queries['where'])) {
        $where1 = 'TRUE';
        $where2 = [];
    } elseif (!is_array($queries['where'])) {
        $where1 = $queries['where'];
        $where2 = [];
    } else {
        $where1 = $queries['where'][0];
        $where2 = $queries['where'][1];
    }

    // 公開範囲（登録ユーザーなら権限に関係なく「登録ユーザーに公開」も表示する）
    $publics = ['all', 'password'];
    if ($authority_power !== null) {
        $publics[] = 'user';
    }

    $now = db_escape(localdate('Y-m-d H:i:s'));

    $where1 = '(' . $where1 . ') AND enabled = 1 AND public IN(' . implode(', ', array_map('db_escape', $publics)) . ') AND (public_begin IS NULL OR public_begin <= ' . $now . ') AND (public_end IS NULL OR public_end >= ' . $now . ')';

    $queries['where'] = empty($where2) ? $where1 : [$where1, $where2];

    // 表示対象を取得
    $media_gallery_targets = model('select_media_gallery_targets', $queries);

    // 表示制限
    foreach ($media_gallery_targets as $index => $media_gallery_target) {
        $locked = $media_gallery_target['public'] === 'password' && empty($_SESSION['media_gallery_passwords'][$media_gallery_target['id']]);
        if ($locked) {
            $media_gallery_targets[$index]['title'] = $GLOBALS['setting']['restricted_password_title'] . $media_gallery_target['title'];
            $media_gallery_targets[$index]['text']  = $GLOBALS['setting']['restricted_password_text'];
        } elseif ($media_gallery_target['text'] !== null) {
            $media_gallery_targets[$index]['text'] = '<p>' . h($media_gallery_target['text'], true) . '</p>';
        }
        $media_gallery_targets[$index]['locked'] = $locked;
    }

    return $media_gallery_targets;
}

/**
 * パスワード認証
 *
 * @param array  $media_gallery_target
 * @param string $password
 *
 * @return bool
 */
function service_media_gallery_target_password($media_gallery_target, $password)
{
    if ($password !== $media_gallery_target['password']) {
        return false;
    }

    $_SESSION['media_gallery_passwords'][$media_gallery_target['id']] = true;

    return true;
}

/**
 * フォルダ内の画像を、フォルダごとに分けて取得
 *
 * 直下の画像（name が null）の後に、1階層下のフォルダを名前順に並べる。画像の無いフォルダは含めない
 *
 * @param string $target
 *
 * @return array
 */
function service_media_gallery_target_images($target)
{
    $image_sets = [];

    list($images, $directories) = service_media_gallery_target_directory($target);
    if (!empty($images)) {
        $image_sets[] = [
            'name'   => null,
            'images' => $images,
        ];
    }

    foreach ($directories as $directory) {
        list($images) = service_media_gallery_target_directory($target . '/' . $directory);
        if (!empty($images)) {
            $image_sets[] = [
                'name'   => $directory,
                'images' => $images,
            ];
        }
    }

    return $image_sets;
}

/**
 * フォルダの直下にある画像とフォルダを取得
 *
 * @param string $directory
 *
 * @return array
 */
function service_media_gallery_target_directory($directory)
{
    $key = $GLOBALS['config']['file_target']['media'] . $directory . '/';

    // 登録した後に削除されたフォルダなど
    if ($GLOBALS['config']['storage_type'] === 'file' && !is_dir($key)) {
        return [[], []];
    }

    $thumbnails = service_media_thumbnail_list($directory);

    $images      = [];
    $directories = [];
    foreach (service_storage_list($key) as $media) {
        if ($media['type'] === 'directory') {
            // S3では、ハイフンなどを含む名前がキー全体で返るため、末尾の名前だけにする
            $directories[] = basename($media['name']);

            continue;
        }

        foreach ($GLOBALS['config']['file_permission']['image'] as $permission) {
            if (!preg_match($permission['regexp'], $media['name'])) {
                continue;
            }

            $url = service_media_gallery_target_url($key . $media['name']);

            // サムネイルが無い画像（サムネイルの機能より前に登録したものなど）は、元の画像を表示する
            $images[] = [
                'name'      => pathinfo($media['name'], PATHINFO_FILENAME),
                'url'       => $url,
                'thumbnail' => in_array($media['name'], $thumbnails, true) ? service_media_gallery_target_url(service_media_thumbnail_key($directory . '/' . $media['name'])) : $url,
            ];

            break;
        }
    }

    return [$images, $directories];
}

/**
 * 保存先のキーからURLを取得
 *
 * @param string $key
 *
 * @return string
 */
function service_media_gallery_target_url($key)
{
    return $GLOBALS['config']['storage_url'] . '/' . implode('/', array_map('rawurlencode', explode('/', $key)));
}

/**
 * 表示対象の登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_media_gallery_target_insert($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'media_gallery_targets', 'insert');

    // 表示対象を登録
    $resource = model('insert_media_gallery_targets', $queries, $options);
    if (!$resource) {
        error('データを登録できません。');
    }

    return $resource;
}

/**
 * 表示対象の編集
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_media_gallery_target_update($queries, $options = [])
{
    $options = [
        'id'     => $options['id']     ?? null,
        'update' => $options['update'] ?? null,
    ];

    // 最終編集日時を確認
    if (isset($options['id']) && isset($options['update']) && (!isset($queries['set']['modified']) || $queries['set']['modified'] !== false)) {
        $media_gallery_targets = model('select_media_gallery_targets', [
            'where' => [
                'id = :id AND modified > :update',
                [
                    'id'     => $options['id'],
                    'update' => $options['update'],
                ],
            ],
        ]);
        if (!empty($media_gallery_targets)) {
            error('編集開始後にデータが更新されています。');
        }
    }

    // 操作ログの記録
    service_log_record(null, 'media_gallery_targets', 'update');

    // 表示対象を編集
    $resource = model('update_media_gallery_targets', $queries, $options);
    if (!$resource) {
        error('データを編集できません。');
    }

    return $resource;
}

/**
 * 表示対象の削除
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_media_gallery_target_delete($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'media_gallery_targets', 'delete');

    // 表示対象を削除
    $resource = model('delete_media_gallery_targets', $queries, $options);
    if (!$resource) {
        error('データを削除できません。');
    }

    return $resource;
}

/**
 * 表示対象の並び順を一括変更
 *
 * @param array $data
 *
 * @return void
 */
function service_media_gallery_target_sort($data)
{
    // 並び順を更新
    foreach ($data as $id => $sort) {
        if (!preg_match('/^\d+$/', $id)) {
            continue;
        }
        if (!preg_match('/^\d+$/', $sort)) {
            continue;
        }

        $resource = service_media_gallery_target_update([
            'set'   => [
                'sort' => $sort,
            ],
            'where' => [
                'id = :id',
                [
                    'id' => $id,
                ],
            ],
        ]);
        if (!$resource) {
            error('データを編集できません。');
        }
    }

    return;
}
