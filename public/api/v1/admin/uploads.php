<?php
// POST /api/v1/admin/uploads — store one image for rich-text blog content.
// Returns { path, url } so the editor can insert an <img> immediately.
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'POST') json_error('Method not allowed.', 405);

reject_oversized_upload();
Csrf::verifyApiOrFail();

$file = $_FILES['image'] ?? null;
if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    json_error('Choose an image to upload.', 422);
}
$up = UploadService::storeImage($file, 'blog-content');
if (!$up['ok']) json_error($up['error'], 422);

json_ok([
    'path' => $up['path'],
    'url'  => url('api/v1/file.php?path=' . rawurlencode($up['path'])),
], 'Image uploaded.', 201);
