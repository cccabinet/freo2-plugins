<?php

/*******************************************************************************

 設定ファイル

*******************************************************************************/

/* プラグインコード */
$GLOBALS['plugin']['order']['code'] = 'order';

/* プラグイン名 */
$GLOBALS['plugin']['order']['name'] = 'オーダー';

/* プラグイン概要 */
$GLOBALS['plugin']['order']['description'] = '商品を登録し、注文を受け付けて管理します。';

/* プラグイン詳細 */
$GLOBALS['plugin']['order']['detail'] = <<< EOM
管理画面から商品を登録し、注文を受け付けます。
EOM;

/* プラグインバージョン */
$GLOBALS['plugin']['order']['version'] = '0.0.0';

/* プラグイン更新日 */
$GLOBALS['plugin']['order']['updated'] = '2026-08-29';

/* プラグイン製作者 */
$GLOBALS['plugin']['order']['author'] = 'refirio';

/* プラグインURL */
$GLOBALS['plugin']['order']['link'] = 'https://refirio.org/';

/* HTML出力で出力するページ（カートと注文はPHPが動かないと使えないので、HTML出力に対応しない） */
$GLOBALS['plugin']['order']['export'] = false;

/* このプラグインが持つデータ（本体の app/config.php の data と同じ形） */
$GLOBALS['plugin']['order']['data'] = [
    'catalog' => [
        'type'    => 'catalog',
        'name'    => '商品',
        'list'    => '/admin/catalog',
        'form'    => '/admin/catalog_form',
        'setting' => [
            'use_approve'   => 'use_approve',
            'use_pictures'  => 'use_pictures',
            'use_thumbnail' => 'use_thumbnail',
            'default_code'  => 'default_code',
            'text_type'     => 'text_type',
        ],
    ],
];

/* 管理画面のダッシュボードに出すボックス（ボックスの配列を返す関数の名前。関数は app/bootstrap.php で定義する） */
$GLOBALS['plugin']['order']['dashboard'] = 'plugin_order_dashboard';

