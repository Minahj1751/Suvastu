<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Landowner Queries';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>Landowner Queries</h1></div></div>

<div class="card flush">
    <div class="toolbar">
        <input type="search" id="qSearch" placeholder="Search name, phone, email, location…" maxlength="100" aria-label="Search queries">
        <select id="qStatus" aria-label="Status">
            <option value="">All statuses</option>
            <option value="new">New</option>
            <option value="contacted">Contacted</option>
            <option value="in_progress">In Progress</option>
            <option value="closed">Closed</option>
        </select>
        <span class="spacer"></span>
        <button class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
    </div>
    <div class="table-wrap"><table class="data" id="queriesTable">
        <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Location</th><th>Land</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
        <tbody><tr><td colspan="8" class="muted">Loading…</td></tr></tbody>
    </table></div>
    <div class="pager" id="qPager"></div>
</div>

<div class="card" id="queryDetail" hidden>
    <div class="card-head"><h3>Query #<span id="qdId"></span></h3><button type="button" class="btn btn-outline btn-sm" id="qdClose">Close</button></div>
    <div class="split">
        <table class="kv"><tbody id="qdBody"></tbody></table>
        <div>
            <div class="form-group"><label for="qdStatus">Update Status</label>
            <select id="qdStatus">
                <option value="new">New</option>
                <option value="contacted">Contacted</option>
                <option value="in_progress">In Progress</option>
                <option value="closed">Closed</option>
            </select></div>
            <button type="button" class="btn" id="qdSave">Save</button>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = Admin.esc;
    var tbody = document.querySelector('#queriesTable tbody');
    var state = { q: '', status: '', page: 1, perPage: 20 };
    var current = 0;
    var STATUS = { new: 'New', contacted: 'Contacted', in_progress: 'In Progress', closed: 'Closed' };

    function land(q) { return Number(q.land_size).toLocaleString('en-US') + ' ' + ({ katha: 'Katha', bigha: 'Bigha', square_feet: 'Sq Ft' }[q.land_unit] || esc(q.land_unit)); }
    function tel(p) { return '<a href="tel:' + esc(String(p).replace(/[^0-9+]/g, '')) + '">' + esc(p) + '</a>'; }
    // The form accepts a link or "latitude,longitude"; both open in Google Maps
    function map(m) {
        if (!m) return '—';
        var href = /^https?:\/\//i.test(m) ? m : 'https://www.google.com/maps?q=' + encodeURIComponent(m);
        return '<a href="' + esc(href) + '" target="_blank" rel="noopener">' + esc(m) + '</a>';
    }

    function load() {
        var qs = new URLSearchParams({ page: state.page, per_page: state.perPage });
        if (state.q) qs.set('q', state.q);
        if (state.status) qs.set('status', state.status);
        return Admin.api('admin/queries/index.php?' + qs).then(function (res) {
            if (!res.ok) { tbody.innerHTML = Admin.row(8, res.body.message || 'Failed to load.'); return; }
            var d = res.body.data;
            tbody.innerHTML = d.items.length ? d.items.map(function (r) {
                return '<tr' + (r.id === current ? ' class="is-open"' : '') + '>' +
                    '<td data-label="ID" class="muted">' + r.id + '</td>' +
                    '<td data-label="Name"><strong>' + esc(r.name) + '</strong></td>' +
                    '<td data-label="Phone" class="nowrap">' + tel(r.phone) + '</td>' +
                    '<td data-label="Location">' + esc(r.location_name) + '</td>' +
                    '<td data-label="Land" class="nowrap">' + land(r) + '</td>' +
                    '<td data-label="Status"><span class="badge-status badge-' + esc(r.query_status) + '">' + esc(STATUS[r.query_status] || r.query_status) + '</span></td>' +
                    '<td data-label="Submitted" class="muted nowrap">' + esc((r.created_at || '').slice(0, 16)) + '</td>' +
                    '<td><div class="actions"><button type="button" class="btn btn-sm btn-outline" data-view="' + r.id + '">View</button></div></td></tr>';
            }).join('') : Admin.row(8, 'No queries found.');
            Admin.pager($('qPager'), d, function (p) { state.page = p; load(); });
        });
    }

    function openQuery(id) {
        Admin.api('admin/queries/item.php?id=' + id).then(function (res) {
            if (!res.ok) { Admin.report(res); return; }
            var q = res.body.data.query;
            current = q.id;
            $('qdId').textContent = q.id;
            $('qdStatus').value = q.query_status;
            $('qdBody').innerHTML = [
                ['Name', esc(q.name)], ['Phone', tel(q.phone)],
                ['Email', q.email ? '<a href="mailto:' + esc(q.email) + '">' + esc(q.email) + '</a>' : '—'],
                ['Location', esc(q.location_name)], ['Land Size', land(q)], ['Map Location', map(q.map_location)],
                ['Ownership', q.ownership_type === 'on_behalf' ? 'On behalf of owner' : 'Land Owner'],
                ['Message', q.message ? esc(q.message).replace(/\n/g, '<br>') : '—'], ['Submitted', esc((q.created_at || '').slice(0, 16))]
            ].map(function (r) { return '<tr><th>' + r[0] + '</th><td>' + r[1] + '</td></tr>'; }).join('');
            $('queryDetail').hidden = false;
            $('queryDetail').scrollIntoView({ behavior: 'smooth', block: 'start' });
            load();
        });
    }

    tbody.addEventListener('click', function (e) { var b = e.target.closest('[data-view]'); if (b) openQuery(+b.dataset.view); });
    $('qdClose').onclick = function () { $('queryDetail').hidden = true; current = 0; load(); };
    $('qdSave').onclick = function () {
        if (!current) return;
        Admin.busy(this, Admin.api('admin/queries/item.php?id=' + current, { method: 'PATCH', body: { query_status: $('qdStatus').value } })).then(function (res) { Admin.report(res); load(); });
    };
    $('qSearch').addEventListener('input', Admin.debounce(function () { state.q = $('qSearch').value.trim(); state.page = 1; load(); }));
    $('qStatus').onchange = function (e) { state.status = e.target.value; state.page = 1; load(); };
    $('reloadBtn').onclick = function () { Admin.busy(this, load()); };

    load();
})();
</script>
