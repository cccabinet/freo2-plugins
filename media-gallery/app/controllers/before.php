<?php

// 権限を確認（投稿者はメディアの一部のディレクトリしか開けないため、どのフォルダでも公開できるこの画面は管理者だけが使える）
if (!empty($_SESSION['auth']['user']['id'])) {
    if ($GLOBALS['authority']['power'] < 3) {
        if (preg_match('/^(admin)$/', $_REQUEST['_mode'])) {
            if (preg_match('/^(media-gallery)(_|$)/', $_REQUEST['_work'])) {
                error('不正なアクセスです。');
            }
        }
    }
}
