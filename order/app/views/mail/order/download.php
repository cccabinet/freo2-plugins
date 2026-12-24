<?php
$customer_name = trim(($_view['order_record']['name_01'] ?? '') . ' ' . ($_view['order_record']['name_02'] ?? '')) ?: $_view['order_record']['email'];
?>
<?php e($GLOBALS['setting']['mail_body_begin']) ?>

<?php e($customer_name) ?> 様

この度はご注文いただき、誠にありがとうございます。
ご注文の商品のダウンロード方法をお知らせします。

- - - - - - - - - - - - - - - - - - - - - - - - - - - - - -

【注文番号】
<?php e($_view['order_record']['id']) ?><?php e("\n") ?>

<?php e($_view['download_text']) ?><?php e("\n") ?>

- - - - - - - - - - - - - - - - - - - - - - - - - - - - - -

ご不明な点がございましたら、お問い合わせください。

<?php e($GLOBALS['setting']['mail_body_end']) ?>
