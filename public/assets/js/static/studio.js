// Static studio page: founded year, hero image and locations marquee.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    var FALLBACK_IMG = 'img/akber-center.webp';
    var FALLBACK_PLACES = ['Gulshan', 'Dhanmondi', 'Bashundhara', 'New Eskaton'];

    function renderMarquee(places) {
        var track = document.getElementById('studioMarqueeTrack');
        if (!track) return;
        var html = '';
        places.concat(places).forEach(function (place) {
            html += '<span>' + SUV.esc(place) + '<span class="dot"></span></span>';
        });
        track.innerHTML = html;
    }

    SUV.ready.then(function (s) {
        var founded = String(s.founded_year || '1994');
        var lead = document.getElementById('studioLeadFounded');
        if (lead) lead.textContent = founded;
        var counter = document.getElementById('studioFounded');
        if (counter) {
            counter.setAttribute('data-count', founded);
            counter.setAttribute('data-from', '1960');
            counter.textContent = founded;
        }
        return fetch(SUV.api('projects/index.php?per_page=4'), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var projects = (res && res.success && res.data && res.data.projects) ? res.data.projects : [];
                var img = document.getElementById('studioHeroImg');
                if (img) img.src = (projects[0] && projects[0].cover_image_url) ? projects[0].cover_image_url : SUV.asset(FALLBACK_IMG);
                var places = [];
                projects.forEach(function (p) {
                    var loc = String(p.location_name || '').trim();
                    if (loc && places.indexOf(loc) === -1) places.push(loc);
                });
                renderMarquee(places.length ? places : FALLBACK_PLACES);
            })
            .catch(function () {
                var img = document.getElementById('studioHeroImg');
                if (img) img.src = SUV.asset(FALLBACK_IMG);
                renderMarquee(FALLBACK_PLACES);
            });
    });
})();
