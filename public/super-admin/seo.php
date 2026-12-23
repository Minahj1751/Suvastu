<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_SUPER], false);
$pageTitle = 'SEO & Analytics';
// What each page uses while its field is empty (read from the page itself)
$defaults = [];
foreach (SeoService::PAGES as $key => [$file]) {
    $html = (string)file_get_contents(SUVASTU_PUBLIC . '/' . $file);
    preg_match('#<title>(.*?)</title>#s', $html, $t);
    preg_match('#<meta name="description" content="([^"]*)"#', $html, $d);
    $defaults[$key] = [html_entity_decode($t[1] ?? '', ENT_QUOTES, 'UTF-8'), html_entity_decode($d[1] ?? '', ENT_QUOTES, 'UTF-8')];
}
$builtIn = require SUVASTU_APP . '/config/redirects.php';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>SEO &amp; Analytics</h1><p>Titles and descriptions for search results. Project pages have their own fields in Manage Projects.</p></div>
    <div class="actions"><a class="btn btn-outline" href="<?= url('sitemap.xml') ?>" target="_blank" rel="noopener">View sitemap</a><a class="btn btn-outline" href="<?= url('robots.txt') ?>" target="_blank" rel="noopener">View robots.txt</a></div></div>
<?php if (SeoService::isNoindex()): ?><div class="alert alert-info">This copy is hidden from search engines (<code>SEO_NOINDEX=true</code> in .env) and analytics are off. Set it to <code>false</code> on the main domain.</div><?php endif; ?>
<form id="settingsForm">
<div class="card narrow">
    <h3>Pages</h3>
    <p class="muted" style="margin-bottom:20px">The grey text is what the page uses while the field is empty.</p>
        <fieldset data-page="home"><legend>Home <span class="muted mono" style="font-weight:400">/</span></legend>
        <div class="form-group"><label for="t_home">Page title</label><input type="text" id="t_home" maxlength="190"></div>
        <div class="form-group"><label for="d_home">Meta description</label><textarea id="d_home" rows="2" maxlength="300"></textarea></div>
        </fieldset>
        <fieldset data-page="projects"><legend>Projects <span class="muted mono" style="font-weight:400">/projects.html</span></legend>
        <div class="form-group"><label for="t_projects">Page title</label><input type="text" id="t_projects" maxlength="190"></div>
        <div class="form-group"><label for="d_projects">Meta description</label><textarea id="d_projects" rows="2" maxlength="300"></textarea></div>
        </fieldset>
        <fieldset data-page="studio"><legend>Studio <span class="muted mono" style="font-weight:400">/studio.html</span></legend>
        <div class="form-group"><label for="t_studio">Page title</label><input type="text" id="t_studio" maxlength="190"></div>
        <div class="form-group"><label for="d_studio">Meta description</label><textarea id="d_studio" rows="2" maxlength="300"></textarea></div>
        </fieldset>
        <fieldset data-page="landmark"><legend>Landmark <span class="muted mono" style="font-weight:400">/landmark.html</span></legend>
        <div class="form-group"><label for="t_landmark">Page title</label><input type="text" id="t_landmark" maxlength="190"></div>
        <div class="form-group"><label for="d_landmark">Meta description</label><textarea id="d_landmark" rows="2" maxlength="300"></textarea></div>
        </fieldset>
        <fieldset data-page="about"><legend>About <span class="muted mono" style="font-weight:400">/about.html</span></legend>
        <div class="form-group"><label for="t_about">Page title</label><input type="text" id="t_about" maxlength="190"></div>
        <div class="form-group"><label for="d_about">Meta description</label><textarea id="d_about" rows="2" maxlength="300"></textarea></div>
        </fieldset>
        <fieldset data-page="contact"><legend>Contact <span class="muted mono" style="font-weight:400">/contact.html</span></legend>
        <div class="form-group"><label for="t_contact">Page title</label><input type="text" id="t_contact" maxlength="190"></div>
        <div class="form-group"><label for="d_contact">Meta description</label><textarea id="d_contact" rows="2" maxlength="300"></textarea></div>
        </fieldset>
        <fieldset data-page="landowner"><legend>Land Owner <span class="muted mono" style="font-weight:400">/land-owner.html</span></legend>
        <div class="form-group"><label for="t_landowner">Page title</label><input type="text" id="t_landowner" maxlength="190"></div>
        <div class="form-group"><label for="d_landowner">Meta description</label><textarea id="d_landowner" rows="2" maxlength="300"></textarea></div>
        </fieldset>
</div>
<div class="card narrow">
    <h3>Google and Meta</h3>
        <div class="form-row">
        <div class="form-group"><label for="gaId">Google Analytics 4 measurement ID</label><input type="text" id="gaId" maxlength="20" placeholder="G-XXXXXXXXXX"></div>
        <div class="form-group"><label for="gtmId">Google Tag Manager container ID</label><input type="text" id="gtmId" maxlength="20" placeholder="GTM-XXXXXXX"></div>
        </div>
    <p class="hint muted" style="margin:-6px 0 18px">Use one or the other for Analytics. With both filled in, visits are counted twice if the GTM container also loads GA4.</p>
        <div class="form-row">
        <div class="form-group"><label for="pxId">Meta Pixel ID</label><input type="text" id="pxId" maxlength="20" placeholder="Digits only"></div>
        <div class="form-group"><label for="gsv">Search Console verification code</label><input type="text" id="gsv" maxlength="120"><p class="hint">Only the content="…" value of the HTML tag.</p></div>
        </div>
</div>
<div class="card narrow">
    <h3>Redirects (301)</h3>
    <p class="muted" style="margin-bottom:16px"><?= count($builtIn) ?> addresses from the old WordPress website are already covered in <code>app/config/redirects.php</code>. Add more here, one per line.</p>
        <div class="form-group"><label for="redirects">Extra redirects</label><textarea id="redirects" rows="6" maxlength="20000" placeholder="/old-page => /about.html"></textarea><p class="hint">Old address, then =&gt;, then the new one. Example: <code>/old-page =&gt; /about.html</code></p></div>
</div>
<button class="btn" type="submit">Save Settings</button>
</form>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    // Form element => setting key
    var MAP = {
        t_home: 'seo_title_home',
        d_home: 'meta_description_home',
        t_projects: 'seo_title_projects',
        d_projects: 'seo_desc_projects',
        t_studio: 'seo_title_studio',
        d_studio: 'seo_desc_studio',
        t_landmark: 'seo_title_landmark',
        d_landmark: 'seo_desc_landmark',
        t_about: 'seo_title_about',
        d_about: 'seo_desc_about',
        t_contact: 'seo_title_contact',
        d_contact: 'seo_desc_contact',
        t_landowner: 'seo_title_landowner',
        d_landowner: 'seo_desc_landowner',
        gaId: 'ga_measurement_id',
        gtmId: 'gtm_id',
        pxId: 'meta_pixel_id',
        gsv: 'google_site_verification',
        redirects: 'seo_redirects'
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

    var DEFAULTS = <?= json_encode($defaults, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    Object.keys(DEFAULTS).forEach(function (k) {
        $('t_' + k).placeholder = DEFAULTS[k][0];
        $('d_' + k).placeholder = DEFAULTS[k][1];
        Admin.counter($('t_' + k), 60);
        Admin.counter($('d_' + k), 160);
    });
})();
</script>
