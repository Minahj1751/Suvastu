<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Testimonials';
$editId = (int)($_GET['edit'] ?? 0);
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head">
    <div><h1>Testimonials</h1></div>
    <div class="actions">
        <button type="button" class="btn" id="newBtn">+ New Testimonial</button>
    </div>
</div>

<div class="card" id="formCard" hidden>
    <div class="card-head"><h3 id="formTitle">New Testimonial</h3><button type="button" class="btn btn-outline btn-sm" id="tCancel">Close</button></div>
    <form id="tForm" novalidate enctype="multipart/form-data">
        <input type="hidden" id="tId">
        <fieldset>
            <legend>Client</legend>
            <div class="form-row">
                <div class="form-group"><label for="tName">Client Name *</label><input type="text" id="tName" required maxlength="120" placeholder="e.g. Tanvir Ahmed"></div>
                <div class="form-group"><label for="tDesignation">Designation</label><input type="text" id="tDesignation" maxlength="160" placeholder="e.g. Managing Director, ABC Developers"></div>
                <div class="form-group"><label for="tProject">Project</label><select id="tProject"><option value="">— None —</option></select></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="tPhoto">Client Photo</label>
                    <input type="file" id="tPhoto" accept="image/jpeg,image/png,image/webp">
                    <p class="hint">JPG, PNG or WebP. Optional — initials are shown when empty.</p>
                    <div id="tPhotoPreview" class="t-photo-preview" hidden><img src="" alt="Current photo" hidden><label><input type="checkbox" id="tRemovePhoto"> Remove photo</label></div>
                </div>
                <div class="form-group"><label for="tRating">Rating</label>
                    <select id="tRating">
                        <option value="5">★★★★★ (5)</option>
                        <option value="4">★★★★☆ (4)</option>
                        <option value="3">★★★☆☆ (3)</option>
                        <option value="2">★★☆☆☆ (2)</option>
                        <option value="1">★☆☆☆☆ (1)</option>
                    </select>
                </div>
                <div class="form-group"><label for="tDate">Review Date</label><input type="date" id="tDate"><p class="hint">Optional — shown under the client name.</p></div>
            </div>
        </fieldset>

        <fieldset>
            <legend>Review</legend>
            <div class="form-group"><label for="tText">Testimonial / Review Text *</label><textarea id="tText" rows="4" required maxlength="5000" placeholder="What did the client say about their experience with Suvastu?"></textarea></div>
        </fieldset>

        <fieldset>
            <legend>Publishing</legend>
            <div class="form-row">
                <div class="form-group"><label for="tOrder">Display Order</label><input type="number" id="tOrder" value="0" step="1"><p class="hint">Lower numbers appear first in the carousel.</p></div>
                <div class="form-group"><label for="tStatus">Publication Status</label>
                    <select id="tStatus">
                        <option value="draft">Draft (hidden)</option>
                        <option value="published">Published</option>
                    </select>
                </div>
            </div>
            <div class="form-group"><label><input type="checkbox" id="tActive" checked> Active — show on the homepage (uncheck to temporarily hide)</label></div>
        </fieldset>
        <div class="form-foot">
            <button type="submit" class="btn" id="tSubmit">Save Testimonial</button>
        </div>
    </form>
</div>

