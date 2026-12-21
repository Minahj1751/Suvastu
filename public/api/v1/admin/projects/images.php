<?php
// POST /api/v1/admin/projects/images.php?project_id=123  (multipart "image" + optional "alt_text", "sort_order")
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'POST') json_error('Method not allowed.', 405);
Csrf::verifyApiOrFail();

$projectId = (int)($_GET['project_id'] ?? input('project_id', 0));
if ($projectId <= 0 || !ProjectRepository::findAny($projectId)) json_error('Project not found.', 404);

$up = UploadService::storeImage($_FILES['image'] ?? [], 'projects');
if (!$up['ok']) json_error($up['error'], 422);

$alt = Validators::str($_POST['alt_text'] ?? null, 190);
$order = max(0, min(999, (int)($_POST['sort_order'] ?? 0)));
$imageId = ProjectRepository::addImage($projectId, $up['path'], $alt, $order);
AuditService::log('project_image_added', 'project', $projectId, ['image_id' => $imageId]);
json_ok(['id' => $imageId, 'image_path' => $up['path']], 'Image added.', 201);
