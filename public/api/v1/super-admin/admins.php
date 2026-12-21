<?php
// GET  /api/v1/super-admin/admins — list admin accounts
// POST /api/v1/super-admin/admins — create a NORMAL admin account { name, email, password }
//       (super_admin accounts can only be created via the CLI installer tool)
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$actor = Auth::requireRole([Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    json_ok(['admins' => AdminRepository::all()]);
}

if ($method === 'POST') {
    Csrf::verifyApiOrFail();
    $in = request_input();
    $name = Validators::str($in['name'] ?? null, 120);
    $email = Validators::email($in['email'] ?? null);
    $password = Validators::password($in['password'] ?? null);
    $errors = [];
    if (!$name) $errors['name'] = 'Name is required.';
    if (!$email) $errors['email'] = 'A valid email is required.';
    if (!$password) $errors['password'] = 'Password must be 10-200 characters.';
    // Only normal admins may be created here — never super_admin via API
    if (AdminRepository::findByEmail($email ?? '')) $errors['email'] = 'Email already in use.';
    if ($errors) json_error('Validation failed.', 422, $errors);

    $id = AdminRepository::create($name, $email, $password, Auth::ROLE_ADMIN);
    AuditService::log('admin_created', 'admin', $id, ['email' => $email]);
    json_ok(['id' => $id], 'Admin account created.', 201);
}

json_error('Method not allowed.', 405);
