// Static landmark page: loads /api/v1/landmark.php and updates hero/copy.
// Admin-managed hero text/media (Landmark Hero in the admin panel) overrides
// the bundled defaults; empty fields fall back to the landmark record.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    function setText(sel, val) {
        if (val == null || val === '') return;
        document.querySelectorAll(sel).forEach(function (el) { el.textContent = val; });
    }

    // Admin override for a hero text field: non-empty setting wins, '0' show flag hides it.
    function heroSetting(s, key, fallback) {
        var v = s['landmark_hero_' + key];
        return (v != null && String(v).trim() !== '') ? v : fallback;
    }
    function heroVisible(s, key) {
        return s['landmark_hero_show_' + key] !== '0';
    }
    function applyHeroTextField(sel, s, key, value) {
        document.querySelectorAll(sel).forEach(function (el) {
            if (!heroVisible(s, key)) { el.style.display = 'none'; return; }
            if (value == null || value === '') return;
            el.removeAttribute('data-split-done');
            el.classList.remove('split-animate');
            el.textContent = value;
        });
    }

    function applyLandmark(lm) {
        var s = SUV.settings || {};

        var name = heroSetting(s, 'name', lm.name);
        if (name) {
            applyHeroTextField('[data-landmark="name"]', s, 'name', name);
            if (window.SuvastuSplitWords) window.SuvastuSplitWords(document.querySelector('.landmark-hero'));
        } else {
            applyHeroTextField('[data-landmark="name"]', s, 'name', '');
        }
        var location = heroSetting(s, 'location', lm.location);
        applyHeroTextField('[data-landmark="location"]', s, 'location', location);
        var description = heroSetting(s, 'description', lm.description);
        applyHeroTextField('[data-landmark="description"]', s, 'description', description);

        document.title = (name ? 'Landmark — ' + name + ' — ' : 'Landmark — ') + (s.site_name || 'Suvastu Real Estate');
        var meta = document.querySelector('meta[name="description"]');
        if (meta && description) meta.setAttribute('content', 'Suvastu ' + (name || '') + ': ' + description);

        var floors = parseInt(lm.floors, 10);
        if (floors > 0) {
            setText('[data-landmark="floors"]', String(floors));
            document.querySelectorAll('[data-landmark="floors"]').forEach(function (el) {
                if (el.classList.contains('counter')) el.setAttribute('data-count', String(floors));
            });
            var small = document.querySelector('.floor-scrub .floor-num small');
            if (small) small.textContent = '/' + floors;
            var scrub = document.querySelector('.floor-scrub');
            if (scrub) scrub.setAttribute('data-floors', String(floors));
        }

        var video = document.querySelector('.landmark-hero video');
        if (video) {
            if (lm.hero_image_url) video.setAttribute('poster', lm.hero_image_url);
            var adminVideo = s.landmark_hero_video || '';
            var vsrc = adminVideo ? SUV.api('file.php?path=' + encodeURIComponent(adminVideo)) : lm.hero_video_url;
            if (vsrc) {
                var source = video.querySelector('source');
                if (source) {
                    source.setAttribute('src', vsrc);
                    video.load();
                }
            }
        }
        if (lm.hero_image_url) {
            var scrubImg = document.querySelector('.floor-scrub .media img');
            if (scrubImg) scrubImg.src = lm.hero_image_url;
        }
        if (lm.cta_project_slug) {
            var cta = document.querySelector('[data-landmark="cta"]');
            if (cta) cta.setAttribute('href', SUV.page('contact.html?project=' + encodeURIComponent(lm.cta_project_slug)));
        }
    }

    fetch(SUV.api('landmark.php'), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res || !res.success || !res.data || !res.data.landmark) return;
            var lm = res.data.landmark;
            // Wait for public settings so admin hero text overrides apply on first paint
            Promise.resolve(SUV.ready).then(function () { applyLandmark(lm); });
        })
        .catch(function () { /* keep static fallback content */ });

    // Admin-managed hero media (Landmark Hero in the admin panel) overrides
    // the bundled video; image mode swaps the video for a slideshow.
    function applyHeroMedia() {
        var s = SUV.settings || {};
        var hero = document.querySelector('.landmark-hero');
        if (!hero) return;
        var mode = s.landmark_hero_mode === 'images' ? 'images' : 'video';
        var imgs = [];
        try { imgs = JSON.parse(s.landmark_hero_images || '[]'); } catch (e) { imgs = []; }
        if (!Array.isArray(imgs)) imgs = [];

        if (mode === 'images' && imgs.length) {
            hero.querySelectorAll('video, .slides').forEach(function (el) { el.remove(); });
            var file = function (p, w) { return SUV.api('file.php?path=' + encodeURIComponent(p) + (w ? '&w=' + w : '')); };
            hero.insertAdjacentHTML('afterbegin', '<div class="slides" data-interval="3000">' + imgs.map(function (p, i) {
                var srcset = file(p, 800) + ' 800w, ' + file(p, 1200) + ' 1200w, ' + file(p, 1800) + ' 1800w';
                return '<img class="slide' + (i === 0 ? ' active' : '') + '" src="' + file(p, 1800) + '" srcset="' + srcset + '" sizes="100vw" alt=""' + (i ? ' loading="lazy"' : ' fetchpriority="high"') + '>';
            }).join('') + '</div>');
            if (window.SuvastuSliders) window.SuvastuSliders();
            return;
        }
        if (mode === 'video' && s.landmark_hero_video) {
            var video = hero.querySelector('video');
            if (video) {
                var source = video.querySelector('source');
                if (source) {
                    source.setAttribute('src', SUV.api('file.php?path=' + encodeURIComponent(s.landmark_hero_video)));
                    video.load();
                }
                var play = video.play();
                if (play && play.catch) play.catch(function () { /* autoplay blocked: the poster stays */ });
            }
        }
        // otherwise keep the default video markup
    }

    Promise.resolve(SUV.ready).then(function () {
        applyHeroMedia();
    });
})();
