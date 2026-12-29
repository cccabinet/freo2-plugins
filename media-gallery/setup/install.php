<?php

// テーブルを作成
$resource = db_query('
    CREATE TABLE IF NOT EXISTS ' . DATABASE_PREFIX . 'media_gallery_targets(
        id           INT UNSIGNED        NOT NULL AUTO_INCREMENT COMMENT \'代理キー\',
        created      DATETIME            NOT NULL                COMMENT \'作成日時\',
        modified     DATETIME            NOT NULL                COMMENT \'更新日時\',
        deleted      DATETIME                                    COMMENT \'削除日時\',
        enabled      TINYINT(1) UNSIGNED NOT NULL                COMMENT \'有効\',
        public       VARCHAR(20)         NOT NULL                COMMENT \'公開\',
        public_begin DATETIME                                    COMMENT \'公開開始日時\',
        public_end   DATETIME                                    COMMENT \'公開終了日時\',
        password     VARCHAR(80)                                 COMMENT \'パスワード\',
        code         VARCHAR(255)        NOT NULL UNIQUE         COMMENT \'コード\',
        title        VARCHAR(255)        NOT NULL                COMMENT \'タイトル\',
        target       VARCHAR(255)        NOT NULL                COMMENT \'表示対象\',
        text         TEXT                                        COMMENT \'テキスト\',
        memo         TEXT                                        COMMENT \'メモ\',
        sort         INT UNSIGNED        NOT NULL                COMMENT \'並び順\',
        PRIMARY KEY(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT \'メディアギャラリー 表示対象\';
');
if (!$resource) {
    error('プラグイン用SQL [テーブルを作成] を実行できません。');
}
