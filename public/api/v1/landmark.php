<?php
// GET /api/v1/landmark.php — published landmark for the static landmark page.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$landmark = null;
try {
    $landmark = Database::one(
        'SELECT * FROM landmarks WHERE is_published = 1 ORDER BY is_featured DESC, sort_order, id LIMIT 1'
    );
} catch (Throwable $e) {
    $landmark = null;
}

function landmark_asset_url(?string $path): ?string
{
    if (!$path) return null;
    if (preg_match('#^https?://#i', $path)) return $path;
    if (str_starts_with($path, 'assets/')) return url($path);
    return asset($path);
}

if ($landmark) {
    $landmark['hero_image_url'] = landmark_asset_url($landmark['hero_image'] ?? null);
    $landmark['hero_video_url'] = landmark_asset_url($landmark['hero_video'] ?? null);
}

json_ok(['landmark' => $landmark]);
