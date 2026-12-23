<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Settings';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>Site Settings</h1><p>Contact details shown on the public website. Global branding (logo, hero text, social links) is managed by the Super Admin.</p></div></div>
<div class="card narrow">
    <form id="settingsForm">
        <div class="form-group"><label for="sPhone">Contact Phone</label><input type="text" id="sPhone" maxlength="60"></div>
        <div class="form-group"><label for="sEmail">Contact Email</label><input type="email" id="sEmail" maxlength="190"></div>
        <div class="form-group"><label for="sAddress">Office Address</label><textarea id="sAddress" rows="3" maxlength="500"></textarea><p class="hint">Used when the Super Admin has not set a company address.</p></div>
        <div class="form-group"><label for="sFooter">Footer Note</label><input type="text" id="sFooter" maxlength="500"><p class="hint">A short line above the copyright notice. Leave empty to hide it.</p></div>
        <button class="btn" type="submit">Save Settings</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    // Form element => setting key
    var MAP = {
        sPhone: 'contact_phone',
        sEmail: 'contact_email',
        sAddress: 'contact_address',
        sFooter: 'footer_note'
    };
    var $ = function (id) { return document.getElementById(id); };
    var loaded = null;
    var form = $('settingsForm');
    form.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; });

    Admin.api('admin/settings.php').then(function (res) {
        if (!res.ok) { Admin.report(res); return; }
        loaded = res.body.data.settings;
        Object.keys(MAP).forEach(function (id) { $(id).value = loaded[MAP[id]] || ''; if ($(id).refreshCount) $(id).refreshCount(); });
        form.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = false; });
    });

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        // Only what changed is sent, so untouched settings keep their built-in defaults
        var body = {};
        Object.keys(MAP).forEach(function (id) {
            var v = $(id).value.trim();
            if (v !== String(loaded[MAP[id]] || '').replace(/\r\n/g, '\n').trim()) body[MAP[id]] = v;
        });
        if (!Object.keys(body).length) { Admin.toast('Nothing has changed yet.'); return; }
        Admin.busy(ev.submitter, Admin.api('admin/settings.php', { method: 'PATCH', body: body })).then(function (res) {
            if (Admin.report(res)) Object.assign(loaded, body);
        });
    });
})();
</script>
