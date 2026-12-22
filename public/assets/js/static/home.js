// Static homepage: settings stats, featured projects, locations marquee, index previews.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    var featured = document.getElementById('featuredGrid');
    var track = document.getElementById('homeMarqueeTrack');
    var countEl = document.getElementById('allProjectsCount');

    var FALLBACK_IMGS = [
        'img/akber-center.webp',
        'img/aminul-palace.webp',
        'img/skyline-avenue.webp',
        'img/bashanto-bilash.webp'
    ];
    var FALLBACK_PLACES = ['Gulshan', 'Dhanmondi', 'Bashundhara', 'New Eskaton', 'Lalmatia', 'Jolshiri Abashan', 'Mohakhali DOHS'];

    function fallbackImg(i) { return SUV.asset(FALLBACK_IMGS[i] || FALLBACK_IMGS[0]); }

    function placesFrom(list) {
        var places = [];
        list.forEach(function (p) {
            var loc = String(p.location_name || '').trim();
            if (loc && places.indexOf(loc) === -1) places.push(loc);
        });
        return places.length ? places : FALLBACK_PLACES;
    }

    function renderMarquee(places) {
        if (!track) return;
        var html = '';
        places.concat(places).forEach(function (place) {
            html += '<span>' + SUV.esc(place) + '<span class="dot"></span></span>';
        });
        track.innerHTML = html;
    }

    var allProjects = [];
    var searchInput = document.getElementById('projectSearchInput');

    function renderFeatured(list) {
        if (!featured) return;
        featured.innerHTML = list.length
            ? list.map(function (p, i) { return SUV.projectCard(p, i); }).join('')
            : '<p class="empty-state">No projects match your search.</p>';
        if (countEl) countEl.textContent = String(allProjects.length);
    }

    function applySearch() {
        var q = (searchInput && searchInput.value || '').trim().toLowerCase();
        if (!q) { renderFeatured(allProjects.slice(0, 3)); return; }
        var matches = allProjects.filter(function (p) {
            var hay = ((p.name || '') + ' ' + (p.location_name || '')).toLowerCase();
            return hay.indexOf(q) !== -1;
        });
        renderFeatured(matches);
    }

    function renderIndex(list) {
        var items = document.querySelectorAll('.index-item a');
        var slides = document.querySelectorAll('.index-preview .slide img');
        var capEl = document.querySelector('.index-preview figcaption .cap');
        for (var i = 0; i < 4; i++) {
            var p = list[i];
            var src = (p && p.cover_image_url) ? p.cover_image_url : fallbackImg(i);
            var cap = p ? (p.name + ' — ' + p.location_name) : '';
            if (items[i]) {
                items[i].setAttribute('data-caption', cap);
                var th = items[i].querySelector('.thumb-m img');
                if (th) th.src = src;
            }
            if (slides[i]) slides[i].src = src;
        }
        if (capEl && list[0]) capEl.textContent = list[0].name + ' — ' + list[0].location_name;
    }

    function applyHero(s) {
        var media = document.querySelector('.hero-media');
        if (!media) return;
        var mode = s.hero_mode === 'images' ? 'images' : 'video';
        var imgs = [];
        try { imgs = JSON.parse(s.hero_images || '[]'); } catch (e) { imgs = []; }
        if (!Array.isArray(imgs)) imgs = [];

        if (mode === 'images' && imgs.length) {
            media.innerHTML = '<div class="slides" data-interval="3000">' + imgs.map(function (p, i) {
                return '<img class="slide' + (i === 0 ? ' active' : '') + '" src="' + SUV.api('file.php?path=' + encodeURIComponent(p)) + '" alt=""' + (i ? ' loading="lazy"' : '') + '>';
            }).join('') + '</div>';
            if (window.SuvastuSliders) window.SuvastuSliders();
            return;
        }
        if (mode === 'video' && s.hero_video) {
            media.innerHTML = '<video autoplay muted loop playsinline preload="auto" poster="' + SUV.asset('img/skyline-avenue.webp') + '" aria-hidden="true">' +
                '<source src="' + SUV.api('file.php?path=' + encodeURIComponent(s.hero_video)) + '"></video>';
        }
        // otherwise keep the default cinematic video markup

        var tagP = document.querySelector('.hero-foot p[data-setting="hero_subtitle"]');
        if (tagP) tagP.style.display = s.hero_show_subtitle === '0' ? 'none' : '';

        var titleEl = document.querySelector('.hero-title');
        if (titleEl && s.hero_show_title === '0') titleEl.style.display = 'none';
        if (titleEl && s.hero_title && s.hero_show_title !== '0') {
            var lines = String(s.hero_title).split(/\r\n|\r|\n/).map(function (l) { return l.trim(); }).filter(Boolean);
            if (lines.length) {
                var last = lines.length - 1;
                titleEl.innerHTML = lines.map(function (line, i) {
                    var cls = i === last && last > 0 ? 'dim' : (i > 0 ? 'indent' : '');
                    return '<span class="line"><span' + (cls ? ' class="' + cls + '"' : '') + ' data-split>' + SUV.esc(line) + '</span></span>';
                }).join('');
                titleEl.setAttribute('aria-label', lines.join(' '));
                if (window.SuvastuSplitWords) window.SuvastuSplitWords(titleEl);
                titleEl.querySelectorAll('[data-split]').forEach(function (el) { el.classList.add('split-animate'); });
            }
        }
    }

    function updateStats(s) {
        document.querySelectorAll('.stat-item').forEach(function (item) {
            var key = item.getAttribute('data-stat');
            var val = s[key];
            if (val == null || val === '') return;
            var counter = item.querySelector('.counter');
            if (!counter) return;
            var suffix = counter.getAttribute('data-suffix') || '';
            counter.setAttribute('data-count', val);
            counter.textContent = val + suffix;
        });
    }

    SUV.ready.then(function (settings) {
        applyHero(settings);
        updateStats(settings);
        return fetch(SUV.api('projects/index.php?per_page=12'), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var projects = (res && res.success && res.data && res.data.projects) ? res.data.projects : [];
                allProjects = projects;
                renderFeatured(projects.slice(0, 3));
                renderMarquee(placesFrom(projects));
                renderIndex(projects);
            })
            .catch(function () {
                allProjects = [];
                renderFeatured([]);
                renderMarquee(FALLBACK_PLACES);
                renderIndex([]);
            });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applySearch);
    }
})();
