<?php
// GET  /api/v1/admin/blog-categories            — list with post counts
// POST /api/v1/admin/blog-categories            — create {name, slug?}
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    json_ok(['categories' => BlogRepository::categories(true)]);
}

if ($method === 'POST') {
    Csrf::verifyApiOrFail();
    $in = request_input();
    $name = Validators::str($in['name'] ?? null, 120);
    if (!$name) json_error('Category name is required (max 120 chars).', 422, ['name' => 'Category name is required.']);

    $slug = null;
    if (isset($in['slug']) && is_string($in['slug']) && trim($in['slug']) !== '') {
        $slug = strtolower(trim($in['slug']));
        $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
        if ($slug === '' || strlen($slug) > 140 || BlogRepository::categorySlugExists($slug)) {
            json_error('That slug is invalid or already in use.', 422, ['slug' => 'Slug is invalid or already taken.']);
        }
    }
    $slug = $slug ?: BlogRepository::uniqueCategorySlug($name);

    $id = BlogRepository::createCategory($name, $slug);
    AuditService::log('blog_category_created', 'blog_category', $id, ['name' => $name]);
    json_ok(['id' => $id, 'name' => $name, 'slug' => $slug], 'Category created.', 201);
}

json_error('Method not allowed.', 405);
