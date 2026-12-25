<?php
// GET  /api/v1/admin/projects?category=&status=&published=
// POST /api/v1/admin/projects  — create project (multipart or JSON; cover_image optional file field)
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    $filters = [
        'category' => $_GET['category'] ?? null,
        'status' => $_GET['status'] ?? null,
        'published' => $_GET['published'] ?? null,
    ];
    json_ok(['projects' => ProjectRepository::adminList($filters)]);
}

if ($method === 'POST') {
    reject_oversized_upload();
    Csrf::verifyApiOrFail();
    $in = request_input();
    [$data, $errors] = ProjectInput::validate($in);
    if ($errors) json_error('Validation failed.', 422, $errors);

    // Optional cover image upload (multipart field "cover_image")
    $coverPath = null;
    $coverUploaded = false;
    if (!empty($_FILES['cover_image']) && ($_FILES['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = UploadService::storeImage($_FILES['cover_image'], 'projects');
        if (!$up['ok']) json_error($up['error'], 422);
        $coverPath = $up['path'];
        $coverUploaded = true;
    } elseif (!empty($in['cover_image_path'])) {
        // Allow referencing an already-uploaded image path (validated)
        $p = (string)$in['cover_image_path'];
        if (UploadService::resolve($p)) $coverPath = $p;
    }
    $data['cover_image'] = $coverPath;

    // Optional brochure PDF upload (multipart field "brochure")
    $brochurePath = null;
    $brochureUploaded = false;
    if (!empty($_FILES['brochure']) && ($_FILES['brochure']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = UploadService::storePdf($_FILES['brochure'], 'brochures');
        if (!$up['ok']) json_error($up['error'], 422);
        $brochurePath = $up['path'];
        $brochureUploaded = true;
    }
    $data['brochure_path'] = $brochurePath;

    $data['slug'] = ProjectRepository::uniqueSlug($data['name'] . '-' . ($data['location_name'] ?? ''), 0);
    $data['is_published'] = $data['is_published'] ?? 0;

    $id = ProjectRepository::create($data, (int)$admin['id']);
    $floorPlanPaths = [];
    $rollbackCreate = static function () use ($id, &$floorPlanPaths, $coverUploaded, $coverPath, $brochureUploaded, $brochurePath): void {
        ProjectRepository::delete($id);
        foreach ($floorPlanPaths as $path) UploadService::delete($path);
        if ($coverUploaded && $coverPath) UploadService::delete($coverPath);
        if ($brochureUploaded && $brochurePath) UploadService::delete($brochurePath);
    };
    try {
        foreach (UploadService::uploadedFiles($_FILES['floor_plan_images'] ?? []) as $index => $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $up = UploadService::storeFloorPlanImage($file, $id);
            if (!$up['ok']) {
                $rollbackCreate();
                json_error($up['error'], 422);
            }
            $floorPlanPaths[] = $up['path'];
            ProjectRepository::addFloorPlanImage($id, $up['path'], $index);
        }
    } catch (Throwable $e) {
        $rollbackCreate();
        throw $e;
    }
    AuditService::log('project_created', 'project', $id, ['name' => $data['name']]);
    json_ok(['id' => $id], 'Project created.', 201);
}

json_error('Method not allowed.', 405);
