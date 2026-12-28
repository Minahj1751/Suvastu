<?php
// GET  /api/v1/admin/career/settings — { enabled }
// POST /api/v1/admin/career/settings — { enabled: bool }  (Career page on/off)
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    json_ok(['enabled' => CareerRepository::enabled()]);
}

if ($method === 'POST') {
    Csrf::verifyApiOrFail();
    $in = request_input();
    $enabled = filter_var($in['enabled'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($enabled === null) json_error('enabled must be true or false.', 422);
    CareerRepository::setEnabled($enabled, (int)$admin['id']);
    AuditService::log('career_page_toggled', 'career_settings', 1, ['enabled' => $enabled]);
    json_ok(['enabled' => $enabled], $enabled ? 'Career page enabled.' : 'Career page disabled.');
}

json_error('Method not allowed.', 405);
