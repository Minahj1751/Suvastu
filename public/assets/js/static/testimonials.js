// Homepage testimonials carousel: fetches published+active reviews and
// renders an auto-playing slider with arrows, dots and touch swipe.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    var section = document.getElementById('testimonialsSection');
    var track = document.getElementById('tTrack');
    var dotsBox = document.getElementById('tDots');
    var prevBtn = document.getElementById('tPrev');
    var nextBtn = document.getElementById('tNext');
    if (!section || !track) return;

    var items = [];
    var index = 0;
    var timer = null;
    var resumeTimer = null;
    var INTERVAL = 6000;
    var RESUME_DELAY = 9000;
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function esc(s) { return SUV.esc(s); }

    function initials(name) {
        var parts = String(name || '?').trim().split(/\s+/);
        return ((parts[0] || '?').charAt(0) + (parts.length > 1 ? parts[parts.length - 1].charAt(0) : '')).toUpperCase();
    }

    function stars(n) {
        n = Math.max(0, Math.min(5, parseInt(n, 10) || 0));
        var out = '';
        for (var i = 1; i <= 5; i++) out += '<span class="t-star' + (i <= n ? ' on' : '') + '" aria-hidden="true">★</span>';
        return '<span class="t-stars" role="img" aria-label="' + n + ' out of 5 stars">' + out + '</span>';
    }

    function fmtDate(d) {
        if (!d) return '';
        var dt = new Date(String(d).slice(0, 10) + 'T00:00:00');
        return isNaN(dt) ? '' : dt.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
    }

    function cardHtml(t) {
        var photo = t.photo_url
            ? '<img class="t-avatar" src="' + esc(t.photo_url) + '" alt="' + esc(t.client_name) + '" width="72" height="72" loading="lazy" decoding="async">'
            : '<span class="t-avatar t-avatar-fallback" aria-hidden="true">' + esc(initials(t.client_name)) + '</span>';
        var meta = [];
        if (t.project_name) meta.push('Suvastu ' + t.project_name);
        var date = fmtDate(t.review_date);
        if (date) meta.push(date);
        return '<figure class="t-card">' +
            '<div class="t-card-top">' + stars(t.rating) + '</div>' +
            '<blockquote class="t-quote"><p>“' + esc(t.review_text || '') + '”</p></blockquote>' +
            '<figcaption class="t-person">' +
                photo +
                '<span class="t-who"><strong>' + esc(t.client_name) + '</strong>' +
                (t.client_designation ? '<span class="t-role">' + esc(t.client_designation) + '</span>' : '') +
                (meta.length ? '<span class="t-meta">' + esc(meta.join(' · ')) + '</span>' : '') +
                '</span>' +
            '</figcaption>' +
        '</figure>';
    }

    function go(i, animate) {
        if (!items.length) return;
        index = (i + items.length) % items.length;
        track.style.transition = animate === false ? 'none' : '';
        track.style.transform = 'translateX(' + (-index * 100) + '%)';
        Array.prototype.forEach.call(dotsBox.children, function (d, di) {
            var on = di === index;
            d.classList.toggle('active', on);
            d.setAttribute('aria-current', on ? 'true' : 'false');
        });
    }

    function buildDots() {
        dotsBox.innerHTML = '';
        items.forEach(function (_, i) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 't-dot' + (i === 0 ? ' active' : '');
            b.setAttribute('aria-label', 'Go to testimonial ' + (i + 1));
            if (i === 0) b.setAttribute('aria-current', 'true');
            b.addEventListener('click', function () { pause(); go(i); scheduleResume(); });
            dotsBox.appendChild(b);
        });
    }

    function start() {
        stop();
        if (items.length < 2 || reduced) return;
        timer = setInterval(function () { go(index + 1); }, INTERVAL);
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    function pause() { stop(); if (resumeTimer) clearTimeout(resumeTimer); }
    function scheduleResume() {
        if (resumeTimer) clearTimeout(resumeTimer);
        resumeTimer = setTimeout(start, RESUME_DELAY);
    }

    function bind() {
        prevBtn.addEventListener('click', function () { pause(); go(index - 1); scheduleResume(); });
        nextBtn.addEventListener('click', function () { pause(); go(index + 1); scheduleResume(); });

        // Pause while hovering or keyboard-navigating the carousel
        var car = document.getElementById('tCarousel');
        car.addEventListener('pointerenter', pause);
        car.addEventListener('pointerleave', scheduleResume);
        car.addEventListener('focusin', pause);
        car.addEventListener('focusout', scheduleResume);

        // Touch / pen swipe
        var startX = null;
        car.addEventListener('touchstart', function (e) {
            if (e.touches.length === 1) startX = e.touches[0].clientX;
            pause();
        }, { passive: true });
        car.addEventListener('touchend', function (e) {
            if (startX === null) return;
            var dx = (e.changedTouches[0].clientX - startX);
            startX = null;
            if (Math.abs(dx) > 45) { go(index + (dx < 0 ? 1 : -1)); scheduleResume(); }
            else scheduleResume();
        }, { passive: true });

        car.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { pause(); go(index - 1); scheduleResume(); }
            if (e.key === 'ArrowRight') { pause(); go(index + 1); scheduleResume(); }
        });
    }

    function show(list) {
        items = list || [];
        if (!items.length) return; // section stays hidden
        section.hidden = false;
        track.innerHTML = items.map(cardHtml).join('');
        var multi = items.length > 1;
        prevBtn.hidden = nextBtn.hidden = dotsBox.hidden = !multi;
        dotsBox.innerHTML = '';
        if (multi) buildDots();
        go(0, false);
        bind();
        start();
        if (window.SuvastuReveal) window.SuvastuReveal(section);
    }

    fetch(SUV.api('testimonials/index.php'), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (res && res.success && res.data && Array.isArray(res.data.testimonials)) show(res.data.testimonials);
        })
        .catch(function () { /* section stays hidden */ });
})();
