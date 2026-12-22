<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Hero Media';
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>Homepage Hero</h1>

<div class="card">
    <h3>Upload Media</h3>
    <p class="muted">Any image or video format is accepted. Videos play as the hero background. Images can be used as a static hero or an automatic slideshow (1 image = static, multiple = changes every 3 seconds). Note: the browser must support the format — MP4/WebM play everywhere; MOV plays on Safari; AVI/MKV may not play in all browsers.</p>
    <form id="uploadForm" enctype="multipart/form-data" class="toolbar" style="display:block">
        <div class="form-group"><label>Video or Image file</label>
            <input type="file" id="heroFile" required></div>
        <button class="btn btn-primary" type="submit">Upload</button>
        <span id="upStatus" class="muted" style="margin-left:.75rem"></span>
    </form>
</div>

<div class="card">
    <h3>Media Library</h3>
    <h4 style="margin:.75rem 0 .25rem">Videos</h4>
    <div id="videoGrid" class="muted">Loading…</div>
    <h4 style="margin:1.25rem 0 .25rem">Images</h4>
    <div id="imageGrid" class="muted">Loading…</div>
</div>

<div class="card">
    <h3>Hero Selection</h3>
    <form id="heroForm">
        <div class="form-group"><label>Hero type</label>
            <select id="hMode">
                <option value="video">Video</option>
                <option value="images">Images (slideshow)</option>
            </select>
        </div>
        <div class="form-group" id="videoPickWrap"><label>Play this video</label><select id="hVideo"></select></div>
        <div class="form-group" id="imagesPickWrap" style="display:none"><label>Show these images (check one or more)</label><div id="hImages"></div></div>
        <p class="muted" id="heroHint"></p>
        <button class="btn btn-primary" type="submit">Save Hero Settings</button>
        <span id="hStatus" class="muted" style="margin-left:.75rem"></span>
    </form>
</div>

<div class="card">
    <h3>Hero Text</h3>
    <form id="taglineForm">
        <div class="form-group"><label for="hTitle">Hero title (one line per row)</label>
            <textarea id="hTitle" rows="3" style="width:100%" placeholder="Building legacy,&#10;since 1994."></textarea>
            <p class="muted" style="font-size:.8rem;margin:.25rem 0 0">Each line shows on its own row. Leave empty to use the default title.</p></div>
        <div class="form-group" style="display:flex;align-items:center;gap:.5rem">
            <input type="checkbox" id="hShowTitle" checked>
            <label for="hShowTitle" style="margin:0">Show hero title on homepage</label>
        </div>
        <div class="form-group"><label for="hTagline">Tagline text</label>
            <textarea id="hTagline" rows="3" style="width:100%"></textarea></div>
        <div class="form-group" style="display:flex;align-items:center;gap:.5rem">
            <input type="checkbox" id="hShowTagline">
            <label for="hShowTagline" style="margin:0">Show tagline on homepage hero</label>
        </div>
        <button class="btn btn-primary" type="submit">Save Tagline</button>
        <span id="tStatus" class="muted" style="margin-left:.75rem"></span>
    </form>
</div>

