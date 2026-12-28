/* Suvastu public site behaviour: theme, clock, header, menu, reveals, counters,
   sliders, hero parallax, landmark floor scrubber. No dependencies.
   Scroll effects share one rAF-throttled listener and only run while visible. */
(function () {
    'use strict';

    var root = document.documentElement;
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var canObserve = 'IntersectionObserver' in window;

    function each(sel, fn, scope) { Array.prototype.forEach.call((scope || document).querySelectorAll(sel), fn); }

    /* ---------- Shared scroll loop ---------- */
    var tasks = [];
    var queued = false;
    function runTasks() { queued = false; tasks.forEach(function (t) { if (t.on) t.fn(); }); }
    function queue() { if (!queued) { queued = true; requestAnimationFrame(runTasks); } }
    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue, { passive: true });
    function onScroll(fn, el) {
        var task = { fn: fn, on: true };
        tasks.push(task);
        if (el && canObserve) {
            new IntersectionObserver(function (en) { task.on = en[0].isIntersecting; if (task.on) queue(); }, { rootMargin: '10% 0px' }).observe(el);
        }
        fn();
    }

    /* ---------- Theme toggle (light/dark, persisted) ---------- */
    // The saved choice is applied in <head>, before first paint.
    function syncToggle() {
        each('.theme-toggle', function (b) { b.setAttribute('aria-pressed', root.classList.contains('dark') ? 'true' : 'false'); });
    }
    document.addEventListener('click', function (ev) {
        if (!(ev.target.closest && ev.target.closest('.theme-toggle'))) return;
        var dark = root.classList.toggle('dark');
        try { localStorage.setItem('suvastu-theme', dark ? 'dark' : 'light'); } catch (e) {}
        syncToggle();
    });
    syncToggle();

    /* ---------- Dhaka clock ---------- */
    var clocks = document.querySelectorAll('.dhaka-clock time, .mobile-menu .clock time');
    if (clocks.length) {
        var fmt = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Dhaka', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
        var tick = function () { var t = fmt.format(new Date()); clocks.forEach(function (c) { c.textContent = t; }); };
        tick();
        setInterval(function () { if (!document.hidden) tick(); }, 1000);
    }

    /* ---------- Header: solid after 40px, hides on scroll down ---------- */
    var header = document.getElementById('siteHeader');
    var mobileOpen = false;
    if (header) {
        var lastY = window.scrollY || 0;
        var startSolid = header.hasAttribute('data-start-solid');
        onScroll(function () {
            var y = window.scrollY || 0;
            header.classList.toggle('scrolled', startSolid || y > 40);
            if (Math.abs(y - lastY) > 4 || y < 400) {
                var hide = y > 400 && y > lastY && !mobileOpen && !header.contains(document.activeElement);
                header.classList.toggle('hidden', hide);
                root.classList.toggle('header-visible', !hide);
                lastY = y;
            }
        });
    }

    /* ---------- Mobile menu ---------- */
    var toggle = document.getElementById('navToggle');
    var menu = document.getElementById('mobileMenu');
    function setMenu(open) {
        mobileOpen = open;
        menu.classList.toggle('open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        document.body.style.overflow = open ? 'hidden' : '';
        if (header) header.classList.remove('hidden');
    }
    if (toggle && menu) {
        toggle.addEventListener('click', function () { setMenu(!mobileOpen); });
        each('a', function (a) { a.addEventListener('click', function () { setMenu(false); }); }, menu);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && mobileOpen) { setMenu(false); toggle.focus(); } });
        window.matchMedia('(min-width: 900px)').addEventListener('change', function (m) { if (m.matches && mobileOpen) setMenu(false); });
    }

    /* ---------- Reveal on scroll (.reveal, .rise) ---------- */
    var io = !reduceMotion && canObserve ? new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.01 }) : null;
    function reveal(scope) {
        each('.reveal:not(.in), .rise:not(.in)', function (el) { if (io) io.observe(el); else el.classList.add('in'); }, scope);
    }
    window.SuvastuReveal = reveal;
    reveal(document);

    /* ---------- Split headings into words ([data-split]) ---------- */
    function splitWords(el) {
        if (el.hasAttribute('data-split-done')) return;
        el.setAttribute('data-split-done', '1');
        var text = el.textContent.trim();
        el.textContent = '';
        var sr = document.createElement('span');
        sr.className = 'sr-only';
        sr.textContent = text;
        el.appendChild(sr);
        text.split(/\s+/).forEach(function (w, i) {
            var wrap = document.createElement('span');
            wrap.className = 'split-word';
            wrap.setAttribute('aria-hidden', 'true');
            wrap.style.setProperty('--w', i);
            var inner = document.createElement('span');
            inner.textContent = w;
            wrap.appendChild(inner);
            if (i) el.appendChild(document.createTextNode(' '));
            el.appendChild(wrap);
        });
    }
    function split(scope) {
        each('[data-split]', function (el) {
            splitWords(el);
            void el.offsetWidth; // commit the start position so the lift animates
            el.classList.add('split-animate');
        }, scope);
    }
    window.SuvastuSplitWords = split;
    split(document);

    /* ---------- Animated counters (.counter) ---------- */
    function animateCount(el) {
        var to = parseFloat(el.dataset.count || '0');
        var from = parseFloat(el.dataset.from || '0');
        var suffix = el.dataset.suffix || '';
        var dur = parseFloat(el.dataset.duration || '1.8') * 1000;
        var pad = parseInt(el.dataset.pad || '0', 10);
        var grouping = el.dataset.grouping !== 'false';
        var show = function (n) {
            var r = Math.round(n);
            var s = grouping ? r.toLocaleString('en-US') : String(r);
            el.textContent = (pad ? s.padStart(pad, '0') : s) + suffix;
        };
        if (reduceMotion) { show(to); return; }
        var t0 = null;
        requestAnimationFrame(function step(ts) {
            if (t0 === null) t0 = ts;
            var p = Math.min(1, (ts - t0) / dur);
            show(from + (to - from) * (1 - Math.pow(1 - p, 4)));
            if (p < 1) requestAnimationFrame(step);
        });
    }
    var counters = document.querySelectorAll('.counter');
    if (counters.length) {
        if (!canObserve) counters.forEach(animateCount);
        else {
            var cio = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) { if (en.isIntersecting) { animateCount(en.target); cio.unobserve(en.target); } });
            }, { threshold: 0.4 });
            counters.forEach(function (el) { cio.observe(el); });
        }
    }

    /* ---------- Hero parallax (home + landmark) ---------- */
    if (!reduceMotion) {
        each('.hero, .landmark-hero', function (hero) {
            var content = hero.querySelector('.hero-content, .content');
            onScroll(function () {
                var r = hero.getBoundingClientRect();
                var p = Math.min(1, Math.max(0, -r.top / r.height));
                var media = hero.querySelector('.hero-media video, .hero-media .slides') || hero.querySelector('video');
                if (media) media.style.transform = 'translate3d(0,' + (p * 16) + '%,0) scale(' + (1 + p * 0.06) + ')';
                if (content) content.style.opacity = String(Math.max(0, 1 - p * 1.5));
            }, hero);
        });
    }

    /* ---------- Landmark floor scrubber ---------- */
    var scrub = document.querySelector('.floor-scrub');
    if (scrub && !reduceMotion) {
        var marker = scrub.querySelector('.marker');
        var fill = scrub.querySelector('.rail .fill');
        var floorEl = scrub.querySelector('.floor-num .num');
        var zones = Array.prototype.map.call(scrub.querySelectorAll('.zone'), function (z) { return { from: +z.dataset.from, to: +z.dataset.to, el: z }; });
        var current = null;
        onScroll(function () {
            var TOTAL = parseInt(scrub.dataset.floors || '32', 10);
            var r = scrub.getBoundingClientRect();
            var span = r.height - window.innerHeight;
            var p = span > 0 ? Math.min(1, Math.max(0, -r.top / span)) : 0;
            if (marker) marker.style.top = ((1 - p) * 96 + 2) + '%';
            if (fill) fill.style.height = (p * 100) + '%';
            var floor = Math.min(TOTAL, Math.max(1, Math.round(p * (TOTAL - 1)) + 1));
            if (floorEl) floorEl.textContent = String(floor).padStart(2, '0');
            var zone = zones.filter(function (z) { return floor >= z.from && floor <= z.to; })[0] || zones[zones.length - 1];
            if (zone && zone.el !== current) {
                zones.forEach(function (z) { z.el.hidden = z !== zone; z.el.classList.remove('zone-in'); });
                void zone.el.offsetWidth;
                zone.el.classList.add('zone-in');
                current = zone.el;
            }
        }, scrub);
    }

    /* ---------- Index list preview (home) ---------- */
    var indexList = document.querySelector('.index-list');
    if (indexList) {
        var links = indexList.querySelectorAll('.index-item a');
        var previews = indexList.querySelectorAll('.index-preview .slide');
        var capEl = indexList.querySelector('figcaption .cap');
        var numEl = indexList.querySelector('figcaption .num');
        var preview = function (i) {
            previews.forEach(function (s, j) { s.classList.toggle('active', j === i); });
            if (capEl) capEl.textContent = links[i].dataset.caption || '';
            if (numEl) numEl.textContent = '0' + (i + 1) + ' / 0' + links.length;
        };
        links.forEach(function (a, i) {
            a.addEventListener('pointerenter', function () { preview(i); });
            a.addEventListener('focus', function () { preview(i); });
        });
        preview(0);
    }

    /* ---------- Image sliders (.slides inside .stage or .hero-media) ---------- */
    function initSliders() {
        each('.stage .slides:not([data-slider-init]), .hero-media .slides:not([data-slider-init]), .landmark-hero .slides:not([data-slider-init])', function (slides) {
            slides.setAttribute('data-slider-init', '1');
            var items = Array.prototype.slice.call(slides.querySelectorAll('.slide'));
            if (!items.length) return;
            items[0].classList.add('active');
            if (items.length < 2) return;

            var stage = slides.parentNode;
            var thumbnailWrap = stage.parentNode.querySelector('.project-thumbnails');
            var thumbnails = thumbnailWrap ? Array.prototype.slice.call(thumbnailWrap.querySelectorAll('[data-slide-to]')) : [];
            var interval = parseInt(slides.getAttribute('data-interval') || '5000', 10) || 5000;
            var i = 0, timer = null;

            var dots = [];
            if (!thumbnails.length) {
                var dotsWrap = document.createElement('div');
                dotsWrap.className = 'slider-dots';
                dots = items.map(function (_, n) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.setAttribute('aria-label', 'Go to image ' + (n + 1));
                    b.addEventListener('click', function () { go(n); start(); });
                    dotsWrap.appendChild(b);
                    return b;
                });
                stage.appendChild(dotsWrap);
            }
            [['prev', 'Previous image', '&lsaquo;', -1], ['next', 'Next image', '&rsaquo;', 1]].forEach(function (a) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'slider-arrow ' + a[0];
                b.setAttribute('aria-label', a[1]);
                b.innerHTML = a[2];
                b.addEventListener('click', function () { go(i + a[3]); start(); });
                stage.appendChild(b);
            });

            function load(n) { // slides past the first carry data-src until they are needed
                each('[data-src]', function (im) {
                    if (im.dataset.srcset) im.srcset = im.dataset.srcset;
                    im.src = im.dataset.src; im.removeAttribute('data-src');
                }, items[(n + items.length) % items.length]);
            }
            function go(n) {
                i = (n + items.length) % items.length;
                load(i); load(i + 1);
                items.forEach(function (el, k) { el.classList.toggle('active', k === i); });
                dots.forEach(function (d, k) { d.classList.toggle('active', k === i); d.setAttribute('aria-current', k === i ? 'true' : 'false'); });
                thumbnails.forEach(function (b, k) {
                    b.classList.toggle('active', k === i);
                    b.setAttribute('aria-current', k === i ? 'true' : 'false');
                });
                if (thumbnailWrap && thumbnails[i]) {
                    var thumbRect = thumbnails[i].getBoundingClientRect();
                    var wrapRect = thumbnailWrap.getBoundingClientRect();
                    if (thumbRect.left < wrapRect.left) {
                        thumbnailWrap.scrollTo({ left: thumbnailWrap.scrollLeft - (wrapRect.left - thumbRect.left), behavior: 'smooth' });
                    } else if (thumbRect.right > wrapRect.right) {
                        thumbnailWrap.scrollTo({ left: thumbnailWrap.scrollLeft + (thumbRect.right - wrapRect.right), behavior: 'smooth' });
                    }
                }
            }
            function stop() { if (timer) clearInterval(timer); timer = null; }
            function start() { stop(); if (!reduceMotion) timer = setInterval(function () { if (!document.hidden) go(i + 1); }, interval); }

            thumbnails.forEach(function (b, n) {
                b.addEventListener('click', function () { go(n); start(); });
            });
            var interactionTarget = thumbnailWrap ? stage.parentNode : stage;
            interactionTarget.addEventListener('mouseenter', stop);
            interactionTarget.addEventListener('mouseleave', start);
            interactionTarget.addEventListener('focusin', stop);
            interactionTarget.addEventListener('focusout', start);
            var x0 = null;
            stage.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
            stage.addEventListener('touchend', function (e) {
                if (x0 === null) return;
                var dx = e.changedTouches[0].clientX - x0;
                if (Math.abs(dx) > 44) { go(i + (dx < 0 ? 1 : -1)); start(); }
                x0 = null;
            }, { passive: true });
            go(0);
            start();
        });
    }
    window.SuvastuSliders = initSliders;
    initSliders();

    /* ---------- Marquee: repeat items until one half is wider than the screen ---------- */
    function fillMarquee(track, places) {
        var esc = window.SUVASTU ? window.SUVASTU.esc : String;
        var one = places.map(function (p) { return '<span>' + esc(p) + '<span class="dot"></span></span>'; }).join('');
        track.innerHTML = one;
        var copies = Math.max(1, Math.ceil(Math.max(window.innerWidth, 1920) / Math.max(1, track.scrollWidth)));
        var half = new Array(copies + 1).join(one);
        track.innerHTML = half + half;
        track.style.setProperty('--marquee-time', Math.round(track.scrollWidth / 2 / 46) + 's');
    }
    window.SuvastuMarquee = fillMarquee;
})();
