<?php
// GET /api/v1/blogs?q=&category=&page=&per_page=
// Public, published blogs only.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$filters = [
    'q'        => isset($_GET['q']) ? mb_substr(trim((string)$_GET['q']), 0, 120) : '',
    'category' => isset($_GET['category']) ? mb_substr(trim((string)$_GET['category']), 0, 140) : '',
];
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(24, max(1, (int)($_GET['per_page'] ?? 9)));

$result = BlogRepository::publicList($filters, $page, $perPage);

json_ok([
    'blogs'      => $result['items'],
    'featured'   => BlogRepository::featured(),
    'categories' => BlogRepository::publicCategories(),
    'pagination' => ['page' => $result['page'], 'per_page' => $result['per_page'], 'total' => $result['total']],
]);
