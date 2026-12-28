<?php
// GET  /api/v1/admin/career/posts?q=&status=&department=&page=&per_page=
// POST /api/v1/admin/career/posts — create a job circular
require_once dirname(__DIR__, 6) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    $f = [
        'q'          => Validators::str($_GET['q'] ?? null, 120),
        'status'     => Validators::in($_GET['status'] ?? null, ['draft', 'published', 'expired', 'inactive']),
        'department' => Validators::str($_GET['department'] ?? null, 120),
    ];
    $list = CareerRepository::adminList($f, max(1, (int)($_GET['page'] ?? 1)), min(100, max(1, (int)($_GET['per_page'] ?? 20))));
    json_ok([
        'posts'       => $list['items'],
        'statuses'    => array_combine(array_map(fn($p) => (int)$p['id'], $list['items']), array_map(fn($p) => CareerRepository::displayStatus($p), $list['items'])),
        'departments' => CareerRepository::departments(),
        'total'       => $list['total'],
        'page'        => $list['page'],
        'per_page'    => $list['per_page'],
    ]);
}

if ($method === 'POST') {
    Csrf::verifyApiOrFail();
    [$data, $errors] = CareerInput::validate(request_input());
    if ($errors) json_error('Validation failed.', 422, $errors);
    $data = CareerRepository::sanitize($data);
    // Publishing requires a future-or-today deadline; expired stays expired.
    if ($data['publication_status'] === 'published' && $data['application_deadline'] < date('Y-m-d')) {
        $data['publication_status'] = 'expired';
    }
    $id = CareerRepository::create($data, (int)$admin['id']);
    AuditService::log('career_post_created', 'career_post', $id, ['title' => $data['job_title']]);
    json_ok(['id' => (int)$id], 'Job post created.', 201);
}

json_error('Method not allowed.', 405);
