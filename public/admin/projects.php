<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Projects';
$editId = (int)($_GET['edit'] ?? 0);
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head">
    <div><h1>Projects</h1></div>
    <button type="button" class="btn" id="newBtn">Add Project</button>
</div>

<div class="card" id="formCard" hidden>
    <div class="card-head"><h3 id="formTitle">Add Project</h3><a href="<?= url('admin/projects.php') ?>" class="btn btn-outline btn-sm" id="pCancel">Close</a></div>
    <form id="projectForm" enctype="multipart/form-data" novalidate>
        <input type="hidden" id="pId" value="<?= $editId ?: '' ?>">
        <fieldset>
            <legend>Project Highlights</legend>
            <div class="form-row">
                <div class="form-group"><label for="pName">Project Name *</label><input type="text" id="pName" required maxlength="190" placeholder="e.g. Mir House"><p class="hint">Without “Suvastu” — the website adds it.</p></div>
                <div class="form-group"><label for="pLocation">Location *</label><input type="text" id="pLocation" required maxlength="190" placeholder="e.g. Bashundhara Block K, Dhaka"></div>
                <div class="form-group"><label for="pCategory">Category *</label>
                    <select id="pCategory" required>
                        <option value="">Select…</option>
                        <option value="residential">Residential</option>
                        <option value="commercial">Commercial</option>
                        <option value="residential_commercial">Residential-cum-Commercial</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="pBuildingType">Building Type</label><input type="text" id="pBuildingType" maxlength="255" placeholder="e.g. G+8 Storied Residential Building"></div>
                <div class="form-group"><label for="pFacing">Facing</label><input type="text" id="pFacing" maxlength="255" placeholder="e.g. North Facing"></div>
                <div class="form-group"><label for="pLandSize">Land Size</label><input type="text" id="pLandSize" maxlength="255" placeholder="e.g. 5 Katha"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="pApartmentSize">Apartment Size</label><input type="text" id="pApartmentSize" maxlength="255" placeholder="e.g. 2095 Sft"></div>
                <div class="form-group"><label for="pBedrooms">Bedrooms</label><input type="text" id="pBedrooms" maxlength="100" placeholder="e.g. 4"></div>
                <div class="form-group"><label for="pBathrooms">Bathrooms</label><input type="text" id="pBathrooms" maxlength="100" placeholder="e.g. 4"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="pBalconies">Balconies</label><input type="text" id="pBalconies" maxlength="100" placeholder="e.g. 3"></div>
                <div class="form-group"><label for="pAvailableFloors">Available Floors</label><input type="text" id="pAvailableFloors" maxlength="2000" placeholder="e.g. 2nd, 3rd, 5th &amp; 6th Floor"></div>
                <div class="form-group"><label for="pExpectedHandover">Expected Handover</label><input type="text" id="pExpectedHandover" maxlength="100" placeholder="e.g. 2029"></div>
            </div>
            <div class="form-group"><label for="pMapUrl">Google Maps Embed</label><input type="text" id="pMapUrl" maxlength="2000" placeholder="Paste a Google Maps embed URL or the copied iframe code"><p class="hint">Paste either the embed URL or Google Maps’ iframe code. Only its validated URL is saved.</p>
                <div class="map-preview" id="pMapPreview" hidden></div></div>
        </fieldset>
        <fieldset>
            <legend>Basics</legend>
            <div class="form-row">
                <div class="form-group"><label for="pStage">Status *</label>
                    <select id="pStage" required>
                        <option value="">Select…</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="upcoming">Upcoming</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="form-group"><label for="pPublished">Publish</label>
                    <select id="pPublished"><option value="0">Draft (hidden)</option><option value="1">Published</option></select>
                </div>
            </div>
        </fieldset>
        <fieldset>
            <legend>Text</legend>
            <div class="form-group"><label for="pShort">Short Description *</label><input type="text" id="pShort" required maxlength="500"><p class="hint">Shown on project cards.</p></div>
            <div class="form-group"><label for="pTagline">Tagline</label><input type="text" id="pTagline" maxlength="300"><p class="hint">Large line at the top of the project page.</p></div>
            <div class="form-group"><label for="pDesc">Full Description</label><textarea id="pDesc" rows="5" maxlength="20000"></textarea></div>
        </fieldset>
        <fieldset>
            <legend>Files</legend>
            <div class="form-row">
                <div class="form-group"><label for="pCover">Cover Image</label><input type="file" id="pCover" accept="image/jpeg,image/png,image/webp,image/gif">
                    <p class="hint">Square images fill the card. Other shapes are shown whole on a light background.</p>
                    <img id="pCoverPreview" class="preview-img" alt="Cover preview" hidden></div>
                <div class="form-group"><label for="pBrochure">Brochure (PDF)</label><input type="file" id="pBrochure" accept="application/pdf,.pdf">
                    <p class="hint" id="pBrochureCurrent"></p></div>
            </div>
            <div class="form-group"><label for="pFloorPlans">Floor Plan Images</label><input type="file" id="pFloorPlans" accept="image/jpeg,image/png,image/webp" multiple>
                <p class="hint">Choose multiple JPG, PNG or WebP files. Floor plans stay separate from the project gallery.</p>
                <div id="pFloorPlanCurrent" class="media-grid"></div>
                <div id="pFloorPlanSelected" class="media-grid"></div>
            </div>
            <p class="hint muted" style="margin-bottom:18px">This server accepts files up to <?= e(ini_get('upload_max_filesize')) ?> each.</p>
        </fieldset>
        <fieldset>
            <legend>Search engines (optional)</legend>
            <div class="serp" aria-live="polite"><div class="u" id="serpUrl"></div><div class="t" id="serpTitle"></div><div class="d" id="serpDesc"></div></div>
            <div class="form-group"><label for="pMetaTitle">Page title</label><input type="text" id="pMetaTitle" maxlength="190"><p class="hint">Leave empty to use “Suvastu [project name] — [site name]”.</p></div>
            <div class="form-group"><label for="pMetaDesc">Meta description</label><textarea id="pMetaDesc" rows="2" maxlength="300"></textarea><p class="hint">Leave empty to use the description above.</p></div>
        </fieldset>
        <div class="form-foot">
            <button type="submit" class="btn" id="pSubmit">Save Project</button>
            <button type="button" class="btn btn-outline" id="pImages" hidden>Gallery images</button>
        </div>
    </form>