<div class="card flush">
    <div class="toolbar">
        <input type="search" id="fQ" placeholder="Search name / designation / review…" maxlength="120" aria-label="Search testimonials">
        <select id="fStatus" aria-label="Status">
            <option value="">All statuses</option>
            <option value="published">Published</option>
            <option value="draft">Draft</option>
        </select>
        <select id="fActive" aria-label="Visibility">
            <option value="">All visibility</option>
            <option value="1">Active</option>
            <option value="0">Inactive</option>
        </select>
        <span class="spacer"></span>
        <button type="button" class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
    </div>
    <div class="table-wrap">
    <table class="data" id="tTable">
        <thead><tr><th>Client</th><th>Project</th><th>Rating</th><th>Review Date</th><th>Order</th><th>Status</th><th></th></tr></thead>
        <tbody></tbody>
    </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = Admin.esc;
    var pageUrl = '<?= url('admin/testimonials.php') ?>';
    var tbody = document.querySelector('#tTable tbody');
    var projects = [];
    var state = { q: '', status: '', active: '' };
    var STATUS_BADGE = { published: 'badge-active', draft: 'badge-draft' };
    var STATUS_LABEL = { published: 'Published', draft: 'Draft' };

    function fmtDate(d) { return d ? String(d).slice(0, 10) : '—'; }
    function stars(n) { n = Math.max(0, Math.min(5, parseInt(n, 10) || 0)); return '★'.repeat(n) + '<span class="muted">' + '★'.repeat(5 - n) + '</span>'; }

    /* ---- Projects dropdown ---- */
    Admin.api('admin/projects/index.php?per_page=200').then(function (res) {
        if (res.ok && res.body.data && res.body.data.projects) {
            projects = res.body.data.projects;
            var sel = $('tProject');
            projects.forEach(function (p) {
                var o = document.createElement('option');
                o.value = p.id;
                o.textContent = 'Suvastu ' + (p.name || '') + (p.location_name ? ' — ' + p.location_name : '');
                sel.appendChild(o);
            });
        }
    });

    /* ---- Photo preview + remove ---- */
    Admin.previewFile($('tPhoto'), $('tPhotoPreview').querySelector('img'));
    $('tPhoto').addEventListener('change', function () {
        $('tRemovePhoto').checked = false;
        if ($('tPhoto').files[0]) $('tPhotoPreview').hidden = false;
    });

    /* ---- List ---- */
    function load() {
        var q = new URLSearchParams();
        if (state.q) q.set('q', state.q);
        if (state.status) q.set('status', state.status);
        if (state.active !== '') q.set('active', state.active);
        return Admin.api('admin/testimonials/index.php?' + q).then(function (res) {
            if (!res.ok) { tbody.innerHTML = Admin.row(7, res.body.message || 'Failed to load.'); return; }
            var rows = res.body.data.testimonials || [];
            tbody.innerHTML = rows.length ? rows.map(function (t) {
                var thumb = t.photo_url
                    ? '<img class="cell-thumb" src="' + esc(t.photo_url) + '" alt="" loading="lazy">'
                    : '<span class="cell-thumb t-initials" aria-hidden="true">' + esc((t.client_name || '?').trim().charAt(0).toUpperCase()) + '</span>';
                var acts = '';
                acts += t.status === 'published'
                    ? '<button type="button" class="btn btn-sm btn-outline" data-draft="' + t.id + '">Unpublish</button>'
                    : '<button type="button" class="btn btn-sm btn-outline" data-pub="' + t.id + '">Publish</button>';
                acts += t.is_active == 1
                    ? '<button type="button" class="btn btn-sm btn-outline" data-off="' + t.id + '">Deactivate</button>'
                    : '<button type="button" class="btn btn-sm btn-outline" data-on="' + t.id + '">Activate</button>';
                acts += '<button type="button" class="btn btn-sm" data-order="' + t.id + '" data-val="' + (parseInt(t.display_order, 10) || 0) + '">Order</button>' +
                    '<button type="button" class="btn btn-sm btn-outline" data-edit="' + t.id + '">Edit</button>' +
                    '<button type="button" class="btn btn-sm btn-danger" data-del="' + t.id + '" data-name="' + esc(t.client_name) + '">Delete</button>';
                return '<tr>' +
                    '<td class="wide"><div class="cell-main">' + thumb +
                        '<div><strong>' + esc(t.client_name) + '</strong><span class="muted">' + esc(t.client_designation || 'Client') + '</span></div></div></td>' +
                    '<td data-label="Project">' + esc(t.project_name || '—') + '</td>' +
                    '<td data-label="Rating" class="nowrap t-stars">' + stars(t.rating) + '</td>' +
                    '<td data-label="Date" class="nowrap">' + esc(fmtDate(t.review_date)) + '</td>' +
                    '<td data-label="Order" class="nowrap">' + esc(t.display_order) + '</td>' +
                    '<td data-label="Status"><span class="badge-status ' + (STATUS_BADGE[t.status] || 'badge-draft') + '">' + esc(STATUS_LABEL[t.status] || t.status) + '</span>' +
                        (t.is_active != 1 ? ' <span class="badge-status badge-suspended">Inactive</span>' : '') + '</td>' +
                    '<td><div class="actions">' + acts + '</div></td></tr>';
            }).join('') : Admin.row(7, 'No testimonials match. Clear the filters or add one.');
        });
    }

    tbody.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) return;
        if (b.dataset.pub || b.dataset.draft || b.dataset.off || b.dataset.on) {
            var body = b.dataset.pub ? { status: 'published' }
                : b.dataset.draft ? { status: 'draft' }
                : b.dataset.off ? { is_active: 0 } : { is_active: 1 };
            Admin.busy(b, Admin.api('admin/testimonials/item.php?id=' + (b.dataset.pub || b.dataset.draft || b.dataset.off || b.dataset.on), { method: 'PATCH', body: body }))
                .then(function (res) { Admin.report(res); load(); });
            return;
        }
        if (b.dataset.order) {
            var cur = parseInt(b.dataset.val, 10) || 0;
            var val = window.prompt('Display order (lower shows first):', String(cur));
            if (val === null) return;
            Admin.busy(b, Admin.api('admin/testimonials/item.php?id=' + b.dataset.order, { method: 'PATCH', body: { display_order: parseInt(val, 10) || 0 } }))
                .then(function (res) { Admin.report(res); load(); });
            return;
        }
        if (b.dataset.edit) edit(+b.dataset.edit);
        if (b.dataset.del) {
            Admin.ask({ title: 'Delete testimonial by “' + b.dataset.name + '”?', text: 'The testimonial and photo are deleted. This cannot be undone.', action: 'Delete', danger: true })
                .then(function (yes) {
                    if (!yes) return;
                    Admin.busy(b, Admin.api('admin/testimonials/item.php?id=' + b.dataset.del, { method: 'DELETE' })).then(function (res) { Admin.report(res); load(); });
                });
        }
    });

    var refilter = Admin.debounce(function () {
        state.q = $('fQ').value.trim(); state.status = $('fStatus').value; state.active = $('fActive').value; load();
    }, 300);
    $('fQ').addEventListener('input', refilter);
    $('fStatus').onchange = refilter;
    $('fActive').onchange = refilter;
    $('reloadBtn').onclick = function () { Admin.busy(this, load()); };

    /* ---- Create / edit ---- */
    function openForm(t) {
        $('tForm').reset();
        Admin.clearErrors({ tName: 'client_name', tDesignation: 'client_designation', tProject: 'project_id', tText: 'review_text', tRating: 'rating', tDate: 'review_date', tOrder: 'display_order', tStatus: 'status', tPhoto: 'photo' });
        $('tId').value = t ? t.id : '';
        $('tRemovePhoto').checked = false;
        var pv = $('tPhotoPreview');
        var pvImg = pv.querySelector('img');
        if (t && t.photo_url) { pv.hidden = false; pvImg.hidden = false; pvImg.src = t.photo_url; }
        else { pv.hidden = true; pvImg.hidden = true; pvImg.removeAttribute('src'); }
        if (t) {
            $('tName').value = t.client_name || '';
            $('tDesignation').value = t.client_designation || '';
            $('tProject').value = t.project_id || '';
            $('tText').value = t.review_text || '';
            $('tRating').value = String(t.rating || 5);
            $('tDate').value = t.review_date ? String(t.review_date).slice(0, 10) : '';
            $('tOrder').value = t.display_order || 0;
            $('tStatus').value = t.status || 'draft';
            $('tActive').checked = t.is_active == 1;
            $('formTitle').textContent = 'Edit: ' + t.client_name;
            $('tSubmit').textContent = 'Update Testimonial';
        } else {
            $('tStatus').value = 'draft';
            $('tRating').value = '5';
            $('formTitle').textContent = 'New Testimonial';
            $('tSubmit').textContent = 'Save Testimonial';
        }
        $('formCard').hidden = false;
        $('formCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        history.replaceState(null, '', pageUrl + (t ? '?edit=' + t.id : ''));
    }
    function closeForm() { $('formCard').hidden = true; history.replaceState(null, '', pageUrl); }
    function edit(id) {
        Admin.api('admin/testimonials/item.php?id=' + id).then(function (res) {
            if (Admin.report(res) && res.body.data && res.body.data.testimonial) openForm(res.body.data.testimonial);
        });
    }
    $('newBtn').onclick = function () { openForm(null); };
    $('tCancel').onclick = closeForm;

    $('tForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var id = $('tId').value;
        var fd = new FormData();
        fd.append('client_name', $('tName').value);
        fd.append('client_designation', $('tDesignation').value);
        fd.append('project_id', $('tProject').value || '0');
        fd.append('review_text', $('tText').value);
        fd.append('rating', $('tRating').value);
        fd.append('review_date', $('tDate').value);
        fd.append('display_order', $('tOrder').value || '0');
        fd.append('status', $('tStatus').value);
        fd.append('is_active', $('tActive').checked ? '1' : '0');
        if ($('tPhoto').files[0]) fd.append('photo', $('tPhoto').files[0]);
        if (id && $('tRemovePhoto').checked) fd.append('remove_photo', '1');
        // Multipart requires POST — PHP does not populate $_POST/$_FILES for PATCH.
        var url = id ? 'admin/testimonials/item.php?id=' + id : 'admin/testimonials/index.php';
        Admin.busy($('tSubmit'), Admin.api(url, { method: 'POST', body: fd })).then(function (res) {
            if (!res.ok && res.body.errors) { Admin.fieldErrors({ tName: 'client_name', tText: 'review_text', tRating: 'rating', tDate: 'review_date', tPhoto: 'photo' }, res.body.errors); return; }
            if (Admin.report(res)) { closeForm(); load(); }
        });
    });

    load();
    if (<?= $editId ?: 0 ?>) edit(<?= $editId ?: 0 ?>);
})();
</script>
