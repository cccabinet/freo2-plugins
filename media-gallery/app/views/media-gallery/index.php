<?php

$_view['link'] = ($_view['link'] ?? '') . '<link rel="stylesheet" href="' . t($GLOBALS['config']['http_path'], true) . t(loader_file('plugins/media-gallery/css/media-gallery.css'), true) . '">' . "\n";

?>
<?php import('app/views/header.php') ?>

    <?php if (isset($_view['media_gallery_target'])) : ?>
    <div id="media-gallery-<?php t($_view['media_gallery_target']['code']) ?>">
        <h2 class="h3 mt-4 mb-3"><?php h($_view['media_gallery_target']['title']) ?></h2>

        <?php if (!empty($_view['media_gallery_target']['text'])) : ?>
        <div class="text">
            <?php e($_view['media_gallery_target']['text']) ?>
        </div>
        <?php endif ?>

        <?php if ($_view['media_gallery_target']['locked']) : ?>
        <form action="<?php t(MAIN_FILE) ?>/media-gallery/<?php t($_view['media_gallery_target']['code']) ?>" method="post">
            <input type="hidden" name="_token" value="<?php t($_view['token']) ?>" class="token">
            <div class="form-group mb-2">
                <label>パスワード</label>
                <input type="password" name="password" value="" class="form-control">
            </div>
            <div class="form-group mt-4">
                <button type="submit" class="btn btn-primary px-4"><?php h($GLOBALS['string']['button_password']) ?></button>
            </div>
        </form>
        <?php elseif (empty($_view['image_sets'])) : ?>
        <p>画像はありません。</p>
        <?php endif ?>

        <?php foreach ($_view['image_sets'] as $image_set) : ?>
        <?php if ($image_set['name'] !== null) : ?><h3 class="h4 mb-4"><?php h($image_set['name']) ?></h3><?php endif ?>
        <div class="row">
            <?php foreach ($image_set['images'] as $image) : ?>
            <div class="col-6 col-md-3 col-lg-2">
                <div class="card mb-4 shadow-sm">
                    <a href="<?php t($image['url']) ?>" target="_blank" class="media-gallery-image"><img class="card-img-top" src="<?php t($image['thumbnail']) ?>" alt="<?php t($image['name']) ?>" loading="lazy"></a>
                </div>
            </div>
            <?php endforeach ?>
        </div>
        <?php endforeach ?>
    </div>
    <?php else : ?>
    <div id="plugin-media-gallery">
        <h2 class="h3 mt-4 mb-3"><?php h($_view['title']) ?></h2>
        <?php if (empty($_view['media_gallery_targets'])) : ?>
        <p>ギャラリーはありません。</p>
        <?php else : ?>
        <ul>
            <?php foreach ($_view['media_gallery_targets'] as $media_gallery_target) : ?>
            <li><a href="<?php t(MAIN_FILE) ?>/media-gallery/<?php t($media_gallery_target['code']) ?>"><?php h($media_gallery_target['title']) ?></a></li>
            <?php endforeach ?>
        </ul>
        <?php endif ?>
    </div>
    <?php endif ?>

    <?php e($_view['widget_sets']['public_page']) ?>

<?php

$_view['script'] = ($_view['script'] ?? '') . '<script src="' . t($GLOBALS['config']['http_path'], true) . t(loader_file('plugins/media-gallery/js/media-gallery.js'), true) . '"></script>' . "\n";

?>
<?php import('app/views/footer.php') ?>
