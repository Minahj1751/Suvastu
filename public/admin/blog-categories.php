<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Blog Categories';
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head">
    <div><h1>Blog Categories</h1></div>
    <a href="<?= url('admin/blogs.php') ?>" class="btn btn-outline">Back to Blogs</a>
</div>

<div class="card">
    <div class="card-head"><h3>Add Category</h3></div>
    <form id="catForm" class="toolbar" novalidate>
        <input type="text" id="cName" placeholder="Category name (e.g. Architecture)" maxlength="120" required aria-label="Category name">
        <input type="text" id="cSlug" placeholder="slug (optional)" maxlength="140" aria-label="Category slug">
        <button class="btn" type="submit">Add Category</button>
    </form>
    <p class="hint muted">The slug is generated from the name when left empty. Categories used by posts cannot be deleted — reassign those posts first.</p>
</div>

<div class="card flush">
    <div class="table-wrap">
    <table class="data" id="catTable">
        <thead><tr><th>Name</th><th>Slug</th><th>Posts</th><th>Created</th><th></th></tr></thead>
        <tbody></tbody>
    </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = Admin.esc;
    var tbody = document.querySelector('#catTable tbody');

    function load() {
        return Admin.api('admin/blog-categories/index.php').then(function (res) {
            if (!res.ok) { tbody.innerHTML = Admin.row(5, res.body.message || 'Failed to load.'); return; }
            var rows = res.body.data.categories;
            tbody.innerHTML = rows.length ? rows.map(function (c) {
                return '<tr>' +
                    '<td class="wide" data-label="Name"><strong>' + esc(c.name) + '</strong></td>' +
                    '<td data-label="Slug"><span class="muted mono">' + esc(c.slug) + '</span></td>' +
                    '<td data-label="Posts">' + (c.posts || 0) + '</td>' +
                    '<td data-label="Created">' + esc(String(c.created_at || '').substring(0, 10)) + '</td>' +
                    '<td><div class="actions">' +
                        '<button type="button" class="btn btn-sm btn-outline" data-edit="' + c.id + '" data-name="' + esc(c.name) + '">Rename</button>' +
                        '<button type="button" class="btn btn-sm btn-danger" data-del="' + c.id + '" data-name="' + esc(c.name) + '" data-used="' + (c.posts || 0) + '">Delete</button>' +
                    '</div></td></tr>';
            }).join('') : Admin.row(5, 'No categories yet. Add one above.');
        });
    }

    tbody.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) return;
        if (b.dataset.edit) {
            var name = window.prompt('Category name:', b.dataset.name);
            if (name === null || !name.trim()) return;
            Admin.busy(b, Admin.api('admin/blog-categories/item.php?id=' + b.dataset.edit, { method: 'PATCH', body: { name: name.trim() } }))
                .then(function (res) { Admin.report(res); load(); });
        }
        if (b.dataset.del) {
            var used = +b.dataset.used;
            if (used > 0) {
                Admin.toast('This category is used by ' + used + ' post(s). Reassign them first.', false);
                return;
            }
            Admin.ask({ title: 'Delete “' + b.dataset.name + '”?', text: 'The category is removed. Posts keep their content but lose the category.', action: 'Delete category', danger: true })
                .then(function (yes) {
                    if (!yes) return;
                    Admin.busy(b, Admin.api('admin/blog-categories/item.php?id=' + b.dataset.del, { method: 'DELETE' }))
                        .then(function (res) { Admin.report(res); load(); });
                });
        }
    });

    $('catForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = this.querySelector('button[type=submit]');
        Admin.busy(btn, Admin.api('admin/blog-categories/index.php', {
            method: 'POST',
            body: { name: $('cName').value.trim(), slug: $('cSlug').value.trim() }
        })).then(function (res) {
            if (Admin.report(res)) { $('cName').value = ''; $('cSlug').value = ''; load(); }
        });
    });

    load();
})();
</script>
