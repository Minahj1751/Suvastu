<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Landowner Queries';
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>Landowner Queries</h1>

<div class="card">
    <div class="toolbar">
        <input type="search" id="qSearch" placeholder="Search name, phone, email, location…" maxlength="100">
        <select id="qStatus">
            <option value="">All statuses</option>
            <option value="new">New</option>
            <option value="contacted">Contacted</option>
            <option value="in_progress">In Progress</option>
            <option value="closed">Closed</option>
        </select>
        <span class="spacer"></span>
        <button class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
    </div>
    <table class="data" id="queriesTable">
        <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Location</th><th>Land</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
        <tbody><tr><td colspan="8" class="muted">Loading…</td></tr></tbody>
    </table>
    <div class="pager" id="qPager"></div>
</div>

<div class="card" id="queryDetail" style="display:none">
    <h3>Query #<span id="qdId"></span></h3>
    <div id="qdBody"></div>
    <div class="form-group" style="max-width:280px;margin-top:1rem">
        <label>Update Status</label>
        <select id="qdStatus">
            <option value="new">New</option>
            <option value="contacted">Contacted</option>
            <option value="in_progress">In Progress</option>
            <option value="closed">Closed</option>
        </select>
        <button class="btn btn-primary btn-sm" id="qdSave" style="margin-left:.5rem">Save</button>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var tbody = document.querySelector('#queriesTable tbody');
    var pager = document.getElementById('qPager');
    var state = { q: '', status: '', page: 1, perPage: 20 };
    var currentId = null;

    function unitLabel(u){return {katha:'Katha',bigha:'Bigha',square_feet:'Sq Ft'}[u]||u;}
    function ownLabel(o){return o==='on_behalf'?'On behalf of owner':'Land Owner';}

    function load() {
        var qs = new URLSearchParams({ page: state.page, per_page: state.perPage });
        if (state.q) qs.set('q', state.q);
        if (state.status) qs.set('status', state.status);
        Admin.api('admin/queries?' + qs).then(function (res) {
            if (!res.ok || !res.body.success) { tbody.innerHTML = '<tr><td colspan="8" class="muted">Failed to load.</td></tr>'; return; }
            var d = res.body.data;
            var rows = d.items;
            if (!rows.length) { tbody.innerHTML = '<tr><td colspan="8" class="muted">No queries found.</td></tr>'; renderPager(d.pagination); return; }
            tbody.innerHTML = rows.map(function (r) {
                return '<tr>' +
                    '<td>' + r.id + '</td>' +
                    '<td><strong>' + Admin.esc(r.name) + '</strong></td>' +
                    '<td><a href="tel:' + Admin.esc(r.phone.replace(/[^0-9+]/g,'')) + '">' + Admin.esc(r.phone) + '</a></td>' +
                    '<td>' + Admin.esc(r.location_name) + '</td>' +
                    '<td>' + r.land_size + ' ' + unitLabel(r.land_unit) + '</td>' +
                    '<td><span class="badge-status badge-' + r.query_status + '">' + Admin.esc(r.query_status.replace('_',' ')) + '</span></td>' +
                    '<td>' + Admin.esc((r.created_at || '').replace('T',' ').slice(0,19)) + '</td>' +
                    '<td><button class="btn btn-sm btn-outline viewBtn" data-id="' + r.id + '">View</button></td>' +
                '</tr>';
            }).join('');
            tbody.querySelectorAll('.viewBtn').forEach(function (b) {
                b.onclick = function () { openQuery(parseInt(b.dataset.id, 10)); };
            });
            renderPager(d.pagination);
        });
    }

    function renderPager(p) {
        var pages = Math.ceil(p.total / p.per_page);
        if (pages <= 1) { pager.innerHTML = ''; return; }
        pager.innerHTML = '<button class="btn btn-sm btn-outline" id="pgPrev"' + (p.page<=1?' disabled':'') + '>Prev</button> ' +
            '<span class="muted">Page ' + p.page + ' of ' + pages + '</span> ' +
            '<button class="btn btn-sm btn-outline" id="pgNext"' + (p.page>=pages?' disabled':'') + '>Next</button>';
        var pv = document.getElementById('pgPrev'), nx = document.getElementById('pgNext');
        if (pv) pv.onclick = function(){ state.page--; load(); };
        if (nx) nx.onclick = function(){ state.page++; load(); };
    }

    function openQuery(id) {
        currentId = id;
        Admin.api('admin/queries/item.php?id=' + id).then(function (res) {
            if (!res.ok || !res.body.success) return;
            var q = res.body.data.query;
            document.getElementById('qdId').textContent = q.id;
            document.getElementById('qdStatus').value = q.query_status;
            document.getElementById('qdBody').innerHTML =
                '<p><strong>Name:</strong> ' + Admin.esc(q.name) + '</p>' +
                '<p><strong>Phone:</strong> <a href="tel:' + Admin.esc(q.phone.replace(/[^0-9+]/g,'')) + '">' + Admin.esc(q.phone) + '</a></p>' +
                '<p><strong>Email:</strong> ' + (q.email ? '<a href="mailto:' + Admin.esc(q.email) + '">' + Admin.esc(q.email) + '</a>' : '—') + '</p>' +
                '<p><strong>Location:</strong> ' + Admin.esc(q.location_name) + '</p>' +
                '<p><strong>Land Size:</strong> ' + q.land_size + ' ' + unitLabel(q.land_unit) + '</p>' +
                '<p><strong>Map Location:</strong> ' + (q.map_location ? '<a href="' + Admin.esc(q.map_location) + '" target="_blank" rel="noopener">' + Admin.esc(q.map_location) + '</a>' : '—') + '</p>' +
                '<p><strong>Ownership:</strong> ' + ownLabel(q.ownership_type) + '</p>' +
                '<p><strong>Message:</strong> ' + (q.message ? Admin.esc(q.message).replace(/\n/g,'<br>') : '—') + '</p>' +
                '<p class="muted">Submitted: ' + Admin.esc(q.created_at) + '</p>';
            document.getElementById('queryDetail').style.display = 'block';
            document.getElementById('queryDetail').scrollIntoView({ behavior: 'smooth' });
        });
    }

    document.getElementById('qdSave').onclick = function () {
        if (!currentId) return;
        Admin.api('admin/queries/item.php?id=' + currentId, {
            method: 'PATCH',
            body: { query_status: document.getElementById('qdStatus').value }
        }).then(function (res) { alert(res.body.message || 'Done.'); load(); });
    };

    var debounce;
    document.getElementById('qSearch').addEventListener('input', function (e) {
        clearTimeout(debounce);
        debounce = setTimeout(function () { state.q = e.target.value.trim(); state.page = 1; load(); }, 350);
    });
    document.getElementById('qStatus').onchange = function (e) { state.status = e.target.value; state.page = 1; load(); };
    document.getElementById('reloadBtn').onclick = load;

    load();
})();
</script>
