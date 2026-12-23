// Static landmark page: loads /api/v1/landmark.php and updates hero/copy.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    function setText(sel, val) {
        if (val == null || val === '') return;
        document.querySelectorAll(sel).forEach(function (el) { el.textContent = val; });
    }

    fetch(SUV.api('landmark.php'), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res || !res.success || !res.data || !res.data.landmark) return;
            var lm = res.data.landmark;

            if (lm.name) {
                document.querySelectorAll('[data-landmark="name"]').forEach(function (el) {
                    el.removeAttribute('data-split-done');
                    el.classList.remove('split-animate');
                    el.textContent = lm.name;
                });
                if (window.SuvastuSplitWords) window.SuvastuSplitWords(document.querySelector('.landmark-hero'));
            }
            if (lm.location) setText('[data-landmark="location"]', lm.location);
            if (lm.description) setText('[data-landmark="description"]', lm.description);
            document.title = 'Landmark — ' + (lm.name || 'Skyline Avenue') + ' — ' + ((SUV.settings && SUV.settings.site_name) || 'Suvastu Real Estate');
            var meta = document.querySelector('meta[name="description"]');
            if (meta && lm.description) meta.setAttribute('content', 'Suvastu ' + (lm.name || '') + ': ' + lm.description);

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
                if (lm.hero_video_url) {
                    var source = video.querySelector('source');
                    if (source) {
                        source.setAttribute('src', lm.hero_video_url);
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
        })
        .catch(function () { /* keep static fallback content */ });
})();
