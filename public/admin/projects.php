<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Projects';
$editId = (int)($_GET['edit'] ?? 0);
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>Projects</h1>

<div class="card">
    <h3 id="formTitle"><?= $editId ? 'Edit Project' : 'Add Project' ?></h3>
    <form id="projectForm" enctype="multipart/form-data">
        <input type="hidden" id="pId" value="<?= $editId ?>">
        <div class="form-row">
            <div class="form-group"><label>Project Name *</label><input type="text" id="pName" required maxlength="190"></div>
            <div class="form-group"><label>Location *</label><input type="text" id="pLocation" required maxlength="190" placeholder="e.g. Dhanmondi, Dhaka"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Category *</label>
                <select id="pCategory" required>
                    <option value="">Select…</option>
                    <option value="residential">Residential</option>
                    <option value="commercial">Commercial</option>
                    <option value="residential_commercial">Residential-cum-Commercial</option>
                </select>
            </div>
            <div class="form-group"><label>Status *</label>
                <select id="pStatus" required>
                    <option value="">Select…</option>
                    <option value="ongoing">Ongoing</option>
                    <option value="upcoming">Upcoming</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Short Description *</label><input type="text" id="pShort" required maxlength="500"></div>
        <div class="form-group"><label>Full Description</label><textarea id="pDesc" rows="4" maxlength="20000"></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Cover Image</label><input type="file" id="pCover" accept="image/jpeg,image/png,image/webp,image/gif"></div>
            <div class="form-group"><label>Brochure (PDF)</label><input type="file" id="pBrochure" accept="application/pdf,.pdf"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Publish</label>
                <select id="pPublished"><option value="0">Draft (hidden)</option><option value="1">Published</option></select>
            </div>
            <div class="form-group" id="pBrochureCurrentWrap" style="display:none"><label>Current brochure</label><div id="pBrochureCurrent"></div></div>
        </div>
        <button type="submit" class="btn btn-primary" id="pSubmit">Save Project</button>
        <span id="pStatus" class="muted" style="margin-left:.75rem"></span>
        <a href="<?= url('admin/projects.php') ?>" id="pCancel" style="display:none;margin-left:.75rem">Cancel edit</a>
    </form>
</div>

<div class="card">
    <div class="toolbar">
        <select id="fCategory"><option value="">All categories</option><option value="residential">Residential</option><option value="commercial">Commercial</option><option value="residential_commercial">Mixed</option></select>
        <select id="fStatus"><option value="">All statuses</option><option value="ongoing">Ongoing</option><option value="upcoming">Upcoming</option><option value="completed">Completed</option></select>
        <select id="fPublished"><option value="">Any state</option><option value="1">Published</option><option value="0">Draft</option></select>
        <span class="spacer"></span>
        <button class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
    </div>
    <table class="data" id="projectsTable">
        <thead><tr><th></th><th>Name</th><th>Category</th><th>Status</th><th>Location</th><th>State</th><th>Actions</th></tr></thead>
        <tbody><tr><td colspan="7" class="muted">Loading…</td></tr></tbody>
    </table>
