<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'Manage Admins';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>Manage Admin Accounts</h1></div></div>
<div class="card narrow">
    <h3>Create Normal Admin</h3>
    <form id="createForm" novalidate>
        <div class="form-row">
            <div class="form-group"><label for="aName">Name</label><input type="text" id="aName" required maxlength="120"></div>
            <div class="form-group"><label for="aEmail">Email</label><input type="email" id="aEmail" required maxlength="190"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="aPass">Password (min 10 chars)</label><input type="password" id="aPass" required minlength="10" autocomplete="new-password"></div>
        </div>
        <button class="btn" type="submit">Create Admin</button>
    </form>
    <p class="muted" style="margin-top:18px">Note: Super Admin accounts cannot be created or modified here — they are provisioned only via the secure CLI installer (<code>tools/create-super-admin.php</code>).</p>
</div>
<div class="card flush">
    <div class="table-wrap"><table class="data" id="adminsTable">
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th></th></tr></thead>
        <tbody><tr><td colspan="7" class="muted">Loading…</td></tr></tbody>
    </table></div>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var tbody = document.querySelector('#adminsTable tbody');

    function load() {
        Admin.api('super-admin/admins.php').then(function (res) {
            if (!res.ok || !res.body.success) { tbody.innerHTML = '<tr><td colspan="7" class="muted">Failed to load.</td></tr>'; return; }
            var rows = res.body.data.admins;
            tbody.innerHTML = rows.map(function (a) {
                var canEdit = a.role !== 'super_admin';
                return '<tr>' +
                    '<td data-label="ID" class="muted">' + a.id + '</td>' +
                    '<td data-label="Name">' + Admin.esc(a.name) + '</td>' +
                    '<td data-label="Email">' + Admin.esc(a.email) + '</td>' +
                    '<td data-label="Role"><span class="badge-status ' + (a.role === 'super_admin' ? 'badge-in_progress' : 'badge-active') + '">' + (a.role === 'super_admin' ? 'Super Admin' : 'Admin') + '</span></td>' +
                    '<td data-label="Status"><span class="badge-status ' + (a.status === 'active' ? 'badge-active' : 'badge-suspended') + '">' + (a.status === 'active' ? 'Active' : 'Suspended') + '</span></td>' +
                    '<td data-label="Last Login" class="nowrap">' + Admin.esc((a.last_login_at || '—').replace('T',' ').slice(0,19)) + '</td>' +
                    '<td><div class="actions">' + (canEdit
                        ? '<button class="btn btn-sm btn-outline toggleBtn" data-id="' + a.id + '" data-status="' + a.status + '">' + (a.status === 'active' ? 'Suspend' : 'Activate') + '</button>'
                        : '<span class="muted">Protected</span>') + '</div></td>' +
                '</tr>';
            }).join('');
            tbody.querySelectorAll('.toggleBtn').forEach(function (b) {
                b.onclick = function () {
                    var newStatus = b.dataset.status === 'active' ? 'suspended' : 'active';
                    var off = newStatus === 'suspended';
                    Admin.ask({
                        title: off ? 'Suspend this admin?' : 'Activate this admin?', danger: off, action: off ? 'Suspend' : 'Activate',
                        text: off ? 'They are signed out everywhere and cannot log in until you activate the account again.' : 'They can log in again with their existing password.'
                    }).then(function (yes) {
                        if (!yes) return;
                        Admin.busy(b, Admin.api('super-admin/admin-item.php?id=' + b.dataset.id, { method: 'PATCH', body: { status: newStatus } })).then(function (res) { Admin.report(res); load(); });
                    });
                };
            });
        });
    }

    document.getElementById('createForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var map = { name: 'aName', email: 'aEmail', password: 'aPass' };
        var body = {};
        Object.keys(map).forEach(function (k) { body[k] = document.getElementById(map[k]).value; });
        Admin.clearErrors(map);
        Admin.busy(ev.submitter, Admin.api('super-admin/admins.php', { method: 'POST', body: body })).then(function (res) {
            if (!res.ok && res.body.errors) { Admin.fieldErrors(map, res.body.errors); return; }
            if (Admin.report(res)) { ev.target.reset(); load(); }
        });
    });

    load();
})();
</script>
