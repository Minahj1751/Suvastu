<?php
// GET  /api/v1/projects?category=&status=&location=&location_exact=&page=&per_page=
// Public, published projects only. Location is the ONLY search field.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$filters = [
    'category' => $_GET['category'] ?? null,
    'status'   => $_GET['status'] ?? null,
    'location' => isset($_GET['location']) ? mb_substr(trim((string)$_GET['location']), 0, 190) : null,
    'location_exact' => ($_GET['location_exact'] ?? '') === '1',
];
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(50, max(1, (int)($_GET['per_page'] ?? 12)));

$result = ProjectRepository::publicList($filters, $page, $perPage);

$counts = ['residential' => 0, 'commercial' => 0, 'residential_commercial' => 0];
foreach (Database::all('SELECT category, COUNT(*) c FROM projects WHERE is_published = 1 GROUP BY category') as $row) {
    if (array_key_exists($row['category'], $counts)) {
        $counts[$row['category']] = (int)$row['c'];
    }
}

json_ok([
    'projects' => $result['items'],
    'pagination' => ['page' => $result['page'], 'per_page' => $result['per_page'], 'total' => $result['total']],
    'locations' => ProjectRepository::publicLocations(),
    'counts' => $counts,
    'total_count' => array_sum($counts),
]);
