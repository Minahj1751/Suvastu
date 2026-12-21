// Projects page: category/status chips + location-only search via the API.
(function () {
    'use strict';

    var grid = document.getElementById('projectsGrid');
    var pager = document.getElementById('projectsPager');
    var form = document.getElementById('locationSearchForm');
    var searchInput = document.getElementById('locationSearch');

    var state = {
        category: '',
        status: '',
        location: '',
        page: 1,
        perPage: 12
    };

    // Read initial filters from URL query string
    var params = new URLSearchParams(location.search);
    if (params.get('category')) state.category = params.get('category');
    if (params.get('status')) state.status = params.get('status');
    if (params.get('location')) { state.location = params.get('location'); searchInput.value = state.location; }

    // Wire chips
    document.querySelectorAll('.chip[data-category]').forEach(function (chip) {
        if (chip.dataset.category === state.category) chip.classList.add('active');
        chip.addEventListener('click', function () {
            document.querySelectorAll('.chip[data-category]').forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');
            state.category = chip.dataset.category;
            state.page = 1;
            load();
        });
    });
    document.querySelectorAll('.chip[data-status]').forEach(function (chip) {
        if (chip.dataset.status === state.status) chip.classList.add('active');
        chip.addEventListener('click', function () {
            document.querySelectorAll('.chip[data-status]').forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');
            state.status = chip.dataset.status;
            state.page = 1;
            load();
        });
    });
    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        state.location = searchInput.value.trim();
        state.page = 1;
        load();
    });

    function load() {
        grid.innerHTML = '<p class="muted loading-state">Loading projects…</p>';
        pager.innerHTML = '';

        var q = new URLSearchParams({ page: state.page, per_page: state.perPage });
        if (state.category) q.set('category', state.category);
        if (state.status) q.set('status', state.status);
        if (state.location) q.set('location', state.location);

        fetch(window.SUVASTU_PUBLIC_API + '/projects/index.php?' + q.toString())
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.success) throw new Error(res.message || 'API error');
                render(res.data.projects, res.data.pagination);
            })
            .catch(function () {
                grid.innerHTML = '<p class="muted error-state">Could not load projects. Please try again.</p>';
            });
    }

    function render(projects, pagination) {
        if (!projects.length) {
            grid.innerHTML = '<p class="muted empty-state">No projects found' +
                (state.location ? ' for location “' + esc(state.location) + '”' : '') + '. Try a different search.</p>';
            return;
        }
        grid.innerHTML = projects.map(window.projectCardHtml).join('');
        renderPager(pagination);
    }

    function renderPager(p) {
        var pages = Math.ceil(p.total / p.per_page);
        if (pages <= 1) return;
        var html = '';
        html += '<button data-page="' + (p.page - 1) + '"' + (p.page <= 1 ? ' disabled' : '') + '>Prev</button>';
        for (var i = 1; i <= pages && i <= 10; i++) {
            html += '<button data-page="' + i + '" class="' + (i === p.page ? 'active' : '') + '">' + i + '</button>';
        }
        html += '<button data-page="' + (p.page + 1) + '"' + (p.page >= pages ? ' disabled' : '') + '>Next</button>';
        pager.innerHTML = html;
        pager.querySelectorAll('button[data-page]').forEach(function (b) {
            b.addEventListener('click', function () {
                state.page = parseInt(b.dataset.page, 10);
                load();
                window.scrollTo({ top: grid.offsetTop - 120, behavior: 'smooth' });
            });
        });
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    load();
})();
