<?php
// POST /api/v1/admin/projects/images.php?project_id=123  (multipart "images[]" + optional "alt_text", "sort_order")
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'POST') json_error('Method not allowed.', 405);
Csrf::verifyApiOrFail();

$projectId = (int)($_GET['project_id'] ?? input('project_id', 0));
if ($projectId <= 0 || !ProjectRepository::findAny($projectId)) json_error('Project not found.', 404);

reject_oversized_upload();

$files = [];
if (isset($_FILES['images'])) {
    $multiple = $_FILES['images'];
    if (is_array($multiple['name'] ?? null)) {
        foreach ($multiple['name'] as $i => $name) {
            $files[] = [
                'name' => $name,
                'type' => $multiple['type'][$i] ?? '',
                'tmp_name' => $multiple['tmp_name'][$i] ?? '',
                'error' => $multiple['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $multiple['size'][$i] ?? 0,
            ];
        }
    } else {
        $files[] = $multiple;
    }
} elseif (isset($_FILES['image'])) {
    $files[] = $_FILES['image'];
}
if (!$files) json_error('Please select at least one image.', 422);

$alt = Validators::str($_POST['alt_text'] ?? null, 190);
$baseOrder = max(0, min(999, (int)($_POST['sort_order'] ?? 0)));
$storedPaths = [];
foreach ($files as $file) {
    $up = UploadService::storeImage($file, 'projects');
    if (!$up['ok']) {
        foreach ($storedPaths as $path) UploadService::delete($path);
        json_error($up['error'], 422);
    }
    $storedPaths[] = $up['path'];
}

$pdo = Database::pdo();
$imageIds = [];
try {
    $pdo->beginTransaction();
    foreach ($storedPaths as $i => $path) {
        $imageIds[] = ProjectRepository::addImage($projectId, $path, $alt, $baseOrder + $i);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    foreach ($storedPaths as $path) UploadService::delete($path);
    throw $e;
}

foreach ($imageIds as $imageId) {
    AuditService::log('project_image_added', 'project', $projectId, ['image_id' => $imageId]);
}
json_ok(['ids' => $imageIds], count($imageIds) . ' image(s) uploaded.', 201);
