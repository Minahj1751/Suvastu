// Static projects page: filters + location search + pagination via /api/v1/projects.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    var grid = document.getElementById('projectsGrid');
    var pager = document.getElementById('projectsPager');
    var form = document.getElementById('propertyFilterForm');
    var statusSelect = document.getElementById('filterStatus');
    var locationSelect = document.getElementById('filterLocation');
    var resultNote = document.getElementById('resultNote');
    if (!grid || !pager) return;

    var state = { category: '', status: '', location: '', locationExact: false, page: 1, perPage: 3 };
    var params = new URLSearchParams(location.search);
    if (params.get('category')) state.category = params.get('category');
    if (params.get('status')) state.status = params.get('status');
    if (params.get('location')) { state.location = params.get('location'); }
    state.locationExact = params.get('location_exact') === '1' && !!state.location;
    if (params.get('page')) state.page = Math.max(1, parseInt(params.get('page'), 10) || 1);

    function setActive(selector, attr, value) {
        document.querySelectorAll(selector).forEach(function (el) {
            var on = el.getAttribute(attr) === value;
            el.classList.toggle('active', on);
            if (on) el.setAttribute('aria-current', 'true'); else el.removeAttribute('aria-current');
        });
    }

    function syncUrl() {
        var q = new URLSearchParams();
        if (state.category) q.set('category', state.category);
        if (state.status) q.set('status', state.status);
        if (state.location) q.set('location', state.location);
        if (state.locationExact && state.location) q.set('location_exact', '1');
        if (state.page > 1) q.set('page', String(state.page));
        var url = SUV.page('projects.html') + (q.toString() ? '?' + q.toString() : '');
        if (url !== location.href) history.replaceState(null, '', url);
    }

    var locationsLoaded = false;

    function syncSelects() {
        if (statusSelect) statusSelect.value = state.status || '';
        if (locationSelect) {
            var has = false;
            for (var i = 0; i < locationSelect.options.length; i++) {
                if (locationSelect.options[i].value === state.location) { has = true; break; }
            }
            locationSelect.value = has ? state.location : '';
        }
    }

    function populateLocations(locations) {
        if (!locationSelect) return;
        if (!locationsLoaded) {
            locationsLoaded = true;
            (locations || []).forEach(function (name) {
                name = String(name || '').trim();
                if (!name) return;
                var opt = document.createElement('option');
                opt.value = name;
                opt.textContent = name;
                locationSelect.appendChild(opt);
            });
        }
        syncSelects();
    }

    function updateCounts(counts, totalCount) {
        var map = { countAll: totalCount, countResidential: counts.residential, countCommercial: counts.commercial, countMixed: counts.residential_commercial };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = String(map[id] || 0);
        });
    }

    function load() {
        grid.setAttribute('aria-busy', 'true');
        if (!grid.querySelector('.project-card')) grid.innerHTML = SUV.skeletons(3);
        setActive('.filter-pills a[data-category]', 'data-category', state.category);
        setActive('.filter-pills a[data-status]', 'data-status', state.status);
        syncSelects();
        var note = [];
        if (state.status) note.push(state.status.charAt(0).toUpperCase() + state.status.slice(1));
        if (state.location) note.push('“' + state.location + '”');
        if (resultNote) resultNote.textContent = note.length ? 'Filtered by ' + note.join(' · ') : '';
        var q = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage) });
        if (state.category) q.set('category', state.category);
        if (state.status) q.set('status', state.status);
        if (state.location) q.set('location', state.location);
        if (state.locationExact && state.location) q.set('location_exact', '1');

        fetch(SUV.api('projects/index.php?' + q.toString()), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success || !res.data) throw new Error(res && res.message ? res.message : 'API error');
                if (res.data.counts) updateCounts(res.data.counts, res.data.total_count);
                populateLocations(res.data.locations);
                render(res.data.projects || [], res.data.pagination || {});
            })
            .catch(function () {
                pager.innerHTML = '';
                grid.innerHTML = '<p class="empty-state">Could not load projects. Please try again.</p>';
            })
            .finally(function () { grid.removeAttribute('aria-busy'); });
    }

    function render(projects, pagination) {
        pager.innerHTML = '';
        if (!projects.length) {
            var conditions = [];
            var statusLabels = { ongoing: 'Ongoing', upcoming: 'Upcoming', completed: 'Completed' };
            var categoryLabels = { residential: 'Residential', commercial: 'Commercial', residential_commercial: 'Mixed use' };
            if (state.status) conditions.push(statusLabels[state.status] || SUV.esc(state.status));
            if (state.category) conditions.push(categoryLabels[state.category] || SUV.esc(state.category));
            if (state.location) conditions.push('“' + SUV.esc(state.location) + '”');
            grid.innerHTML = '<p class="empty-state">No published projects found' +
                (conditions.length ? ' matching ' + conditions.join(' and ') : '') + '. Try a different search.</p>';
            return;
        }
        grid.innerHTML = projects.map(function (p, i) { return SUV.projectCard(p, i); }).join('');
        if (window.SuvastuReveal) window.SuvastuReveal(grid);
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

        function btn(label, target, disabled) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = label;
            b.disabled = !!disabled;
            b.className = 'btn ' + (disabled ? 'btn-ghost' : 'btn-primary');
            if (!disabled) b.addEventListener('click', function () { state.page = target; syncUrl(); load(); window.scrollTo({ top: grid.getBoundingClientRect().top + window.scrollY - 180, behavior: 'smooth' }); });
            nav.appendChild(b);
        }

        btn('Previous', page - 1, page <= 1);
        btn('Next', page + 1, page >= pages);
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
            state.status = statusSelect ? statusSelect.value : '';
            state.location = locationSelect ? locationSelect.value : '';
            state.locationExact = !!state.location;
            state.page = 1;
            syncUrl();
            load();
        });
    }

    syncUrl();
    load();
})();
