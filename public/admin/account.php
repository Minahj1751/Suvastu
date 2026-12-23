<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'My Account';
$admin = Auth::user();
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>My Account</h1></div></div>
<div class="card" style="max-width:560px">
    <p><strong><?= e($admin['name']) ?></strong><br>
    <span class="muted"><?= e($admin['email']) ?> — <?= e($admin['role'] === 'super_admin' ? 'Super Admin' : 'Admin') ?></span></p>
</div>
<div class="card" style="max-width:560px">
    <h3>Change Password</h3>
    <form id="pwForm">
        <div class="form-group"><label for="pwCurrent">Current Password</label><input type="password" id="pwCurrent" required autocomplete="current-password"></div>
        <div class="form-group"><label for="pwNew">New Password (min 10 chars)</label><input type="password" id="pwNew" required minlength="10" autocomplete="new-password"></div>
        <div class="form-group"><label for="pwConfirm">Confirm New Password</label><input type="password" id="pwConfirm" required minlength="10" autocomplete="new-password"></div>
        <button class="btn btn-primary" type="submit">Change Password</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    document.getElementById('pwForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var map = { current_password: 'pwCurrent', new_password: 'pwNew', new_password_confirm: 'pwConfirm' };
        Admin.clearErrors(map);
        var body = {};
        Object.keys(map).forEach(function (k) { body[k] = document.getElementById(map[k]).value; });
        Admin.busy(ev.submitter, Admin.api('admin/account.php', { method: 'POST', body: body })).then(function (res) {
            if (!res.ok && res.body.errors) { Admin.fieldErrors(map, res.body.errors); return; }
            if (!res.ok && res.status === 403) { Admin.fieldErrors(map, { current_password: res.body.message }); return; }
            if (Admin.report(res)) setTimeout(function () { location.href = window.SUVASTU.baseUrl + '/admin/login.php'; }, 1500);
        });
    });
})();
</script>
