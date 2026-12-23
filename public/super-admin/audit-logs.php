<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'Audit Logs';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>Audit Logs</h1></div></div>
<div class="card flush">
    <div class="toolbar">
        <input type="text" id="aAction" aria-label="Filter by action" value="<?= e(substr((string)($_GET['action'] ?? ''), 0, 80)) ?>" placeholder="Filter by action (e.g. login_failed)" maxlength="80">
        <button class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
        <span class="spacer"></span>
        <span class="muted" id="aInfo"></span>
    </div>
    <div class="table-wrap"><table class="data" id="logsTable">
        <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Target</th><th>IP</th><th>Details</th></tr></thead>
        <tbody><tr><td colspan="6" class="muted">Loading…</td></tr></tbody>
    </table></div>
    <div class="pager" id="aPager"></div>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var tbody = document.querySelector('#logsTable tbody');
    var pager = document.getElementById('aPager');
    var state = { action: document.getElementById('aAction').value.trim(), page: 1, perPage: 50 };

    function load() {
        var qs = new URLSearchParams({ page: state.page, per_page: state.perPage });
        if (state.action) qs.set('action', state.action);
        return Admin.api('super-admin/audit-logs.php?' + qs).then(function (res) {
            if (!res.ok || !res.body.success) { tbody.innerHTML = Admin.row(6, res.body.message || 'Failed to load.'); return; }
            var d = res.body.data;
            document.getElementById('aInfo').textContent = d.pagination.total + ' entries';
            if (!d.logs.length) { tbody.innerHTML = Admin.row(6, 'No log entries.'); pager.innerHTML=''; return; }
            tbody.innerHTML = d.logs.map(function (l) {
                return '<tr>' +
                    '<td data-label="Time" class="mono">' + Admin.esc((l.created_at||'').replace('T',' ').slice(0,19)) + '</td>' +
                    '<td data-label="Actor">' + Admin.esc(l.actor_name || 'Website visitor') + '</td>' +
                    '<td data-label="Action"><span class="mono">' + Admin.esc(l.action) + '</span></td>' +
                    '<td data-label="Target">' + Admin.esc((l.target_type || '') + (l.target_id ? ' #' + l.target_id : '')) + '</td>' +
                    '<td data-label="IP" class="mono">' + Admin.esc(l.ip_address || '') + '</td>' +
                    '<td data-label="Details" class="mono">' + Admin.esc((l.metadata || '').slice(0, 120)) + '</td>' +
                '</tr>';
            }).join('');
            Admin.pager(pager, d.pagination, function (p) { state.page = p; load(); });
        });
    }

    var deb;
    document.getElementById('aAction').addEventListener('input', function (e) {
        clearTimeout(deb);
        deb = setTimeout(function(){ state.action = e.target.value.trim(); state.page = 1; load(); }, 350);
    });
    document.getElementById('reloadBtn').onclick = function () { Admin.busy(this, load()); };
    load();
})();
</script>
