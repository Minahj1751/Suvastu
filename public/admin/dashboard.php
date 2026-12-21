<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>Dashboard</h1>
<div class="stat-grid" id="statsGrid">
    <div class="stat-card"><div class="num">…</div><div class="lbl">Loading…</div></div>
</div>
<div class="card">
    <h3>Quick actions</h3>
    <p><a class="btn btn-primary" href="<?= url('admin/projects.php') ?>">Manage Projects</a>
       <a class="btn btn-outline" href="<?= url('admin/leads.php') ?>">Leads CRM</a>
       <a class="btn btn-outline" href="<?= url('admin/queries.php') ?>">View Landowner Queries</a></p>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    Admin.api('admin/stats.php').then(function (res) {
        if (!res.ok || !res.body.success) return;
        var d = res.body.data;
        var p = d.projects || {}, q = d.queries || {}, l = d.leads || {};
        var cards = [
            ['Projects', p.total || 0],
            ['Published', p.published || 0],
            ['Residential', p.residential || 0],
            ['Commercial', p.commercial || 0],
            ['Mixed-use', p.res_com || 0],
            ['Total Leads', l.total || 0],
            ['New Leads', l.new_leads || 0],
            ['In Progress', l.in_progress || 0],
            ['Converted', l.converted || 0],
            ['Today', l.today || 0],
            ['Landowner Queries', q.total || 0],
            ['New Queries', q.new || 0]
        ];
        document.getElementById('statsGrid').innerHTML = cards.map(function (c) {
            return '<div class="stat-card"><div class="num">' + c[1] + '</div><div class="lbl">' + c[0] + '</div></div>';
        }).join('');
    });
})();
</script>
