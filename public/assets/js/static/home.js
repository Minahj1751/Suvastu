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
        if (track && window.SuvastuMarquee) window.SuvastuMarquee(track, places);
    }

    var allProjects = [];
    var totalProjects = 0;
    var searchInput = document.getElementById('projectSearchInput');
    var propertySearchForm = document.getElementById('propertySearchForm');
    var propertyLocation = document.getElementById('propertyLocation');
    var propertySearchMessage = document.getElementById('propertySearchMessage');

    function populatePropertyFilters(locations) {
        if (propertyLocation) {
            (locations || []).forEach(function (location) {
                var name = String(location || '').trim();
                if (!name) return;
                var option = document.createElement('option');
                option.value = name;
                option.textContent = name;
                propertyLocation.appendChild(option);
            });
        }
    }

    if (propertySearchForm) {
        propertySearchForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var query = new URLSearchParams();
            ['status', 'location'].forEach(function (name) {
                var field = propertySearchForm.elements.namedItem(name);
                if (field && field.value) query.set(name, field.value);
            });
            if (query.has('location')) query.set('location_exact', '1');
            var destination = SUV.page('projects.html');
            window.location.assign(destination + (query.toString() ? '?' + query.toString() : ''));
        });
    }

    function renderFeatured(list) {
        if (!featured) return;
        featured.innerHTML = list.length
            ? list.map(function (p, i) { return SUV.projectCard(p, i); }).join('')
            : '<p class="empty-state">' + (allProjects.length ? 'No projects match your search.' : 'No projects published yet. Check back soon.') + '</p>';
        if (countEl) countEl.textContent = String(totalProjects);
        if (window.SuvastuReveal) window.SuvastuReveal(featured);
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

    // Middle size from the srcset is plenty for the small previews
    function small(p) {
        var m = p && p.cover_image_srcset && p.cover_image_srcset.match(/(\S+) 800w/);
        return m ? m[1] : '';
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
                if (th) th.src = small(p) || src;
            }
            if (slides[i]) slides[i].src = small(p) || src;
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

        // Text settings apply in every mode (they used to be skipped for image slideshows)
        applyHeroText(s);

        var file = function (p, w) { return SUV.api('file.php?path=' + encodeURIComponent(p) + (w ? '&w=' + w : '')); };
        if (mode === 'images' && imgs.length) {
            media.querySelectorAll('video').forEach(function (v) { v.remove(); });
            media.insertAdjacentHTML('afterbegin', '<div class="slides" data-interval="3000">' + imgs.map(function (p, i) {
                var srcset = file(p, 800) + ' 800w, ' + file(p, 1200) + ' 1200w, ' + file(p, 1800) + ' 1800w';
                return '<img class="slide' + (i === 0 ? ' active' : '') + '" src="' + file(p, 1800) + '" srcset="' + srcset + '" sizes="100vw" alt=""' + (i ? ' loading="lazy"' : ' fetchpriority="high"') + '>';
            }).join('') + '</div>');
            if (window.SuvastuSliders) window.SuvastuSliders();
            return;
        }
        if (mode === 'video' && s.hero_video) {
            var video = media.querySelector('video');
            if (video) {
                video.innerHTML = '<source src="' + file(s.hero_video) + '">';
                video.load();
                var play = video.play();
                if (play && play.catch) play.catch(function () { /* autoplay blocked: the poster stays */ });
            }
        }
        // otherwise keep the default cinematic video markup
    }

    function applyHeroText(s) {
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

    function show(projects, total, locations) {
        allProjects = projects;
        totalProjects = total;
        renderFeatured(projects.slice(0, 3));
        renderMarquee(placesFrom(projects));
        renderIndex(projects);
        populatePropertyFilters(locations);
    }

    if (SUV.boot.settings) {
        applyHero(SUV.settings);
        updateStats(SUV.settings);
    } else {
        SUV.ready.then(function (settings) { applyHero(settings); updateStats(settings); });
    }

    if (SUV.boot.projects) {
        var bootProjects = SUV.boot.projects.projects || [];
        var bootLocations = [];
        bootProjects.forEach(function (project) {
            var location = String(project.location_name || '').trim();
            if (location && bootLocations.indexOf(location) === -1) bootLocations.push(location);
        });
        show(bootProjects, SUV.boot.projects.total, bootLocations);
    } else {
        if (featured) featured.innerHTML = SUV.skeletons(3);
        fetch(SUV.api('projects/index.php?per_page=50'), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success || !res.data) throw new Error(res && res.message ? res.message : 'Project search could not be loaded.');
                var d = res.data;
                show(d.projects || [], d.total_count || 0, d.locations || []);
            })
            .catch(function () {
                show([], 0, []);
                if (propertySearchMessage) propertySearchMessage.textContent = 'Property filters are temporarily unavailable. Please try again later.';
            });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applySearch);
    }
})();
