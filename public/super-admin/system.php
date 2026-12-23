<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'System Health';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>System Health</h1></div></div>
<div id="warnings"></div>
<div class="card narrow">
    <table class="kv" id="sysTable">
        <tbody><tr><td><div class="skeleton"></div></td></tr></tbody>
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
            ['Resized image cache', d.cache_writable ? 'writable' : 'NOT writable'],
            ['Image resizing (GD + WebP)', d.webp ? 'available' : 'not available — original files are served'],
            ['Largest file upload', d.upload_max_filesize + ' per file, ' + d.post_max_size + ' per form'],
            ['PHP memory limit', d.memory_limit],
            ['Email (SMTP)', d.smtp_configured ? 'configured' : 'NOT configured'],
            ['Search engines', d.noindex ? 'blocked (SEO_NOINDEX=true)' : 'allowed'],
            ['MySQL Version', d.mysql_version],
            ['Disk Free', d.disk_free_bytes ? (d.disk_free_bytes / 1073741824).toFixed(2) + ' GB' : 'unknown'],
            ['Failed Logins (24h)', d.failed_logins_24h],
            ['Admins / Super Admins', d.counts.admins + ' / ' + d.counts.super_admins],
            ['Projects', d.counts.projects],
            ['Landowner Queries', d.counts.queries],
            ['Audit Entries', d.counts.audit_logs],
            ['Server Time', d.time]
        ];
        document.getElementById('warnings').innerHTML = (d.warnings || []).map(function (w) { return '<div class="alert alert-error">' + Admin.esc(w) + '</div>'; }).join('');
        tb.innerHTML = rows.map(function (r) {
            return '<tr><th>' + Admin.esc(r[0]) + '</th><td>' + Admin.esc(String(r[1])) + '</td></tr>';
        }).join('');
    });
})();
</script>
