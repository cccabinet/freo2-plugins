<?php import('app/views/admin/header.php') ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 mb-2 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-2">
            <h2 class="h3">
                <svg class="bi flex-shrink-0 me-1 mb-1" width="24" height="24"><use xlink:href="#symbol-list-ul"/></svg>
                コンテンツ
            </h2>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/">ホーム</a></li>
                    <li class="breadcrumb-item active"><?php h($_view['title']) ?></li>
                </ol>
            </nav>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header heading"><?php h($_view['title']) ?></div>
            <div class="card-body">
                <p>ギャラリーとして表示するメディアのフォルダを管理します。</p>
                <p><a href="<?php t(MAIN_FILE) ?>/admin/media-gallery_form" class="btn btn-primary">メディアギャラリー登録</a></p>
                <?php if (isset($_GET['ok'])) : ?>
                <div class="alert alert-success">
                    <svg class="bi flex-shrink-0 me-2" width="24" height="24"><use xlink:href="#symbol-exclamation-triangle-fill"/></svg>
                    <?php if ($_GET['ok'] === 'post') : ?>
                    メディアギャラリーを登録しました。
                    <?php elseif ($_GET['ok'] === 'sort') : ?>
                    メディアギャラリーを並び替えました。
                    <?php elseif ($_GET['ok'] === 'delete') : ?>
                    メディアギャラリーを削除しました。
                    <?php endif ?>
                </div>
                <?php elseif (isset($_GET['warning'])) : ?>
                <div class="alert alert-danger">
                    <svg class="bi flex-shrink-0 me-2" width="24" height="24"><use xlink:href="#symbol-exclamation-triangle-fill"/></svg>
                    <?php if ($_GET['warning'] === 'delete') : ?>
                    削除対象が選択されていません。
                    <?php endif ?>
                </div>
                <?php endif ?>

                <form action="<?php t(MAIN_FILE) ?>/admin/media-gallery_sort" method="post" id="sortable">
                    <input type="hidden" name="_token" value="<?php t($_view['token']) ?>" class="token">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th class="text-nowrap">タイトル</th>
                                <th class="text-nowrap d-none d-md-table-cell">コード</th>
                                <th class="text-nowrap d-none d-md-table-cell">表示対象</th>
                                <th class="text-nowrap d-none d-md-table-cell">公開</th>
                                <th class="text-nowrap">有効</th>
                                <th class="text-nowrap d-none d-md-table-cell">並び替え</th>
                                <th class="text-nowrap">作業</th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr>
                                <th class="text-nowrap">タイトル</th>
                                <th class="text-nowrap d-none d-md-table-cell">コード</th>
                                <th class="text-nowrap d-none d-md-table-cell">表示対象</th>
                                <th class="text-nowrap d-none d-md-table-cell">公開</th>
                                <th class="text-nowrap">有効</th>
                                <th class="text-nowrap d-none d-md-table-cell">並び替え</th>
                                <th class="text-nowrap">作業</th>
                            </tr>
                        </tfoot>
                        <tbody>
                            <?php foreach ($_view['media_gallery_targets'] as $media_gallery_target) : ?>
                            <tr id="sort_<?php t($media_gallery_target['id']) ?>">
                                <td><?php h(truncate($media_gallery_target['title'], 50)) ?></td>
                                <td class="d-none d-md-table-cell">
                                    <?php if ($media_gallery_target['enabled'] && $media_gallery_target['public'] !== 'none') : ?>
                                    <a href="<?php t(MAIN_FILE) ?>/media-gallery/<?php t($media_gallery_target['code']) ?>" target="_blank"><code><?php h($media_gallery_target['code']) ?></code></a>
                                    <?php else : ?>
                                    <code class="text-dark"><?php h($media_gallery_target['code']) ?></code>
                                    <?php endif ?>
                                </td>
                                <td class="d-none d-md-table-cell"><code class="text-dark"><?php h($media_gallery_target['target']) ?></code></td>
                                <td class="d-none d-md-table-cell"><span class="badge <?php t(app_badge('public', $media_gallery_target['public'])) ?>"><?php h($GLOBALS['plugin']['media-gallery']['option']['media_gallery_target']['public'][$media_gallery_target['public']]) ?></span></td>
                                <td><span class="badge <?php t(app_badge('enabled', $media_gallery_target['enabled'])) ?>"><?php h($GLOBALS['plugin']['media-gallery']['option']['media_gallery_target']['enabled'][$media_gallery_target['enabled']]) ?></span></td>
                                <td class="text-nowrap d-none d-md-table-cell"><span class="handle text-nowrap"><svg class="bi flex-shrink-0 me-1 mb-1" width="16" height="16"><use xlink:href="#symbol-arrow-down-up"/></svg></span></td>
                                <td><a href="<?php t(MAIN_FILE) ?>/admin/media-gallery_form?id=<?php t($media_gallery_target['id']) ?>" class="btn btn-primary btn-sm text-nowrap">編集</a></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </form>
            </div>
        </div>
        <?php e($_view['widget_sets']['admin_page']) ?>
    </main>

<?php import('app/views/admin/footer.php') ?>
