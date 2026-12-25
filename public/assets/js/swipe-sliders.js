// Mobile coverflow carousels: project/blog card grids are native CSS
// scroll-snap scrollers below 900px (site.css). This script adds
//  - pagination dots (rebuilt when grids re-render), and
//  - a center-focused coverflow: the card nearest the viewport center is
//    scaled up with a subtle 3D tilt; neighbors shrink and dim at the edges.
// Desktop grids are untouched — transforms are only applied <900px.
(function () {
    'use strict';

    var mq = window.matchMedia('(max-width: 899px)');
    var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var SELECTOR = '.card-grid.cols-3, .post-grid, .blog-gallery';
    var CARD_SEL = '.project-card, .post-card';

    function cardsOf(scroller) {
        return Array.prototype.filter.call(scroller.children, function (el) {
            return !el.classList.contains('empty-state') && !el.classList.contains('card-skeleton');
        });
    }
    // Card grids wrap the card in an <article>; the gallery's <a> IS the card.
    function cardInner(wrap) {
        if (wrap.tagName === 'A') return wrap;
        return wrap.querySelector(CARD_SEL) || wrap.firstElementChild;
    }

    function enhance(scroller) {
        if (scroller.dataset.swipeInit) return;
        scroller.dataset.swipeInit = '1';

        var dots = document.createElement('div');
        dots.className = 'swipe-dots';
        dots.setAttribute('role', 'group');
        dots.setAttribute('aria-label', 'Slides');
        scroller.insertAdjacentElement('afterend', dots);

        function build() {
            var list = cardsOf(scroller);
            dots.innerHTML = '';
            dots.hidden = list.length < 2;
            list.forEach(function (_, i) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'swipe-dot';
                b.setAttribute('aria-label', 'Go to slide ' + (i + 1));
                b.addEventListener('click', function () {
                    var cs = cardsOf(scroller);
                    var card = cs[i] && cardInner(cs[i]);
                    if (!card) return;
                    // Scroll so this card's center lands on the viewport center.
                    var left = scroller.scrollLeft
                        + (card.getBoundingClientRect().left + card.offsetWidth / 2)
                        - (scroller.getBoundingClientRect().left + scroller.clientWidth / 2);
                    scroller.scrollTo({ left: Math.max(0, left), behavior: REDUCED ? 'auto' : 'smooth' });
                });
                dots.appendChild(b);
            });
            coverflow();
            update();
        }

        var ticking = false;
        function onScroll() {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(function () { ticking = false; coverflow(); update(); });
        }

        /* Coverflow: scale + tilt each card by its distance from screen center. */
        function coverflow() {
            var mobile = mq.matches;
            var vw = window.innerWidth || 1;
            var vc = vw / 2;
            cardsOf(scroller).forEach(function (wrap) {
                var card = cardInner(wrap);
                if (!card) return;
                if (!mobile) {
                    card.style.transform = '';
                    card.style.opacity = '';
                    card.style.zIndex = '';
                    return;
                }
                var r = card.getBoundingClientRect();
                var d = (r.left + r.width / 2 - vc) / vw;      // -0.6 … 0.6
                var ad = Math.min(Math.abs(d) / 0.42, 1);      // 0 center → 1 far
                var scale = 1 - ad * 0.12;                      // 1 → 0.88 (neighbors stay readable)
                var rot = Math.max(-9, Math.min(9, -d * 12));   // slight 3D lean
                card.style.transform = 'perspective(1100px) rotateY(' + rot.toFixed(2) + 'deg) scale(' + scale.toFixed(3) + ')';
                card.style.opacity = (1 - ad * 0.18).toFixed(2);
                card.style.zIndex = String(Math.round(10 - ad * 9));
            });
        }

        function update() {
            var list = cardsOf(scroller);
            if (!list.length || !list[0].offsetWidth) return;
            var gap = parseFloat(getComputedStyle(scroller).columnGap) || 0;
            var stride = list[0].offsetWidth + gap;
            var idx = Math.max(0, Math.min(list.length - 1, Math.round(scroller.scrollLeft / stride)));
            Array.prototype.forEach.call(dots.children, function (d, i) {
                var on = i === idx;
                d.classList.toggle('active', on);
                d.setAttribute('aria-current', on ? 'true' : 'false');
            });
        }

        scroller.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
        mq.addEventListener('change', onScroll);

        // Grids re-render on filter/pagination — rebuild dots when children change.
        new MutationObserver(build).observe(scroller, { childList: true });
        build();
    }

    function init() {
        document.querySelectorAll(SELECTOR).forEach(enhance);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
