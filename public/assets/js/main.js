// Shared public JS: nav toggle, featured projects on homepage.
(function () {
    'use strict';

    // Mobile nav
    var toggle = document.getElementById('navToggle');
    var nav = document.getElementById('siteNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // API base is injected server-side (window.SUVASTU_PUBLIC_API); fall back to deriving from this script's URL
    if (!window.SUVASTU_PUBLIC_API) {
        var scriptEl = document.currentScript || document.querySelector('script[src*="assets/js/main.js"]');
        var basePath = '/';
        if (scriptEl && scriptEl.src) {
            try {
                var p = new URL(scriptEl.src, location.href).pathname.replace(/\/assets\/js\/main\.js.*$/, '/');
                basePath = p || '/';
            } catch (e) { /* keep '/' */ }
        }
        window.SUVASTU_PUBLIC_API = basePath + 'api/v1';
    }

    // Featured projects (homepage) — loaded from the real API
    var grid = document.getElementById('featuredProjects');
    if (grid) {
        var base = window.SUVASTU_PUBLIC_API;
        fetch(base + '/projects/index.php?per_page=6')
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.success || !res.data.projects.length) {
                    grid.innerHTML = '<p class="muted empty-state">No projects published yet. Check back soon.</p>';
                    return;
                }
                grid.innerHTML = res.data.projects.map(projectCard).join('');
            })
            .catch(function () {
                grid.innerHTML = '<p class="muted error-state">Could not load projects. Please refresh the page.</p>';
            });
    }

    function projectCard(p) {
        var catLabel = { residential: 'Residential', commercial: 'Commercial', residential_commercial: 'Residential-cum-Commercial' }[p.category] || p.category;
        var statusLabel = { ongoing: 'Ongoing', upcoming: 'Upcoming', completed: 'Completed' }[p.status] || p.status;
        var img = p.cover_image_url
            ? '<img src="' + esc(p.cover_image_url) + '" alt="' + esc(p.name) + '" loading="lazy">'
            : '<div class="placeholder-img">No image</div>';
        var basePath = window.SUVASTU_PUBLIC_API.replace(/\/api\/v1$/, '');
        return '<a class="project-card" href="' + basePath + '/project.php?id=' + p.id + '" style="text-decoration:none;color:inherit">' +
            '<div class="thumb">' + img +
            '<span class="badge badge-' + esc(p.category) + '">' + esc(catLabel) + '</span>' +
            '<span class="badge badge-' + esc(p.status) + '">' + esc(statusLabel) + '</span>' +
            '</div>' +
            '<div class="body"><h3>' + esc(p.name) + '</h3>' +
            '<span class="loc">' + esc(p.location_name) + '</span>' +
            '<p class="desc">' + esc(p.short_description || '') + '</p></div></a>';
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    window.projectCardHtml = projectCard;
})();
