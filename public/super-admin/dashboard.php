<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'Super Admin Dashboard';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>System Dashboard</h1></div>
    <div class="actions">
        <a class="btn" href="<?= url('super-admin/admins.php') ?>">Manage Admin Accounts</a>
        <a class="btn btn-outline" href="<?= url('super-admin/settings.php') ?>">Site Settings &amp; Logo</a>
        <a class="btn btn-outline" href="<?= url('super-admin/audit-logs.php') ?>">Audit Logs</a>
        <a class="btn btn-outline" href="<?= url('super-admin/system.php') ?>">System Health</a>
    </div></div>
<div class="stat-grid" id="statsGrid"><div class="stat-card"><div class="skeleton"></div></div></div>
<div id="warnings" style="margin-top:20px"></div>
<p class="muted" style="margin-top:20px">Project and query management is shared with the admin panel:
    <a href="<?= url('admin/projects.php') ?>">Projects</a>, <a href="<?= url('admin/leads.php') ?>">Leads</a>, <a href="<?= url('admin/queries.php') ?>">Queries</a></p>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var root = '<?= url() ?>';
    Admin.api('super-admin/system.php').then(function (res) {
        var box = document.getElementById('statsGrid');
        if (!res.ok) { box.innerHTML = '<div class="stat-card">' + Admin.esc(res.body.message) + '</div>'; return; }
        var d = res.body.data;
        box.innerHTML = [
            ['Admins', d.counts.admins, 'super-admin/admins.php'], ['Super Admins', d.counts.super_admins, 'super-admin/admins.php'],
            ['Projects', d.counts.projects, 'admin/projects.php'], ['Landowner Queries', d.counts.queries, 'admin/queries.php'],
            ['Audit Log Entries', d.counts.audit_logs, 'super-admin/audit-logs.php'], ['Failed Logins (24h)', d.failed_logins_24h, 'super-admin/audit-logs.php?action=login_failed']
        ].map(function (c) {
            return '<a class="stat-card" href="' + root + c[2] + '"><div class="num">' + Number(c[1] || 0) + '</div><div class="lbl">' + c[0] + '</div></a>';
        }).join('');
        document.getElementById('warnings').innerHTML = (d.warnings || []).map(function (w) { return '<div class="alert alert-error">' + Admin.esc(w) + '</div>'; }).join('');
    });
})();
</script>
