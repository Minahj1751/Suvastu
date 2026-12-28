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
        <div class="md-cols">
        <div>
        <h4>MD Section 1 <span class="muted">(photo left, text right)</span></h4>
        <div class="form-group"><label for="sMdKicker">Eyebrow</label><input type="text" id="sMdKicker" maxlength="80"></div>
        <div class="form-group"><label for="sMdHead">Heading</label><input type="text" id="sMdHead" maxlength="160"></div>
        <div class="form-group"><label for="sMdName">Name</label><input type="text" id="sMdName" maxlength="120"></div>
        <div class="form-group"><label for="sMdRole">Designation</label><input type="text" id="sMdRole" maxlength="160"></div>
        <div class="form-group"><label for="sMdMsg">Message</label><textarea id="sMdMsg" rows="4" maxlength="2000"></textarea></div>
        <label class="check"><input type="checkbox" id="sMdShow"> Show MD Section 1 on the About page</label>
        </div>
        <div>
        <h4>MD Section 2 <span class="muted">(text left, photo right)</span></h4>
        <div class="form-group"><label for="sMd2Kicker">Eyebrow</label><input type="text" id="sMd2Kicker" maxlength="80"></div>
        <div class="form-group"><label for="sMd2Heading">Heading</label><input type="text" id="sMd2Heading" maxlength="160"></div>
        <div class="form-group"><label for="sMd2Name">Name</label><input type="text" id="sMd2Name" maxlength="120"></div>
        <div class="form-group"><label for="sMd2Role">Designation</label><input type="text" id="sMd2Role" maxlength="160"></div>
        <div class="form-group"><label for="sMd2Msg">Message</label><textarea id="sMd2Msg" rows="4" maxlength="2000"></textarea></div>
        <label class="check"><input type="checkbox" id="sMd2Show"> Show MD Section 2 on the About page</label>
        </div>
        </div>
        <p class="hint" style="margin-top:12px">Section photos are uploaded in the cards below (About — MD Section Photo / MD Section 2 Photo).</p>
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
<div class="card narrow">
    <h3>About — MD Section Photo</h3>
    <form id="mdPhotoForm" enctype="multipart/form-data">
        <div class="form-group"><label for="mdFile">Upload photo (JPG/PNG/WebP/GIF)</label>
            <input type="file" id="mdFile" accept="image/jpeg,image/png,image/webp,image/gif" required>
            <img id="mdPreview" class="preview-img dark" src="<?= asset('img/suvastu_logo.webp') ?>" alt="Current MD section photo"></div>
        <button class="btn" type="submit">Upload Photo</button>
        <button class="btn btn-outline" type="button" id="mdRemove">Remove photo</button>
    </form>
</div>
<div class="card narrow">
    <h3>About — MD Section 2 Photo</h3>
    <form id="md2PhotoForm" enctype="multipart/form-data">
        <div class="form-group"><label for="md2File">Upload photo (JPG/PNG/WebP/GIF)</label>
            <input type="file" id="md2File" accept="image/jpeg,image/png,image/webp,image/gif" required>
            <img id="md2Preview" class="preview-img dark" src="<?= asset('img/suvastu_logo.webp') ?>" alt="Current MD section 2 photo"></div>
        <button class="btn" type="submit">Upload Photo</button>
        <button class="btn btn-outline" type="button" id="md2Remove">Remove photo</button>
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
        sMdKicker: 'about_md_eyebrow',
        sMdHead: 'about_md_heading',
        sMdName: 'about_md_name',
        sMdRole: 'about_md_designation',
        sMdMsg: 'about_md_message',
        sMd2Kicker: 'about_md2_eyebrow',
        sMd2Heading: 'about_md2_heading',
        sMd2Name: 'about_md2_name',
        sMd2Role: 'about_md2_designation',
        sMd2Msg: 'about_md2_message',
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
        $('sMdShow').checked = loaded.about_md_show !== '0';
        $('sMd2Show').checked = loaded.about_md2_show !== '0';
        if (loaded.about_md2_image) $('md2Preview').src = Admin.fileUrl(loaded.about_md2_image);
        if (loaded.about_md_image) $('mdPreview').src = Admin.fileUrl(loaded.about_md_image);
    });

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        // Only what changed is sent, so untouched settings keep their built-in defaults
        var body = {};
        Object.keys(MAP).forEach(function (id) {
            var v = $(id).value.trim();
            if (v !== String(loaded[MAP[id]] || '').replace(/\r\n/g, '\n').trim()) body[MAP[id]] = v;
        });
        [['sMdShow', 'about_md_show'], ['sMd2Show', 'about_md2_show']].forEach(function (pair) {
            var showV = $(pair[0]).checked ? '1' : '0';
            var origShow = loaded[pair[1]] == null || loaded[pair[1]] === '' ? '1' : loaded[pair[1]];
            if (showV !== origShow) body[pair[1]] = showV;
        });
        if (!Object.keys(body).length) { Admin.toast('Nothing has changed yet.'); return; }
        Admin.busy(ev.submitter, Admin.api('super-admin/settings.php', { method: 'PATCH', body: body })).then(function (res) {
            if (Admin.report(res)) Object.assign(loaded, body);
        });
    });

    function mdPhotoHandlers(formId, fileId, previewId, removeId, field, key) {
        $(formId).addEventListener('submit', function (ev) {
            ev.preventDefault();
            var fd = new FormData();
            fd.append(field, $(fileId).files[0]);
            Admin.busy(ev.submitter, Admin.api('super-admin/settings.php', { method: 'POST', body: fd })).then(function (res) {
                if (Admin.report(res)) { $(previewId).src = res.body.data.image_url; $(formId).reset(); }
            });
        });
        $(removeId).addEventListener('click', function () {
            Admin.ask({ title: 'Remove the MD section photo?', text: 'The section will show the logo fallback until a new photo is uploaded.', action: 'Remove', danger: true }).then(function (yes) {
                if (!yes) return;
                var body = {}; body[key] = '';
                Admin.busy($(removeId), Admin.api('super-admin/settings.php', { method: 'PATCH', body: body })).then(function (res) {
                    if (Admin.report(res)) { loaded[key] = ''; $(previewId).src = window.SUVASTU.baseUrl + '/assets/img/suvastu_logo.webp'; }
                });
            });
        });
    }
    mdPhotoHandlers('mdPhotoForm', 'mdFile', 'mdPreview', 'mdRemove', 'md_image', 'about_md_image');
    mdPhotoHandlers('md2PhotoForm', 'md2File', 'md2Preview', 'md2Remove', 'md2_image', 'about_md2_image');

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
