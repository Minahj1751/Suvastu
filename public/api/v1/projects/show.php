<?php
// GET /api/v1/projects/show.php?id=123  (or ?slug=name)
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$id = (int)($_GET['id'] ?? 0);
$slug = $_GET['slug'] ?? null;

$project = null;
if ($id > 0) {
    $project = ProjectRepository::findPublic($id);
} elseif (is_string($slug) && $slug !== '') {
    $row = Database::one('SELECT id FROM projects WHERE slug = ? AND is_published = 1', [substr($slug, 0, 220)]);
    if ($row) $project = ProjectRepository::findPublic((int)$row['id']);
}

if (!$project) json_error('Project not found.', 404);
// Never leak internal fields publicly
unset($project['created_by']);

if (!empty($project['images']) && is_array($project['images'])) {
    foreach ($project['images'] as &$im) {
        $im['image_url'] = url('api/v1/file.php?path=' . rawurlencode($im['image_path'] ?? ''));
    }
    unset($im);
}
if (!empty($project['brochure_path'])) {
    $project['brochure_url'] = url('api/v1/file.php?path=' . rawurlencode($project['brochure_path']));
}
$project['units'] = ProjectRepository::units((int)$project['id']);
$next = ProjectRepository::nextPublished((int)$project['id']);
if ($next && (int)$next['id'] === (int)$project['id']) $next = null;
$project['next'] = $next;

json_ok(['project' => $project]);
