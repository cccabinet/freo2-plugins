<?php

import('libs/modules/validator.php');

/**
 * 表示対象の取得
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function select_media_gallery_targets($queries, $options = [])
{
    $queries = db_placeholder($queries);

    // 表示対象を取得
    $queries['from'] = DATABASE_PREFIX . 'media_gallery_targets';

    // 削除済みデータは取得しない
    if (!isset($queries['where'])) {
        $queries['where'] = 'TRUE';
    }
    $queries['where'] = 'deleted IS NULL AND (' . $queries['where'] . ')';

    // データを取得
    $results = db_select($queries);

    return $results;
}

/**
 * 表示対象の登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function insert_media_gallery_targets($queries, $options = [])
{
    $queries = db_placeholder($queries);

    // 初期値を取得
    $defaults = model('default_media_gallery_targets');

    if (isset($queries['values']['created'])) {
        if ($queries['values']['created'] === false) {
            unset($queries['values']['created']);
        }
    } else {
        $queries['values']['created'] = $defaults['created'];
    }
    if (isset($queries['values']['modified'])) {
        if ($queries['values']['modified'] === false) {
            unset($queries['values']['modified']);
        }
    } else {
        $queries['values']['modified'] = $defaults['modified'];
    }

    // データを登録
    $queries['insert_into'] = DATABASE_PREFIX . 'media_gallery_targets';

    $resource = db_insert($queries);
    if (!$resource) {
        return $resource;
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
function update_media_gallery_targets($queries, $options = [])
{
    $queries = db_placeholder($queries);

    // 初期値を取得
    $defaults = model('default_media_gallery_targets');

    if (isset($queries['set']['modified'])) {
        if ($queries['set']['modified'] === false) {
            unset($queries['set']['modified']);
        }
    } else {
        $queries['set']['modified'] = $defaults['modified'];
    }

    // データを編集
    $queries['update'] = DATABASE_PREFIX . 'media_gallery_targets';

    $resource = db_update($queries);
    if (!$resource) {
        return $resource;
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
function delete_media_gallery_targets($queries, $options = [])
{
    $queries = db_placeholder($queries);
    $options = [
        'softdelete' => $options['softdelete'] ?? true,
    ];

    if ($options['softdelete'] === true) {
        // データを編集
        $resource = db_update([
            'update' => DATABASE_PREFIX . 'media_gallery_targets AS media_gallery_targets',
            'set'    => [
                'deleted' => localdate('Y-m-d H:i:s'),
                'code'    => ['CONCAT(\'DELETED ' . localdate('YmdHis') . ' \', code)'],
            ],
            'where'  => $queries['where'] ?? '',
            'limit'  => $queries['limit'] ?? '',
        ]);
        if (!$resource) {
            return $resource;
        }
    } else {
        // データを削除
        $resource = db_delete([
            'delete_from' => DATABASE_PREFIX . 'media_gallery_targets',
            'where'       => $queries['where'] ?? '',
            'limit'       => $queries['limit'] ?? '',
        ]);
        if (!$resource) {
            return $resource;
        }
    }

    return $resource;
}

/**
 * 表示対象の正規化
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function normalize_media_gallery_targets($queries, $options = [])
{
    // 公開開始日時
    if (isset($queries['public_begin'])) {
        if (!empty($queries['public_begin'])) {
            $queries['public_begin'] .= ':00';
        }
        $queries['public_begin'] = mb_convert_kana($queries['public_begin'], 'a', MAIN_INTERNAL_ENCODING);
    }

    // 公開終了日時
    if (isset($queries['public_end'])) {
        if (!empty($queries['public_end'])) {
            $queries['public_end'] .= ':00';
        }
        $queries['public_end'] = mb_convert_kana($queries['public_end'], 'a', MAIN_INTERNAL_ENCODING);
    }

    // 表示対象（前後のスラッシュは、付けても付けなくても同じフォルダとして扱う）
    if (isset($queries['target'])) {
        $queries['target'] = trim(trim($queries['target']), '/');
    }

    // 並び順
    if (isset($queries['sort'])) {
        $queries['sort'] = mb_convert_kana($queries['sort'], 'n', MAIN_INTERNAL_ENCODING);
    } else {
        if (!$queries['id']) {
            $media_gallery_targets = db_select([
                'select' => 'MAX(sort) AS sort',
                'from'   => DATABASE_PREFIX . 'media_gallery_targets',
                'where'  => 'deleted IS NULL',
            ]);
            $queries['sort'] = $media_gallery_targets[0]['sort'] + 1;
        }
    }

    return $queries;
}

/**
 * 表示対象の検証
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function validate_media_gallery_targets($queries, $options = [])
{
    $options = [
        'duplicate' => $options['duplicate'] ?? true,
    ];

    $messages = [];

    // 有効
    if (isset($queries['enabled'])) {
        if (!validator_boolean($queries['enabled'])) {
            $messages['enabled'] = '有効の書式が不正です。';
        }
    }

    // 公開
    if (isset($queries['public'])) {
        if (!validator_required($queries['public'])) {
            $messages['public'] = '公開が入力されていません。';
        } elseif (!validator_list($queries['public'], $GLOBALS['plugin']['media-gallery']['option']['media_gallery_target']['public'])) {
            $messages['public'] = '公開の値が不正です。';
        }
    }

    // 公開開始日時
    if (isset($queries['public_begin'])) {
        if (!validator_required($queries['public_begin'])) {
        } elseif (!validator_datetime($queries['public_begin'])) {
            $messages['public_begin'] = '公開開始日時の値が不正です。';
        }
    }

    // 公開終了日時
    if (isset($queries['public_end'])) {
        if (!validator_required($queries['public_end'])) {
        } elseif (!validator_datetime($queries['public_end'])) {
            $messages['public_end'] = '公開終了日時の値が不正です。';
        }
    }

    // パスワード
    if (isset($queries['password'])) {
        if (!validator_required($queries['password'])) {
        } elseif (!validator_regexp($queries['password'], '^[\w\-\/]+$')) {
            $messages['password'] = 'パスワードは半角英数字で入力してください。';
        } elseif (!validator_between($queries['password'], 1, 20)) {
            $messages['password'] = 'パスワードは1文字以上20文字以内で入力してください。';
        }
    }

    // コード
    if (isset($queries['code'])) {
        if (!validator_required($queries['code'])) {
            $messages['code'] = 'コードが入力されていません。';
        } elseif (!validator_regexp($queries['code'], '^[\w\-]+$')) {
            $messages['code'] = 'コードは半角英数字で入力してください。';
        } elseif (!validator_between($queries['code'], 1, 80)) {
            $messages['code'] = 'コードは1文字以上80文字以内で入力してください。';
        } elseif ($options['duplicate'] === true) {
            if (empty($queries['id'])) {
                $media_gallery_targets = db_select([
                    'select' => 'id',
                    'from'   => DATABASE_PREFIX . 'media_gallery_targets',
                    'where'  => [
                        'deleted IS NULL AND code = :code',
                        [
                            'code' => $queries['code'],
                        ],
                    ],
                ]);
            } else {
                $media_gallery_targets = db_select([
                    'select' => 'id',
                    'from'   => DATABASE_PREFIX . 'media_gallery_targets',
                    'where'  => [
                        'id != :id AND deleted IS NULL AND code = :code',
                        [
                            'id'   => $queries['id'],
                            'code' => $queries['code'],
                        ],
                    ],
                ]);
            }
            if (!empty($media_gallery_targets)) {
                $messages['code'] = '入力されたコードはすでに使用されています。';
            }
        }
    }

    // タイトル
    if (isset($queries['title'])) {
        if (!validator_required($queries['title'])) {
            $messages['title'] = 'タイトルが入力されていません。';
        } elseif (!validator_max_length($queries['title'], 100)) {
            $messages['title'] = 'タイトルは100文字以内で入力してください。';
        }
    }

    // 表示対象
    if (isset($queries['target'])) {
        if (!validator_required($queries['target'])) {
            $messages['target'] = '表示対象が入力されていません。';
        } elseif (!validator_max_length($queries['target'], 200)) {
            $messages['target'] = '表示対象は200文字以内で入力してください。';
        } elseif (!validator_regexp($queries['target'], '^[\w\-\.]+(\/[\w\-\.]+)*$')) {
            $messages['target'] = '表示対象は半角英数字で入力してください。';
        } elseif (validator_regexp($queries['target'], '(^|\/)\.{1,2}(\/|$)')) {
            // 相対指定（.. や . だけの名前）は、メディアの領域の外を指せるため許可しない
            $messages['target'] = '表示対象の値が不正です。';
        }
    }

    // テキスト
    if (isset($queries['text'])) {
        if (!validator_required($queries['text'])) {
        } elseif (!validator_max_length($queries['text'], 5000)) {
            $messages['text'] = 'テキストは5000文字以内で入力してください。';
        }
    }

    // メモ
    if (isset($queries['memo'])) {
        if (!validator_required($queries['memo'])) {
        } elseif (!validator_max_length($queries['memo'], 5000)) {
            $messages['memo'] = 'メモは5000文字以内で入力してください。';
        }
    }

    // 並び順
    if (isset($queries['sort'])) {
        if (!validator_required($queries['sort'])) {
            $messages['sort'] = '並び順が入力されていません。';
        } elseif (!validator_numeric($queries['sort'])) {
            $messages['sort'] = '並び順は半角数字で入力してください。';
        } elseif (!validator_max_length($queries['sort'], 5)) {
            $messages['sort'] = '並び順は5桁以内で入力してください。';
        }
    }

    return $messages;
}

/**
 * 表示対象の表示用データ作成
 *
 * @param array $data
 *
 * @return array
 */
function view_media_gallery_targets($data)
{
    // 公開開始日時
    if (isset($data['public_begin'])) {
        if (preg_match('/^(\d\d\d\d\-\d\d\-\d\d \d\d:\d\d):\d\d$/', $data['public_begin'], $matches)) {
            $data['public_begin'] = $matches[1];
        }
    }

    // 公開終了日時
    if (isset($data['public_end'])) {
        if (preg_match('/^(\d\d\d\d\-\d\d\-\d\d \d\d:\d\d):\d\d$/', $data['public_end'], $matches)) {
            $data['public_end'] = $matches[1];
        }
    }

    return $data;
}

/**
 * 表示対象の初期値
 *
 * @return array
 */
function default_media_gallery_targets()
{
    return [
        'id'           => null,
        'created'      => localdate('Y-m-d H:i:s'),
        'modified'     => localdate('Y-m-d H:i:s'),
        'deleted'      => null,
        'enabled'      => 1,
        'public'       => 'all',
        'public_begin' => null,
        'public_end'   => null,
        'password'     => null,
        'code'         => '',
        'title'        => '',
        'target'       => '',
        'text'         => null,
        'memo'         => null,
        'sort'         => 0,
    ];
}
