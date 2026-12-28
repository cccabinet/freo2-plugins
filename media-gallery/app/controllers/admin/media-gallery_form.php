<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ワンタイムトークン
    if (!token('check')) {
        error('不正な操作が検出されました。送信内容を確認して再度実行してください。');
    }

    // アクセス元
    if (empty($_SERVER['HTTP_REFERER']) || !preg_match('/^' . preg_quote($GLOBALS['config']['http_url'], '/') . '/', $_SERVER['HTTP_REFERER'])) {
        error('不正なアクセスです。');
    }

    // 入力データを整理
    $post = [
        'media_gallery_target' => model('normalize_media_gallery_targets', [
            'id'           => $_POST['id']           ?? '',
            'enabled'      => $_POST['enabled']      ?? '',
            'public'       => $_POST['public']       ?? '',
            'public_begin' => $_POST['public_begin'] ?? '',
            'public_end'   => $_POST['public_end']   ?? '',
            'password'     => $_POST['password']     ?? '',
            'code'         => $_POST['code']         ?? '',
            'title'        => $_POST['title']        ?? '',
            'target'       => $_POST['target']       ?? '',
            'text'         => $_POST['text']         ?? '',
            'memo'         => $_POST['memo']         ?? '',
        ]),
    ];

    // 入力データを検証＆登録
    $warnings = model('validate_media_gallery_targets', $post['media_gallery_target']);
    if (isset($_POST['_type']) && $_POST['_type'] === 'json') {
        if (empty($warnings)) {
            ok();
        } else {
            warning($warnings);
        }
    } else {
        if (empty($warnings)) {
            $_SESSION['post']['media_gallery_target'] = $post['media_gallery_target'];

            // フォワード
            forward('plugins/media-gallery/app/controllers/admin/media-gallery_post.php');
        } else {
            $_view['media_gallery_target'] = $post['media_gallery_target'];

            $_view['warnings'] = $warnings;
        }
    }
} else {
    // 初期データを取得
    if (empty($_GET['id'])) {
        $_view['media_gallery_target'] = model('default_media_gallery_targets');
    } else {
        $media_gallery_targets = model('select_media_gallery_targets', [
            'where' => [
                'id = :id',
                [
                    'id' => $_GET['id'],
                ],
            ],
        ]);
        if (empty($media_gallery_targets)) {
            warning('編集データが見つかりません。');
        } else {
            $_view['media_gallery_target'] = $media_gallery_targets[0];
        }
    }

    // 投稿セッションを初期化
    unset($_SESSION['post']);

    // 編集開始日時を記録
    if (!empty($_GET['id'])) {
        $_SESSION['update']['media_gallery_target'] = localdate('Y-m-d H:i:s');
    }
}

// 表示対象の表示用データ作成（プラグインのモデルなので、関数を直接呼ばずに model() を通す）
$_view['media_gallery_target'] = model('view_media_gallery_targets', $_view['media_gallery_target']);

// タイトル
if (empty($_GET['id'])) {
    $_view['title'] = 'メディアギャラリー登録';
} else {
    $_view['title'] = 'メディアギャラリー編集';
}
