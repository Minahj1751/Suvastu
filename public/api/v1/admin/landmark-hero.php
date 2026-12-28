<?php
// Landmark page hero media management (admin + super admin).
// GET    /api/v1/admin/landmark-hero          — current media library + selection
// POST   /api/v1/admin/landmark-hero          — multipart upload (field "file": video or image)
// DELETE /api/v1/admin/landmark-hero?path=..  — remove a media item
// PATCH  /api/v1/admin/landmark-hero          — save {mode, video, images[]}
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

function landmark_hero_media_all(): array
{
    $raw = SettingsRepository::get('landmark_hero_media', '[]');
    $list = json_decode((string)$raw, true);
    return is_array($list) ? $list : [];
}

function landmark_hero_media_save(array $list): void
{
    SettingsRepository::set('landmark_hero_media', json_encode(array_values($list), JSON_UNESCAPED_SLASHES), (int)Auth::user()['id']);
}

function landmark_hero_public_state(): array
{
    return [
        'media'          => landmark_hero_media_all(),
        'mode'           => SettingsRepository::get('landmark_hero_mode', 'video'),
        'video'          => SettingsRepository::get('landmark_hero_video', ''),
        'images'         => json_decode((string)SettingsRepository::get('landmark_hero_images', '[]'), true) ?: [],
        'name'           => SettingsRepository::get('landmark_hero_name', ''),
        'location'       => SettingsRepository::get('landmark_hero_location', ''),
        'description'    => SettingsRepository::get('landmark_hero_description', ''),
        'show_name'      => SettingsRepository::get('landmark_hero_show_name', '1') !== '0',
        'show_location'  => SettingsRepository::get('landmark_hero_show_location', '1') !== '0',
        'show_desc'      => SettingsRepository::get('landmark_hero_show_desc', '1') !== '0',
    ];
}

if ($method === 'GET') {
    json_ok(landmark_hero_public_state());
}

if ($method === 'POST') {
    reject_oversized_upload();
    Csrf::verifyApiOrFail();
    $file = $_FILES['file'] ?? [];
    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        json_error('No file received.', 422);
    }

    $up = UploadService::storeMedia($file, 'landmark-hero');
    if (!$up['ok']) json_error($up['error'], 422);
    $isVideo = ($up['type'] ?? 'image') === 'video';

    $list = landmark_hero_media_all();
    $list[] = [
        't' => $isVideo ? 'video' : 'image',
        'p' => $up['path'],
        'n' => basename((string)($file['name'] ?? '')),
    ];
    landmark_hero_media_save($list);
    AuditService::log('landmark_hero_media_uploaded', 'site_settings', null, ['path' => $up['path'], 'type' => $isVideo ? 'video' : 'image']);
    json_ok(['path' => $up['path'], 'type' => $isVideo ? 'video' : 'image'], 'Uploaded.', 201);
}

if ($method === 'DELETE') {
    Csrf::verifyApiOrFail();
    $path = (string)($_GET['path'] ?? '');
    if ($path === '' || UploadService::resolve($path) === null) {
        json_error('Invalid media path.', 422);
    }
    $list = array_values(array_filter(landmark_hero_media_all(), function ($m) use ($path) {
        return ($m['p'] ?? '') !== $path;
    }));
    landmark_hero_media_save($list);

    // Drop from selection if it was selected
    if (SettingsRepository::get('landmark_hero_video') === $path) {
        SettingsRepository::set('landmark_hero_video', '', (int)$admin['id']);
    }
    $sel = json_decode((string)SettingsRepository::get('landmark_hero_images', '[]'), true);
    if (is_array($sel) && in_array($path, $sel, true)) {
        SettingsRepository::set('landmark_hero_images', json_encode(array_values(array_diff($sel, [$path])), JSON_UNESCAPED_SLASHES), (int)$admin['id']);
    }
    UploadService::delete($path);
    AuditService::log('landmark_hero_media_deleted', 'site_settings', null, ['path' => $path]);
    json_ok([], 'Media removed.');
}

if ($method === 'PATCH' || $method === 'PUT') {
    Csrf::verifyApiOrFail();
    $in = request_input();

    $media = landmark_hero_media_all();
    $videos = array_values(array_map(fn($m) => $m['p'], array_filter($media, fn($m) => ($m['t'] ?? '') === 'video')));
    $images = array_values(array_map(fn($m) => $m['p'], array_filter($media, fn($m) => ($m['t'] ?? '') === 'image')));

    $mode = ($in['mode'] ?? 'video') === 'images' ? 'images' : 'video';
    $video = isset($in['video']) ? (string)$in['video'] : '';
    $selImages = isset($in['images']) && is_array($in['images']) ? array_map('strval', $in['images']) : [];

    if ($video !== '' && !in_array($video, $videos, true)) {
        json_error('Selected video is not in the media library.', 422);
    }
    $selImages = array_values(array_intersect($selImages, $images));

    SettingsRepository::set('landmark_hero_mode', $mode, (int)$admin['id']);
    SettingsRepository::set('landmark_hero_video', $video, (int)$admin['id']);
    SettingsRepository::set('landmark_hero_images', json_encode($selImages, JSON_UNESCAPED_SLASHES), (int)$admin['id']);

    if (array_key_exists('name', $in)) {
        SettingsRepository::set('landmark_hero_name', mb_substr(trim((string)$in['name']), 0, 200), (int)$admin['id']);
    }
    if (array_key_exists('location', $in)) {
        SettingsRepository::set('landmark_hero_location', mb_substr(trim((string)$in['location']), 0, 200), (int)$admin['id']);
    }
    if (array_key_exists('description', $in)) {
        SettingsRepository::set('landmark_hero_description', mb_substr(trim((string)$in['description']), 0, 2000), (int)$admin['id']);
    }
    if (array_key_exists('show_name', $in)) {
        SettingsRepository::set('landmark_hero_show_name', !empty($in['show_name']) ? '1' : '0', (int)$admin['id']);
    }
    if (array_key_exists('show_location', $in)) {
        SettingsRepository::set('landmark_hero_show_location', !empty($in['show_location']) ? '1' : '0', (int)$admin['id']);
    }
    if (array_key_exists('show_desc', $in)) {
        SettingsRepository::set('landmark_hero_show_desc', !empty($in['show_desc']) ? '1' : '0', (int)$admin['id']);
    }

    AuditService::log('landmark_hero_settings_updated', 'site_settings', null, ['mode' => $mode]);
    json_ok(landmark_hero_public_state(), 'Hero settings saved.');
}

json_error('Method not allowed.', 405);
