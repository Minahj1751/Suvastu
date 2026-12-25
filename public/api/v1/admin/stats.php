<?php
// GET /api/v1/admin/stats — dashboard counts
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$projects = ProjectRepository::counts();
$queryRows = QueryRepository::counts();
$queries = ['total' => QueryRepository::total()];
foreach ($queryRows as $r) $queries[$r['query_status']] = (int)$r['c'];

$blogRows = Database::all('SELECT status, COUNT(*) c FROM blog_posts GROUP BY status');
$blogs = ['total' => 0, 'published' => 0, 'draft' => 0, 'unpublished' => 0];
foreach ($blogRows as $r) {
    $blogs['total'] += (int)$r['c'];
    if (isset($blogs[$r['status']])) $blogs[$r['status']] = (int)$r['c'];
}

json_ok([
    'projects' => $projects,
    'queries' => $queries,
    'leads' => LeadRepository::stats(),
    'blogs' => $blogs,
]);
