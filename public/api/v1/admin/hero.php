<?php
// Homepage hero media management (admin + super admin).
// GET    /api/v1/admin/hero          — current media library + selection
// POST   /api/v1/admin/hero          — multipart upload (field "file": video or image)
// DELETE /api/v1/admin/hero?path=..  — remove a media item
// PATCH  /api/v1/admin/hero          — save {mode, video, images[]}
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

function hero_media_all(): array
{
    $raw = SettingsRepository::get('hero_media', '[]');
    $list = json_decode((string)$raw, true);
    return is_array($list) ? $list : [];
}

function hero_media_save(array $list): void
{
    SettingsRepository::set('hero_media', json_encode(array_values($list), JSON_UNESCAPED_SLASHES), (int)Auth::user()['id']);
}

function hero_video_url(string $path): string
{
    return url('api/v1/file.php?path=' . rawurlencode($path));
}

function hero_public_state(): array
{
    $media = hero_media_all();
    $images = json_decode((string)SettingsRepository::get('hero_images', '[]'), true);
    return [
        'media'        => $media,
        'mode'         => SettingsRepository::get('hero_mode', 'video'),
        'video'        => SettingsRepository::get('hero_video', ''),
        'images'       => is_array($images) ? $images : [],
        'tagline'      => SettingsRepository::get('hero_subtitle', ''),
        'show_tagline' => SettingsRepository::get('hero_show_subtitle', '1') !== '0',
        'title'        => SettingsRepository::get('hero_title', ''),
        'show_title'   => SettingsRepository::get('hero_show_title', '1') !== '0',
    ];
}

if ($method === 'GET') {
    json_ok(hero_public_state());
}

if ($method === 'POST') {
    reject_oversized_upload();
    Csrf::verifyApiOrFail();
    $file = $_FILES['file'] ?? [];
    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        json_error('No file received.', 422);
    }

    $up = UploadService::storeMedia($file, 'hero');
    if (!$up['ok']) json_error($up['error'], 422);
    $isVideo = ($up['type'] ?? 'image') === 'video';

    $list = hero_media_all();
    $list[] = [
        't' => $isVideo ? 'video' : 'image',
        'p' => $up['path'],
        'n' => basename((string)($file['name'] ?? '')),
    ];
    hero_media_save($list);
    AuditService::log('hero_media_uploaded', 'site_settings', null, ['path' => $up['path'], 'type' => $isVideo ? 'video' : 'image']);
    json_ok(['path' => $up['path'], 'type' => $isVideo ? 'video' : 'image'], 'Uploaded.', 201);
}

if ($method === 'DELETE') {
    Csrf::verifyApiOrFail();
    $path = (string)($_GET['path'] ?? '');
    if ($path === '' || UploadService::resolve($path) === null) {
        json_error('Invalid media path.', 422);
    }
    $list = array_values(array_filter(hero_media_all(), function ($m) use ($path) {
        return ($m['p'] ?? '') !== $path;
    }));
    hero_media_save($list);

    // Drop from selection if it was selected
    if (SettingsRepository::get('hero_video') === $path) {
        SettingsRepository::set('hero_video', '', (int)$admin['id']);
    }
    $sel = json_decode((string)SettingsRepository::get('hero_images', '[]'), true);
    if (is_array($sel) && in_array($path, $sel, true)) {
        SettingsRepository::set('hero_images', json_encode(array_values(array_diff($sel, [$path])), JSON_UNESCAPED_SLASHES), (int)$admin['id']);
    }
    UploadService::delete($path);
    AuditService::log('hero_media_deleted', 'site_settings', null, ['path' => $path]);
    json_ok([], 'Media removed.');
}

if ($method === 'PATCH' || $method === 'PUT') {
    Csrf::verifyApiOrFail();
    $in = request_input();

    $media = hero_media_all();
    $videos = array_values(array_map(fn($m) => $m['p'], array_filter($media, fn($m) => ($m['t'] ?? '') === 'video')));
    $images = array_values(array_map(fn($m) => $m['p'], array_filter($media, fn($m) => ($m['t'] ?? '') === 'image')));

    $mode = ($in['mode'] ?? 'video') === 'images' ? 'images' : 'video';
    $video = isset($in['video']) ? (string)$in['video'] : '';
    $selImages = isset($in['images']) && is_array($in['images']) ? array_map('strval', $in['images']) : [];

    if ($video !== '' && !in_array($video, $videos, true)) {
        json_error('Selected video is not in the media library.', 422);
    }
    $selImages = array_values(array_intersect($selImages, $images));

    SettingsRepository::set('hero_mode', $mode, (int)$admin['id']);
    SettingsRepository::set('hero_video', $video, (int)$admin['id']);
    SettingsRepository::set('hero_images', json_encode($selImages, JSON_UNESCAPED_SLASHES), (int)$admin['id']);

    if (array_key_exists('tagline', $in)) {
        SettingsRepository::set('hero_subtitle', mb_substr(trim((string)$in['tagline']), 0, 2000), (int)$admin['id']);
    }
    if (array_key_exists('show_tagline', $in)) {
        SettingsRepository::set('hero_show_subtitle', !empty($in['show_tagline']) ? '1' : '0', (int)$admin['id']);
    }
    if (array_key_exists('title', $in)) {
        SettingsRepository::set('hero_title', mb_substr(trim((string)$in['title']), 0, 500), (int)$admin['id']);
    }
    if (array_key_exists('show_title', $in)) {
        SettingsRepository::set('hero_show_title', !empty($in['show_title']) ? '1' : '0', (int)$admin['id']);
    }

    AuditService::log('hero_settings_updated', 'site_settings', null, ['mode' => $mode]);
    json_ok(hero_public_state(), 'Hero settings saved.');
}

json_error('Method not allowed.', 405);
