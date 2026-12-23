// Static project detail page: loads /api/v1/projects/show.php?id= or ?slug=
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    var root = document.getElementById('projectDetail');
    if (!SUV || !root) return;

    var params = new URLSearchParams(location.search);
    var slug = params.get('slug') || '';
    var id = params.get('id') || '';
    var qs = id ? 'id=' + encodeURIComponent(id) : (slug ? 'slug=' + encodeURIComponent(slug) : '');
    var siteName = (SUV.settings && SUV.settings.site_name) || 'Suvastu Real Estate';

    if (SUV.boot.project) { render(SUV.boot.project); return; }
    if (SUV.boot.project === false) return; // the server already printed its 404 message

    if (!qs) {
        root.innerHTML = '<p class="empty-state">No project specified.</p>';
        document.title = 'Project not found — ' + siteName;
        return;
    }

    function fail(msg) {
        root.innerHTML = '<p class="empty-state">' + SUV.esc(msg || 'Project not found.') + '</p>';
        document.title = 'Project not found — ' + siteName;
    }

    fetch(SUV.api('projects/show.php?' + qs), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res || !res.success || !res.data || !res.data.project) {
                fail(res && res.message ? res.message : 'Project not found.');
                return;
            }
            render(res.data.project);
        })
        .catch(function () { fail('Could not load project. Please try again.'); });

    function render(p) {
        var esc = SUV.esc;
        var catLabel = SUV.categoryLabel(p.category);
        var statusLabel = SUV.statusLabel(p.status);
        var statusCap = statusLabel ? statusLabel.charAt(0).toUpperCase() + statusLabel.slice(1) : '';
        var hero = p.cover_image_url || SUV.asset('img/skyline-avenue.webp');
        var desc = p.description || p.short_description || '';
        var tagline = p.tagline || '';
        var units = Array.isArray(p.units) ? p.units : [];
        var images = Array.isArray(p.images) ? p.images : [];
        var next = p.next || null;

        document.title = p.meta_title || ('Suvastu ' + (p.name || '') + ' — ' + siteName);
        var meta = document.querySelector('meta[name="description"]');
        if (meta && !SUV.boot.project) meta.setAttribute('content', p.meta_description || desc || ('Suvastu ' + (p.name || '') + ' — ' + (p.location_name || 'Dhaka')));

        var facts = [
            ['Location', (p.location_name || '') + ', Dhaka'],
            ['Category', catLabel],
            ['Status', statusCap],
            ['Unit sizes', p.unit_sizes || 'On request']
        ];
        if (p.storeys) facts.push(['Storeys', String(p.storeys)]);

        var alt = 'Suvastu ' + (p.name || '') + (p.location_name ? ', ' + p.location_name : '') + ' — architectural rendering';
        var file = function (path) { return SUV.api('file.php?path=' + encodeURIComponent(path)); };

        var html = '<header class="project-hero"><div class="wrap">' +
            '<a class="back-link" href="' + esc(SUV.page('projects.html')) + '">&larr; All projects</a>' +
            '<h1 class="project-title">' +
                '<span class="first">Suvastu</span> ' +
                '<span class="second" data-split>' + esc(p.name || '') + '</span>' +
            '</h1>' +
        '</div></header>';

        // Slides: cover first, then the gallery, each image once
        var slides = [{ url: hero, large: p.cover_image_large, srcset: p.cover_image_srcset }];
        images.forEach(function (im) {
            if (!im || !im.image_path) return;
            var u = im.image_url || file(im.image_path);
            if (!slides.some(function (s) { return s.url === u; })) slides.push({ url: u, large: im.image_large, srcset: im.image_srcset });
        });
        html += '<div class="stage"><div class="slides">' + slides.map(function (s, i) {
            var thumb = s.srcset ? s.srcset.split(' ')[0] : s.url;
            var sizes = '(min-width: 900px) 76vh, 100vw';
            // Later slides wait in data-src until the slider is about to show them
            return '<div class="slide' + (i === 0 ? ' active' : '') + '">' + (i === 0
                ? '<img class="blur" src="' + esc(thumb) + '" alt="" aria-hidden="true"><img ' + SUV.imgAttrs(s.url, s.large, s.srcset, sizes) + ' alt="' + esc(alt) + '" fetchpriority="high">'
                : '<img class="blur" data-src="' + esc(thumb) + '" alt="" aria-hidden="true"><img data-src="' + esc(s.large || s.url) + '"' + (s.srcset ? ' data-srcset="' + esc(s.srcset) + '" sizes="' + sizes + '"' : '') + ' alt="' + esc(alt) + '">') +
            '</div>';
        }).join('') + '</div></div>';

        function factValue(label, value) {
            if (label === 'Status' && p.status) return '<span class="status-pill ' + esc(p.status) + '">' + esc(value) + '</span>';
            return esc(value);
        }

        html += '<section class="section"><div class="wrap project-overview"><div>' +
            (tagline ? '<p class="project-tagline reveal">' + esc(tagline) + '</p>' : '') +
            (desc ? '<p class="project-summary reveal d1">' + esc(desc).replace(/\n/g, '<br>') + '</p>' : '') +
            '<div class="project-cta reveal d2">' +
                '<a class="btn" href="' + esc(SUV.page('contact.html?project=' + encodeURIComponent(p.slug || p.id || ''))) + '"><span>Enquire about ' + esc(p.name || 'this project') + '</span> <span aria-hidden="true">&rarr;</span></a>' +
            '</div></div>' +
            '<div class="project-facts reveal d1"><h2 class="eyebrow">Key facts</h2><dl>' +
            facts.map(function (f) { return '<div class="fact"><dt>' + esc(f[0]) + '</dt><dd>' + factValue(f[0], f[1]) + '</dd></div>'; }).join('') +
            '</dl></div></div></section>';

        var gallery = images.filter(function (im) { return im && im.image_path; });
        if (gallery.length) {
            html += '<section class="section flush-top"><div class="wrap"><h2 class="title-lg">Gallery</h2><div class="gallery-grid">' +
                gallery.map(function (im, i) {
                    var u = im.image_url || file(im.image_path);
                    var label = im.alt_text || p.name || '';
                    return '<figure class="reveal" style="--d:' + (i % 4 * 0.07) + 's"><button type="button" data-cursor="view" data-lightbox="' + esc(im.image_large || u) + '" data-caption="' + esc(im.alt_text || '') + '" aria-label="Open image ' + (i + 1) + (label ? ': ' + esc(label) : '') + '">' +
                        '<img ' + SUV.imgAttrs(u, im.image_large, im.image_srcset, '(min-width: 1200px) 320px, (min-width: 640px) 31vw, 46vw') + ' alt="' + esc(label) + '" loading="lazy" decoding="async"></button></figure>';
                }).join('') + '</div></div></section>';
        }

        if (units.length) {
            var COLS = ['Unit', 'Floor', 'Type', 'Size', 'Beds', 'Baths', 'Status', 'Price'];
            var cap = function (t) { t = String(t || ''); return t.charAt(0).toUpperCase() + t.slice(1); };
            html += '<section class="section flush-top"><div class="wrap"><h2 class="title-lg">Units</h2>' +
                '<div class="table-scroll" tabindex="0" role="region" aria-label="Units"><table class="units-table">' +
                '<thead><tr>' + COLS.map(function (c) { return '<th>' + c + '</th>'; }).join('') + '</tr></thead><tbody>' +
                units.map(function (u) {
                    return '<tr>' + [u.unit_number, u.floor, u.unit_type, u.area, u.bedrooms, u.bathrooms, cap(u.status), u.price]
                        .map(function (v, n) { return '<td data-label="' + COLS[n] + '">' + esc(v == null ? '' : v) + '</td>'; }).join('') + '</tr>';
                }).join('') + '</tbody></table></div></div></section>';
        }

        var brochureUrl = p.brochure_url || (p.brochure_path ? file(p.brochure_path) : '');
        if (brochureUrl) {
            html += '<section class="section flush-top"><div class="wrap">' +
                '<h2 class="brochure-title"><span class="eyebrow">Brochure</span>' + esc(p.name || '') + '</h2>' +
                '<div class="sflip" data-pdf="' + esc(brochureUrl) + '"></div></div></section>';
        }

        if (next && (next.slug || next.id)) {
            html += '<a class="next-project" href="' + esc(SUV.projectUrl(next)) + '"><div class="inner"><div>' +
                '<p class="eyebrow">Next project</p>' +
                '<p class="name">' + esc(next.name || '') + ' <span aria-hidden="true">&rarr;</span></p></div>' +
                (next.cover_image_url ? '<div class="thumb"><img ' + SUV.imgAttrs(next.cover_image_url, null, next.cover_image_srcset, '184px') + ' alt="" loading="lazy"></div>' : '') +
            '</div></a>';
        }

        root.innerHTML = html;
        if (window.SuvastuSplitWords) window.SuvastuSplitWords(root);
        if (window.SuvastuReveal) window.SuvastuReveal(root);
        if (window.SuvastuSliders) window.SuvastuSliders();

        if (brochureUrl) loadFlipbook();
    }

    // The brochure viewer pulls in pdf.js and a multi-megabyte PDF, so it waits
    // until the reader is getting close to it.
    function loadFlipbook() {
        var target = root.querySelector('.sflip');
        var run = function () {
            if (window.SuvastuFlipbook) { window.SuvastuFlipbook.scan(); return; }
            var fs = document.createElement('script');
            fs.src = SUV.asset('js/pdf-flipbook.js');
            fs.onload = function () { if (window.SuvastuFlipbook) window.SuvastuFlipbook.scan(); };
            document.head.appendChild(fs);
        };
        if (!('IntersectionObserver' in window)) { run(); return; }
        var io = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { io.disconnect(); run(); } }, { rootMargin: '600px 0px' });
        io.observe(target);
    }
})();
