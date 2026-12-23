<?php
// POST|PUT|PATCH|DELETE /api/v1/admin/projects/item.php?id=123
// POST is accepted for updates because PHP only parses multipart bodies on POST.
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();
$id = (int)($_GET['id'] ?? input('id', 0));
if ($id <= 0) json_error('Project id is required.', 422);

$existing = ProjectRepository::findAny($id);
if (!$existing) json_error('Project not found.', 404);

if ($method === 'GET') {
    unset($existing['created_by']);
    json_ok(['project' => $existing]);
}

if ($method === 'DELETE') {
    Csrf::verifyApiOrFail();
    // Delete associated uploaded files
    if ($existing['cover_image']) UploadService::delete($existing['cover_image']);
    if ($existing['brochure_path']) UploadService::delete($existing['brochure_path']);
    foreach ($existing['images'] ?? [] as $img) UploadService::delete($img['image_path']);
    ProjectRepository::delete($id);
    AuditService::log('project_deleted', 'project', $id, ['name' => $existing['name']]);
    json_ok([], 'Project deleted.');
}

if ($method === 'PUT' || $method === 'PATCH' || $method === 'POST') {
    reject_oversized_upload();
    Csrf::verifyApiOrFail();
    $in = request_input();
    [$data, $errors] = ProjectInput::validate(array_merge($existing, $in));
    if ($errors) json_error('Validation failed.', 422, $errors);

    // Cover image: new upload wins, else keep existing
    if (!empty($_FILES['cover_image']) && ($_FILES['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = UploadService::storeImage($_FILES['cover_image'], 'projects');
        if (!$up['ok']) json_error($up['error'], 422);
        if ($existing['cover_image']) UploadService::delete($existing['cover_image']);
        $data['cover_image'] = $up['path'];
    } else {
        $data['cover_image'] = $existing['cover_image'];
    }

    // Brochure PDF: new upload replaces the old one; otherwise keep existing
    if (!empty($_FILES['brochure']) && ($_FILES['brochure']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = UploadService::storePdf($_FILES['brochure'], 'brochures');
        if (!$up['ok']) json_error($up['error'], 422);
        if ($existing['brochure_path']) UploadService::delete($existing['brochure_path']);
        $data['brochure_path'] = $up['path'];
    } else {
        $data['brochure_path'] = $existing['brochure_path'];
    }
    $data['slug'] = $existing['slug']; // slug immutable after creation
    if ($data['is_published'] === null) $data['is_published'] = (int)$existing['is_published'];

    ProjectRepository::update($id, $data);
    AuditService::log('project_updated', 'project', $id, ['name' => $data['name']]);
    json_ok(['id' => $id], 'Project updated.');
}

json_error('Method not allowed.', 405);
