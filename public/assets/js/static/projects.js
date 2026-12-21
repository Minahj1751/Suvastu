// Static projects page: filters + location search + pagination via /api/v1/projects.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    var grid = document.getElementById('projectsGrid');
    var pager = document.getElementById('projectsPager');
    var form = document.getElementById('locationSearchForm');
    var searchInput = document.getElementById('locationSearch');
    var filterCount = document.getElementById('filterCount');
    var resultNote = document.getElementById('resultNote');
    if (!grid || !pager) return;

    var state = { category: '', status: '', location: '', page: 1, perPage: 12 };
    var params = new URLSearchParams(location.search);
    if (params.get('category')) state.category = params.get('category');
    if (params.get('status')) state.status = params.get('status');
    if (params.get('location')) { state.location = params.get('location'); if (searchInput) searchInput.value = state.location; }
    if (params.get('page')) state.page = Math.max(1, parseInt(params.get('page'), 10) || 1);

    function setActive(selector, attr, value) {
        document.querySelectorAll(selector).forEach(function (el) {
            el.classList.toggle('active', el.getAttribute(attr) === value);
        });
    }

    function syncUrl() {
        var q = new URLSearchParams();
        if (state.category) q.set('category', state.category);
        if (state.status) q.set('status', state.status);
        if (state.location) q.set('location', state.location);
        if (state.page > 1) q.set('page', String(state.page));
        var url = SUV.page('projects.html') + (q.toString() ? '?' + q.toString() : '');
        history.replaceState(null, '', url);
    }

    function updateCounts(counts, totalCount) {
        var map = { countAll: totalCount, countResidential: counts.residential, countCommercial: counts.commercial, countMixed: counts.residential_commercial };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = String(map[id] || 0);
        });
    }

    function load() {
        grid.innerHTML = '<p class="empty-state">Loading projects…</p>';
        pager.innerHTML = '';
        setActive('.filter-pills a[data-category]', 'data-category', state.category);
        setActive('.filter-pills a[data-status]', 'data-status', state.status);
        if (resultNote) resultNote.textContent = state.location ? 'Filtered by “' + state.location + '”' : '';
        if (filterCount) filterCount.textContent = '';

        var q = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage) });
        if (state.category) q.set('category', state.category);
        if (state.status) q.set('status', state.status);
        if (state.location) q.set('location', state.location);

        fetch(SUV.api('projects/index.php?' + q.toString()), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success || !res.data) throw new Error(res && res.message ? res.message : 'API error');
                if (res.data.counts) updateCounts(res.data.counts, res.data.total_count);
                render(res.data.projects || [], res.data.pagination || {});
            })
            .catch(function () {
                grid.innerHTML = '<p class="empty-state">Could not load projects. Please try again.</p>';
            });
    }

    function render(projects, pagination) {
        if (!projects.length) {
            grid.innerHTML = '<p class="empty-state">No projects found' +
                (state.location ? ' for “' + SUV.esc(state.location) + '”' : '') + '. Try a different search.</p>';
            if (filterCount) filterCount.textContent = 'Showing 00 projects';
            return;
        }
        grid.innerHTML = projects.map(function (p, i) { return SUV.projectCard(p, i); }).join('');
        if (filterCount) filterCount.textContent = 'Showing ' + String(pagination.total || projects.length).padStart(2, '0') + ' projects';
        renderPager(pagination);
    }

    function renderPager(p) {
        pager.innerHTML = '';
        var total = p.total || 0;
        var per = p.per_page || state.perPage;
        var page = p.page || state.page;
        var pages = Math.max(1, Math.ceil(total / per));
        if (pages <= 1) return;

        var nav = document.createElement('nav');
        nav.className = 'pager';
        nav.setAttribute('aria-label', 'Pagination');
        nav.style.cssText = 'display:flex;gap:8px;justify-content:center;margin-top:64px;flex-wrap:wrap';

        function btn(label, target, active, disabled) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = label;
            b.disabled = !!disabled;
            b.className = active ? 'btn btn-primary' : 'btn btn-ghost';
            b.style.cssText = 'padding:10px 16px;min-width:44px;justify-content:center';
            if (!disabled) b.addEventListener('click', function () { state.page = target; syncUrl(); load(); window.scrollTo({ top: grid.offsetTop - 120, behavior: 'smooth' }); });
            nav.appendChild(b);
        }

        for (var i = 1; i <= pages; i++) {
            if (pages > 10 && i > 1 && i < pages && Math.abs(i - page) > 2) {
                if (!nav.querySelector('.dots')) { var d = document.createElement('span'); d.className = 'dots'; d.textContent = '…'; d.style.alignSelf = 'center'; nav.appendChild(d); }
                continue;
            }
            btn(String(i), i, i === page, false);
        }
        pager.appendChild(nav);
    }

    document.querySelectorAll('.filter-pills a[data-category]').forEach(function (a) {
        a.addEventListener('click', function (ev) {
            ev.preventDefault();
            state.category = a.getAttribute('data-category') || '';
            state.page = 1;
            syncUrl();
            load();
        });
    });
    document.querySelectorAll('.filter-pills a[data-status]').forEach(function (a) {
        a.addEventListener('click', function (ev) {
            ev.preventDefault();
            state.status = a.getAttribute('data-status') || '';
            state.page = 1;
            syncUrl();
            load();
        });
    });
    if (form) {
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            state.location = searchInput ? searchInput.value.trim() : '';
            state.page = 1;
            syncUrl();
            load();
        });
    }

    syncUrl();
    load();
})();
