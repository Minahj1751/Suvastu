<?php
// GET|PATCH|DELETE /api/v1/admin/blog-categories/item.php?id=123
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();
$id = (int)($_GET['id'] ?? input('id', 0));
if ($id <= 0) json_error('Category id is required.', 422);

$cat = BlogRepository::category($id);
if (!$cat) json_error('Category not found.', 404);

if ($method === 'GET') {
    json_ok(['category' => $cat + ['posts' => BlogRepository::categoryUsage($id)]]);
}

if ($method === 'DELETE') {
    Csrf::verifyApiOrFail();
    $used = BlogRepository::categoryUsage($id);
    if ($used > 0) {
        json_error("This category is used by $used blog post(s). Reassign or delete those posts first.", 422);
    }
    BlogRepository::deleteCategory($id);
    AuditService::log('blog_category_deleted', 'blog_category', $id, ['name' => $cat['name']]);
    json_ok([], 'Category deleted.');
}

if ($method === 'PATCH' || $method === 'PUT' || $method === 'POST') {
    Csrf::verifyApiOrFail();
    $in = request_input();
    $name = Validators::str($in['name'] ?? null, 120) ?? $cat['name'];

    $slug = $cat['slug'];
    if (isset($in['slug']) && is_string($in['slug']) && trim($in['slug']) !== '' && $in['slug'] !== $cat['slug']) {
        $slug = strtolower(trim($in['slug']));
        $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
        if ($slug === '' || strlen($slug) > 140 || BlogRepository::categorySlugExists($slug, $id)) {
            json_error('That slug is invalid or already in use.', 422, ['slug' => 'Slug is invalid or already taken.']);
        }
    }

    BlogRepository::updateCategory($id, $name, $slug);
    AuditService::log('blog_category_updated', 'blog_category', $id, ['name' => $name]);
    json_ok(['id' => $id, 'name' => $name, 'slug' => $slug], 'Category updated.');
}

json_error('Method not allowed.', 405);
