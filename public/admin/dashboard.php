<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head">
    <div><h1>Dashboard</h1></div>
    <div class="actions">
        <a class="btn" href="<?= url('admin/projects.php') ?>">Manage Projects</a>
        <a class="btn btn-outline" href="<?= url('admin/leads.php') ?>">Leads CRM</a>
        <a class="btn btn-outline" href="<?= url('admin/queries.php') ?>">View Landowner Queries</a>
    </div>
</div>
<div id="statsGrid"><div class="card"><div class="skeleton"></div></div></div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var adminUrl = '<?= url('admin/') ?>';
    var box = document.getElementById('statsGrid');
    function group(title, page, cards) {
        return '<section class="stat-group"><h2>' + title + '</h2><div class="stat-grid">' + cards.map(function (c) {
            return '<a class="stat-card' + (c[2] && +c[1] ? ' attn' : '') + '" href="' + adminUrl + page + '"><div class="num">' + Number(c[1] || 0) + '</div><div class="lbl">' + c[0] + '</div></a>';
        }).join('') + '</div></section>';
    }
    Admin.api('admin/stats.php').then(function (res) {
        if (!res.ok) { box.innerHTML = '<div class="alert alert-error">' + Admin.esc(res.body.message || 'Could not load statistics.') + '</div>'; return; }
        var p = res.body.data.projects || {}, q = res.body.data.queries || {}, l = res.body.data.leads || {}, b = res.body.data.blogs || {};
        box.innerHTML =
            group('Leads', 'leads.php', [['New Leads', l.new_leads, true], ['Today', l.today, true], ['In Progress', l.in_progress], ['Converted', l.converted], ['Total Leads', l.total]]) +
            group('Landowner queries', 'queries.php', [['New Queries', q.new, true], ['Contacted', q.contacted], ['In Progress', q.in_progress], ['Closed', q.closed], ['Landowner Queries', q.total]]) +
            group('Projects', 'projects.php', [['Projects', p.total], ['Published', p.published], ['Residential', p.residential], ['Commercial', p.commercial], ['Mixed-use', p.res_com]]) +
            group('Blogs', 'blogs.php', [['Blogs', b.total], ['Published', b.published], ['Drafts', b.draft], ['Unpublished', b.unpublished]]);
    });
})();
</script>