<style>
.hero-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1rem}
.hero-item{border:1px solid var(--border,#e3e6ee);border-radius:10px;padding:.6rem;text-align:center;background:#fff}
.hero-item .thumb{height:110px;display:flex;align-items:center;justify-content:center;background:var(--muted,#f2f4f9);border-radius:8px;overflow:hidden;margin-bottom:.5rem}
.hero-item .thumb img{max-width:100%;max-height:100%;object-fit:contain}
.hero-item .thumb video{max-width:100%;max-height:100%}
.hero-item .tbadge{display:inline-block;font-size:.7rem;letter-spacing:.08em;text-transform:uppercase;background:var(--accent,#e4eaf8);color:var(--primary,#2e4bd7);border-radius:999px;padding:.15rem .6rem;margin-bottom:.4rem}
.hero-item label{display:block;font-size:.85rem;margin:.3rem 0}
.hero-item .btn{margin-top:.4rem}
</style>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var state = { media: [], mode: 'video', video: '', images: [], tagline: '', show_tagline: true, title: '', show_title: true };
    var apiBase = window.SUVASTU.api;

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    function fileUrl(p) { return apiBase + 'file.php?path=' + encodeURIComponent(p); }
    function dispName(m) { return m.n || m.p.split('/').pop(); }

    function videos() { return state.media.filter(function (m) { return m.t === 'video'; }); }
    function images() { return state.media.filter(function (m) { return m.t === 'image'; }); }

    function renderGrid(el, list) {
        if (!list.length) { el.innerHTML = '<p class="muted">None yet.</p>'; return; }
        el.innerHTML = '<div class="hero-grid">' + list.map(function (m) {
            var thumb = m.t === 'video'
                ? '<video src="' + esc(fileUrl(m.p)) + '#t=0.1" muted preload="metadata"></video>'
                : '<img src="' + esc(fileUrl(m.p)) + '" alt="" loading="lazy">';
            return '<div class="hero-item">' +
                '<div class="thumb">' + thumb + '</div>' +
                '<span class="tbadge">' + (m.t === 'video' ? 'Video' : 'Image') + '</span><br>' +
                '<span class="muted" style="font-size:.72rem;word-break:break-all">' + esc(dispName(m)) + '</span>' +
                '<br><button type="button" class="btn btn-sm btn-danger delMedia" data-path="' + esc(m.p) + '">Delete</button>' +
                '</div>';
        }).join('') + '</div>';
        el.querySelectorAll('.delMedia').forEach(function (b) {
            b.onclick = function () {
                if (!confirm('Delete this media file?')) return;
                Admin.api('admin/hero.php?path=' + encodeURIComponent(b.dataset.path), { method: 'DELETE' }).then(function (res) {
                    alert(res.body.message || 'Done.');
                    if (res.ok) load();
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
            ? '<div class="hero-grid">' + is.map(function (m) {
                var on = state.images.indexOf(m.p) !== -1;
                return '<label class="hero-item" style="cursor:pointer;text-align:left">' +
                    '<div class="thumb"><img src="' + esc(fileUrl(m.p)) + '" alt="" loading="lazy"></div>' +
                    '<span style="display:flex;align-items:center;gap:.5rem;font-weight:400">' +
                    '<input type="checkbox" class="hImg" value="' + esc(m.p) + '"' + (on ? ' checked' : '') + '> ' +
                    '<span class="muted" style="font-size:.72rem;word-break:break-all">' + esc(dispName(m)) + '</span></span>' +
                    '</label>';
            }).join('') + '</div>'
            : '<p class="muted">No images uploaded yet.</p>';

        var mode = document.getElementById('hMode').value;
        document.getElementById('videoPickWrap').style.display = mode === 'video' ? '' : 'none';
        document.getElementById('imagesPickWrap').style.display = mode === 'images' ? '' : 'none';
        var n = document.querySelectorAll('.hImg:checked').length;
        document.getElementById('heroHint').textContent = mode === 'images'
            ? (n <= 1 ? '1 image selected — hero will show a static image.' : n + ' images selected — hero will change every 3 seconds.')
            : '';
    }

    function load() {
        Admin.api('admin/hero.php').then(function (res) {
            if (!res.ok || !res.body.success) { document.getElementById('videoGrid').innerHTML = '<p class="muted">Could not load hero settings.</p>'; return; }
            var d = res.body.data;
            state.media = d.media || [];
            state.mode = d.mode || 'video';
            state.video = d.video || '';
            state.images = d.images || [];
            state.tagline = d.tagline || '';
            state.show_tagline = d.show_tagline !== false;
            state.title = d.title || '';
            state.show_title = d.show_title !== false;
            document.getElementById('hMode').value = state.mode;
            document.getElementById('hTitle').value = state.title;
            document.getElementById('hShowTitle').checked = state.show_title;
            document.getElementById('hTagline').value = state.tagline;
            document.getElementById('hShowTagline').checked = state.show_tagline;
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
        var st = document.getElementById('upStatus');
        var fd = new FormData();
        fd.append('file', document.getElementById('heroFile').files[0]);
        Admin.api('admin/hero.php', { method: 'POST', body: fd }).then(function (res) {
            st.textContent = res.body.message || '';
            st.style.color = res.ok ? 'var(--success)' : 'var(--danger)';
            if (res.ok) { document.getElementById('heroFile').value = ''; load(); }
        });
    });

    document.getElementById('heroForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var st = document.getElementById('hStatus');
        state.images = Array.prototype.map.call(document.querySelectorAll('.hImg:checked'), function (c) { return c.value; });
        Admin.api('admin/hero.php', {
            method: 'PATCH',
            body: {
                mode: document.getElementById('hMode').value,
                video: document.getElementById('hVideo').value,
                images: state.images,
                title: document.getElementById('hTitle').value,
                show_title: document.getElementById('hShowTitle').checked,
                tagline: document.getElementById('hTagline').value,
                show_tagline: document.getElementById('hShowTagline').checked
            }
        }).then(function (res) {
            st.textContent = res.body.message || '';
            st.style.color = res.ok ? 'var(--success)' : 'var(--danger)';
            if (res.ok) load();
        });
    });

    document.getElementById('taglineForm').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var st = document.getElementById('tStatus');
        Admin.api('admin/hero.php', {
            method: 'PATCH',
            body: {
                mode: state.mode,
                video: state.video,
                images: state.images,
                title: document.getElementById('hTitle').value,
                show_title: document.getElementById('hShowTitle').checked,
                tagline: document.getElementById('hTagline').value,
                show_tagline: document.getElementById('hShowTagline').checked
            }
        }).then(function (res) {
            st.textContent = res.body.message || '';
            st.style.color = res.ok ? 'var(--success)' : 'var(--danger)';
            if (res.ok) load();
        });
    });

    load();
})();
</script>
