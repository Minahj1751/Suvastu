<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'Site Settings & Branding';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>Site Settings &amp; Branding</h1><p>An empty field keeps the text built into the website.</p></div></div>
<div class="card narrow">
    <h3>Branding</h3>
    <form id="logoForm" enctype="multipart/form-data">
        <div class="form-group"><label for="logoFile">Upload Logo (JPG/PNG/WebP/GIF)</label>
            <input type="file" id="logoFile" accept="image/jpeg,image/png,image/webp,image/gif" required>
            <p class="hint">The header and footer are dark, so use a white or light logo with a transparent background.</p>
            <img id="logoPreview" class="preview-img dark" src="<?= asset('img/suvastu_logo.webp') ?>" alt="Current logo"></div>
        <button class="btn" type="submit">Upload Logo</button>
    </form>
</div>
<div class="card narrow">
    <h3>Global Content</h3>
    <form id="settingsForm">
        <fieldset><legend>Identity</legend>
        <div class="form-row">
        <div class="form-group"><label for="sName">Site Name</label><input type="text" id="sName" maxlength="120"></div>
        <div class="form-group"><label for="sTagline">Tagline</label><input type="text" id="sTagline" maxlength="200"></div>
        </div>
        <div class="form-group"><label for="sHeroTitle">Hero Title</label><textarea id="sHeroTitle" rows="2" maxlength="200"></textarea><p class="hint">One line per row, as on the Hero Media page.</p></div>
        <div class="form-group"><label for="sHeroSub">Hero Subtitle</label><textarea id="sHeroSub" rows="2" maxlength="300"></textarea></div>
        </fieldset>
        <fieldset><legend>Contact</legend>
        <div class="form-group"><label for="sCompany">Head office address</label><textarea id="sCompany" rows="3" maxlength="500"></textarea><p class="hint">One line per row. Replaces the office address from the admin Settings page.</p></div>
        <div class="form-row">
        <div class="form-group"><label for="sHours">Office hours</label><input type="text" id="sHours" maxlength="120" placeholder="Saturday – Thursday, 9:00 – 18:00"></div>
        <div class="form-group"><label for="sWa">WhatsApp number</label><input type="text" id="sWa" maxlength="30"><p class="hint">With country code, e.g. 8801XXXXXXXXX</p></div>
        </div>
        <div class="form-group"><label for="sMap">Google Maps embed URL</label><input type="url" id="sMap" maxlength="1000"><p class="hint">In Google Maps: Share → Embed a map, then copy only the address inside src="…".</p></div>
        </fieldset>
        <fieldset><legend>Statistics</legend>
        <div class="form-row">
        <div class="form-group"><label for="sFounded">Founded year</label><input type="text" id="sFounded" maxlength="4"></div>
        <div class="form-group"><label for="sYears">Years of practice</label><input type="text" id="sYears" maxlength="6"></div>
        </div>
        <div class="form-row">
        <div class="form-group"><label for="sProjects">Completed projects</label><input type="text" id="sProjects" maxlength="8"></div>
        <div class="form-group"><label for="sResidents">Happy residents (thousands)</label><input type="text" id="sResidents" maxlength="8"><p class="hint">10 is shown as 10K+</p></div>
        </div>
        </fieldset>
        <fieldset><legend>About page</legend>
        <div class="form-group"><label for="sAboutIntro">About — Introduction</label><textarea id="sAboutIntro" rows="3" maxlength="2000"></textarea></div>
        <div class="form-group"><label for="sAboutDo">About — What We Do</label><textarea id="sAboutDo" rows="3" maxlength="2000"></textarea></div>
        <div class="form-group"><label for="sAboutApproach">About — Our Approach</label><textarea id="sAboutApproach" rows="3" maxlength="2000"></textarea></div>
        <div class="form-row">
        <div class="form-group"><label for="sMdName">Managing Director — name</label><input type="text" id="sMdName" maxlength="120"></div>
        <div class="form-group"><label for="sMdRole">Managing Director — designation</label><input type="text" id="sMdRole" maxlength="160"></div>
        </div>
        <div class="form-group"><label for="sMdMsg">Managing Director — message</label><textarea id="sMdMsg" rows="4" maxlength="2000"></textarea></div>
        </fieldset>
        <fieldset><legend>Land Owner page</legend>
        <div class="form-group"><label for="sLandIntro">Land Owner page intro</label><textarea id="sLandIntro" rows="2" maxlength="1000"></textarea></div>
        </fieldset>
        <fieldset><legend>Social links</legend>
        <div class="form-row">
        <div class="form-group"><label for="sFb">Facebook URL</label><input type="url" id="sFb" maxlength="300"></div>
        <div class="form-group"><label for="sIg">Instagram URL</label><input type="url" id="sIg" maxlength="300"></div>
        </div>
        <div class="form-row">
        <div class="form-group"><label for="sYt">YouTube URL</label><input type="url" id="sYt" maxlength="300"></div>
        <div class="form-group"><label for="sLi">LinkedIn URL</label><input type="url" id="sLi" maxlength="300"></div>
        </div>
        </fieldset>
        <button class="btn" type="submit">Save Settings</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    // Form element => setting key
    var MAP = {
        sName: 'site_name',
        sTagline: 'tagline',
        sHeroTitle: 'hero_title',
        sHeroSub: 'hero_subtitle',
        sCompany: 'company_address',
        sHours: 'office_hours',
        sWa: 'whatsapp_number',
        sMap: 'map_embed_url',
        sFounded: 'founded_year',
        sYears: 'stat_years',
        sProjects: 'stat_projects',
        sResidents: 'stat_residents',
        sAboutIntro: 'about_intro',
        sAboutDo: 'about_what_we_do',
        sAboutApproach: 'about_approach',
        sMdName: 'about_md_name',
        sMdRole: 'about_md_designation',
        sMdMsg: 'about_md_message',
        sLandIntro: 'landowner_intro',
        sFb: 'social_facebook',
        sIg: 'social_instagram',
        sYt: 'social_youtube',
        sLi: 'social_linkedin'
    };
    var $ = function (id) { return document.getElementById(id); };
    var loaded = null;
    var form = $('settingsForm');
    form.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; });

    Admin.api('super-admin/settings.php').then(function (res) {
        if (!res.ok) { Admin.report(res); return; }
        loaded = res.body.data.settings;
        Object.keys(MAP).forEach(function (id) { $(id).value = loaded[MAP[id]] || ''; if ($(id).refreshCount) $(id).refreshCount(); });
        form.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = false; });
        if (loaded.logo_path) $('logoPreview').src = Admin.fileUrl(loaded.logo_path);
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
        Admin.busy(ev.submitter, Admin.api('super-admin/settings.php', { method: 'PATCH', body: body })).then(function (res) {
            if (Admin.report(res)) Object.assign(loaded, body);
        });
    });

    $('logoForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var fd = new FormData();
        fd.append('logo', $('logoFile').files[0]);
        Admin.busy(ev.submitter, Admin.api('super-admin/settings.php', { method: 'POST', body: fd })).then(function (res) {
            if (Admin.report(res)) { $('logoPreview').src = res.body.data.logo_url; $('logoForm').reset(); }
        });
    });
    Admin.previewFile($('logoFile'), $('logoPreview'));
})();
</script>
