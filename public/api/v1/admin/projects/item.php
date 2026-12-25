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
    foreach ($existing['floor_plan_images'] ?? [] as $floorPlan) UploadService::delete($floorPlan['image_path']);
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

    $floorPlanRemoveIds = $in['remove_floor_plan_ids'] ?? [];
    if (!is_array($floorPlanRemoveIds)) json_error('Floor plan removals must be a list.', 422);
    $existingFloorPlanIds = array_map(
        static fn(array $image): int => (int)$image['id'],
        array_filter($existing['floor_plan_images'] ?? [], static fn(array $image): bool => $image['id'] !== null)
    );
    $validatedRemoveIds = [];
    foreach ($floorPlanRemoveIds as $value) {
        $imageId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($imageId === false || !in_array($imageId, $existingFloorPlanIds, true)) {
            json_error('A selected floor plan image does not belong to this project.', 422);
        }
        $validatedRemoveIds[] = $imageId;
    }
    $validatedRemoveIds = array_values(array_unique($validatedRemoveIds));
    $removeLegacyFloorPlan = in_array($in['remove_legacy_floor_plan'] ?? false, [1, '1', true, 'true', 'on'], true);

    $newFloorPlanPaths = [];
    $floorPlanFiles = UploadService::uploadedFiles($_FILES['floor_plan_images'] ?? []);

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

    foreach ($floorPlanFiles as $file) {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $up = UploadService::storeFloorPlanImage($file, $id);
        if (!$up['ok']) {
            foreach ($newFloorPlanPaths as $path) UploadService::delete($path);
            json_error($up['error'], 422);
        }
        $newFloorPlanPaths[] = $up['path'];
    }
    $data['floor_plan_image'] = $removeLegacyFloorPlan ? null : ($existing['floor_plan_image'] ?? null);

    $data['slug'] = $existing['slug']; // slug immutable after creation
    if ($data['is_published'] === null) $data['is_published'] = (int)$existing['is_published'];

    $removedFloorPlanPaths = [];
    $nextFloorPlanOrder = 0;
    foreach ($existing['floor_plan_images'] ?? [] as $floorPlan) {
        $nextFloorPlanOrder = max($nextFloorPlanOrder, (int)$floorPlan['sort_order'] + 1);
    }
    $pdo = Database::pdo();
    $pdo->beginTransaction();
    try {
        ProjectRepository::update($id, $data);
        foreach ($newFloorPlanPaths as $path) {
            ProjectRepository::addFloorPlanImage($id, $path, $nextFloorPlanOrder++);
        }
        foreach ($validatedRemoveIds as $imageId) {
            $path = ProjectRepository::deleteFloorPlanImage($imageId, $id);
            if ($path === null) throw new RuntimeException('A selected floor plan image no longer exists.');
            $removedFloorPlanPaths[] = $path;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($newFloorPlanPaths as $path) UploadService::delete($path);
        throw $e;
    }
    foreach ($removedFloorPlanPaths as $path) UploadService::delete($path);
    if ($removeLegacyFloorPlan && !empty($existing['floor_plan_image'])) {
        UploadService::delete($existing['floor_plan_image']);
    }
    AuditService::log('project_updated', 'project', $id, ['name' => $data['name']]);
    json_ok(['id' => $id], 'Project updated.');
}

json_error('Method not allowed.', 405);
