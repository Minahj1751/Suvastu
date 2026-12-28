<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Landmark Hero Media';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>Landmark Hero</h1></div></div>

<div class="card">
    <h3>Upload Media</h3>
    <p class="muted" style="margin-bottom:16px">Any image or video format is accepted. Videos play as the landmark page hero background. Images can be used as a static hero or an automatic slideshow (1 image = static, multiple = changes every 3 seconds). Note: the browser must support the format — MP4/WebM play everywhere; MOV plays on Safari; AVI/MKV may not play in all browsers.</p>
    <form id="uploadForm" enctype="multipart/form-data" >
        <div class="form-group"><label for="heroFile">Video or Image file</label>
            <input type="file" id="heroFile" accept="image/*,video/*,.mkv,.m4v" required>
            <p class="hint">This server accepts files up to <?= e(ini_get('upload_max_filesize')) ?>.</p></div>
        <button class="btn" type="submit">Upload</button>
    </form>
</div>

<div class="card">
    <h3>Media Library</h3>
    <h4>Videos</h4>
    <div id="videoGrid" class="muted">Loading…</div>
    <h4>Images</h4>
    <div id="imageGrid" class="muted">Loading…</div>
</div>

<div class="card">
    <h3>Hero Selection</h3>
    <form id="heroForm">
        <div class="form-group"><label for="hMode">Hero type</label>
            <select id="hMode">
                <option value="video">Video</option>
                <option value="images">Images (slideshow)</option>
            </select>
        </div>
        <div class="form-group" id="videoPickWrap"><label for="hVideo">Play this video</label><select id="hVideo"></select></div>
        <div class="form-group" id="imagesPickWrap" hidden><span class="label">Show these images (check one or more)</span><div id="hImages"></div></div>
        <p class="muted" id="heroHint" style="margin-bottom:16px"></p>
        <button class="btn" type="submit">Save Hero Settings</button>
    </form>
</div>

<div class="card">
    <h3>Hero Text</h3>
    <form id="textForm">
        <div class="form-group"><label for="lName">Hero title / landmark name</label>
            <textarea id="lName" rows="2" placeholder="Skyline Avenue"></textarea>
            <p class="hint">Leave empty to use the landmark name from the database.</p></div>
        <label class="check"><input type="checkbox" id="lShowName" checked> Show hero title on landmark page</label>
        <div class="form-group"><label for="lLocation">Location line</label>
            <textarea id="lLocation" rows="2" placeholder="Gulshan Avenue"></textarea>
            <p class="hint">Leave empty to use the landmark location from the database.</p></div>
        <label class="check"><input type="checkbox" id="lShowLocation" checked> Show location on landmark page</label>
        <div class="form-group"><label for="lDesc">Description / tagline</label>
            <textarea id="lDesc" rows="3"></textarea>
            <p class="hint">Leave empty to use the landmark description from the database.</p></div>
        <label class="check"><input type="checkbox" id="lShowDesc" checked> Show description on landmark hero</label>
        <button class="btn" type="submit">Save Hero Text</button>
    </form>
</div>


