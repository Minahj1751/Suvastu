<?php
// GET   /api/v1/super-admin/settings — all public site settings
// PATCH /api/v1/super-admin/settings — update SUPER_EDITABLE keys
// POST  /api/v1/super-admin/settings — multipart logo upload (field "logo")
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$actor = Auth::requireRole([Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    $all = SettingsRepository::all();
    $out = [];
    foreach (array_merge(SettingsRepository::SUPER_EDITABLE, SettingsRepository::ADMIN_EDITABLE) as $k) {
        $out[$k] = $all[$k] ?? null;
    }
    json_ok(['settings' => $out]);
}

if ($method === 'PATCH' || $method === 'PUT') {
    Csrf::verifyApiOrFail();
    $clean = SettingsRepository::filterEditable(request_input(), SettingsRepository::SUPER_EDITABLE);
    if (!$clean) json_error('No editable settings provided.', 422);
    $mdImages = ['about_md_image' => 'md_image', 'about_md2_image' => 'md2_image'];
    foreach ($mdImages as $key => $field) {
        $v = $clean[$key] ?? null;
        if ($v !== null && $v !== '' && UploadService::resolve((string)$v) === null) {
            json_error('Invalid MD section image path.', 422);
        }
    }
    $oldMdImages = [];
    foreach (array_keys($mdImages) as $key) $oldMdImages[$key] = (string)SettingsRepository::get($key, '');
    foreach ($clean as $k => $v) SettingsRepository::set($k, $v, (int)$actor['id']);
    foreach ($mdImages as $key => $field) {
        if (($clean[$key] ?? null) !== null && (string)$clean[$key] !== $oldMdImages[$key] && $oldMdImages[$key] !== '') {
            UploadService::delete($oldMdImages[$key]);
        }
    }
    AuditService::log('super_settings_updated', 'site_settings', null, ['keys' => array_keys($clean)]);
    json_ok(['settings' => $clean], 'Settings saved.');
}

if ($method === 'POST') {
    reject_oversized_upload();
    Csrf::verifyApiOrFail();
    foreach (['md_image' => 'about_md_image', 'md2_image' => 'about_md2_image'] as $field => $key) {
        $md = $_FILES[$field] ?? null;
        if (!is_array($md) || ($md['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $up = UploadService::storeImage($md, 'about-md');
        if (!$up['ok']) json_error($up['error'], 422);
        $old = (string)SettingsRepository::get($key, '');
        if ($old !== '' && UploadService::resolve($old) !== null) UploadService::delete($old);
        SettingsRepository::set($key, $up['path'], (int)$actor['id']);
        AuditService::log('about_md_image_updated', 'site_settings', null, ['path' => $up['path'], 'key' => $key]);
        json_ok(['image_url' => url('api/v1/file.php?path=' . rawurlencode($up['path']))], 'MD section photo updated.', 201);
    }
    $up = UploadService::storeImage($_FILES['logo'] ?? [], 'branding');
    if (!$up['ok']) json_error($up['error'], 422);
    $old = SettingsRepository::get('logo_path');
    if ($old) UploadService::delete($old);
    SettingsRepository::set('logo_path', $up['path'], (int)$actor['id']);
    AuditService::log('logo_updated', 'site_settings', null);
    json_ok(['logo_url' => url('api/v1/file.php?path=' . rawurlencode($up['path']))], 'Logo updated.', 201);
}

json_error('Method not allowed.', 405);
