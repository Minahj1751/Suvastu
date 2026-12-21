<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'Super Admin Dashboard';
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>System Dashboard</h1>
<div class="stat-grid" id="statsGrid">
    <div class="stat-card"><div class="num">…</div><div class="lbl">Loading…</div></div>
</div>
<div class="card">
    <h3>Super Admin actions</h3>
    <p>
        <a class="btn btn-primary" href="<?= url('super-admin/admins.php') ?>">Manage Admin Accounts</a>
        <a class="btn btn-outline" href="<?= url('super-admin/settings.php') ?>">Site Settings &amp; Logo</a>
        <a class="btn btn-outline" href="<?= url('super-admin/audit-logs.php') ?>">Audit Logs</a>
        <a class="btn btn-outline" href="<?= url('super-admin/system.php') ?>">System Health</a>
    </p>
    <p class="muted">Project and query management is shared with the admin panel:
        <a href="<?= url('admin/projects.php') ?>">Projects</a> ·
        <a href="<?= url('admin/queries.php') ?>">Queries</a></p>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var cards = [
        ['Admins', function(d){return d.counts.admins;}],
        ['Super Admins', function(d){return d.counts.super_admins;}],
        ['Projects', function(d){return d.counts.projects;}],
        ['Landowner Queries', function(d){return d.counts.queries;}],
        ['Audit Log Entries', function(d){return d.counts.audit_logs;}],
        ['Failed Logins (24h)', function(d){return d.failed_logins_24h;}]
    ];
    Admin.api('super-admin/system.php').then(function (res) {
        if (!res.ok || !res.body.success) return;
        var d = res.body.data;
        document.getElementById('statsGrid').innerHTML = cards.map(function (c) {
            return '<div class="stat-card"><div class="num">' + c[1](d) + '</div><div class="lbl">' + c[0] + '</div></div>';
        }).join('');
    });
})();
</script>
