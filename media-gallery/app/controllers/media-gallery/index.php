<?php

import('plugins/media-gallery/app/services/media_gallery_target.php');

if (!isset($_params[1]) || $_params[1] === '') {
    // 一覧
    $_view['media_gallery_targets'] = service_media_gallery_target_select_published([
        'order_by' => 'sort, id',
    ]);

    // タイトル
    $_view['title'] = 'メディアギャラリー';
} else {
    // 表示対象を取得（コードの後ろに余分なパスが付いたURLは、見つからない扱いにする）
    $media_gallery_targets = [];
    if (implode('', array_slice($_params, 2)) === '') {
        $media_gallery_targets = service_media_gallery_target_select_published([
            'where' => [
                'code = :code',
                [
                    'code' => $_params[1],
                ],
            ],
        ]);
    }
    if (empty($media_gallery_targets)) {
        warning('ギャラリーが見つかりません。');
    }
    $_view['media_gallery_target'] = $media_gallery_targets[0];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // ワンタイムトークン
        if (!token('check')) {
            error('不正なアクセスです。');
        }

        // パスワード認証
        if (service_media_gallery_target_password($media_gallery_targets[0], $_POST['password'] ?? '')) {
            // リダイレクト
            redirect('/media-gallery/' . $media_gallery_targets[0]['code']);
        } else {
            warning('パスワードが違います。');
        }
    }

    // 画像を取得（パスワード認証の前は取得しない）
    $_view['image_sets'] = $_view['media_gallery_target']['locked'] ? [] : service_media_gallery_target_images($_view['media_gallery_target']['target']);

    // タイトル
    $_view['title'] = $_view['media_gallery_target']['title'];
}
