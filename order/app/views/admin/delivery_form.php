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
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/order">注文管理</a></li>
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/delivery">配送方法管理</a></li>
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

                <form action="<?php t(MAIN_FILE) ?>/admin/delivery_form<?php $_view['order_delivery']['id'] ? t('?id=' . $_view['order_delivery']['id']) : '' ?>" method="post" class="register validate">
                    <input type="hidden" name="_token" value="<?php t($_view['token']) ?>" class="token">
                    <input type="hidden" name="id" value="<?php t($_view['order_delivery']['id']) ?>">
                    <div class="card shadow-sm mb-3">
                        <div class="card-header">
                            登録
                        </div>
                        <div class="card-body">
                            <div class="form-group mb-2">
                                <label class="fw-bold">名前 <span class="badge bg-danger">必須</span></label>
                                <input type="text" name="name" size="30" value="<?php t($_view['order_delivery']['name']) ?>" class="form-control">
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">内容 <span class="badge text-light bg-secondary" data-toggle="tooltip" title="配送方法の説明。">？</span></label>
                                <textarea name="text" rows="5" cols="50" class="form-control"><?php t($_view['order_delivery']['text']) ?></textarea>
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">送料計算 <span class="badge bg-danger">必須</span></label>
                                <select name="calculate" class="form-select" style="width: 200px;">
                                    <option value=""></option>
                                    <?php foreach ($GLOBALS['plugin']['order']['option']['order_delivery']['calculate'] as $key => $value) : ?>
                                    <option value="<?php t($key) ?>"<?php $key == $_view['order_delivery']['calculate'] ? e(' selected="selected"') : '' ?>><?php t($value) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">送料 <span class="badge bg-danger">必須</span></label>
                                <input type="text" name="cost" size="30" value="<?php t($_view['order_delivery']['cost']) ?>" class="form-control" style="width: 200px;">
                            </div>
                            <div class="form-group mb-2" id="validate_surcharge">
                                <label class="fw-bold">送料（上乗せ） <span class="badge text-light bg-secondary" data-toggle="tooltip" title="配送先によって上乗せする金額。">？</span></label>
                                <div class="border rounded px-2 py-1">
                                    <?php foreach ($GLOBALS['plugin']['order']['region'] as $region_code => $region) : ?>
                                    <div class="surcharge_region my-2" data-region="<?php t($region_code) ?>">
                                        <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                                            <span class="fw-bold me-2"><?php h($region['name']) ?></span>
                                            <?php if (count($region['prefecture']) > 1) : ?>
                                            <input type="text" size="10" value="" class="form-control form-control-sm surcharge_region_value" style="width: 100px;" aria-label="<?php t($region['name']) ?>にまとめて入力する金額">
                                            <button type="button" class="btn btn-sm btn-outline-secondary surcharge_region_fill">この地方にまとめて入力</button>
                                            <?php endif ?>
                                        </div>
                                        <div class="row g-1">
                                            <?php foreach ($region['prefecture'] as $prefecture) : ?>
                                            <div class="col-6 col-md-4 col-xl-3 col-xxl-2">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text" style="width: 5.5em;"><?php h($GLOBALS['plugin']['order']['option']['order_record']['prefecture'][$prefecture]) ?></span>
                                                    <input type="text" name="surcharge[<?php t($prefecture) ?>]" value="<?php t($_view['surcharges'][$prefecture] ?? '') ?>" class="form-control surcharge_value">
                                                    <span class="input-group-text">円</span>
                                                </div>
                                            </div>
                                            <?php endforeach ?>
                                        </div>
                                    </div>
                                    <?php endforeach ?>
                                </div>
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">値引きする注文金額の閾値 <span class="badge text-light bg-secondary" data-toggle="tooltip" title="注文金額がこの値以上の場合に送料を値引き。">？</span></label>
                                <input type="text" name="threshold" size="30" value="<?php t($_view['order_delivery']['threshold']) ?>" class="form-control" style="width: 200px;">
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">値引き後の送料</label>
                                <input type="text" name="discounted" size="30" value="<?php t($_view['order_delivery']['discounted']) ?>" class="form-control" style="width: 200px;">
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">有効 <span class="badge bg-danger">必須</span></label>
                                <select name="enabled" class="form-select" style="width: 200px;">
                                    <?php foreach ($GLOBALS['plugin']['order']['option']['order_delivery']['enabled'] as $key => $value) : ?>
                                    <option value="<?php t($key) ?>"<?php $key == $_view['order_delivery']['enabled'] ? e(' selected="selected"') : '' ?>><?php t($value) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div class="form-group mb-2">
                                <label class="fw-bold">店舗用メモ <span class="badge text-light bg-secondary" data-toggle="tooltip" title="公開されないテキスト。">？</span></label>
                                <textarea name="memo" rows="10" cols="50" class="form-control"><?php t($_view['order_delivery']['memo']) ?></textarea>
                            </div>
                            <div class="form-group mt-4">
                                <button type="submit" class="btn btn-primary px-4">登録</button>
                            </div>
                        </div>
                    </div>
                </form>

                <?php if (!empty($_GET['id'])) : ?>
                <form action="<?php t(MAIN_FILE) ?>/admin/delivery_delete" method="post" class="delete">
                    <input type="hidden" name="_token" value="<?php t($_view['token']) ?>" class="token">
                    <input type="hidden" name="id" value="<?php t($_view['order_delivery']['id']) ?>">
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

<?php

$_view['script'] = ($_view['script'] ?? '') . '<script src="' . t($GLOBALS['config']['http_path'], true) . t(loader_file('plugins/order/js/admin.js'), true) . '"></script>' . "\n";

?>
<?php import('app/views/admin/footer.php') ?>