</div>

<div class="card" id="galleryCard" hidden>
    <div class="card-head"><h3>Gallery Images — <span id="galleryName"></span></h3><button type="button" class="btn btn-outline btn-sm" id="galleryClose">Close</button></div>
    <form id="imageForm" enctype="multipart/form-data" class="toolbar">
        <input type="file" id="gImage" accept="image/jpeg,image/png,image/webp,image/gif" multiple required aria-label="Images">
        <input type="text" id="gAlt" placeholder="Alt text for all images (optional)" maxlength="190" aria-label="Alt text for all images">
        <button class="btn" type="submit">Upload Images</button>
    </form>
    <div id="galleryList"></div>
</div>

<div class="card flush">
    <div class="toolbar">
        <select id="fCategory" aria-label="Category"><option value="">All categories</option><option value="residential">Residential</option><option value="commercial">Commercial</option><option value="residential_commercial">Mixed</option></select>
        <select id="fStatus" aria-label="Status"><option value="">All statuses</option><option value="ongoing">Ongoing</option><option value="upcoming">Upcoming</option><option value="completed">Completed</option></select>
        <select id="fPublished" aria-label="State"><option value="">Any state</option><option value="1">Published</option><option value="0">Draft</option></select>
        <span class="spacer"></span>
        <span id="bulkBar" class="actions" hidden><span class="muted" id="bulkCount"></span>
            <button type="button" class="btn btn-outline btn-sm" data-bulk="1">Publish</button>
            <button type="button" class="btn btn-outline btn-sm" data-bulk="0">Unpublish</button></span>
        <button type="button" class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
    </div>
    <div class="table-wrap">
    <table class="data" id="projectsTable">
        <thead><tr><th><input type="checkbox" id="selAll" aria-label="Select all projects"></th><th>Name</th><th>Category</th><th>Status</th><th>Location</th><th>State</th><th></th></tr></thead>
        <tbody></tbody>
    </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = Admin.esc;
    var pageUrl = '<?= url('admin/projects.php') ?>';
    var siteBase = <?= json_encode(absolute_base() . '/project/', JSON_UNESCAPED_SLASHES) ?>;
    var tbody = document.querySelector('#projectsTable tbody');
    var gallery = { id: 0 };
    var slug = '';
    // API field => form element
    var FIELDS = { name: 'pName', location_name: 'pLocation', category: 'pCategory', status: 'pStage', short_description: 'pShort', tagline: 'pTagline',
        description: 'pDesc', is_published: 'pPublished', meta_title: 'pMetaTitle', meta_description: 'pMetaDesc',
        building_type: 'pBuildingType', facing: 'pFacing', land_size: 'pLandSize', apartment_size: 'pApartmentSize',
        bedrooms: 'pBedrooms', bathrooms: 'pBathrooms', balconies: 'pBalconies', available_floors: 'pAvailableFloors',
        expected_handover: 'pExpectedHandover', google_map_embed_url: 'pMapUrl' };
    var CAT = { residential: 'Residential', commercial: 'Commercial', residential_commercial: 'Mixed' };
    var cap = function (s) { return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; };
    var thumb = function (p) { return p ? (p.indexOf('assets/') === 0 ? window.SUVASTU.baseUrl + '/' + p : Admin.fileUrl(p, 480)) : ''; };
    var floorPlanObjectUrls = [];

    function validMapEmbedUrl(value) {
        try {
            var u = new URL(value);
            if (u.protocol !== 'https:' || u.username || u.password || u.port || u.hash) return false;
            if ((u.hostname === 'www.google.com' || u.hostname === 'google.com')
                && u.search && /^\/maps\/embed(?:\/v1\/(?:place|view|directions|search|streetview))?\/?$/.test(u.pathname)) return true;
            return u.hostname === 'maps.google.com' && u.pathname === '/maps' && u.searchParams.get('output') === 'embed';
        } catch (e) { return false; }
    }

    function mapEmbedSource(value) {
        var match = value.match(/^\s*<iframe\b[^>]*\bsrc\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+))[^>]*>\s*(?:<\/iframe\s*>)?\s*$/i);
        var source = match ? (match[1] || match[2] || match[3] || '') : value.trim();
        source = source.replace(/&amp;/gi, '&');
        return validMapEmbedUrl(source) ? source : '';
    }

    function updateMapPreview() {
        var value = mapEmbedSource($('pMapUrl').value);
        var preview = $('pMapPreview');
        if (!value) {
            preview.hidden = true;
            preview.innerHTML = '';
            return;
        }
        preview.innerHTML = '<iframe title="Google Maps preview" src="' + esc(value) + '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" sandbox="allow-scripts allow-same-origin allow-popups allow-forms" allowfullscreen></iframe>';
        preview.hidden = false;
    }

    function clearFloorPlanPreviews() {
        floorPlanObjectUrls.forEach(function (url) { URL.revokeObjectURL(url); });
        floorPlanObjectUrls = [];
    }

    function renderFloorPlanImages(images) {
        var current = $('pFloorPlanCurrent');
        images = images || [];
        current.innerHTML = images.length ? images.map(function (image, index) {
            var legacy = image.id == null;
            return '<label class="media-item"><div class="thumb"><img src="' + esc(Admin.fileUrl(image.image_path)) +
                '" alt="Saved floor plan ' + (index + 1) + '"></div><span class="name">Saved floor plan ' + (index + 1) + '</span>' +
                '<span class="row"><input type="checkbox" data-floor-plan-remove="' + (legacy ? 'legacy' : esc(image.id)) + '"> Remove</span></label>';
        }).join('') : '<p class="muted">No saved floor plan images.</p>';
    }

    function renderSelectedFloorPlans() {
        clearFloorPlanPreviews();
        var files = $('pFloorPlans').files;
        $('pFloorPlanSelected').innerHTML = Array.prototype.map.call(files, function (file, index) {
            var url = URL.createObjectURL(file);
            floorPlanObjectUrls.push(url);
            return '<div class="media-item"><div class="thumb"><img src="' + esc(url) + '" alt="Selected floor plan ' + (index + 1) + '"></div>' +
                '<span class="name">' + esc(file.name) + '</span></div>';
        }).join('');
    }

    /* ---- List ---- */
    function loadProjects() {
        var q = new URLSearchParams();
        if ($('fCategory').value) q.set('category', $('fCategory').value);
        if ($('fStatus').value) q.set('status', $('fStatus').value);
        if ($('fPublished').value !== '') q.set('published', $('fPublished').value);
        return Admin.api('admin/projects/index.php?' + q).then(function (res) {
            if (!res.ok) { tbody.innerHTML = Admin.row(7, res.body.message || 'Failed to load.'); return; }
            var rows = res.body.data.projects;
            tbody.innerHTML = rows.length ? rows.map(function (p) {
                return '<tr>' +
                    '<td data-label="Select"><input type="checkbox" class="sel" value="' + p.id + '" aria-label="Select ' + esc(p.name) + '"></td>' +
                    '<td class="wide"><div class="cell-main">' + (p.cover_image ? '<img class="cell-thumb" src="' + esc(thumb(p.cover_image)) + '" alt="" loading="lazy">' : '<span class="cell-thumb"></span>') +
                        '<div><strong>' + esc(p.name) + '</strong><span class="muted mono">' + esc(p.slug) + '</span></div></div></td>' +
                    '<td data-label="Category">' + esc(CAT[p.category] || p.category) + '</td>' +
                    '<td data-label="Status"><span class="badge-status badge-' + esc(p.status) + '">' + esc(cap(p.status)) + '</span></td>' +
                    '<td data-label="Location">' + esc(p.location_name) + '</td>' +
                    '<td data-label="State">' + (p.is_published == 1 ? '<span class="badge-status badge-active">Published</span>' : '<span class="badge-status badge-draft">Draft</span>') + '</td>' +
                    '<td><div class="actions">' +
                        '<button type="button" class="btn btn-sm btn-outline" data-edit="' + p.id + '">Edit</button>' +
                        '<button type="button" class="btn btn-sm btn-outline" data-gallery="' + p.id + '" data-name="' + esc(p.name) + '">Images</button>' +
                        '<button type="button" class="btn btn-sm btn-danger" data-del="' + p.id + '" data-name="' + esc(p.name) + '">Delete</button></div></td>' +
                '</tr>';
            }).join('') : Admin.row(7, 'No projects match. Clear the filters or add a project.');
            $('selAll').checked = false;
            syncBulk();
        });
    }

    tbody.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) return;
        if (b.dataset.edit) edit(+b.dataset.edit);
        if (b.dataset.gallery) loadGallery(+b.dataset.gallery, b.dataset.name);
        if (b.dataset.del) Admin.ask({ title: 'Delete ' + b.dataset.name + '?', text: 'The project, its gallery images, floor plan and brochure are deleted. This cannot be undone.', action: 'Delete project', danger: true }).then(function (yes) {
            if (!yes) return;
            Admin.busy(b, Admin.api('admin/projects/item.php?id=' + b.dataset.del, { method: 'DELETE' })).then(function (res) { Admin.report(res); loadProjects(); });
        });
    });

    /* ---- Bulk publish / unpublish ---- */
    function selected() { return Array.prototype.map.call(tbody.querySelectorAll('.sel:checked'), function (c) { return c.value; }); }
    function syncBulk() { var n = selected().length; $('bulkBar').hidden = !n; $('bulkCount').textContent = n + ' selected'; }
    tbody.addEventListener('change', syncBulk);
    $('selAll').onchange = function () { tbody.querySelectorAll('.sel').forEach(function (c) { c.checked = $('selAll').checked; }); syncBulk(); };
    document.querySelectorAll('[data-bulk]').forEach(function (b) {
        b.onclick = function () {
            var ids = selected();
            Admin.busy(b, Promise.all(ids.map(function (id) {
                return Admin.api('admin/projects/item.php?id=' + id, { method: 'PATCH', body: { is_published: b.dataset.bulk } });
            }))).then(function (all) {
                var bad = all.filter(function (r) { return !r.ok; });
                if (bad.length) Admin.report(bad[0]);
                else Admin.toast(ids.length + (b.dataset.bulk === '1' ? ' published.' : ' moved to draft.'));
                loadProjects();
            });
        };
    });
    ['fCategory', 'fStatus', 'fPublished'].forEach(function (id) { $(id).onchange = loadProjects; });
    $('reloadBtn').onclick = function () { Admin.busy(this, loadProjects()); };

    /* ---- Create / edit ---- */
    function openForm(p) {
        clearFloorPlanPreviews();
        $('projectForm').reset();
        Admin.clearErrors(FIELDS);
        $('pId').value = p ? p.id : '';
        slug = p ? p.slug : '';
        if (p) Object.keys(FIELDS).forEach(function (k) { $(FIELDS[k]).value = p[k] == null ? '' : String(p[k]); });
        $('formTitle').textContent = p ? 'Edit ' + p.name : 'Add Project';
        $('pSubmit').textContent = p ? 'Update Project' : 'Save Project';
        $('pImages').hidden = !p;
        var img = $('pCoverPreview');
        img.hidden = !(p && p.cover_image);
        if (p && p.cover_image) img.src = thumb(p.cover_image);
        renderFloorPlanImages(p && p.floor_plan_images ? p.floor_plan_images : []);
        $('pFloorPlanSelected').innerHTML = '';
        $('pBrochureCurrent').innerHTML = p && p.brochure_path
            ? '<a href="' + esc(Admin.fileUrl(p.brochure_path)) + '" target="_blank" rel="noopener">View current PDF</a> — upload a new file to replace it' : '';
        updateMapPreview();
        ['pMetaTitle', 'pMetaDesc'].forEach(function (id) { $(id).refreshCount(); });
        serp();
        $('formCard').hidden = false;
        $('formCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        history.replaceState(null, '', pageUrl + (p ? '?edit=' + p.id : ''));
    }
    function closeForm() {
        clearFloorPlanPreviews();
        $('formCard').hidden = true;
        history.replaceState(null, '', pageUrl);
    }
    function edit(id) {
        Admin.api('admin/projects/item.php?id=' + id).then(function (res) { if (res.ok) openForm(res.body.data.project); else Admin.report(res); });
    }
    $('newBtn').onclick = function () { openForm(null); $('pName').focus({ preventScroll: true }); };
    $('pCancel').onclick = function (e) { e.preventDefault(); closeForm(); };
    $('pImages').onclick = function () { loadGallery(+$('pId').value, $('pName').value); };
    Admin.previewFile($('pCover'), $('pCoverPreview'));
    $('pFloorPlans').addEventListener('change', renderSelectedFloorPlans);
    $('pMapUrl').addEventListener('input', updateMapPreview);
    Admin.counter($('pMetaTitle'), 60);
    Admin.counter($('pMetaDesc'), 160);

    function serp() {
        $('serpUrl').textContent = siteBase + (slug || 'created-when-you-save');
        $('serpTitle').textContent = $('pMetaTitle').value || 'Suvastu ' + ($('pName').value || '…') + ' — Suvastu Real Estate';
        $('serpDesc').textContent = ($('pMetaDesc').value || $('pDesc').value || $('pShort').value).slice(0, 160);
    }
    $('projectForm').addEventListener('input', serp);

    $('projectForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        Admin.clearErrors(FIELDS);
        var fd = new FormData();
        Object.keys(FIELDS).forEach(function (k) { fd.append(k, $(FIELDS[k]).value); });
        if ($('pCover').files[0]) fd.append('cover_image', $('pCover').files[0]);
        if ($('pBrochure').files[0]) fd.append('brochure', $('pBrochure').files[0]);
        var floorPlanFiles = $('pFloorPlans').files;
        for (var i = 0; i < floorPlanFiles.length; i++) fd.append('floor_plan_images[]', floorPlanFiles[i]);
        $('pFloorPlanCurrent').querySelectorAll('[data-floor-plan-remove]:checked').forEach(function (checkbox) {
            if (checkbox.dataset.floorPlanRemove === 'legacy') fd.append('remove_legacy_floor_plan', '1');
            else fd.append('remove_floor_plan_ids[]', checkbox.dataset.floorPlanRemove);
        });
        var id = +$('pId').value;
        // Multipart requires POST — PHP does not populate $_POST/$_FILES for PATCH.
        Admin.busy($('pSubmit'), Admin.api(id ? 'admin/projects/item.php?id=' + id : 'admin/projects/index.php', { method: 'POST', body: fd })).then(function (res) {
            if (!res.ok && res.body.errors) { Admin.fieldErrors(FIELDS, res.body.errors); return; }
            if (!Admin.report(res)) return;
            loadProjects();
            edit(res.body.data.id);
        });
    });

    /* ---- Gallery ---- */
    function loadGallery(id, name) {
        gallery.id = id;
        $('galleryName').textContent = name || '#' + id;
        $('galleryCard').hidden = false;
        $('galleryCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        return refreshGallery();
    }
    function refreshGallery() {
        var list = $('galleryList');
        return Admin.api('admin/projects/item.php?id=' + gallery.id).then(function (res) {
            if (!res.ok) { list.innerHTML = '<p class="muted">' + esc(res.body.message) + '</p>'; return; }
            var imgs = res.body.data.project.images || [];
            list.innerHTML = imgs.length ? '<div class="media-grid">' + imgs.map(function (im) {
                return '<div class="media-item"><div class="thumb"><img src="' + esc(Admin.fileUrl(im.image_path, 480)) + '" alt="' + esc(im.alt_text) + '" loading="lazy"></div>' +
                    '<span class="name">' + (im.alt_text ? esc(im.alt_text) : 'No alt text') + '</span>' +
                    '<button type="button" class="btn btn-sm btn-danger" data-img="' + im.id + '">Remove</button></div>';
            }).join('') + '</div>' : '<p class="muted">No gallery images yet. Choose one or more files above.</p>';
        });
    }
    $('galleryClose').onclick = function () { $('galleryCard').hidden = true; };
    $('galleryList').addEventListener('click', function (e) {
        var b = e.target.closest('[data-img]');
        if (!b) return;
        Admin.ask({ title: 'Remove this image?', text: 'The file is deleted from the server.', action: 'Remove image', danger: true }).then(function (yes) {
            if (!yes) return;
            Admin.busy(b, Admin.api('admin/projects/image-delete.php?id=' + b.dataset.img + '&project_id=' + gallery.id, { method: 'DELETE' })).then(function (res) { Admin.report(res); refreshGallery(); });
        });
    });
    $('imageForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var files = $('gImage').files;
        if (!gallery.id || !files.length) return;
        var fd = new FormData();
        for (var i = 0; i < files.length; i++) fd.append('images[]', files[i]);
        fd.append('alt_text', $('gAlt').value);
        Admin.busy(ev.submitter, Admin.api('admin/projects/images.php?project_id=' + gallery.id, { method: 'POST', body: fd })).then(function (res) {
            if (!Admin.report(res)) return;
            $('imageForm').reset();
            refreshGallery();
        });
    });

    tbody.innerHTML = '<tr><td colspan="7"><div class="skeleton"></div></td></tr>';
    loadProjects();
    if (+$('pId').value) edit(+$('pId').value);
})();
</script>
