<?php
// GET|PATCH /api/v1/admin/career/applications/item.php?id=123
require_once dirname(__DIR__, 6) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();
$id = (int)($_GET['id'] ?? input('id', 0));
if ($id <= 0) json_error('Application id is required.', 422);

$app = CareerRepository::findApplication($id);
if (!$app) json_error('Application not found.', 404);

if ($method === 'GET') {
    json_ok(['application' => $app]);
}

if ($method === 'PATCH' || $method === 'POST') {
    Csrf::verifyApiOrFail();
    $in = request_input();
    if (isset($in['application_status'])) {
        $st = Validators::in($in['application_status'], CareerRepository::APP_STATUSES);
        if (!$st) json_error('Invalid application status.', 422);
        CareerRepository::updateApplicationStatus($id, $st);
        AuditService::log('job_application_status', 'job_application', $id, ['status' => $st]);
        json_ok([], 'Application status updated.');
    }
    json_error('Nothing to update.', 422);
}

json_error('Method not allowed.', 405);
