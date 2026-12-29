<?php

import('plugins/media-gallery/app/services/media_gallery_target.php');

// フォワードを確認
if (forward() === null) {
    error('不正なアクセスです。');
}

// 投稿データを確認
if (empty($_SESSION['post'])) {
    // リダイレクト
    redirect('/admin/media-gallery_form');
}

// トランザクションを開始
db_transaction();

if (empty($_SESSION['post']['media_gallery_target']['id'])) {
    // 表示対象を登録
    $resource = service_media_gallery_target_insert([
        'values' => [
            'enabled'      => $_SESSION['post']['media_gallery_target']['enabled'],
            'public'       => $_SESSION['post']['media_gallery_target']['public'],
            'public_begin' => $_SESSION['post']['media_gallery_target']['public_begin'],
            'public_end'   => $_SESSION['post']['media_gallery_target']['public_end'],
            'password'     => $_SESSION['post']['media_gallery_target']['password'],
            'code'         => $_SESSION['post']['media_gallery_target']['code'],
            'title'        => $_SESSION['post']['media_gallery_target']['title'],
            'target'       => $_SESSION['post']['media_gallery_target']['target'],
            'text'         => $_SESSION['post']['media_gallery_target']['text'],
            'memo'         => $_SESSION['post']['media_gallery_target']['memo'],
            'sort'         => $_SESSION['post']['media_gallery_target']['sort'],
        ],
    ]);
    if (!$resource) {
        error('データを登録できません。');
    }
} else {
    // 表示対象を編集
    $resource = service_media_gallery_target_update([
        'set'   => [
            'enabled'      => $_SESSION['post']['media_gallery_target']['enabled'],
            'public'       => $_SESSION['post']['media_gallery_target']['public'],
            'public_begin' => $_SESSION['post']['media_gallery_target']['public_begin'],
            'public_end'   => $_SESSION['post']['media_gallery_target']['public_end'],
            'password'     => $_SESSION['post']['media_gallery_target']['password'],
            'code'         => $_SESSION['post']['media_gallery_target']['code'],
            'title'        => $_SESSION['post']['media_gallery_target']['title'],
            'target'       => $_SESSION['post']['media_gallery_target']['target'],
            'text'         => $_SESSION['post']['media_gallery_target']['text'],
            'memo'         => $_SESSION['post']['media_gallery_target']['memo'],
        ],
        'where' => [
            'id = :id',
            [
                'id' => $_SESSION['post']['media_gallery_target']['id'],
            ],
        ],
    ], [
        'id'     => intval($_SESSION['post']['media_gallery_target']['id']),
        'update' => $_SESSION['update']['media_gallery_target'],
    ]);
    if (!$resource) {
        error('データを編集できません。');
    }
}

// トランザクションを終了
db_commit();

// 投稿セッションを初期化
unset($_SESSION['post']);
unset($_SESSION['update']);

// リダイレクト
redirect('/admin/media-gallery?ok=post');
