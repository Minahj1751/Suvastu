<?php
// GET|POST|PUT|PATCH|DELETE /api/v1/admin/blogs/item.php?id=123
// POST is accepted for updates because PHP only parses multipart bodies on POST.
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();
$id = (int)($_GET['id'] ?? input('id', 0));
if ($id <= 0) json_error('Blog id is required.', 422);

$existing = BlogRepository::findAny($id);
if (!$existing) json_error('Blog not found.', 404);

if ($method === 'GET') {
    unset($existing['created_by']);
    json_ok(['blog' => $existing]);
}

if ($method === 'DELETE') {
    Csrf::verifyApiOrFail();
    $paths = BlogRepository::galleryPaths($existing['gallery'] ?? null);
    if (!empty($existing['image_path']) && !str_starts_with($existing['image_path'], 'assets/')) {
        UploadService::delete($existing['image_path']);
    }
    foreach ($paths as $gp) {
        if (!str_starts_with($gp, 'assets/')) UploadService::delete($gp);
    }
    BlogRepository::delete($id);
    AuditService::log('blog_deleted', 'blog', $id, ['title' => $existing['title']]);
    json_ok([], 'Blog deleted.');
}

if ($method === 'PUT' || $method === 'PATCH' || $method === 'POST') {
    reject_oversized_upload();
    Csrf::verifyApiOrFail();
    $in = request_input();

    // PATCH-style partial updates: merge over the existing row first.
    $merged = array_merge($existing, $in);
    [$data, $errors] = BlogInput::validate($merged);
    if ($errors) json_error('Validation failed.', 422, $errors);

    // Slug: editable, but must stay unique.
    $slug = $data['slug'] ?: $existing['slug'];
    if ($slug !== $existing['slug'] || empty($existing['slug'])) {
        $slug = BlogRepository::uniqueSlug($slug, $id);
    }
    $data['slug'] = $slug;

    // Featured image: new upload wins; explicit remove_image flag clears it.
    if (!empty($_FILES['featured_image']) && ($_FILES['featured_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = UploadService::storeImage($_FILES['featured_image'], 'blogs');
        if (!$up['ok']) json_error($up['error'], 422);
        if (!empty($existing['image_path']) && !str_starts_with($existing['image_path'], 'assets/')) {
            UploadService::delete($existing['image_path']);
        }
        $data['image_path'] = $up['path'];
    } elseif (in_array($in['remove_image'] ?? null, [1, '1', true, 'true', 'on'], true)) {
        if (!empty($existing['image_path']) && !str_starts_with($existing['image_path'], 'assets/')) {
            UploadService::delete($existing['image_path']);
        }
        $data['image_path'] = null;
    } else {
        $data['image_path'] = $existing['image_path'];
    }

    $data['content'] = HtmlSanitizer::clean($data['content']);
    if ($data['status'] === 'published' && !$data['published_at']) {
        $data['published_at'] = $existing['published_at'] ?: date('Y-m-d H:i:s');
    }

    BlogRepository::update($id, $data);

    // Remove gallery files that are no longer referenced.
    $removed = array_diff(
        BlogRepository::galleryPaths($existing['gallery'] ?? null),
        BlogRepository::galleryPaths($data['gallery'] ?? null)
    );
    foreach ($removed as $gp) {
        if (!str_starts_with($gp, 'assets/')) UploadService::delete($gp);
    }
    AuditService::log('blog_updated', 'blog', $id, ['title' => $data['title']]);
    json_ok(['id' => $id], 'Blog updated.');
}

json_error('Method not allowed.', 405);
