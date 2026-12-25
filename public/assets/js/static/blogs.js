// Blogs page: category pills, keyword search, pagination via /api/v1/blogs.
// The server already rendered the first page + featured post for crawlers;
// this script takes over filtering and paging.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    var grid = document.getElementById('blogsGrid');
    var pager = document.getElementById('blogsPager');
    var cats = document.getElementById('blogCats');
    var form = document.getElementById('blogSearchForm');
    var searchInput = document.getElementById('blogSearch');
    var resultNote = document.getElementById('blogResultNote');
    var featuredSection = document.getElementById('featuredSection');
    var featuredBox = document.getElementById('featuredBlog');
    if (!grid || !pager) return;

    var state = { q: '', category: '', page: 1, perPage: 9 };
    var params = new URLSearchParams(location.search);
    if (params.get('q')) { state.q = params.get('q'); if (searchInput) searchInput.value = state.q; }
    if (params.get('category')) state.category = params.get('category');
    if (params.get('page')) state.page = Math.max(1, parseInt(params.get('page'), 10) || 1);

    function syncUrl() {
        var q = new URLSearchParams();
        if (state.q) q.set('q', state.q);
        if (state.category) q.set('category', state.category);
        if (state.page > 1) q.set('page', String(state.page));
        var url = SUV.page('blogs') + (q.toString() ? '?' + q.toString() : '');
        if (url !== location.href) history.replaceState(null, '', url);
    }

    function renderCats(list) {
        if (!cats) return;
        var html = '<a href="' + escAttr(SUV.page('blogs')) + '"' + (state.category === '' ? ' class="active" aria-current="true"' : '') + '>All</a>';
        (list || []).forEach(function (c) {
            var on = state.category === c.slug;
            html += '<a href="' + escAttr(SUV.page('blogs') + '?category=' + encodeURIComponent(c.slug)) + '" data-category="' + escAttr(c.slug) + '"' +
                (on ? ' class="active" aria-current="true"' : '') + '>' + esc(c.name) + ' <sup>' + (c.posts || 0) + '</sup></a>';
        });
        cats.innerHTML = html;
    }
    function escAttr(s) { return SUV.esc(s); }
    function esc(s) { return SUV.esc(s); }

    function renderFeatured(b) {
        if (!featuredSection || !featuredBox || !b) return;
        if (!featuredBox.querySelector('.featured-blog')) {
            featuredBox.innerHTML = SUV.blogFeatured(b);
            if (window.SuvastuReveal) window.SuvastuReveal(featuredBox);
        }
        featuredSection.hidden = false;
    }

    function load() {
        grid.setAttribute('aria-busy', 'true');
        if (!grid.querySelector('.blog-card')) grid.innerHTML = SUV.skeletons(3);
        if (resultNote) {
            var bits = [];
            if (state.q) bits.push('“' + state.q + '”');
            if (state.category) {
                var c = (window.__blogCats || []).filter(function (x) { return x.slug === state.category; })[0];
                bits.push(c ? c.name : state.category);
            }
            resultNote.textContent = bits.length ? 'Filtered by ' + bits.join(' · ') : '';
        }
        var q = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage) });
        if (state.q) q.set('q', state.q);
        if (state.category) q.set('category', state.category);

        fetch(SUV.api('blogs/index.php?' + q.toString()), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success || !res.data) throw new Error(res && res.message ? res.message : 'API error');
                if (res.data.categories) { window.__blogCats = res.data.categories; renderCats(res.data.categories); }
                renderFeatured(res.data.featured);
                render(res.data.blogs || [], res.data.pagination || {});
            })
            .catch(function () {
                pager.innerHTML = '';
                grid.innerHTML = '<p class="empty-state">Could not load articles. Please try again.</p>';
            })
            .finally(function () { grid.removeAttribute('aria-busy'); });
    }

    function render(blogs, pagination) {
        pager.innerHTML = '';
        if (!blogs.length) {
            var conditions = [];
            if (state.q) conditions.push('“' + SUV.esc(state.q) + '”');
            var c = (window.__blogCats || []).filter(function (x) { return x.slug === state.category; })[0];
            if (state.category) conditions.push(c ? c.name : SUV.esc(state.category));
            grid.innerHTML = '<p class="empty-state">No articles found' +
                (conditions.length ? ' matching ' + conditions.join(' in ') : '') + '. Try a different search or category.</p>';
            return;
        }
        grid.innerHTML = blogs.map(function (b, i) { return SUV.blogCard(b, i); }).join('');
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

    if (cats) {
        cats.addEventListener('click', function (ev) {
            var a = ev.target.closest('a[data-category], a:not([data-category])');
            if (!a) return;
            ev.preventDefault();
            state.category = a.getAttribute('data-category') || '';
            state.page = 1;
            syncUrl();
            load();
        });
    }
    if (form) {
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            state.q = searchInput ? searchInput.value.trim() : '';
            state.page = 1;
            syncUrl();
            load();
        });
    }
    if (searchInput) {
        var deb = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(deb);
            deb = setTimeout(function () {
                var v = searchInput.value.trim();
                if (v !== state.q) { state.q = v; state.page = 1; syncUrl(); load(); }
            }, 450);
        });
        searchInput.addEventListener('search', function () {
            if (!searchInput.value && state.q) { state.q = ''; state.page = 1; syncUrl(); load(); }
        });
    }

    syncUrl();
    load();
})();
