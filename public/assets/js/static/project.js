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
        var fullProjectName = String(p.name || '').trim();
        if (fullProjectName && !/^suvastu(?:\s|$)/i.test(fullProjectName)) fullProjectName = 'Suvastu ' + fullProjectName;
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
            ['Project Name', fullProjectName],
            ['Category', catLabel],
            ['Location', p.location_name],
            ['Building Type', p.building_type],
            ['Facing', p.facing],
            ['Land Size', p.land_size],
            ['Apartment Size', p.apartment_size],
            ['Bedrooms', p.bedrooms],
            ['Bathrooms', p.bathrooms],
            ['Balconies', p.balconies],
            ['Available Floors', p.available_floors],
            ['Expected Handover', p.expected_handover]
        ].filter(function (f) { return f[1] != null && String(f[1]).trim() !== ''; });

        var alt = 'Suvastu ' + (p.name || '') + (p.location_name ? ', ' + p.location_name : '') + ' — architectural rendering';
        var file = function (path) { return SUV.api('file.php?path=' + encodeURIComponent(path)); };
        var floorPlanImages = Array.isArray(p.floor_plan_images) ? p.floor_plan_images.map(function (image) {
            return image && (image.image_url || (image.image_path ? file(image.image_path) : ''));
        }).filter(Boolean) : [];
        if (!floorPlanImages.length && (p.floor_plan_url || p.floor_plan_image)) {
            floorPlanImages.push(p.floor_plan_url || file(p.floor_plan_image));
        }
        var mapUrl = isTrustedMapEmbedUrl(p.google_map_embed_url) ? p.google_map_embed_url : '';

        var html = '<header class="project-hero"><div class="wrap">' +
            '<a class="back-link" href="' + esc(SUV.page('projects.html')) + '">&larr; All projects</a>' +
            '<h1 class="project-title">' +
                '<span class="first">Suvastu</span> ' +
                '<span class="second" data-split>' + esc(p.name || '') + '</span>' +
            '</h1>' +
        '</div></header>';

        // Slides: cover first, then the gallery, each image once
        var slides = p.cover_image_url
            ? [{ url: hero, large: p.cover_image_large, srcset: p.cover_image_srcset }]
            : [];
        images.forEach(function (im) {
            if (!im || !im.image_path) return;
            var u = im.image_url || file(im.image_path);
            if (!slides.some(function (s) { return s.url === u; })) slides.push({ url: u, large: im.image_large, srcset: im.image_srcset });
        });
        if (!slides.length) slides.push({ url: hero, large: p.cover_image_large, srcset: p.cover_image_srcset });
        var thumbnailHtml = slides.length > 1
            ? '<div class="project-thumbnails" role="group" aria-label="Project images">' + slides.map(function (s, i) {
                var thumb = s.srcset ? s.srcset.split(' ')[0] : s.url;
                return '<button type="button" data-slide-to="' + i + '" aria-label="Show project image ' + (i + 1) + '" aria-current="' + (i === 0 ? 'true' : 'false') + '"' + (i === 0 ? ' class="active"' : '') + '><img src="' + esc(thumb) + '" alt="" loading="' + (i === 0 ? 'eager' : 'lazy') + '" decoding="async"></button>';
            }).join('') + '</div>'
            : '';
        html += '<div class="project-gallery-viewer"><div class="stage"><div class="slides">' + slides.map(function (s, i) {
            var thumb = s.srcset ? s.srcset.split(' ')[0] : s.url;
            var sizes = '(min-width: 900px) 76vh, 100vw';
            // Later slides wait in data-src until the slider is about to show them
            return '<div class="slide' + (i === 0 ? ' active' : '') + '">' + (i === 0
                ? '<img class="blur" src="' + esc(thumb) + '" alt="" aria-hidden="true"><img ' + SUV.imgAttrs(s.url, s.large, s.srcset, sizes) + ' alt="' + esc(alt) + '" fetchpriority="high">'
                : '<img class="blur" data-src="' + esc(thumb) + '" alt="" aria-hidden="true"><img data-src="' + esc(s.large || s.url) + '"' + (s.srcset ? ' data-srcset="' + esc(s.srcset) + '" sizes="' + sizes + '"' : '') + ' alt="' + esc(alt) + '">') +
            '</div>';
        }).join('') + '</div></div>' + thumbnailHtml + '</div>';

        html += '<section class="section"><div class="wrap project-overview"><div>' +
            (tagline ? '<p class="project-tagline reveal">' + esc(tagline) + '</p>' : '') +
            (desc ? '<p class="project-summary reveal d1">' + esc(desc).replace(/\n/g, '<br>') + '</p>' : '') +
            '<div class="project-cta reveal d2">' +
                '<a class="btn" href="' + esc(SUV.page('contact.html?project=' + encodeURIComponent(p.slug || p.id || ''))) + '"><span>Enquire about ' + esc(p.name || 'this project') + '</span> <span aria-hidden="true">&rarr;</span></a>' +
            '</div></div>' +
            '<div class="project-facts reveal d1"><h2 class="eyebrow">Project Highlights</h2><dl>' +
            facts.map(function (f) { return '<div class="fact"><dt>' + esc(f[0]) + '</dt><dd>' + esc(f[1]) + '</dd></div>'; }).join('') +
            '</dl></div></div></section>';

        if (floorPlanImages.length) {
            html += '<section class="section flush-top floor-plan-section"><div class="wrap">' +
                '<h2 class="title-lg">Floor Plan</h2>' +
                '<div class="floor-plan-carousel">' +
                    '<button class="floor-plan-open" type="button" aria-label="Enlarge floor plan image">' +
                        '<img class="floor-plan-image" src="' + esc(floorPlanImages[0]) + '" alt="Floor plan 1 for ' + esc(p.name || 'this project') + '" loading="eager" decoding="async">' +
                        '<span>Click to enlarge</span></button>' +
                    '<button class="floor-plan-nav floor-plan-prev" type="button" aria-label="Previous floor plan">&#8249;</button>' +
                    '<button class="floor-plan-nav floor-plan-next" type="button" aria-label="Next floor plan">&#8250;</button>' +
                    '<span class="floor-plan-count"></span>' +
                '</div>' +
                '<dialog class="floor-plan-lightbox" aria-label="Floor plan image preview">' +
                    '<button class="floor-plan-close" type="button" aria-label="Close floor plan preview">&times;</button>' +
                    '<button class="floor-plan-nav floor-plan-prev" type="button" aria-label="Previous floor plan">&#8249;</button>' +
                    '<img class="floor-plan-lightbox-image" alt="Floor plan for ' + esc(p.name || 'this project') + '">' +
                    '<button class="floor-plan-nav floor-plan-next" type="button" aria-label="Next floor plan">&#8250;</button>' +
                    '<span class="floor-plan-count"></span>' +
                '</dialog></div></section>';
        }

        if (p.location_name) {
            html += '<section class="section flush-top project-location"><div class="wrap">' +
                '<h2 class="title-lg">Project Location</h2>' +
                '<p class="project-location-address">' + esc(p.location_name) + '</p>' +
                (mapUrl ? '<div class="project-map"><iframe src="' + esc(mapUrl) + '" title="Google Map for ' + esc(p.location_name) +
                    '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" sandbox="allow-scripts allow-same-origin allow-popups allow-forms" allowfullscreen></iframe></div>' : '') +
            '</div></section>';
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
        var floorPlanSection = root.querySelector('.floor-plan-section');
        if (floorPlanSection) {
            var floorPlanCarousel = floorPlanSection.querySelector('.floor-plan-carousel');
            var floorPlanMainImage = floorPlanSection.querySelector('.floor-plan-image');
            var floorPlanLightbox = floorPlanSection.querySelector('.floor-plan-lightbox');
            var floorPlanLightboxImage = floorPlanSection.querySelector('.floor-plan-lightbox-image');
            var floorPlanCounts = floorPlanSection.querySelectorAll('.floor-plan-count');
            var floorPlanIndexes = floorPlanImages.map(function (_image, index) { return index; });
            var floorPlanIndex = 0;
            var floorPlanTimer = null;
            var floorPlanPointerOver = false;
            var floorPlanFocused = false;
            var floorPlanReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var floorPlanNavButtons = floorPlanSection.querySelectorAll('.floor-plan-prev, .floor-plan-next');
            var stopFloorPlanAuto = function () {
                if (floorPlanTimer) window.clearInterval(floorPlanTimer);
                floorPlanTimer = null;
            };
            var updateFloorPlanControls = function () {
                var indexes = floorPlanIndexes;
                var position = indexes.indexOf(floorPlanIndex);
                if (position < 0 && indexes.length) {
                    floorPlanIndex = indexes[0];
                    position = 0;
                }
                floorPlanSection.hidden = indexes.length === 0;
                Array.prototype.forEach.call(floorPlanNavButtons, function (button) { button.hidden = indexes.length < 2; });
                Array.prototype.forEach.call(floorPlanCounts, function (count) {
                    count.textContent = indexes.length > 1 ? (position + 1) + ' / ' + indexes.length : '';
                });
            };
            var showFloorPlan = function (index) {
                var indexes = floorPlanIndexes;
                if (!indexes.length) return;
                floorPlanIndex = indexes.indexOf(index) >= 0 ? index : indexes[0];
                floorPlanMainImage.src = floorPlanImages[floorPlanIndex];
                floorPlanMainImage.alt = 'Floor plan ' + (floorPlanIndex + 1) + ' for ' + (p.name || 'this project');
                if (floorPlanLightbox.open) {
                    floorPlanLightboxImage.src = floorPlanImages[floorPlanIndex];
                    floorPlanLightboxImage.alt = 'Floor plan ' + (floorPlanIndex + 1) + ' for ' + (p.name || 'this project');
                }
                updateFloorPlanControls();
            };
            var moveFloorPlan = function (direction) {
                var indexes = floorPlanIndexes;
                if (indexes.length < 2) return;
                var position = indexes.indexOf(floorPlanIndex);
                if (position < 0) position = 0;
                showFloorPlan(indexes[(position + direction + indexes.length) % indexes.length]);
                startFloorPlanAuto();
            };
            var startFloorPlanAuto = function () {
                stopFloorPlanAuto();
                if (floorPlanIndexes.length > 1 && !floorPlanPointerOver && !floorPlanFocused
                    && !floorPlanLightbox.open && !document.hidden && !floorPlanReducedMotion) {
                    floorPlanTimer = window.setInterval(function () { moveFloorPlan(1); }, 5000);
                }
            };
            var handleFloorPlanError = function () {
                if (!floorPlanMainImage.complete || floorPlanMainImage.naturalWidth) return;
                floorPlanIndexes = floorPlanIndexes.filter(function (index) { return index !== floorPlanIndex; });
                if (floorPlanIndexes.length) {
                    showFloorPlan(floorPlanIndexes[0]);
                    startFloorPlanAuto();
                } else {
                    stopFloorPlanAuto();
                    floorPlanSection.hidden = true;
                    if (floorPlanLightbox.open) floorPlanLightbox.close();
                }
            };
            floorPlanMainImage.addEventListener('error', handleFloorPlanError);
            if (floorPlanMainImage.complete && !floorPlanMainImage.naturalWidth) handleFloorPlanError();
            floorPlanSection.querySelector('.floor-plan-open').addEventListener('click', function () {
                stopFloorPlanAuto();
                floorPlanLightboxImage.src = floorPlanImages[floorPlanIndex];
                floorPlanLightboxImage.alt = 'Floor plan ' + (floorPlanIndex + 1) + ' for ' + (p.name || 'this project');
                floorPlanLightbox.showModal();
            });
            floorPlanSection.querySelectorAll('.floor-plan-prev').forEach(function (button) {
                button.addEventListener('click', function () { moveFloorPlan(-1); });
            });
            floorPlanSection.querySelectorAll('.floor-plan-next').forEach(function (button) {
                button.addEventListener('click', function () { moveFloorPlan(1); });
            });
            floorPlanCarousel.addEventListener('pointerenter', function () {
                floorPlanPointerOver = true;
                stopFloorPlanAuto();
            });
            floorPlanCarousel.addEventListener('pointerleave', function () {
                floorPlanPointerOver = false;
                startFloorPlanAuto();
            });
            floorPlanLightbox.addEventListener('pointerenter', function () {
                floorPlanPointerOver = true;
                stopFloorPlanAuto();
            });
            floorPlanLightbox.addEventListener('pointerleave', function () {
                floorPlanPointerOver = false;
                startFloorPlanAuto();
            });
            floorPlanCarousel.addEventListener('focusin', function () {
                floorPlanFocused = true;
                stopFloorPlanAuto();
            });
            floorPlanCarousel.addEventListener('focusout', function (event) {
                if (!floorPlanCarousel.contains(event.relatedTarget)) {
                    floorPlanFocused = false;
                    startFloorPlanAuto();
                }
            });
            floorPlanSection.querySelector('.floor-plan-close').addEventListener('click', function () { floorPlanLightbox.close(); });
            floorPlanLightbox.addEventListener('click', function (event) { if (event.target === floorPlanLightbox) floorPlanLightbox.close(); });
            floorPlanLightbox.addEventListener('close', startFloorPlanAuto);
            document.addEventListener('visibilitychange', startFloorPlanAuto);
            updateFloorPlanControls();
            startFloorPlanAuto();
        }
        if (window.SuvastuSplitWords) window.SuvastuSplitWords(root);
        if (window.SuvastuReveal) window.SuvastuReveal(root);
        if (window.SuvastuSliders) window.SuvastuSliders();

        if (brochureUrl) loadFlipbook();
    }

    function isTrustedMapEmbedUrl(value) {
        if (typeof value !== 'string' || !value) return false;
        try {
            var u = new URL(value);
            if (u.protocol !== 'https:' || u.username || u.password || u.port || u.hash) return false;
            if ((u.hostname === 'www.google.com' || u.hostname === 'google.com')
                && u.search && /^\/maps\/embed(?:\/v1\/(?:place|view|directions|search|streetview))?\/?$/.test(u.pathname)) return true;
            return u.hostname === 'maps.google.com' && u.pathname === '/maps' && u.searchParams.get('output') === 'embed';
        } catch (e) { return false; }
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
