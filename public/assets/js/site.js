/* Suvastu public site JS — vanilla port of the Next.js motion design.
   Loaded deferred on every public page. No dependencies. */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var isTouch = window.matchMedia('(hover: none)').matches;

    /* ---------- Theme toggle (light/dark, persisted) ---------- */
    var root = document.documentElement;
    try {
        var saved = localStorage.getItem('suvastu-theme');
        if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            // Default is light per approved design; only honour explicit saved choice
        }
        if (saved === 'dark') root.classList.add('dark');
        if (saved === 'light') root.classList.remove('dark');
    } catch (e) {}

    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest && ev.target.closest('.theme-toggle');
        if (!btn) return;
        var dark = root.classList.toggle('dark');
        try { localStorage.setItem('suvastu-theme', dark ? 'dark' : 'light'); } catch (e) {}
    });

    /* ---------- Dhaka clock ---------- */
    var clocks = document.querySelectorAll('.dhaka-clock time');
    if (clocks.length) {
        var fmt = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Dhaka', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
        });
        var tick = function () {
            var t = fmt.format(new Date());
            clocks.forEach(function (c) { c.textContent = t; });
        };
        tick();
        setInterval(tick, 1000);
    }

    /* ---------- Header: hide on scroll down, solid after 40px ---------- */
    var header = document.getElementById('siteHeader');
    if (header) {
        var lastY = window.scrollY || 0;
        var onScroll = function () {
            var y = window.scrollY || 0;
            var startSolid = header.hasAttribute('data-start-solid');
            header.classList.toggle('scrolled', startSolid || y > 40);
            if (y > 400 && y > lastY && !mobileOpen) {
                header.classList.add('hidden');
            } else {
                header.classList.remove('hidden');
            }
            lastY = y;
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* ---------- Mobile menu ---------- */
    var toggle = document.getElementById('navToggle');
    var menu = document.getElementById('mobileMenu');
    var mobileOpen = false;
    function setMenu(open) {
        mobileOpen = open;
        if (menu) menu.classList.toggle('open', open);
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open ? 'hidden' : '';
        if (header) header.classList.toggle('hidden', false);
    }
    if (toggle && menu) {
        toggle.addEventListener('click', function () { setMenu(!mobileOpen); });
        menu.querySelectorAll('a').forEach(function (a) {
            a.addEventListener('click', function () { setMenu(false); });
        });
    }

    /* ---------- Scroll reveals (.reveal) ---------- */
    var revealEls = document.querySelectorAll('.reveal');
    if (revealEls.length) {
        if (reduceMotion || !('IntersectionObserver' in window)) {
            revealEls.forEach(function (el) { el.classList.add('in'); });
        } else {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
                });
            }, { rootMargin: '-10% 0px' });
            revealEls.forEach(function (el) { io.observe(el); });
        }
    }

    /* ---------- Split text (.split-target) ---------- */
    // Server emits <span class="split-target" data-split>text</span>; we wrap words.
    function splitWords(el) {
        if (el.hasAttribute('data-split-done')) return;
        el.setAttribute('data-split-done', '1');
        var text = el.textContent;
        el.textContent = '';
        el.setAttribute('aria-label', text);
        text.trim().split(/\s+/).forEach(function (w) {
            var wrap = document.createElement('span');
            wrap.className = 'split-word';
            wrap.setAttribute('aria-hidden', 'true');
            var inner = document.createElement('span');
            inner.textContent = w;
            wrap.appendChild(inner);
            el.appendChild(wrap);
            el.appendChild(document.createTextNode(' '));
        });
    }
    window.SuvastuSplitWords = function (scope) {
        (scope || document).querySelectorAll('[data-split]:not([data-split-done])').forEach(splitWords);
    };
    window.SuvastuSplitWords(document);
    var splitInView = document.querySelectorAll('.split-onview, .page-intro, .project-hero');
    if (splitInView.length) {
        if (reduceMotion || !('IntersectionObserver' in window)) {
            document.querySelectorAll('[data-split]').forEach(function (el) { el.classList.add('split-animate'); });
        } else {
            var sio = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) {
                        en.target.querySelectorAll('[data-split]').forEach(function (d) { d.classList.add('split-animate'); });
                        sio.unobserve(en.target);
                    }
                });
            }, { rootMargin: '-10% 0px' });
            splitInView.forEach(function (el) { sio.observe(el); });
        }
    }
    // Above-the-fold splits (hero) animate on load
    document.querySelectorAll('.hero-title.in [data-split], .hero-title [data-split]').forEach(function (el) {
        el.classList.add('split-animate');
    });

    /* ---------- Animated counters (.counter) ---------- */
    function animateCount(el) {
        var to = parseFloat(el.dataset.count || '0');
        var suffix = el.dataset.suffix || '';
        var from = parseFloat(el.dataset.from || '0');
        var dur = parseFloat(el.dataset.duration || '2.2') * 1000;
        var pad = parseInt(el.dataset.pad || '0', 10);
        var grouping = el.dataset.grouping !== 'false';
        var fmt = function (n) {
            var r = Math.round(n);
            var s = grouping ? r.toLocaleString('en-US') : String(r);
            if (pad) s = s.padStart(pad, '0');
            return s + suffix;
        };
        if (reduceMotion) { el.textContent = fmt(to); return; }
        var t0 = null;
        var step = function (ts) {
            if (!t0) t0 = ts;
            var p = Math.min(1, (ts - t0) / dur);
            var eased = 1 - Math.pow(1 - p, 4);
            el.textContent = fmt(from + (to - from) * eased);
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    }
    var counters = document.querySelectorAll('.counter');
    if (counters.length) {
        if (reduceMotion || !('IntersectionObserver' in window)) {
            counters.forEach(animateCount);
        } else {
            var cio = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) { animateCount(en.target); cio.unobserve(en.target); }
                });
            }, { rootMargin: '-10% 0px' });
            counters.forEach(function (el) { cio.observe(el); });
        }
    }

    /* ---------- Hero scroll parallax (home + landmark) ---------- */
    var heroMedia = document.querySelector('.hero-media');
    var heroContent = document.querySelector('.hero-content');
    var heroSection = document.querySelector('.hero');
    if (heroSection && heroMedia && !reduceMotion) {
        var heroTick = function () {
            var rect = heroSection.getBoundingClientRect();
            var vh = window.innerHeight;
            var p = Math.min(1, Math.max(0, -rect.top / rect.height));
            var inset = p * 6;
            heroMedia.style.clipPath = 'inset(' + inset + '% ' + inset + '% 0% ' + inset + '%)';
            var vid = heroMedia.querySelector('video');
            if (vid) vid.style.transform = 'scale(' + (1 + p * 0.15) + ')';
            if (heroContent) {
                heroContent.style.transform = 'translateY(' + (p * 40) + '%)';
                heroContent.style.opacity = String(Math.max(0, 1 - p * 1.6));
            }
            requestAnimationFrame(heroTick);
        };
        heroTick();
    }

    /* ---------- Generic parallax media (.parallax-media) ---------- */
    var parallax = document.querySelectorAll('.parallax-media');
    if (parallax.length && !reduceMotion) {
        var pTick = function () {
            parallax.forEach(function (el) {
                var rect = el.getBoundingClientRect();
                var vh = window.innerHeight;
                if (rect.bottom < 0 || rect.top > vh) return;
                var p = (rect.top + rect.height / 2 - vh / 2) / vh; // -0.5..0.5
                var img = el.querySelector('.slides') || el.querySelector('img');
                if (img) img.style.transform = 'translateY(' + (-p * 12) + '%)';
            });
            requestAnimationFrame(pTick);
        };
        requestAnimationFrame(pTick);
        // Reveal clip on enter
        if ('IntersectionObserver' in window) {
            var pio = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('revealed'); pio.unobserve(en.target); } });
            }, { threshold: 0.15 });
            parallax.forEach(function (el) { pio.observe(el); });
        } else {
            parallax.forEach(function (el) { el.classList.add('revealed'); });
        }
    }

    /* ---------- Landmark hero parallax ---------- */
    var lmHero = document.querySelector('.landmark-hero');
    if (lmHero && !reduceMotion) {
        var lmTick = function () {
            var rect = lmHero.getBoundingClientRect();
            var p = Math.min(1, Math.max(0, -rect.top / rect.height));
            var media = lmHero.querySelector('video, img.bg');
            if (media) media.style.transform = 'translateY(' + (p * 25) + '%)';
            var content = lmHero.querySelector('.content');
            if (content) content.style.opacity = String(Math.max(0, 1 - p * 1.4));
            requestAnimationFrame(lmTick);
        };
        lmTick();
    }

    /* ---------- Floor scrubber ---------- */
    var scrub = document.querySelector('.floor-scrub');
    if (scrub && !reduceMotion) {
        var TOTAL = parseInt(scrub.dataset.floors || '32', 10);
        var img = scrub.querySelector('.media img');
        var marker = scrub.querySelector('.marker');
        var fill = scrub.querySelector('.rail .fill');
        var floorEl = scrub.querySelector('.floor-num .num');
        var zoneEls = scrub.querySelectorAll('.zone');
        var zones = [];
        zoneEls.forEach(function (z) { zones.push({ from: +z.dataset.from, to: +z.dataset.to, el: z }); });
        var currentZone = null;
        var sTick = function () {
            var rect = scrub.getBoundingClientRect();
            var total = rect.height - window.innerHeight;
            var p = total > 0 ? Math.min(1, Math.max(0, -rect.top / total)) : 0;
            if (img) img.style.transform = 'scale(' + (1.15 - p * 0.15) + ')';
            if (marker) marker.style.top = ((1 - p) * 100) + '%';
            if (fill) fill.style.height = (p * 100) + '%';
            var floor = Math.min(TOTAL, Math.max(1, Math.round(p * (TOTAL - 1)) + 1));
            if (floorEl) floorEl.textContent = String(floor).padStart(2, '0');
            var zone = zones.find(function (z) { return floor >= z.from && floor <= z.to; }) || zones[0];
            if (zone && zone.el !== currentZone) {
                zoneEls.forEach(function (z) { z.hidden = z !== zone.el; });
                zone.el.classList.remove('zone-in');
                void zone.el.offsetWidth;
                zone.el.classList.add('zone-in');
                currentZone = zone.el;
            }
            requestAnimationFrame(sTick);
        };
        sTick();
    }

    /* ---------- Index list hover preview ---------- */
    var indexList = document.querySelector('.index-list');
    if (indexList) {
        var items = indexList.querySelectorAll('.index-item a');
        var slides = document.querySelectorAll('.index-preview .slide');
        var capEl = document.querySelector('.index-preview figcaption .cap');
        var idxNum = document.querySelector('.index-preview figcaption .num');
        var current = 0;
        function setPreview(i) {
            current = i;
            slides.forEach(function (s, j) { s.classList.toggle('active', j === i); });
            var a = items[i];
            if (capEl && a) capEl.textContent = a.dataset.caption || '';
            if (idxNum) idxNum.textContent = '0' + (i + 1) + ' / 0' + items.length;
        }
        items.forEach(function (a, i) {
            a.addEventListener('pointerenter', function () { setPreview(i); });
            a.addEventListener('focus', function () { setPreview(i); });
        });
        setPreview(0);
    }

    /* ---------- Hero image slider (auto-advance every 5s) ---------- */
    function initSliders() {
    document.querySelectorAll('.parallax-media .slides:not([data-slider-init]), .hero-media .slides:not([data-slider-init])').forEach(function (slides) {
        slides.setAttribute('data-slider-init', '1');
        var imgs = Array.prototype.slice.call(slides.querySelectorAll('.slide'));
        if (!imgs.length) return;
        imgs[0].classList.add('active');
        if (imgs.length < 2) return;

        var stage = slides.closest('.parallax-media') || slides.closest('.hero-media');
        var interval = parseInt(slides.getAttribute('data-interval') || '5000', 10) || 5000;
        var i = 0;
        var timer = null;

        var dotsWrap = document.createElement('div');
        dotsWrap.className = 'slider-dots';
        var dots = imgs.map(function (_, n) {
            var b = document.createElement('button');
            b.type = 'button';
            b.setAttribute('aria-label', 'Go to image ' + (n + 1));
            if (n === 0) b.classList.add('active');
            b.addEventListener('click', function () { go(n); restart(); });
            dotsWrap.appendChild(b);
            return b;
        });
        stage.appendChild(dotsWrap);

        function mkArrow(dir, label) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'slider-arrow ' + dir;
            b.setAttribute('aria-label', label);
            b.innerHTML = dir === 'prev' ? '&lsaquo;' : '&rsaquo;';
            b.addEventListener('click', function () { go(i + (dir === 'next' ? 1 : -1)); restart(); });
            stage.appendChild(b);
        }
        mkArrow('prev', 'Previous image');
        mkArrow('next', 'Next image');

        function go(n) {
            i = (n + imgs.length) % imgs.length;
            imgs.forEach(function (im, k) { im.classList.toggle('active', k === i); });
            dots.forEach(function (d, k) { d.classList.toggle('active', k === i); });
        }
        function restart() {
            if (timer) clearInterval(timer);
            timer = setInterval(function () { go(i + 1); }, interval);
        }
        if (!reduceMotion) {
            stage.addEventListener('mouseenter', function () { if (timer) clearInterval(timer); });
            stage.addEventListener('mouseleave', restart);
            restart();
        }
    });
    }
    window.SuvastuSliders = initSliders;
    initSliders();

    /* ---------- Hero title reveal ---------- */
    var heroTitle = document.querySelector('.hero-title');
    if (heroTitle) {
        requestAnimationFrame(function () { heroTitle.classList.add('in'); });
    }
})();
