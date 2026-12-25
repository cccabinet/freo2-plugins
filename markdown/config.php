<?php

/*******************************************************************************

 設定ファイル

*******************************************************************************/

/* プラグインコード */
$GLOBALS['plugin']['markdown']['code'] = 'markdown';

/* プラグイン名 */
$GLOBALS['plugin']['markdown']['name'] = 'マークダウン';

/* プラグイン概要 */
$GLOBALS['plugin']['markdown']['description'] = '本文をマークダウンで記述。';

/* プラグイン詳細 */
$GLOBALS['plugin']['markdown']['detail'] = <<< EOM
本文をマークダウンで記述できます。
EOM;

/* プラグインバージョン */
$GLOBALS['plugin']['markdown']['version'] = '0.0.0';

/* プラグイン更新日 */
$GLOBALS['plugin']['markdown']['updated'] = '2026-08-29';

/* プラグイン製作者 */
$GLOBALS['plugin']['markdown']['author'] = 'refirio';

/* プラグインURL */
$GLOBALS['plugin']['markdown']['link'] = 'https://refirio.org/';

/* HTML出力で出力するページ（本文の表示を変えるだけなので、追加のページは無い） */
$GLOBALS['plugin']['markdown']['export'] = [];

/* プラグイン設定項目 */
$GLOBALS['plugin']['markdown']['setting_define'] = [
    'heading_level' => [
        'name'        => '見出しの開始レベル',
        'explanation' => '本文の中で一番大きい見出しを、選んだレベルにそろえます。ほかの見出しも、同じ段数だけずらします。',
        'type'        => 'select',
        'required'    => true,
        'kind'        => [
            'none' => '変更しない',
            'h2'   => 'h2',
            'h3'   => 'h3',
            'h4'   => 'h4',
        ],
    ],
    'markup' => [
        'name'        => 'マークアップ方式',
        'explanation' => 'Bootstrapにすると、表・画像・引用・コードブロック・見出しにBootstrap用のクラスを付けます。',
        'type'        => 'select',
        'required'    => true,
        'kind'        => [
            'normal'    => '通常',
            'bootstrap' => 'Bootstrap',
        ],
    ],
];

/* プラグイン設定初期値 */
$GLOBALS['plugin']['markdown']['setting_default'] = [
    'heading_level' => 'h3',
    'markup'        => 'bootstrap',
];
