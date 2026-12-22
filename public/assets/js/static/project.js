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

        document.title = 'Suvastu ' + (p.name || '') + ' — ' + siteName;
        var meta = document.querySelector('meta[name="description"]');
        if (meta) meta.setAttribute('content', p.meta_description || desc || ('Suvastu ' + (p.name || '') + ' — ' + (p.location_name || 'Dhaka')));

        var facts = [
            ['Location', (p.location_name || '') + ', Dhaka'],
            ['Category', catLabel],
            ['Status', statusCap],
            ['Unit sizes', p.unit_sizes || 'On request']
        ];
        if (p.storeys) facts.push(['Storeys', String(p.storeys)]);

        var html = '';
        html += '<header class="wrap project-hero split-onview">' +
            '<a class="back-link" href="' + esc(SUV.page('projects.html')) + '">&larr; All projects</a>' +
            '<h1 class="project-title">' +
                '<span class="first" data-split>Suvastu</span>' +
                '<span class="second" data-split>' + esc(p.name || '') + '</span>' +
            '</h1>' +
        '</header>';

        var slides = [];
        if (hero) slides.push(hero);
        images.forEach(function (im) {
            if (!im) return;
            var u = im.image_url || (im.image_path ? SUV.api('file.php?path=' + encodeURIComponent(im.image_path)) : '');
            if (u && slides.indexOf(u) === -1) slides.push(u);
        });
        html += '<div class="parallax-media revealed"><div class="slides">';
        slides.forEach(function (src, si) {
            html += '<img class="slide' + (si === 0 ? ' active' : '') + '" src="' + esc(src) + '" alt="Suvastu ' + esc(p.name || '') + ' — architectural rendering"' + (si === 0 ? '' : ' loading="lazy"') + '>';
        });
        html += '</div></div>';

        html += '<section class="wrap project-body">' +
            '<div class="project-panel project-overview">' +
            '<div class="lead-col">';

        function factValue(label, value) {
            if (label === 'Status' && p.status) {
                var sl = SUV.statusLabel(p.status);
                return '<span class="status-pill ' + esc(p.status) + '">' + esc(sl ? sl.charAt(0).toUpperCase() + sl.slice(1) : value) + '</span>';
            }
            if (label === 'Category') {
                return '<span class="status-pill neutral">' + esc(value) + '</span>';
            }
            return esc(value);
        }

        if (tagline) html += '<p class="project-tagline reveal in">' + esc(tagline) + '</p>';
        if (desc) html += '<p class="project-summary reveal in">' + esc(desc).replace(/\n/g, '<br>') + '</p>';
        html += '<div class="project-cta reveal in">' +
            '<a class="btn" href="' + esc(SUV.page('contact.html?project=' + encodeURIComponent(p.slug || p.id || ''))) + '">Enquire about ' + esc(p.name || 'this project') + ' <span aria-hidden="true">&rarr;</span></a>' +
        '</div></div>' +
            '<div class="project-facts reveal in"><p class="eyebrow facts-eyebrow">Key facts</p><dl>';
        facts.forEach(function (f) {
            html += '<div class="fact"><dt>' + esc(f[0]) + '</dt><dd>' + factValue(f[0], f[1]) + '</dd></div>';
        });
        html += '</dl></div></div></section>';

        if (images.length) {
            html += '<section class="wrap section-tight" style="padding-top:0">' +
                '<h2 class="eyebrow" style="color:var(--primary);margin-bottom:32px">Gallery</h2>' +
                '<div class="gallery-grid">';
            images.forEach(function (im) {
                if (!im || !im.image_path) return;
                var src = im.image_url || SUV.api('file.php?path=' + encodeURIComponent(im.image_path));
                html += '<figure><img src="' + esc(src) + '" alt="' + esc(im.alt_text || p.name || '') + '" loading="lazy"></figure>';
            });
            html += '</div></section>';
        }

        if (units.length) {
            html += '<section class="wrap section-tight" style="padding-top:0">' +
                '<h2 class="eyebrow" style="color:var(--primary);margin-bottom:32px">Units</h2>' +
                '<div class="filter-bar" style="position:static;margin-bottom:24px">' +
                '<table style="width:100%;border-collapse:collapse;font-size:.875rem">' +
                '<thead><tr style="text-align:left;border-bottom:1px solid var(--border)">' +
                '<th style="padding:8px 0">Unit</th><th>Floor</th><th>Type</th><th>Size</th><th>Beds</th><th>Baths</th><th>Status</th><th>Price</th>' +
                '</tr></thead><tbody>';
            units.forEach(function (u) {
                html += '<tr style="border-bottom:1px solid var(--border)">' +
                    '<td style="padding:10px 0">' + esc(u.unit_number || '') + '</td>' +
                    '<td>' + esc(u.floor || '') + '</td>' +
                    '<td>' + esc(u.unit_type || '') + '</td>' +
                    '<td>' + esc(u.area || '') + '</td>' +
                    '<td>' + esc(u.bedrooms || '') + '</td>' +
                    '<td>' + esc(u.bathrooms || '') + '</td>' +
                    '<td>' + esc(u.status ? String(u.status).charAt(0).toUpperCase() + String(u.status).slice(1) : '') + '</td>' +
                    '<td>' + esc(u.price || '') + '</td></tr>';
            });
            html += '</tbody></table></div></section>';
        }

        var brochureUrl = p.brochure_url || (p.brochure_path ? SUV.api('file.php?path=' + encodeURIComponent(p.brochure_path)) : '');
        if (brochureUrl) {
            html += '<section class="wrap section-tight" style="padding-top:0">' +
                '<h2 style="text-align:center;font-size:clamp(1.6rem,3vw,2.4rem);margin-bottom:36px">' + esc(p.name || '') + ' <span class="eyebrow" style="display:block;color:var(--primary);margin-bottom:10px">Brochure</span></h2>' +
                '<div class="sflip" data-pdf="' + esc(brochureUrl) + '"></div>' +
            '</section>';
        }

        if (next && next.slug) {
            var nextHref = next.slug ? SUV.page('project.html?slug=' + encodeURIComponent(next.slug)) : SUV.page('project.html?id=' + encodeURIComponent(next.id));
            html += '<a class="next-project" href="' + esc(nextHref) + '"><div class="inner"><div>' +
                '<p class="eyebrow">Next project</p>' +
                '<p class="name">' + esc(next.name || '') + ' <span aria-hidden="true">&rarr;</span></p>' +
                '</div>';
            if (next.cover_image_url) html += '<div class="thumb"><img src="' + esc(next.cover_image_url) + '" alt="" loading="lazy"></div>';
            html += '</div></a>';
        }

        root.innerHTML = '<article>' + html + '</article>';
        SUV.split(root);
        SUV.revealNow(root);
        if (window.SuvastuSliders) window.SuvastuSliders();

        if (brochureUrl) {
            if (window.SuvastuFlipbook) {
                window.SuvastuFlipbook.scan();
            } else {
                var fs = document.createElement('script');
                fs.src = SUV.asset('js/pdf-flipbook.js');
                fs.onload = function () { if (window.SuvastuFlipbook) window.SuvastuFlipbook.scan(); };
                document.head.appendChild(fs);
            }
        }
    }
})();
