$(document).ready(function() {
    var links = $('a.media-gallery-image');
    if (links.length === 0) {
        return;
    }

    var viewer  = $('<div class="media-gallery-viewer" role="dialog" aria-modal="true" aria-label="画像" tabindex="-1"><img alt=""></div>').appendTo('body');
    var image   = viewer.find('img');
    var current = null;
    var opener  = null;
    var timer   = null;
    var fade    = 250; // media-gallery.css の transition と同じ長さ（ミリ秒）

    /*
     * 画像を表示（最後の次は最初、最初の前は最後に戻る）
     */
    var show = function(index) {
        current = (index + links.length) % links.length;

        var target = current;
        var link   = links.eq(target);
        var loader = new Image();

        // 読み込みが終わってから差し替える（それまでは前の画像を残す。先に消すと、続けて押したときに背景を押したことになって閉じるため）
        loader.onload = loader.onerror = function() {
            if (current !== target) {
                return;
            }
            image.attr('src', link.attr('href')).attr('alt', link.find('img').attr('alt')).show();

            // 開いて最初の画像は、フェードで表示する（いったん透明な状態を反映させてから、クラスを付ける）
            image[0].getBoundingClientRect();
            image.addClass('loaded');

            // 次の画像を先に読み込んでおく
            new Image().src = links.eq((target + 1) % links.length).attr('href');
        };
        loader.src = link.attr('href');
    };

    /*
     * 閉じる
     */
    var close = function() {
        current = null;

        viewer.removeClass('open');

        // スクロールは、消えきってから戻す（先に戻すと、スクロールバーの幅だけ消える途中の画像がずれるため）
        timer = setTimeout(function() {
            timer = null;

            $('html').css('overflow', '');
            $('body').css('padding-right', '');
        }, fade);

        opener.focus({preventScroll: true});
    };

    /*
     * 一覧の画像を押したら、画面内に表示
     */
    links.on('click', function(e) {
        // Ctrl・Shiftなどを押しながらのときは、ブラウザの動作（別のタブで開くなど）に任せる
        if (e.ctrlKey || e.shiftKey || e.metaKey || e.altKey) {
            return;
        }
        e.preventDefault();

        opener = this;

        // 後ろの一覧がスクロールしないようにする（スクロールバーが消えて横にずれないよう、その幅を空ける）
        if (timer === null) {
            $('body').css('padding-right', (window.innerWidth - document.documentElement.clientWidth) + 'px');
            $('html').css('overflow', 'hidden');
        } else {
            // 消える途中で開き直したときは、止めたままにする
            clearTimeout(timer);
            timer = null;
        }

        image.hide().removeClass('loaded').removeAttr('src');
        viewer.addClass('open').trigger('focus');

        show(links.index(this));
    });

    /*
     * 画像の右半分で次、左半分で前、背景で閉じる
     */
    viewer.on('click', function(e) {
        if (e.target !== image[0]) {
            close();

            return;
        }

        var rect = image[0].getBoundingClientRect();

        show(current + (e.clientX >= rect.left + rect.width / 2 ? 1 : -1));
    });

    /*
     * キーボードでの操作
     */
    $(document).on('keydown', function(e) {
        if (current === null) {
            return;
        }

        if (e.key === 'Escape') {
            close();
        } else if (e.key === 'ArrowRight') {
            show(current + 1);
        } else if (e.key === 'ArrowLeft') {
            show(current - 1);
        }
    });
});
