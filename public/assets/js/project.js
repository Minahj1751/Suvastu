// Project detail page — loads GET /api/v1/projects/show.php?id= or ?slug=
(function () {
    'use strict';
    var el = document.getElementById('projectDetail');
    if (!el) return;

    var params = new URLSearchParams(location.search);
    var qs = params.get('id') ? 'id=' + encodeURIComponent(params.get('id'))
           : params.get('slug') ? 'slug=' + encodeURIComponent(params.get('slug'))
           : '';
    if (!qs) { el.innerHTML = '<p class="muted error-state">No project specified.</p>'; return; }

    fetch(window.SUVASTU_PUBLIC_API + '/projects/show.php?' + qs)
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res.success || !res.data.project) {
                el.innerHTML = '<p class="muted error-state">' + (res.message || 'Project not found.') + '</p>';
                return;
            }
            var p = res.data.project;
            var catLabel = { residential: 'Residential', commercial: 'Commercial', residential_commercial: 'Residential-cum-Commercial' }[p.category] || p.category;
            var statusLabel = { ongoing: 'Ongoing', upcoming: 'Upcoming', completed: 'Completed' }[p.status] || p.status;

            var cover = p.cover_image_url
                ? '<img src="' + esc(p.cover_image_url) + '" alt="' + esc(p.name) + '" style="width:100%;border-radius:10px;margin-bottom:1.5rem">'
                : '';
            var gallery = (p.images || []).map(function (im) {
                return '<img src="' + esc(window.SUVASTU_PUBLIC_API + '/file.php?path=' + encodeURIComponent(im.image_path)) + '" alt="' + esc(im.alt_text || p.name) + '" loading="lazy" style="width:100%;border-radius:10px">';
            }).join('');

            el.innerHTML =
                '<a href="' + window.SUVASTU_PUBLIC_API.replace(/\/api\/v1$/, '') + '/projects.php" class="muted">&larr; All projects</a>' +
                cover +
                '<div class="meta" style="display:flex;gap:.5rem;margin:.75rem 0">' +
                '<span class="badge badge-' + esc(p.category) + '">' + esc(catLabel) + '</span>' +
                '<span class="badge badge-' + esc(p.status) + '">' + esc(statusLabel) + '</span>' +
                '</div>' +
                '<h1 style="font-size:2rem">' + esc(p.name) + '</h1>' +
                '<p class="muted" style="font-size:1.05rem">' + esc(p.location_name) + '</p>' +
                '<div class="prose" style="margin-top:1.5rem">' + esc(p.description || p.short_description || '').replace(/\n/g, '<br>') + '</div>' +
                (gallery ? '<h3 style="margin-top:2rem">Gallery</h3><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem">' + gallery + '</div>' : '');
            document.title = p.name + ' — Suvastu Real Estate';
        })
        .catch(function () {
            el.innerHTML = '<p class="muted error-state">Could not load project. Please try again.</p>';
        });

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
})();
