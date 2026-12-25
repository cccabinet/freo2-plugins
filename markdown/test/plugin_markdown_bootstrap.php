<?php

// 設定ファイルと、テストする対象を読み込む
import('app/config.php');
import('plugins/markdown/config.php');
if (!function_exists('plugin_markdown_convert')) {
    import('plugins/markdown/app/bootstrap.php');
}

// 設定を退避
$original_setting = $GLOBALS['plugin']['markdown']['setting'] ?? null;

// マークアップ方式（通常）のテスト
{
    // データ
    $GLOBALS['plugin']['markdown']['setting'] = ['markup' => 'normal', 'heading_level' => 'none'];

    // 確認 & 結果
    test_equals('normal table', plugin_markdown_convert("|A|\n|---|\n|1|"), '<table><thead><tr><th>A</th></tr></thead><tbody><tr><td>1</td></tr></tbody></table>');
    test_equals('normal image', plugin_markdown_convert('![alt](/a.png)'), '<p><img src="/a.png" alt="alt"></p>');
    test_equals('normal blockquote', plugin_markdown_convert('> a'), '<blockquote><p>a</p></blockquote>');
    test_equals('normal code (fence)', plugin_markdown_convert("```php\na\n```"), '<pre><code class="language-php">a</code></pre>');
    test_equals('normal code (indent)', plugin_markdown_convert('    a'), '<pre><code>a</code></pre>');
    test_equals('normal heading', plugin_markdown_convert("### a\n\n#### b"), "<h3>a</h3>\n<h4>b</h4>");
    test_equals('normal heading (underline)', plugin_markdown_convert("a\n---"), '<h2>a</h2>');
}

// マークアップ方式（Bootstrap）のテスト
{
    // データ
    $GLOBALS['plugin']['markdown']['setting'] = ['markup' => 'bootstrap', 'heading_level' => 'none'];

    // 確認 & 結果
    test_equals('bootstrap table', plugin_markdown_convert("|A|\n|---|\n|1|"), '<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>A</th></tr></thead><tbody><tr><td>1</td></tr></tbody></table></div>');
    test_equals('bootstrap image', plugin_markdown_convert('![alt](/a.png)'), '<p><img src="/a.png" alt="alt" class="img-fluid"></p>');
    test_equals('bootstrap image (size)', plugin_markdown_convert('![alt](/a.png =200x)'), '<p><img src="/a.png" alt="alt" class="img-fluid" style="width:200px;"></p>');
    test_equals('bootstrap blockquote', plugin_markdown_convert('> a'), '<blockquote class="border-start border-4 ps-3 text-secondary"><p>a</p></blockquote>');
    test_equals('bootstrap code (fence)', plugin_markdown_convert("```php\na\n```"), '<pre class="bg-light border rounded p-3"><code class="language-php">a</code></pre>');
    test_equals('bootstrap code (indent)', plugin_markdown_convert('    a'), '<pre class="bg-light border rounded p-3"><code>a</code></pre>');
    test_equals('bootstrap heading', plugin_markdown_convert("### a\n\n#### b\n\n###### c"), "<h3 class=\"h4\">a</h3>\n<h4 class=\"h5\">b</h4>\n<h6 class=\"h6\">c</h6>");
    test_equals('bootstrap heading (underline)', plugin_markdown_convert("a\n---"), '<h2 class="h3">a</h2>');
    test_equals('bootstrap raw html', plugin_markdown_convert('<img src="/a.png">'), '<img src="/a.png">');
}

// 見出しの開始レベルのテスト
{
    // データ
    $GLOBALS['plugin']['markdown']['setting'] = ['markup' => 'normal', 'heading_level' => 'h3'];

    // 確認 & 結果
    test_equals('heading level (from h1)', plugin_markdown_convert("# a\n\n## b"), "<h3>a</h3>\n<h4>b</h4>");
    test_equals('heading level (from h2)', plugin_markdown_convert("## a\n\n### b"), "<h3>a</h3>\n<h4>b</h4>");
    test_equals('heading level (from h3)', plugin_markdown_convert("### a\n\n#### b"), "<h3>a</h3>\n<h4>b</h4>");
    test_equals('heading level (from h5)', plugin_markdown_convert('##### a'), '<h3>a</h3>');
    test_equals('heading level (largest is not first)', plugin_markdown_convert("### a\n\n# b"), "<h5>a</h5>\n<h3>b</h3>");
    test_equals('heading level (limit h6)', plugin_markdown_convert("# a\n\n#### b\n\n##### c"), "<h3>a</h3>\n<h6>b</h6>\n<h6>c</h6>");
    test_equals('heading level (underline)', plugin_markdown_convert("a\n===\n\nb\n---"), "<h3>a</h3>\n<h4>b</h4>");
    test_equals('heading level (code block)', plugin_markdown_convert("```\n# x\n```\n\n### a"), "<pre><code># x</code></pre>\n<h3>a</h3>");
    test_equals('heading level (raw html)', plugin_markdown_convert("<div><h1>x</h1></div>\n\n### a"), "<div><h1>x</h1></div>\n<h3>a</h3>");
    test_equals('heading level (no heading)', plugin_markdown_convert('a'), '<p>a</p>');
    test_equals('heading level (footnote order)', plugin_markdown_convert("# a[^x]\n\nb[^y]\n\n[^x]: X\n[^y]: Y"), "<h3>a<sup id=\"fnref-x\"><a href=\"#fn-x\">1</a></sup></h3>\n<p>b<sup id=\"fnref-y\"><a href=\"#fn-y\">2</a></sup></p>\n<hr>\n<ol class=\"footnotes\"><li id=\"fn-x\">X <a href=\"#fnref-x\">&#8617;</a></li><li id=\"fn-y\">Y <a href=\"#fnref-y\">&#8617;</a></li></ol>");

    // データ
    $GLOBALS['plugin']['markdown']['setting']['heading_level'] = 'h2';

    // 確認 & 結果
    test_equals('heading level (h2)', plugin_markdown_convert("### a\n\n#### b"), "<h2>a</h2>\n<h3>b</h3>");

    // データ
    $GLOBALS['plugin']['markdown']['setting']['heading_level'] = 'none';

    // 確認 & 結果
    test_equals('heading level (none)', plugin_markdown_convert("# a\n\n### b"), "<h1>a</h1>\n<h3>b</h3>");
}

// 設定が保存されていないときのテスト
{
    // データ
    $GLOBALS['plugin']['markdown']['setting'] = [];

    // 確認 & 結果
    test_equals('default setting', plugin_markdown_convert('# a'), '<h3 class="h4">a</h3>');
}

// 設定を元に戻す
if ($original_setting === null) {
    unset($GLOBALS['plugin']['markdown']['setting']);
} else {
    $GLOBALS['plugin']['markdown']['setting'] = $original_setting;
}