</div>
<div class="card" id="galleryCard" style="display:none">
    <h3>Gallery Images — Project <span id="galleryPid"></span></h3>
    <form id="imageForm" enctype="multipart/form-data" class="toolbar">
        <input type="file" id="gImage" accept="image/jpeg,image/png,image/webp,image/gif" required>
        <input type="text" id="gAlt" placeholder="Alt text (optional)" maxlength="190">
        <button class="btn btn-primary btn-sm" type="submit">Add Image</button>
    </form>
    <div id="galleryList"></div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var tbody = document.querySelector('#projectsTable tbody');
    var galleryPid = 0;

    function catLabel(c){return {residential:'Residential',commercial:'Commercial',residential_commercial:'Mixed'}[c]||c;}
    function stLabel(s){return {ongoing:'Ongoing',upcoming:'Upcoming',completed:'Completed'}[s]||s;}
    function badgeCls(s){return 'badge-' + s;}

    function loadProjects() {
        var q = new URLSearchParams();
        if (fCategory.value) q.set('category', fCategory.value);
        if (fStatus.value) q.set('status', fStatus.value);
        if (fPublished.value !== '') q.set('published', fPublished.value);
        Admin.api('admin/projects?' + q).then(function (res) {
            if (!res.ok || !res.body.success) { tbody.innerHTML = '<tr><td colspan="7" class="muted">Failed to load.</td></tr>'; return; }
            var rows = res.body.data.projects;
            if (!rows.length) { tbody.innerHTML = '<tr><td colspan="7" class="muted">No projects yet.</td></tr>'; return; }
            tbody.innerHTML = rows.map(function (p) {
                return '<tr>' +
                    '<td><input type="checkbox" class="sel" value="' + p.id + '"></td>' +
                    '<td><strong>' + Admin.esc(p.name) + '</strong><br><span class="muted mono">' + Admin.esc(p.slug) + '</span></td>' +
                    '<td>' + Admin.esc(catLabel(p.category)) + '</td>' +
                    '<td><span class="badge-status ' + badgeCls(p.status) + '">' + Admin.esc(stLabel(p.status)) + '</span></td>' +
                    '<td>' + Admin.esc(p.location_name) + '</td>' +
                    '<td>' + (p.is_published == 1 ? '<span class="badge-status badge-active">Published</span>' : '<span class="badge-status badge-suspended">Draft</span>') + '</td>' +
                    '<td><button class="btn btn-sm btn-outline editBtn" data-id="' + p.id + '">Edit</button> ' +
                    '<button class="btn btn-sm btn-outline galleryBtn" data-id="' + p.id + '">Images</button> ' +
                    '<button class="btn btn-sm btn-danger delBtn" data-id="' + p.id + '">Delete</button></td>' +
                '</tr>';
            }).join('');
            bindRowButtons();
        });
    }

    function bindRowButtons() {
        tbody.querySelectorAll('.editBtn').forEach(function (b) {
            b.onclick = function () { location.href = '<?= url('admin/projects.php') ?>?edit=' + b.dataset.id; };
        });
        tbody.querySelectorAll('.galleryBtn').forEach(function (b) {
            b.onclick = function () { loadGallery(parseInt(b.dataset.id, 10)); };
        });
        tbody.querySelectorAll('.delBtn').forEach(function (b) {
            b.onclick = function () {
                if (!confirm('Delete this project and its images? This cannot be undone.')) return;
                Admin.api('admin/projects/item.php?id=' + b.dataset.id, { method: 'DELETE' }).then(function (res) {
                    alert(res.body.message || 'Done.');
                    loadProjects();
                });
            };
        });
    }

    var fCategory = document.getElementById('fCategory');
    var fStatus = document.getElementById('fStatus');
    var fPublished = document.getElementById('fPublished');
    [fCategory, fStatus, fPublished].forEach(function (el) { el.onchange = loadProjects; });
    document.getElementById('reloadBtn').onclick = loadProjects;

    // ---- Create / Edit ----
    var pId = document.getElementById('pId');
    document.getElementById('projectForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var fd = new FormData();
        fd.append('name', document.getElementById('pName').value);
        fd.append('location_name', document.getElementById('pLocation').value);
        fd.append('category', document.getElementById('pCategory').value);
        fd.append('status', document.getElementById('pStatus').value);
        fd.append('short_description', document.getElementById('pShort').value);
        fd.append('description', document.getElementById('pDesc').value);
        fd.append('is_published', document.getElementById('pPublished').value);
        var cover = document.getElementById('pCover').files[0];
        if (cover) fd.append('cover_image', cover);
        var brochure = document.getElementById('pBrochure').files[0];
        if (brochure) fd.append('brochure', brochure);

        var editing = parseInt(pId.value, 10) > 0;
        var url = editing ? 'admin/projects/item.php?id=' + pId.value : 'admin/projects/index.php';
        // Multipart requires POST — PHP does not populate $_POST/$_FILES for PATCH.
        Admin.api(url, { method: 'POST', body: fd }).then(function (res) {
            var st = document.getElementById('pStatus');
            st.textContent = res.body.message || '';
            st.style.color = res.ok ? 'var(--success)' : 'var(--danger)';
            if (res.ok) {
                document.getElementById('projectForm').reset();
                pId.value = '';
                document.getElementById('formTitle').textContent = 'Add Project';
                document.getElementById('pSubmit').textContent = 'Save Project';
                document.getElementById('pCancel').style.display = 'none';
                document.getElementById('pBrochureCurrentWrap').style.display = 'none';
                loadProjects();
            }
        });
    });

    // ---- Gallery ----
    function loadGallery(pid) {
        galleryPid = pid;
        document.getElementById('galleryPid').textContent = '#' + pid;
        document.getElementById('galleryCard').style.display = 'block';
        var list = document.getElementById('galleryList');
        list.innerHTML = '<p class="muted">Loading…</p>';
        Admin.api('admin/projects/item.php?id=' + pid).then(function (res) {
            if (!res.ok || !res.body.success) { list.innerHTML = '<p class="muted">Could not load project.</p>'; return; }
            var p = res.body.data.project;
            var imgs = p.images || [];
            if (!imgs.length) { list.innerHTML = '<p class="muted">No gallery images yet.</p>'; return; }
            list.innerHTML = '<div style="display:flex;gap:.75rem;flex-wrap:wrap">' + imgs.map(function (im) {
                var url = window.SUVASTU.api + 'file.php?path=' + encodeURIComponent(im.image_path);
                return '<div style="text-align:center"><img src="' + url + '" class="thumb-sm" style="width:120px;height:80px" alt=""><br>' +
                    '<button class="btn btn-sm btn-danger" data-img="' + im.id + '" data-path="' + Admin.esc(im.image_path) + '">Remove</button></div>';
            }).join('') + '</div>';
            list.querySelectorAll('button[data-img]').forEach(function (b) {
                b.onclick = function () {
                    if (!confirm('Remove this image?')) return;
                    Admin.api('admin/projects/image-delete.php?id=' + b.dataset.img + '&project_id=' + pid, { method: 'DELETE' }).then(function () {
                        loadGallery(pid);
                    });
                };
            });
        });
    }

    document.getElementById('imageForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (!galleryPid) return;
        var fd = new FormData();
        fd.append('image', document.getElementById('gImage').files[0]);
        fd.append('alt_text', document.getElementById('gAlt').value);
        Admin.api('admin/projects/images.php?project_id=' + galleryPid, { method: 'POST', body: fd }).then(function (res) {
            alert(res.body.message || 'Done.');
            if (res.ok) loadGallery(galleryPid);
        });
    });

    // ---- Populate form when ?edit=ID is present ----
    var editId = parseInt(pId.value, 10);
    if (editId > 0) {
        document.getElementById('formTitle').textContent = 'Edit Project';
        document.getElementById('pCancel').style.display = 'inline';
        document.getElementById('pCancel').href = '<?= url('admin/projects.php') ?>';
        Admin.api('admin/projects/item.php?id=' + editId).then(function (res) {
            if (!res.ok || !res.body.success) return;
            var p = res.body.data.project;
            document.getElementById('pName').value = p.name || '';
            document.getElementById('pLocation').value = p.location_name || '';
            document.getElementById('pCategory').value = p.category || '';
            document.getElementById('pStatus').value = p.status || '';
            document.getElementById('pShort').value = p.short_description || '';
            document.getElementById('pDesc').value = p.description || '';
            document.getElementById('pPublished').value = String(p.is_published == 1 ? 1 : 0);
            document.getElementById('pSubmit').textContent = 'Update Project';
            if (p.brochure_path) {
                var wrap = document.getElementById('pBrochureCurrentWrap');
                wrap.style.display = '';
                document.getElementById('pBrochureCurrent').innerHTML =
                    '<a href="' + window.SUVASTU.api + 'file.php?path=' + encodeURIComponent(p.brochure_path) + '" target="_blank" rel="noopener">View current PDF</a> — upload a new file to replace it';
            }
        });
    }

    loadProjects();
})();
</script>
