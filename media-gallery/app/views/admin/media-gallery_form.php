<?php import('app/views/admin/header.php') ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 mb-2 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-2">
            <h2 class="h3">
                <svg class="bi flex-shrink-0 me-1 mb-1" width="24" height="24"><use xlink:href="#symbol-pencil-square"/></svg>
                コンテンツ
            </h2>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/">ホーム</a></li>
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/media-gallery">メディアギャラリー管理</a></li>
                    <li class="breadcrumb-item active"><?php h($_view['title']) ?></li>
                </ol>
            </nav>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header heading"><?php h($_view['title']) ?></div>
            <div class="card-body">
                <?php if (isset($_view['warnings'])) : ?>
                <div class="alert alert-danger">
                    <svg class="bi flex-shrink-0 me-2" width="24" height="24"><use xlink:href="#symbol-exclamation-triangle-fill"/></svg>
                    <?php foreach ($_view['warnings'] as $warning) : ?>
                    <?php h($warning) ?>
                    <?php endforeach ?>
                </div>
                <?php endif ?>

                <form action="<?php t(MAIN_FILE) ?>/admin/media-gallery_form<?php $_view['media_gallery_target']['id'] ? t('?id=' . $_view['media_gallery_target']['id']) : '' ?>" method="post" class="register validate">
                    <input type="hidden" name="_token" value="<?php t($_view['token']) ?>" class="token">
                    <input type="hidden" name="id" value="<?php t($_view['media_gallery_target']['id']) ?>">
                    <div class="card shadow-sm mb-3">
                        <div class="card-header">
                            登録
                        </div>
                        <div class="card-body">
                            <div class="form-group mb-2">
                                <label class="fw-bold">有効 <span class="badge bg-danger">必須</span></label>
                                <select name="enabled" class="form-select" style="width: 200px;">
                                    <?php foreach ($GLOBALS['plugin']['media-gallery']['option']['media_gallery_target']['enabled'] as $key => $value) : ?>
                                    <option value="<?php t($key) ?>"<?php $key == $_view['media_gallery_target']['enabled'] ? e(' selected="selected"') : '' ?>><?php t($value) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">公開 <span class="badge text-light bg-secondary" data-toggle="tooltip" title="ギャラリーのページを表示できる人です。画像のURLを直接開くことは制限できません。">？</span> <span class="badge bg-danger">必須</span></label>
                                <select name="public" class="form-select" style="width: 200px;">
                                    <?php foreach ($GLOBALS['plugin']['media-gallery']['option']['media_gallery_target']['public'] as $key => $value) : ?>
                                    <option value="<?php t($key) ?>"<?php $key == $_view['media_gallery_target']['public'] ? e(' selected="selected"') : '' ?>><?php t($value) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div class="form-group mb-2 for-public">
                                <label class="fw-bold">公開開始日時</label>
                                <input type="text" name="public_begin" size="30" value="<?php t($_view['media_gallery_target']['public_begin']) ?>" autocomplete="off" class="form-control" style="width: 200px;">
                            </div>
                            <div class="form-group mb-2 for-public">
                                <label class="fw-bold">公開終了日時</label>
                                <input type="text" name="public_end" size="30" value="<?php t($_view['media_gallery_target']['public_end']) ?>" autocomplete="off" class="form-control" style="width: 200px;">
                            </div>
                            <div class="form-group mb-2 for-password">
                                <label class="fw-bold">パスワード</label>
                                <input type="text" name="password" size="30" value="<?php t($_view['media_gallery_target']['password']) ?>" class="form-control">
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">コード <span class="badge text-light bg-secondary" data-toggle="tooltip" title="ギャラリーのURLに使用されます。">？</span> <span class="badge bg-danger">必須</span></label>
                                <input type="text" name="code" size="30" value="<?php t($_view['media_gallery_target']['code']) ?>" class="form-control">
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">タイトル <span class="badge bg-danger">必須</span></label>
                                <input type="text" name="title" size="30" value="<?php t($_view['media_gallery_target']['title']) ?>" class="form-control">
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">表示対象 <span class="badge text-light bg-secondary" data-toggle="tooltip" title="メディアのフォルダを「material」や「material/icon」のように入力します。1階層下のフォルダの画像も表示されます。">？</span> <span class="badge bg-danger">必須</span></label>
                                <input type="text" name="target" size="30" value="<?php t($_view['media_gallery_target']['target']) ?>" class="form-control">
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">テキスト <span class="badge text-light bg-secondary" data-toggle="tooltip" title="ギャラリーの上に表示されるテキスト。">？</span></label>
                                <textarea name="text" rows="10" cols="50" class="form-control"><?php t($_view['media_gallery_target']['text']) ?></textarea>
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">メモ <span class="badge text-light bg-secondary" data-toggle="tooltip" title="公開されないテキスト。">？</span></label>
                                <textarea name="memo" rows="10" cols="50" class="form-control"><?php t($_view['media_gallery_target']['memo']) ?></textarea>
                            </div>
                            <div class="form-group mt-4">
                                <button type="submit" class="btn btn-primary px-4">登録</button>
                            </div>
                        </div>
                    </div>
                </form>

                <?php if (!empty($_GET['id'])) : ?>
                <form action="<?php t(MAIN_FILE) ?>/admin/media-gallery_delete" method="post" class="delete">
                    <input type="hidden" name="_token" value="<?php t($_view['token']) ?>" class="token">
                    <input type="hidden" name="id" value="<?php t($_view['media_gallery_target']['id']) ?>">
                    <div class="card shadow-sm mb-3">
                        <div class="card-header">
                            削除
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <button type="submit" class="btn btn-danger px-4">削除</button>
                            </div>
                        </div>
                    </div>
                </form>
                <?php endif ?>
            </div>
        </div>
        <?php e($_view['widget_sets']['admin_page']) ?>
    </main>

<?php import('app/views/admin/footer.php') ?>
