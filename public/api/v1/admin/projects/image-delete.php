<?php
// DELETE /api/v1/admin/projects/image-delete.php?id=9&project_id=123
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'DELETE') json_error('Method not allowed.', 405);
Csrf::verifyApiOrFail();

$imageId = (int)($_GET['id'] ?? 0);
$projectId = (int)($_GET['project_id'] ?? 0);
$path = ProjectRepository::deleteImage($imageId, $projectId);
if ($path === null) json_error('Image not found.', 404);
UploadService::delete($path);
AuditService::log('project_image_deleted', 'project', $projectId, ['image_id' => $imageId]);
json_ok([], 'Image deleted.');
