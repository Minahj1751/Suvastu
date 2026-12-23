<?php
// GET  /api/v1/admin/leads?status=&source=&q=&assigned=&page=
// POST /api/v1/admin/leads — manual lead entry
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    $f = [
        'status' => $_GET['status'] ?? null,
        'source' => $_GET['source'] ?? null,
        'q' => $_GET['q'] ?? null,
        'assigned' => ($_GET['assigned'] ?? '') === 'me' ? (int)$admin['id'] : ($_GET['assigned'] ?? null),
    ];
    json_ok(LeadRepository::list($f, max(1, (int)($_GET['page'] ?? 1)), min(100, max(1, (int)($_GET['per_page'] ?? 25)))));
}

if ($method === 'POST') {
    Csrf::verifyApiOrFail();
    $in = request_input();
    $name = Validators::str($in['full_name'] ?? $in['name'] ?? null, 120);
    $phone = Validators::phone($in['phone'] ?? null);
    $email = Validators::email($in['email'] ?? null);
    $errors = [];
    if (!$name) $errors['full_name'] = 'Name is required.';
    if (!$phone) $errors['phone'] = 'A valid phone number is required.';
    if (!empty($in['email']) && !$email) $errors['email'] = 'A valid email is required.';
    if ($errors) json_error('Validation failed.', 422, $errors);
    $id = LeadRepository::create([
        'full_name' => $name, 'phone' => $phone, 'email' => $email,
        'interest' => Validators::in($in['interest'] ?? null, ['buy', 'office', 'landowner', 'other', 'project', 'unit', 'career']),
        'message' => Validators::text($in['message'] ?? null, 3000),
        'source' => 'manual',
        'assigned_to' => isset($in['assigned_to']) ? (int)$in['assigned_to'] ?: null : null,
    ]);
    AuditService::log('lead_created_manual', 'lead', $id);
    json_ok(['id' => $id], 'Lead created.', 201);
}

json_error('Method not allowed.', 405);
