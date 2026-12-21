<?php
// GET /api/v1/admin/queries?status=&q=&page=&per_page=
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$filters = [
    'status' => $_GET['status'] ?? null,
    'q' => isset($_GET['q']) ? mb_substr(trim((string)$_GET['q']), 0, 100) : null,
];
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(100, max(1, (int)($_GET['per_page'] ?? 20)));

json_ok(QueryRepository::adminList($filters, $page, $perPage));
