<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Settings';
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>Site Settings</h1>
<div class="card" style="max-width:640px">
    <p class="muted">Contact details shown on the public website. Global branding (logo, hero text, social links) is managed by the Super Admin.</p>
    <form id="settingsForm">
        <div class="form-group"><label>Contact Phone</label><input type="text" id="sPhone" maxlength="60"></div>
        <div class="form-group"><label>Contact Email</label><input type="email" id="sEmail" maxlength="190"></div>
        <div class="form-group"><label>Office Address</label><textarea id="sAddress" rows="2" maxlength="500"></textarea></div>
        <div class="form-group"><label>Footer Note</label><input type="text" id="sFooter" maxlength="500"></div>
        <button class="btn btn-primary" type="submit">Save Settings</button>
        <span id="sStatus" class="muted" style="margin-left:.75rem"></span>
    </form>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var map = { sPhone: 'contact_phone', sEmail: 'contact_email', sAddress: 'contact_address', sFooter: 'footer_note' };
    Admin.api('admin/settings.php').then(function (res) {
        if (!res.ok || !res.body.success) return;
        var s = res.body.data.settings;
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.value = s[map[id]] || '';
        });
    });
    document.getElementById('settingsForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var body = {};
        Object.keys(map).forEach(function (id) { body[map[id]] = document.getElementById(id).value; });
        Admin.api('admin/settings.php', { method: 'PATCH', body: body }).then(function (res) {
            var st = document.getElementById('sStatus');
            st.textContent = res.body.message || '';
            st.style.color = res.ok ? 'var(--success)' : 'var(--danger)';
        });
    });
})();
</script>
