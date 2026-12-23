// Static studio page: founded year, hero image and locations marquee.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    var FALLBACK_PLACES = ['Gulshan', 'Dhanmondi', 'Bashundhara', 'New Eskaton'];

    function renderMarquee(places) {
        var track = document.getElementById('studioMarqueeTrack');
        if (track && window.SuvastuMarquee) window.SuvastuMarquee(track, places);
    }

    function show(projects) {
        var img = document.getElementById('studioHeroImg');
        var p = projects[0];
        if (img && p && p.cover_image_url) {
            if (p.cover_image_srcset) { img.sizes = '(min-width: 900px) 56vw, 92vw'; img.srcset = p.cover_image_srcset; }
            img.src = p.cover_image_large || p.cover_image_url;
        }
        var places = [];
        projects.forEach(function (x) {
            var loc = String(x.location_name || '').trim();
            if (loc && places.indexOf(loc) === -1) places.push(loc);
        });
        renderMarquee(places.length ? places : FALLBACK_PLACES);
    }

    SUV.ready.then(function (s) {
        var founded = String(s.founded_year || '1994');
        var lead = document.getElementById('studioLeadFounded');
        if (lead) lead.textContent = founded;
        var counter = document.getElementById('studioFounded');
        if (counter) counter.setAttribute('data-count', founded);
    });

    if (SUV.boot.projects) { show(SUV.boot.projects.projects); return; }
    fetch(SUV.api('projects/index.php?per_page=4'), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (res) { show((res && res.success && res.data && res.data.projects) || []); })
        .catch(function () { show([]); });
})();