/* プラグイン設定項目 */
$GLOBALS['plugin']['order']['setting_define'] = [
    'use_approve' => [
        'name'        => '商品の承認',
        'explanation' => '公開には管理者の承認が必要になります。',
        'type'        => 'boolean',
        'required'    => false,
    ],
    'use_pictures' => [
        'name'        => '写真の入力',
        'explanation' => null,
        'type'        => 'boolean',
        'required'    => false,
    ],
    'use_thumbnail' => [
        'name'        => 'サムネイルの入力',
        'explanation' => null,
        'type'        => 'boolean',
        'required'    => false,
    ],
    'default_code' => [
        'name'        => 'コードの初期値',
        'explanation' => 'YmdHisが年月日時分秒になります。',
        'type'        => 'text',
        'required'    => false,
    ],
    'text_type' => [
        'name'        => '本文の入力項目',
        'explanation' => null,
        'type'        => 'select',
        'required'    => false,
        'kind'        => [
            'none'     => 'なし',
            'textarea' => '複数行入力',
            'html'     => 'HTML直接入力',
            'wysiwyg'  => 'WYSIWYGエディタ',
        ],
    ],
    'use_stock' => [
        'name'        => '在庫管理',
        'explanation' => '在庫数を管理します。',
        'type'        => 'boolean',
        'required'    => false,
    ],
    'use_shipping' => [
        'name'        => '配送管理',
        'explanation' => '配送情報を管理します。',
        'type'        => 'boolean',
        'required'    => false,
    ],
    'use_direct' => [
        'name'        => '対面販売用画面',
        'explanation' => '対面販売用の画面を使用するかどうかを指定します。',
        'type'        => 'boolean',
        'required'    => false,
    ],
    'text_index' => [
        'name'        => '文言 商品',
        'explanation' => null,
        'type'        => 'textarea',
        'required'    => false,
    ],
    'text_detail' => [
        'name'        => '文言 商品詳細',
        'explanation' => null,
        'type'        => 'textarea',
        'required'    => false,
    ],
    'heading_address' => [
        'name'        => '見出し 住所管理',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'heading_cart' => [
        'name'        => '見出し カート',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'text_cart' => [
        'name'        => '文言 カート',
        'explanation' => null,
        'type'        => 'textarea',
        'required'    => false,
    ],
    'button_cart' => [
        'name'        => 'ボタン カート表示',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'button_cart_add' => [
        'name'        => 'ボタン カート追加',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'button_cart_order' => [
        'name'        => 'ボタン 注文手続き',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'heading_order' => [
        'name'        => '見出し 注文',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'text_order' => [
        'name'        => '文言 注文',
        'explanation' => null,
        'type'        => 'textarea',
        'required'    => false,
    ],
    'text_order_preview' => [
        'name'        => '文言 注文確認',
        'explanation' => null,
        'type'        => 'textarea',
        'required'    => false,
    ],
    'text_order_complete' => [
        'name'        => '文言 注文完了',
        'explanation' => null,
        'type'        => 'textarea',
        'required'    => false,
    ],
    'button_order' => [
        'name'        => 'ボタン 注文',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'button_order_preview' => [
        'name'        => 'ボタン 注文確認',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'mail_order_subject' => [
        'name'        => 'メール件名 注文完了',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'mail_order_subject_admin' => [
        'name'        => 'メール件名 注文完了（管理者用）',
        'explanation' => null,
        'type'        => 'text',
        'required'    => false,
    ],
    'mail_download_subject' => [
        'name'        => 'メール件名 ダウンロード案内',
        'explanation' => '管理画面の注文編集から、ダウンロード案内を送るときの件名です。',
        'type'        => 'text',
        'required'    => false,
    ],
    'number_limit_history' => [
        'name'        => '注文履歴の表示件数',
        'explanation' => null,
        'type'        => 'number',
        'required'    => true,
    ],
    'number_width_history' => [
        'name'        => '注文履歴のページャー幅',
        'explanation' => null,
        'type'        => 'number',
        'required'    => true,
    ],
    'number_limit_admin_order' => [
        'name'        => '注文の表示件数（管理ページ）',
        'explanation' => null,
        'type'        => 'number',
        'required'    => true,
    ],
    'number_width_admin_order' => [
        'name'        => '注文のページャー幅（管理ページ）',
        'explanation' => null,
        'type'        => 'number',
        'required'    => true,
    ],
];

/* プラグイン設定初期値 */
$GLOBALS['plugin']['order']['setting_default'] = [
    'use_approve'              => false,
    'use_pictures'             => true,
    'use_thumbnail'            => true,
    'default_code'             => null,
    'text_type'                => 'wysiwyg',
    'use_stock'                => false,
    'use_shipping'             => false,
    'use_direct'               => false,
    'text_index'               => '',
    'text_detail'              => '',
    'heading_address'          => '住所管理',
    'heading_cart'             => 'カート',
    'text_cart'                => '<p>カートの内容は以下のとおりです。</p>',
    'button_cart'              => 'カートを表示',
    'button_cart_add'          => 'カートへ追加',
    'button_cart_order'        => '注文手続きへ進む',
    'heading_order'            => '注文',
    'text_order'               => '<p>カートの内容を注文します。</p>',
    'text_order_preview'       => '<p>以下の内容で注文します。</p>',
    'text_order_complete'      => '<p>注文が完了しました。</p>',
    'button_order'             => '注文',
    'button_order_preview'     => '確認',
    'mail_order_subject'       => 'ご注文ありがとうございます',
    'mail_order_subject_admin' => 'ご注文がありました',
    'mail_download_subject'    => 'ダウンロードのご案内',
    'number_limit_history'     => 10,
    'number_width_history'     => 5,
    'number_limit_admin_order' => 10,
    'number_width_admin_order' => 5,
];

/* 注文管理で、状況を指定していないときに表示しない状況（対応の済んだもの） */
$GLOBALS['plugin']['order']['order_record_status_hidden'] = ['completed', 'returned', 'cancelled'];

/* 地方（配送方法の送料（上乗せ）の入力欄を、地方ごとに並べる。prefecture は都道府県のJISコード） */
$GLOBALS['plugin']['order']['region'] = [
    'hokkaido' => ['name' => '北海道', 'prefecture' => ['01']],
    'tohoku'   => ['name' => '東北',   'prefecture' => ['02', '03', '04', '05', '06', '07']],
    'kanto'    => ['name' => '関東',   'prefecture' => ['08', '09', '10', '11', '12', '13', '14']],
    'chubu'    => ['name' => '中部',   'prefecture' => ['15', '16', '17', '18', '19', '20', '21', '22', '23']],
    'kinki'    => ['name' => '近畿',   'prefecture' => ['24', '25', '26', '27', '28', '29', '30']],
    'chugoku'  => ['name' => '中国',   'prefecture' => ['31', '32', '33', '34', '35']],
    'shikoku'  => ['name' => '四国',   'prefecture' => ['36', '37', '38', '39']],
    'kyushu'   => ['name' => '九州',   'prefecture' => ['40', '41', '42', '43', '44', '45', '46']],
    'okinawa'  => ['name' => '沖縄',   'prefecture' => ['47']],
];

/* オプション項目 */
$GLOBALS['plugin']['order']['option'] = [
    'order_stock' => [
        // 種類
        'kind' => [
            'analog'  => 'アナログコンテンツ',
            'digital' => 'デジタルコンテンツ',
        ],
    ],
    'order_payment' => [
        // 有効
        'enabled' => [
            1 => '有効',
            0 => '無効',
        ],
    ],
    'order_record' => [
        // 都道府県（キーはJISコード）
        'prefecture' => [
            '01' => '北海道',
            '02' => '青森県',
            '03' => '岩手県',
            '04' => '宮城県',
            '05' => '秋田県',
            '06' => '山形県',
            '07' => '福島県',
            '08' => '茨城県',
            '09' => '栃木県',
            '10' => '群馬県',
            '11' => '埼玉県',
            '12' => '千葉県',
            '13' => '東京都',
            '14' => '神奈川県',
            '15' => '新潟県',
            '16' => '富山県',
            '17' => '石川県',
            '18' => '福井県',
            '19' => '山梨県',
            '20' => '長野県',
            '21' => '岐阜県',
            '22' => '静岡県',
            '23' => '愛知県',
            '24' => '三重県',
            '25' => '滋賀県',
            '26' => '京都府',
            '27' => '大阪府',
            '28' => '兵庫県',
            '29' => '奈良県',
            '30' => '和歌山県',
            '31' => '鳥取県',
            '32' => '島根県',
            '33' => '岡山県',
            '34' => '広島県',
            '35' => '山口県',
            '36' => '徳島県',
            '37' => '香川県',
            '38' => '愛媛県',
            '39' => '高知県',
            '40' => '福岡県',
            '41' => '佐賀県',
            '42' => '長崎県',
            '43' => '熊本県',
            '44' => '大分県',
            '45' => '宮崎県',
            '46' => '鹿児島県',
            '47' => '沖縄県',
        ],
        // 状況
        'status' => [
            'order'      => '新規受付',
            'pending'    => '入金待ち',
            'paid'       => '入金確認済み',
            'shipping'   => '発送対応中',
            'shipped'    => '発送完了',
            'provided'   => 'ダウンロード提供済み',
            'completed'  => '対応完了',
            'cancelling' => 'キャンセル対応中',
            'cancelled'  => 'キャンセル完了',
            'returning'  => '返品対応中',
            'returned'   => '返品完了',
            'hold'       => '保留',
        ],
    ],
    'order_shipping' => [
        // 状況
        'status' => [
            'preparing' => '発送準備中',
            'completed' => '発送済み',
            'failed'    => '配送失敗',
            'returned'  => '返送',
        ],
    ],
    'order_delivery' => [
        // 有効
        'enabled' => [
            1 => '有効',
            0 => '無効',
        ],
        // 送料計算
        'calculate' => [
            'order'   => '1注文ごと',
            'product' => '1商品ごと',
        ],
    ],
    'order_spec' => [
        // 有効
        'enabled' => [
            1 => '有効',
            0 => '無効',
        ],
        // 提供方法
        'provide' => [
            'delivery' => '配送',
            'direct'   => '対面',
            'download' => 'ダウンロード',
        ],
        // 配送日目安
        'delivery_days' => [
            1   => '即日発送',
            2   => '翌日発送',
            3   => '数日程度で発送',
            7   => '1週間程度で発送',
            14  => '2週間程度で発送',
            21  => '3週間程度で発送',
            30  => '1ヶ月程度で発送',
            999 => '未定',
        ],
    ],
];

/* 都道府県の選択肢（発送記録・住所録も、注文記録と同じものを使う） */
$GLOBALS['plugin']['order']['option']['order_shipping']['prefecture'] = $GLOBALS['plugin']['order']['option']['order_record']['prefecture'];
$GLOBALS['plugin']['order']['option']['order_address']['prefecture']  = $GLOBALS['plugin']['order']['option']['order_record']['prefecture'];
