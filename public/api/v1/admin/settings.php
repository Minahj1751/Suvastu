<?php
// GET   /api/v1/admin/settings — admin-editable site settings
// PATCH /api/v1/admin/settings — update allowlisted keys only
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    $all = SettingsRepository::all();
    $out = [];
    foreach (SettingsRepository::ADMIN_EDITABLE as $k) $out[$k] = $all[$k] ?? null;
    json_ok(['settings' => $out]);
}

if ($method === 'PATCH' || $method === 'PUT') {
    Csrf::verifyApiOrFail();
    $clean = SettingsRepository::filterEditable(request_input(), SettingsRepository::ADMIN_EDITABLE);
    if (!$clean) json_error('No editable settings provided.', 422);
    foreach ($clean as $k => $v) SettingsRepository::set($k, $v, (int)$admin['id']);
    AuditService::log('settings_updated', 'site_settings', null, ['keys' => array_keys($clean)]);
    json_ok(['settings' => $clean], 'Settings saved.');
}

json_error('Method not allowed.', 405);
