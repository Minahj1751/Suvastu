<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Blogs';
$editId = (int)($_GET['edit'] ?? 0);
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head">
    <div><h1>Blogs</h1></div>
    <div class="actions">
        <a href="<?= url('admin/blog-categories.php') ?>" class="btn btn-outline">Categories</a>
        <button type="button" class="btn" id="newBtn">Add Blog</button>
    </div>
</div>

<div class="card" id="formCard" hidden>
    <div class="card-head"><h3 id="formTitle">Add Blog</h3><a href="<?= url('admin/blogs.php') ?>" class="btn btn-outline btn-sm" id="bCancel">Close</a></div>
    <form id="blogForm" enctype="multipart/form-data" novalidate>
        <input type="hidden" id="bId" value="<?= $editId ?: '' ?>">
        <fieldset>
            <legend>Basic Information</legend>
            <div class="form-row">
                <div class="form-group"><label for="bTitle">Blog Title *</label><input type="text" id="bTitle" required maxlength="200" placeholder="e.g. Modern Architecture Trends in Dhaka"></div>
                <div class="form-group"><label for="bSlug">Slug</label><input type="text" id="bSlug" maxlength="220" placeholder="auto-generated-from-title"><p class="hint">Generated from the title — edit it before publishing if needed.</p></div>
                <div class="form-group"><label for="bCategory">Category</label><select id="bCategory"><option value="">No category</option></select></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="bExcerpt">Short Description / Excerpt *</label><textarea id="bExcerpt" rows="2" required maxlength="500"></textarea><p class="hint">Shown on blog cards and used as the meta description fallback.</p></div>
                <div class="form-group"><label for="bAuthor">Author Name</label><input type="text" id="bAuthor" maxlength="120" placeholder="e.g. Suvastu Editorial"></div>
            </div>
        </fieldset>
        <fieldset>
            <legend>Blog Content</legend>
            <div class="form-group">
                <label for="bContentEditor">Full Content</label>
                <div class="rte-toolbar" role="toolbar" aria-label="Formatting">
                    <button type="button" data-cmd="formatBlock" data-val="h2" title="Heading 2">H2</button>
                    <button type="button" data-cmd="formatBlock" data-val="h3" title="Heading 3">H3</button>
                    <button type="button" data-cmd="formatBlock" data-val="p" title="Paragraph">¶</button>
                    <span class="sep" aria-hidden="true"></span>
                    <button type="button" data-cmd="bold" title="Bold"><b>B</b></button>
                    <button type="button" data-cmd="italic" title="Italic"><i>I</i></button>
                    <button type="button" data-cmd="underline" title="Underline"><u>U</u></button>
                    <span class="sep" aria-hidden="true"></span>
                    <button type="button" data-cmd="insertUnorderedList" title="Bullet list">• List</button>
                    <button type="button" data-cmd="insertOrderedList" title="Numbered list">1. List</button>
                    <button type="button" data-cmd="formatBlock" data-val="blockquote" title="Quote">Quote</button>
                    <span class="sep" aria-hidden="true"></span>
                    <button type="button" data-cmd="justifyLeft" title="Align left">Left</button>
                    <button type="button" data-cmd="justifyCenter" title="Align center">Center</button>
                    <button type="button" data-cmd="justifyRight" title="Align right">Right</button>
                    <span class="sep" aria-hidden="true"></span>
                    <button type="button" data-cmd="createLink" title="Insert link">Link</button>
                    <button type="button" data-cmd="insertBlogImage" title="Insert image">Image</button>
                    <button type="button" data-cmd="removeFormat" title="Clear formatting">Clear</button>
                    <span class="sep" aria-hidden="true"></span>
                    <button type="button" data-cmd="undo" title="Undo">↶</button>
                    <button type="button" data-cmd="redo" title="Redo">↷</button>
                </div>
                <div class="rte-editor" id="bContentEditor" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="Write the article…"></div>
                <input type="file" id="bContentImage" accept="image/jpeg,image/png,image/webp" hidden>
                <p class="hint">Headings, lists, quotes, links and images are supported. Images upload to the media library when inserted.</p>
            </div>
        </fieldset>
        <fieldset>
            <legend>Featured Image</legend>
            <div class="form-group"><label for="bImage">Featured Image</label><input type="file" id="bImage" accept="image/jpeg,image/png,image/webp">
                <p class="hint">JPG, PNG or WebP. Shown on the blog card, the article header and link previews.</p>
                <img id="bImagePreview" class="preview-img" alt="Featured image preview" hidden>
                <label id="bRemoveImageWrap" hidden><input type="checkbox" id="bRemoveImage"> Remove current image</label>
            </div>
        </fieldset>
        <fieldset>
            <legend>Gallery Images</legend>
            <div class="form-group">
                <label for="bGallery">Additional Images</label>
                <input type="file" id="bGallery" accept="image/jpeg,image/png,image/webp" multiple>
                <div class="gallery-thumbs" id="bGalleryThumbs"></div>
                <p class="hint">Shown as a gallery on the article page (max 20). The featured image above stays the cover image.</p>
            </div>
        </fieldset>
        <fieldset>
            <legend>Publishing</legend>
            <div class="form-row">
                <div class="form-group"><label for="bStatus">Status</label>
                    <select id="bStatus">
                        <option value="draft">Draft (hidden)</option>
                        <option value="published">Published</option>
                        <option value="unpublished">Unpublished (hidden)</option>
                    </select>
                </div>
                <div class="form-group"><label for="bFeatured">Featured Blog</label>
                    <select id="bFeatured"><option value="0">No</option><option value="1">Yes — show at the top of /blogs</option></select>
                </div>
                <div class="form-group"><label for="bPublishedAt">Published Date</label><input type="datetime-local" id="bPublishedAt"><p class="hint">Leave empty to use the current time when publishing.</p></div>
            </div>
        </fieldset>
        <fieldset>
            <legend>Search engines (optional)</legend>
            <div class="form-group"><label for="bMetaTitle">Page title</label><input type="text" id="bMetaTitle" maxlength="190"><p class="hint">Leave empty to use the blog title.</p></div>
            <div class="form-group"><label for="bMetaDesc">Meta description</label><textarea id="bMetaDesc" rows="2" maxlength="300"></textarea><p class="hint">Leave empty to use the excerpt.</p></div>
        </fieldset>
        <div class="form-foot">
            <button type="submit" class="btn" id="bSubmit">Save Blog</button>
            <a href="#" class="btn btn-outline" id="bPreview" target="_blank" rel="noopener" hidden>Preview</a>
        </div>
    </form>
