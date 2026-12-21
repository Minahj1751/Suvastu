<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'My Account';
$admin = Auth::user();
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>My Account</h1>
<div class="card" style="max-width:520px">
    <p><strong><?= e($admin['name']) ?></strong><br>
    <span class="muted"><?= e($admin['email']) ?> — <?= e($admin['role'] === 'super_admin' ? 'Super Admin' : 'Admin') ?></span></p>
</div>
<div class="card" style="max-width:520px">
    <h3>Change Password</h3>
    <form id="pwForm">
        <div class="form-group"><label>Current Password</label><input type="password" id="pwCurrent" required autocomplete="current-password"></div>
        <div class="form-group"><label>New Password (min 10 chars)</label><input type="password" id="pwNew" required minlength="10" autocomplete="new-password"></div>
        <div class="form-group"><label>Confirm New Password</label><input type="password" id="pwConfirm" required minlength="10" autocomplete="new-password"></div>
        <button class="btn btn-primary" type="submit">Change Password</button>
        <span id="pwStatus" class="muted" style="margin-left:.75rem"></span>
    </form>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    document.getElementById('pwForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var st = document.getElementById('pwStatus');
        Admin.api('admin/account.php', {
            method: 'POST',
            body: {
                current_password: document.getElementById('pwCurrent').value,
                new_password: document.getElementById('pwNew').value,
                new_password_confirm: document.getElementById('pwConfirm').value
            }
        }).then(function (res) {
            st.textContent = res.body.message || '';
            st.style.color = res.ok ? 'var(--success)' : 'var(--danger)';
            if (res.ok) setTimeout(function () { location.href = window.SUVASTU.baseUrl + '/admin/login.php'; }, 1500);
        });
    });
})();
</script>