<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var saved = {}, savedMedia = {}; // last values from the server
    var state = { media: [], mode: 'video', video: '', images: [], name: '', location: '', description: '', show_name: true, show_location: true, show_desc: true };
    var apiBase = window.SUVASTU.api;

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    function fileUrl(p) { return apiBase + 'file.php?path=' + encodeURIComponent(p); }
    function dispName(m) { return m.n || m.p.split('/').pop(); }

    function videos() { return state.media.filter(function (m) { return m.t === 'video'; }); }
    function images() { return state.media.filter(function (m) { return m.t === 'image'; }); }

    function thumb(m) {
        return m.t === 'video'
            ? '<video src="' + esc(fileUrl(m.p)) + '#t=0.1" muted playsinline preload="metadata"></video>'
            : '<img src="' + esc(Admin.fileUrl(m.p, 480)) + '" alt="" loading="lazy">';
    }

    function renderGrid(el, list) {
        el.classList.remove('muted');
        if (!list.length) { el.innerHTML = '<p class="muted">None yet.</p>'; return; }
        el.innerHTML = '<div class="media-grid">' + list.map(function (m) {
            var used = m.t === 'video' ? (state.mode === 'video' && state.video === m.p) : (state.mode === 'images' && state.images.indexOf(m.p) !== -1);
            return '<div class="media-item"><div class="thumb">' + thumb(m) + '</div>' +
                '<span class="name">' + esc(dispName(m)) + '</span>' + (used ? '<span><span class="badge-status badge-active">On landmark page</span></span>' : '') +
                '<button type="button" class="btn btn-sm btn-danger delMedia" data-path="' + esc(m.p) + '">Delete</button></div>';
        }).join('') + '</div>';
        el.querySelectorAll('.delMedia').forEach(function (b) {
            b.onclick = function () {
                Admin.ask({ title: 'Delete this media file?', text: 'If it is shown on the landmark page, it is removed from there too.', action: 'Delete file', danger: true }).then(function (yes) {
                    if (!yes) return;
                    Admin.busy(b, Admin.api('admin/landmark-hero.php?path=' + encodeURIComponent(b.dataset.path), { method: 'DELETE' })).then(function (res) { if (Admin.report(res)) load(); });
                });
            };
        });
    }

    function renderMedia() {
        renderGrid(document.getElementById('videoGrid'), videos());
        renderGrid(document.getElementById('imageGrid'), images());
    }

    function renderPicker() {
        var vs = videos(), is = images();
        var vsel = document.getElementById('hVideo');
        vsel.innerHTML = '<option value="">— Select video —</option>' + vs.map(function (m) {
            return '<option value="' + esc(m.p) + '">' + esc(dispName(m)) + '</option>';
        }).join('');
        vsel.value = state.video || '';

        var wrap = document.getElementById('hImages');
        wrap.innerHTML = is.length
            ? '<div class="media-grid">' + is.map(function (m) {
                return '<label class="media-item"><div class="thumb">' + thumb(m) + '</div><span class="row">' +
                    '<input type="checkbox" class="hImg" value="' + esc(m.p) + '"' + (state.images.indexOf(m.p) !== -1 ? ' checked' : '') + '>' +
                    '<span class="name">' + esc(dispName(m)) + '</span></span></label>';
            }).join('') + '</div>'
            : '<p class="muted">No images uploaded yet.</p>';

        var mode = document.getElementById('hMode').value;
        document.getElementById('videoPickWrap').hidden = mode !== 'video';
        document.getElementById('imagesPickWrap').hidden = mode !== 'images';
        var n = document.querySelectorAll('.hImg:checked').length;
        document.getElementById('heroHint').textContent = mode === 'images'
            ? (!n ? 'No image selected — the default video is shown until you choose one.' : n === 1 ? '1 image selected — hero will show a static image.' : n + ' images selected — hero will change every 3 seconds.')
            : '';
    }

    function load() {
        Admin.api('admin/landmark-hero.php').then(function (res) {
            if (!res.ok || !res.body.success) { document.getElementById('videoGrid').innerHTML = '<p class="muted">Could not load hero settings.</p>'; return; }
            var d = res.body.data;
            state.media = d.media || [];
            state.mode = d.mode || 'video';
            state.video = d.video || '';
            state.images = d.images || [];
            state.name = d.name || '';
            state.location = d.location || '';
            state.description = d.description || '';
            state.show_name = d.show_name !== false;
            state.show_location = d.show_location !== false;
            state.show_desc = d.show_desc !== false;
            document.getElementById('hMode').value = state.mode;
            document.getElementById('lName').value = state.name;
            document.getElementById('lShowName').checked = state.show_name;
            document.getElementById('lLocation').value = state.location;
            document.getElementById('lShowLocation').checked = state.show_location;
            document.getElementById('lDesc').value = state.description;
            document.getElementById('lShowDesc').checked = state.show_desc;
            saved = text();
            savedMedia = { mode: state.mode, video: state.video, images: state.images.slice() };
            renderMedia();
            renderPicker();
        });
    }

    document.getElementById('hMode').addEventListener('change', renderPicker);
    document.getElementById('hImages').addEventListener('change', function () {
        state.images = Array.prototype.map.call(document.querySelectorAll('.hImg:checked'), function (c) { return c.value; });
        renderPicker();
    });

    document.getElementById('uploadForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var fd = new FormData();
        fd.append('file', document.getElementById('heroFile').files[0]);
        Admin.busy(ev.submitter, Admin.api('admin/landmark-hero.php', { method: 'POST', body: fd })).then(function (res) {
            if (Admin.report(res)) { document.getElementById('heroFile').value = ''; load(); }
        });
    });

    function text() {
        return {
            name: document.getElementById('lName').value, show_name: document.getElementById('lShowName').checked,
            location: document.getElementById('lLocation').value, show_location: document.getElementById('lShowLocation').checked,
            description: document.getElementById('lDesc').value, show_desc: document.getElementById('lShowDesc').checked
        };
    }
    function save(btn, body) {
        Admin.busy(btn, Admin.api('admin/landmark-hero.php', { method: 'PATCH', body: body })).then(function (res) { if (Admin.report(res)) load(); });
    }
    document.getElementById('heroForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var mode = document.getElementById('hMode').value;
        save(ev.submitter, Object.assign({ mode: mode, video: document.getElementById('hVideo').value, images: state.images }, saved));
    });
    // Saving the text keeps the media selection as last saved, and the other way round
    document.getElementById('textForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        save(ev.submitter, Object.assign({}, savedMedia, text()));
    });

    load();
})();
</script>
