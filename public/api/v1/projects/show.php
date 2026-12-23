<?php
// GET /api/v1/projects/show.php?id=123  (or ?slug=name)
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$id = (int)($_GET['id'] ?? 0);
$slug = $_GET['slug'] ?? null;

$project = null;
if ($id > 0) {
    $project = ProjectRepository::findPublic($id);
} elseif (is_string($slug) && $slug !== '') {
    $project = ProjectRepository::findPublicBySlug(substr($slug, 0, 220));
}
if (!$project) json_error('Project not found.', 404);

json_ok(['project' => ProjectRepository::publicDetail($project)]);
