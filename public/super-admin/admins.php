<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'Manage Admins';
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>Manage Admin Accounts</h1>
<div class="card">
    <h3>Create Normal Admin</h3>
    <form id="createForm" class="toolbar" style="display:block">
        <div class="form-row" style="max-width:640px">
            <div class="form-group"><label>Name</label><input type="text" id="aName" required maxlength="120"></div>
            <div class="form-group"><label>Email</label><input type="email" id="aEmail" required maxlength="190"></div>
        </div>
        <div class="form-row" style="max-width:640px">
            <div class="form-group"><label>Password (min 10 chars)</label><input type="password" id="aPass" required minlength="10"></div>
            <div class="form-group"><label>&nbsp;</label><button class="btn btn-primary" type="submit">Create Admin</button></div>
        </div>
        <span id="createStatus" class="muted"></span>
    </form>
    <p class="muted" style="font-size:.85rem">Note: Super Admin accounts cannot be created or modified here — they are provisioned only via the secure CLI installer (<code>tools/create-super-admin.php</code>).</p>
</div>
<div class="card">
    <table class="data" id="adminsTable">
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
        <tbody><tr><td colspan="7" class="muted">Loading…</td></tr></tbody>
    </table>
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
                    '<td>' + a.id + '</td>' +
                    '<td>' + Admin.esc(a.name) + '</td>' +
                    '<td>' + Admin.esc(a.email) + '</td>' +
                    '<td><span class="badge-status ' + (a.role === 'super_admin' ? 'badge-in_progress' : 'badge-active') + '">' + Admin.esc(a.role.replace('_',' ')) + '</span></td>' +
                    '<td><span class="badge-status ' + (a.status === 'active' ? 'badge-active' : 'badge-suspended') + '">' + Admin.esc(a.status) + '</span></td>' +
                    '<td>' + Admin.esc((a.last_login_at || '—').replace('T',' ').slice(0,19)) + '</td>' +
                    '<td>' + (canEdit
                        ? '<button class="btn btn-sm btn-outline toggleBtn" data-id="' + a.id + '" data-status="' + a.status + '">' + (a.status === 'active' ? 'Suspend' : 'Activate') + '</button>'
                        : '<span class="muted">Protected</span>') + '</td>' +
                '</tr>';
            }).join('');
            tbody.querySelectorAll('.toggleBtn').forEach(function (b) {
                b.onclick = function () {
                    var newStatus = b.dataset.status === 'active' ? 'suspended' : 'active';
                    if (!confirm('Set this admin to ' + newStatus + '?')) return;
                    Admin.api('super-admin/admin-item.php?id=' + b.dataset.id, {
                        method: 'PATCH', body: { status: newStatus }
                    }).then(function (res) { alert(res.body.message || 'Done.'); load(); });
                };
            });
        });
    }

    document.getElementById('createForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var st = document.getElementById('createStatus');
        Admin.api('super-admin/admins.php', {
            method: 'POST',
            body: {
                name: document.getElementById('aName').value,
                email: document.getElementById('aEmail').value,
                password: document.getElementById('aPass').value
            }
        }).then(function (res) {
            st.textContent = res.body.message || '';
            st.style.color = res.ok ? 'var(--success)' : 'var(--danger)';
            if (res.ok) { ev.target.reset(); load(); }
        });
    });

    load();
})();
</script>
