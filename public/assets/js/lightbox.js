/* Gallery lightbox. Opens any [data-lightbox] button; arrow keys, swipe and Esc work. */
(function () {
    'use strict';
    var dialog, img, count, cap, items = [], i = 0, x0 = null;

    function show(n) {
        i = (n + items.length) % items.length;
        var b = items[i], inner = b.querySelector('img');
        img.src = b.getAttribute('data-lightbox');
        img.alt = inner ? inner.alt : '';
        cap.textContent = b.getAttribute('data-caption') || '';
        count.textContent = (i + 1) + ' / ' + items.length;
    }

    function build() {
        dialog = document.createElement('dialog');
        dialog.className = 'lightbox';
        dialog.setAttribute('aria-label', 'Gallery');
        dialog.innerHTML = '<img alt=""><p class="lb-count"></p><p class="lb-cap"></p>' +
            '<button type="button" class="lb-close" aria-label="Close gallery">&times;</button>' +
            '<button type="button" class="slider-arrow prev" aria-label="Previous image">&lsaquo;</button>' +
            '<button type="button" class="slider-arrow next" aria-label="Next image">&rsaquo;</button>';
        document.body.appendChild(dialog);
        img = dialog.querySelector('img');
        count = dialog.querySelector('.lb-count');
        cap = dialog.querySelector('.lb-cap');
        dialog.querySelector('.lb-close').onclick = function () { dialog.close(); };
        dialog.querySelector('.prev').onclick = function () { show(i - 1); };
        dialog.querySelector('.next').onclick = function () { show(i + 1); };
        dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });
        dialog.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') show(i - 1);
            if (e.key === 'ArrowRight') show(i + 1);
        });
        dialog.addEventListener('pointerdown', function (e) { x0 = e.clientX; });
        dialog.addEventListener('pointerup', function (e) {
            if (x0 !== null && Math.abs(e.clientX - x0) > 48) show(i + (e.clientX < x0 ? 1 : -1));
            x0 = null;
        });
        dialog.addEventListener('close', function () {
            document.body.style.overflow = '';
            if (window.SuvastuCursorHost) window.SuvastuCursorHost(null);
            items[i] && items[i].focus({ preventScroll: true });
        });
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-lightbox]');
        if (!b || typeof HTMLDialogElement === 'undefined') return;
        if (!dialog) build();
        items = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox]'));
        dialog.querySelectorAll('.slider-arrow').forEach(function (a) { a.hidden = items.length < 2; });
        show(items.indexOf(b));
        document.body.style.overflow = 'hidden';
        dialog.showModal();
        if (window.SuvastuCursorHost) window.SuvastuCursorHost(dialog);
    });
})();
