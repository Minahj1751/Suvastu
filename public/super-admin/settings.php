<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'Site Settings & Branding';
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>Site Settings &amp; Branding</h1>
<div class="card" style="max-width:680px">
    <h3>Branding</h3>
    <div id="logoPreview" style="margin-bottom:1rem"></div>
    <form id="logoForm" enctype="multipart/form-data" class="toolbar" style="display:block">
        <div class="form-group"><label>Upload Logo (JPG/PNG/WebP/GIF, max 5MB)</label>
            <input type="file" id="logoFile" accept="image/jpeg,image/png,image/webp,image/gif" required></div>
        <button class="btn btn-primary" type="submit">Upload Logo</button>
        <span id="logoStatus" class="muted" style="margin-left:.75rem"></span>
    </form>
</div>
<div class="card" style="max-width:680px">
    <h3>Global Content</h3>
    <form id="settingsForm">
        <div class="form-group"><label>Site Name</label><input type="text" id="sName" maxlength="120"></div>
        <div class="form-group"><label>Tagline</label><input type="text" id="sTagline" maxlength="200"></div>
        <div class="form-group"><label>Hero Title</label><input type="text" id="sHeroTitle" maxlength="200"></div>
        <div class="form-group"><label>Hero Subtitle</label><input type="text" id="sHeroSub" maxlength="300"></div>
        <div class="form-group"><label>About — Introduction</label><textarea id="sAboutIntro" rows="3" maxlength="2000"></textarea></div>
        <div class="form-group"><label>About — What We Do</label><textarea id="sAboutDo" rows="3" maxlength="2000"></textarea></div>
        <div class="form-group"><label>About — Our Approach</label><textarea id="sAboutApproach" rows="3" maxlength="2000"></textarea></div>
        <div class="form-group"><label>Land Owner page intro</label><textarea id="sLandIntro" rows="2" maxlength="1000"></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Facebook URL</label><input type="url" id="sFb" maxlength="300"></div>
            <div class="form-group"><label>Instagram URL</label><input type="url" id="sIg" maxlength="300"></div>
            <div class="form-group"><label>YouTube URL</label><input type="url" id="sYt" maxlength="300"></div>
        </div>
        <button class="btn btn-primary" type="submit">Save Settings</button>
        <span id="sStatus" class="muted" style="margin-left:.75rem"></span>
    </form>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var keyMap = {
        sName: 'site_name', sTagline: 'tagline', sHeroTitle: 'hero_title', sHeroSub: 'hero_subtitle',
        sFb: 'social_facebook', sIg: 'social_instagram', sYt: 'social_youtube',
        sAboutIntro: 'about_intro', sAboutDo: 'about_what_we_do',
        sAboutApproach: 'about_approach', sLandIntro: 'landowner_intro'
    };

    Admin.api('super-admin/settings.php').then(function (res) {
        if (!res.ok || !res.body.success) return;
        var s = res.body.data.settings;
        Object.keys(keyMap).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.value = s[keyMap[id]] || '';
        });
        if (s.logo_path) {
            document.getElementById('logoPreview').innerHTML =
                '<p class="muted">Current logo:</p><img src="' + window.SUVASTU.api + 'file.php?path=' +
                encodeURIComponent(s.logo_path) + '" style="max-height:80px" alt="Logo">';
        }
    });

    document.getElementById('settingsForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var body = {};
        Object.keys(keyMap).forEach(function (id) { body[keyMap[id]] = document.getElementById(id).value; });
        Admin.api('super-admin/settings.php', { method: 'PATCH', body: body }).then(function (res) {
            var st = document.getElementById('sStatus');
            st.textContent = res.body.message || '';
            st.style.color = res.ok ? 'var(--success)' : 'var(--danger)';
        });
    });

    document.getElementById('logoForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var st = document.getElementById('logoStatus');
        var fd = new FormData();
        fd.append('logo', document.getElementById('logoFile').files[0]);
        Admin.api('super-admin/settings.php', { method: 'POST', body: fd }).then(function (res) {
            st.textContent = res.body.message || '';
            st.style.color = res.ok ? 'var(--success)' : 'var(--danger)';
            if (res.ok) location.reload();
        });
    });
})();
</script>
