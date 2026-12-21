<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'System Health';
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>System Health</h1>
<div class="card" style="max-width:720px">
    <table class="data" id="sysTable">
        <tbody><tr><td class="muted">Loading…</td></tr></tbody>
    </table>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    Admin.api('super-admin/system.php').then(function (res) {
        var tb = document.querySelector('#sysTable tbody');
        if (!res.ok || !res.body.success) { tb.innerHTML = '<tr><td class="muted">Failed to load system info.</td></tr>'; return; }
        var d = res.body.data;
        var rows = [
            ['PHP Version', d.php_version],
            ['Environment', d.app_env + (d.debug ? ' (DEBUG ON)' : '')],
            ['Database', d.database],
            ['Storage Writable', d.storage_writable ? 'yes' : 'NO'],
            ['Uploads Writable', d.uploads_writable ? 'yes' : 'NO'],
            ['Logs Writable', d.logs_writable ? 'yes' : 'NO'],
            ['Disk Free', d.disk_free_bytes ? (d.disk_free_bytes / 1073741824).toFixed(2) + ' GB' : 'unknown'],
            ['Failed Logins (24h)', d.failed_logins_24h],
            ['Admins / Super Admins', d.counts.admins + ' / ' + d.counts.super_admins],
            ['Projects', d.counts.projects],
            ['Landowner Queries', d.counts.queries],
            ['Audit Entries', d.counts.audit_logs],
            ['Server Time', d.time]
        ];
        tb.innerHTML = rows.map(function (r) {
            return '<tr><th style="width:220px">' + Admin.esc(r[0]) + '</th><td>' + Admin.esc(String(r[1])) + '</td></tr>';
        }).join('');
    });
})();
</script>
