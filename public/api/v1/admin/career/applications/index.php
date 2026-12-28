<?php
// GET /api/v1/admin/career/applications?post_id=&status=&email_status=&from=&to=&q=&page=&per_page=
require_once dirname(__DIR__, 6) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$f = [
    'post_id'       => (int)($_GET['post_id'] ?? 0) ?: null,
    'status'        => Validators::in($_GET['status'] ?? null, CareerRepository::APP_STATUSES),
    'email_status'  => Validators::in($_GET['email_status'] ?? null, CareerRepository::EMAIL_STATUSES),
    'from'          => Validators::str($_GET['from'] ?? null, 10),
    'to'            => Validators::str($_GET['to'] ?? null, 10),
    'q'             => Validators::str($_GET['q'] ?? null, 120),
];
foreach (['from', 'to'] as $d) {
    if ($f[$d] !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$d])) $f[$d] = null;
}

$list = CareerRepository::applicationList($f, max(1, (int)($_GET['page'] ?? 1)), min(100, max(1, (int)($_GET['per_page'] ?? 20))));
$posts = Database::all('SELECT id, job_title FROM career_posts ORDER BY job_title');

json_ok([
    'applications' => $list['items'],
    'posts'        => $posts,
    'statuses'     => CareerRepository::APP_STATUSES,
    'total'        => $list['total'],
    'page'         => $list['page'],
    'per_page'     => $list['per_page'],
]);