</div>

<div class="card flush">
    <div class="toolbar">
        <input type="search" id="fQ" placeholder="Search title…" maxlength="120" aria-label="Search blogs">
        <select id="fCategory" aria-label="Category"><option value="">All categories</option></select>
        <select id="fStatus" aria-label="Status"><option value="">Any status</option><option value="draft">Draft</option><option value="published">Published</option><option value="unpublished">Unpublished</option></select>
        <span class="spacer"></span>
        <button type="button" class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
    </div>
    <div class="table-wrap">
    <table class="data" id="blogsTable">
        <thead><tr><th>Post</th><th>Category</th><th>Author</th><th>Published</th><th>Status</th><th>Featured</th><th></th></tr></thead>
        <tbody></tbody>
    </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = Admin.esc;
    var pageUrl = '<?= url('admin/blogs.php') ?>';
    var blogBase = <?= json_encode(absolute_base() . '/blogs/', JSON_UNESCAPED_SLASHES) ?>;
    var tbody = document.querySelector('#blogsTable tbody');
    var editor = $('bContentEditor');
    var slugTouched = false;
    var categories = [];
    var gallery = []; // {path} for saved images, {file, url} for new uploads
    var GALLERY_MAX = 20;

    var STATUS_BADGE = { published: 'badge-active', unpublished: 'badge-contacted', draft: 'badge-draft' };
    var STATUS_LABEL = { published: 'Published', unpublished: 'Unpublished', draft: 'Draft' };

    function slugifyClient(s) {
        return String(s || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').substring(0, 220);
    }
    function thumb(p) { return p ? (String(p).indexOf('assets/') === 0 ? window.SUVASTU.baseUrl + '/' + p : Admin.fileUrl(p, 480)) : ''; }
    function fmtDate(dt) {
        if (!dt) return '—';
        var d = new Date(String(dt).replace(' ', 'T'));
        return isNaN(d) ? esc(dt) : d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    }
    function fillCategorySelects() {
        var opts = '<option value="">No category</option>' + categories.map(function (c) {
            return '<option value="' + c.id + '">' + esc(c.name) + '</option>';
        }).join('');
        $('bCategory').innerHTML = opts;
        $('fCategory').innerHTML = '<option value="">All categories</option>' + categories.map(function (c) {
            return '<option value="' + c.id + '">' + esc(c.name) + '</option>';
        }).join('');
    }

    /* ---- Rich text editor ---- */
    editor.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); $('blogForm').requestSubmit(); }
    });
    document.querySelector('.rte-toolbar').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-cmd]');
        if (!b) return;
        e.preventDefault();
        var cmd = b.dataset.cmd;
        if (cmd === 'insertBlogImage') { $('bContentImage').click(); return; }
        if (cmd === 'createLink') {
            var url = window.prompt('Link URL (https://, mailto: or /path):', 'https://');
            if (url) document.execCommand('createLink', false, url.trim());
            return;
        }
        if (cmd === 'formatBlock') document.execCommand('formatBlock', false, '<' + b.dataset.val + '>');
        else document.execCommand(cmd, false, null);
        editor.focus();
    });
    $('bContentImage').addEventListener('change', function () {
        var f = this.files && this.files[0];
        this.value = '';
        if (!f) return;
        var fd = new FormData();
        fd.append('image', f);
        Admin.busy(null, Admin.api('admin/uploads.php', { method: 'POST', body: fd })).then(function (res) {
            if (Admin.report(res) && res.body.data && res.body.data.url) {
                document.execCommand('insertImage', false, res.body.data.url);
                editor.focus();
            }
        });
    });
    // Keep the empty-editor placeholder visible via CSS (:empty:before)

    /* ---- List ---- */
    function loadBlogs() {
        var q = new URLSearchParams();
        if ($('fCategory').value) q.set('category_id', $('fCategory').value);
        if ($('fStatus').value) q.set('status', $('fStatus').value);
        if ($('fQ').value.trim()) q.set('q', $('fQ').value.trim());
        return Admin.api('admin/blogs/index.php?' + q).then(function (res) {
            if (!res.ok) { tbody.innerHTML = Admin.row(7, res.body.message || 'Failed to load.'); return; }
            categories = res.body.data.categories || categories;
            fillCategorySelectsPreserve();
            var rows = res.body.data.blogs;
            tbody.innerHTML = rows.length ? rows.map(function (p) {
                var next = p.status === 'published' ? 'unpublished' : 'published';
                var pub = p.status === 'published' ? 'Unpublish' : 'Publish';
                return '<tr>' +
                    '<td class="wide"><div class="cell-main">' + (p.image_path ? '<img class="cell-thumb" src="' + esc(thumb(p.image_path)) + '" alt="" loading="lazy">' : '<span class="cell-thumb"></span>') +
                        '<div><strong>' + esc(p.title) + '</strong><span class="muted mono">' + esc(p.slug) + '</span></div></div></td>' +
                    '<td data-label="Category">' + esc(p.category_name || '—') + '</td>' +
                    '<td data-label="Author">' + esc(p.author || '—') + '</td>' +
                    '<td data-label="Published">' + fmtDate(p.published_at) + '</td>' +
                    '<td data-label="Status"><span class="badge-status ' + (STATUS_BADGE[p.status] || 'badge-draft') + '">' + esc(STATUS_LABEL[p.status] || p.status) + '</span></td>' +
                    '<td data-label="Featured">' + (p.is_featured == 1 ? '<span title="Featured">★</span>' : '—') + '</td>' +
                    '<td><div class="actions">' +
                        '<button type="button" class="btn btn-sm btn-outline" data-edit="' + p.id + '">Edit</button>' +
                        (p.status === 'published' ? '<a class="btn btn-sm btn-outline" href="' + esc(blogBase + encodeURIComponent(p.slug)) + '" target="_blank" rel="noopener">Preview</a>' : '') +
                        '<button type="button" class="btn btn-sm btn-outline" data-pub="' + p.id + '" data-next="' + next + '">' + pub + '</button>' +
                        '<button type="button" class="btn btn-sm btn-danger" data-del="' + p.id + '" data-name="' + esc(p.title) + '">Delete</button></div></td>' +
                '</tr>';
            }).join('') : Admin.row(7, 'No blogs match. Clear the filters or add a blog.');
        });
    }
    // Category selects keep their current value when repopulated
    function fillCategorySelectsPreserve() {
        var keepF = $('fCategory').value, keepB = $('bCategory').value;
        fillCategorySelects();
        $('fCategory').value = keepF; $('bCategory').value = keepB;
    }

    tbody.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) return;
        if (b.dataset.edit) edit(+b.dataset.edit);
        if (b.dataset.pub) {
            Admin.busy(b, Admin.api('admin/blogs/item.php?id=' + b.dataset.pub, { method: 'PATCH', body: { status: b.dataset.next } }))
                .then(function (res) { Admin.report(res); loadBlogs(); });
        }
        if (b.dataset.del) {
            Admin.ask({ title: 'Delete “' + b.dataset.name + '”?', text: 'The article and its featured image are deleted. This cannot be undone.', action: 'Delete blog', danger: true })
                .then(function (yes) {
                    if (!yes) return;
                    Admin.busy(b, Admin.api('admin/blogs/item.php?id=' + b.dataset.del, { method: 'DELETE' })).then(function (res) { Admin.report(res); loadBlogs(); });
                });
        }
    });
    $('fCategory').onchange = loadBlogs;
    $('fStatus').onchange = loadBlogs;
    $('fQ').addEventListener('input', Admin.debounce(loadBlogs, 350));
    $('reloadBtn').onclick = function () { Admin.busy(this, loadBlogs()); };

    /* ---- Gallery ---- */
    function renderGallery() {
        $('bGalleryThumbs').innerHTML = gallery.map(function (g, i) {
            var src = g.path ? thumb(g.path) : g.url;
            return '<div class="gallery-thumb"><img src="' + esc(src) + '" alt="">' +
                '<button type="button" class="gallery-del" data-gdel="' + i + '" aria-label="Remove image">×</button></div>';
        }).join('');
    }
    $('bGalleryThumbs').addEventListener('click', function (e) {
        var b = e.target.closest('[data-gdel]');
        if (!b) return;
        var g = gallery.splice(+b.dataset.gdel, 1)[0];
        if (g && g.url) URL.revokeObjectURL(g.url);
        renderGallery();
    });
    $('bGallery').addEventListener('change', function () {
        var files = Array.prototype.slice.call(this.files || []);
        this.value = '';
        files.forEach(function (f) {
            if (gallery.length >= GALLERY_MAX) { Admin.toast('Maximum ' + GALLERY_MAX + ' gallery images.', false); return; }
            if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { Admin.toast('Only JPG, PNG or WebP images are allowed.', false); return; }
            gallery.push({ file: f, url: URL.createObjectURL(f) });
        });
        renderGallery();
    });
    function clearGallery() {
        gallery.forEach(function (g) { if (g.url) URL.revokeObjectURL(g.url); });
        gallery = [];
        renderGallery();
        $('bGallery').value = '';
    }

    /* ---- Create / edit ---- */
    function openForm(p) {
        $('blogForm').reset();
        Admin.clearErrors({ title: 'bTitle', slug: 'bSlug', category_id: 'bCategory', excerpt: 'bExcerpt', author: 'bAuthor', published_at: 'bPublishedAt', meta_title: 'bMetaTitle', meta_description: 'bMetaDesc', gallery: 'bGallery' });
        editor.innerHTML = '';
        slugTouched = false;
        $('bId').value = p ? p.id : '';
        if (p) {
            $('bTitle').value = p.title || '';
            $('bSlug').value = p.slug || '';
            $('bCategory').value = p.category_id || '';
            $('bExcerpt').value = p.excerpt || '';
            $('bAuthor').value = p.author || '';
            $('bStatus').value = p.status || 'draft';
            $('bFeatured').value = p.is_featured == 1 ? '1' : '0';
            $('bPublishedAt').value = p.published_at ? String(p.published_at).replace(' ', 'T').substring(0, 16) : '';
            $('bMetaTitle').value = p.meta_title || '';
            $('bMetaDesc').value = p.meta_description || '';
            editor.innerHTML = p.content || '';
            var img = $('bImagePreview');
            img.hidden = !p.image_path;
            if (p.image_path) img.src = thumb(p.image_path);
            $('bRemoveImageWrap').hidden = !p.image_path;
            $('bRemoveImage').checked = false;
            $('bPreview').hidden = false;
            $('bPreview').href = blogBase + encodeURIComponent(p.slug);
            slugTouched = true;
        } else {
            $('bImagePreview').hidden = true;
            $('bRemoveImageWrap').hidden = true;
            $('bPreview').hidden = true;
        }
        $('formTitle').textContent = p ? 'Edit: ' + p.title : 'Add Blog';
        $('bSubmit').textContent = p ? 'Update Blog' : 'Save Blog';
        clearGallery();
        if (p && Array.isArray(p.gallery_paths)) {
            p.gallery_paths.slice(0, GALLERY_MAX).forEach(function (path) { gallery.push({ path: path }); });
            renderGallery();
        }
        $('formCard').hidden = false;
        $('formCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        history.replaceState(null, '', pageUrl + (p ? '?edit=' + p.id : ''));
    }
    function closeForm() {
        $('formCard').hidden = true;
        history.replaceState(null, '', pageUrl);
    }
    function edit(id) {
        Admin.api('admin/blogs/item.php?id=' + id).then(function (res) {
            if (Admin.report(res) && res.body.data && res.body.data.blog) openForm(res.body.data.blog);
        });
    }
    $('newBtn').onclick = function () { openForm(null); };
    $('bCancel').onclick = function (e) { e.preventDefault(); closeForm(); };
    $('bTitle').addEventListener('input', function () {
        if (!slugTouched) $('bSlug').value = slugifyClient(this.value);
    });
    $('bSlug').addEventListener('input', function () { slugTouched = this.value.trim() !== ''; });
    Admin.previewFile($('bImage'), $('bImagePreview'));
    $('bImage').addEventListener('change', function () {
        if (this.files && this.files[0]) $('bRemoveImageWrap').hidden = false;
    });

    $('blogForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var id = $('bId').value;
        var fd = new FormData();
        fd.append('title', $('bTitle').value);
        fd.append('slug', $('bSlug').value);
        fd.append('category_id', $('bCategory').value || '0');
        fd.append('excerpt', $('bExcerpt').value);
        fd.append('author', $('bAuthor').value);
        fd.append('content', editor.innerHTML);
        fd.append('status', $('bStatus').value);
        fd.append('is_featured', $('bFeatured').value);
        fd.append('published_at', $('bPublishedAt').value);
        fd.append('meta_title', $('bMetaTitle').value);
        fd.append('meta_description', $('bMetaDesc').value);
        if ($('bImage').files && $('bImage').files[0]) fd.append('featured_image', $('bImage').files[0]);
        if (id && $('bRemoveImage').checked) fd.append('remove_image', '1');

        // Gallery: spec keeps order — saved paths stay, new files become "new:N".
        var spec = [], newIdx = 0;
        gallery.forEach(function (g) {
            if (g.path) spec.push(g.path);
            else { spec.push('new:' + newIdx); fd.append('gallery_files[]', g.file); newIdx++; }
        });
        fd.append('gallery_spec', JSON.stringify(spec));

        var url = id ? 'admin/blogs/item.php?id=' + id : 'admin/blogs/index.php';
        Admin.busy($('bSubmit'), Admin.api(url, { method: 'POST', body: fd })).then(function (res) {
            if (!Admin.report(res)) {
                Admin.fieldErrors({ title: 'bTitle', slug: 'bSlug', category_id: 'bCategory', excerpt: 'bExcerpt', published_at: 'bPublishedAt', gallery: 'bGallery' }, res.body.errors);
                return;
            }
            closeForm();
            loadBlogs();
        });
    });

    /* ---- Boot ---- */
    loadBlogs().then(function () {
        if ($('bId').value) edit(+$('bId').value);
    });
})();
</script>
