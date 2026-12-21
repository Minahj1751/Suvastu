<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'Audit Logs';
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>Audit Logs</h1>
<div class="card">
    <div class="toolbar">
        <input type="text" id="aAction" placeholder="Filter by action (e.g. login_failed)" maxlength="80">
        <button class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
        <span class="spacer"></span>
        <span class="muted" id="aInfo"></span>
    </div>
    <table class="data" id="logsTable">
        <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Target</th><th>IP</th><th>Details</th></tr></thead>
        <tbody><tr><td colspan="6" class="muted">Loading…</td></tr></tbody>
    </table>
    <div class="pager" id="aPager"></div>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var tbody = document.querySelector('#logsTable tbody');
    var pager = document.getElementById('aPager');
    var state = { action: '', page: 1, perPage: 50 };

    function load() {
        var qs = new URLSearchParams({ page: state.page, per_page: state.perPage });
        if (state.action) qs.set('action', state.action);
        Admin.api('super-admin/audit-logs?' + qs).then(function (res) {
            if (!res.ok || !res.body.success) { tbody.innerHTML = '<tr><td colspan="6" class="muted">Failed to load.</td></tr>'; return; }
            var d = res.body.data;
            document.getElementById('aInfo').textContent = d.pagination.total + ' entries';
            if (!d.logs.length) { tbody.innerHTML = '<tr><td colspan="6" class="muted">No log entries.</td></tr>'; pager.innerHTML=''; return; }
            tbody.innerHTML = d.logs.map(function (l) {
                return '<tr>' +
                    '<td class="mono">' + Admin.esc((l.created_at||'').replace('T',' ').slice(0,19)) + '</td>' +
                    '<td>' + Admin.esc(l.actor_name || ('#' + (l.actor_admin_id || 'system'))) + '</td>' +
                    '<td><span class="mono">' + Admin.esc(l.action) + '</span></td>' +
                    '<td>' + Admin.esc((l.target_type || '') + (l.target_id ? ' #' + l.target_id : '')) + '</td>' +
                    '<td class="mono">' + Admin.esc(l.ip_address || '') + '</td>' +
                    '<td class="mono">' + Admin.esc((l.metadata || '').slice(0, 120)) + '</td>' +
                '</tr>';
            }).join('');
            var pages = Math.ceil(d.pagination.total / d.pagination.per_page);
            pager.innerHTML = pages > 1
                ? '<button class="btn btn-sm btn-outline" id="pgPrev"' + (state.page<=1?' disabled':'') + '>Prev</button> ' +
                  '<span class="muted">Page ' + state.page + ' / ' + pages + '</span> ' +
                  '<button class="btn btn-sm btn-outline" id="pgNext"' + (state.page>=pages?' disabled':'') + '>Next</button>'
                : '';
            var pv = document.getElementById('pgPrev'), nx = document.getElementById('pgNext');
            if (pv) pv.onclick = function(){ state.page--; load(); };
            if (nx) nx.onclick = function(){ state.page++; load(); };
        });
    }

    var deb;
    document.getElementById('aAction').addEventListener('input', function (e) {
        clearTimeout(deb);
        deb = setTimeout(function(){ state.action = e.target.value.trim(); state.page = 1; load(); }, 350);
    });
    document.getElementById('reloadBtn').onclick = load;
    load();
})();
</script>
