<?php
// GET  /api/v1/admin/blogs?category_id=&status=&q=
// POST /api/v1/admin/blogs  — create blog (multipart or JSON; featured_image optional file field)
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    $filters = [
        'category_id' => $_GET['category_id'] ?? null,
        'status'      => $_GET['status'] ?? null,
        'q'           => isset($_GET['q']) ? mb_substr(trim((string)$_GET['q']), 0, 120) : '',
    ];
    json_ok([
        'blogs'      => BlogRepository::adminList($filters),
        'categories' => BlogRepository::categories(),
    ]);
}

if ($method === 'POST') {
    reject_oversized_upload();
    Csrf::verifyApiOrFail();
    $in = request_input();
    [$data, $errors] = BlogInput::validate($in);
    if ($errors) json_error('Validation failed.', 422, $errors);

    // Featured image upload (multipart field "featured_image")
    $imagePath = null;
    $imageUploaded = false;
    if (!empty($_FILES['featured_image']) && ($_FILES['featured_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = UploadService::storeImage($_FILES['featured_image'], 'blogs');
        if (!$up['ok']) json_error($up['error'], 422);
        $imagePath = $up['path'];
        $imageUploaded = true;
    } elseif (!empty($in['image_path'])) {
        $p = (string)$in['image_path'];
        if (UploadService::resolve($p) || str_starts_with($p, 'assets/')) $imagePath = $p;
    }
    $data['image_path'] = $imagePath;
    $data['content'] = HtmlSanitizer::clean($data['content']);

    $data['slug'] = BlogRepository::uniqueSlug($data['slug'] ?: $data['title']);
    if ($data['status'] === 'published' && !$data['published_at']) {
        $data['published_at'] = date('Y-m-d H:i:s');
    }

    $id = BlogRepository::create($data);
    if ($imageUploaded && !$id) UploadService::delete($imagePath); // unreachable, safety net
    AuditService::log('blog_created', 'blog', $id, ['title' => $data['title']]);
    json_ok(['id' => $id], 'Blog created.', 201);
}

json_error('Method not allowed.', 405);
