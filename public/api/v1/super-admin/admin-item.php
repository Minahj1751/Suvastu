<?php
// PATCH  /api/v1/super-admin/admin-item.php?id= — update name/email/status of NORMAL admins only
// Super admin accounts can never be modified or deactivated through this endpoint.
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$actor = Auth::requireRole([Auth::ROLE_SUPER]);
$method = request_method();
$id = (int)($_GET['id'] ?? input('id', 0));
if ($id <= 0) json_error('Admin id is required.', 422);
if ($method !== 'PATCH' && $method !== 'PUT') json_error('Method not allowed.', 405);

$target = AdminRepository::find($id);
if (!$target) json_error('Admin not found.', 404);
if ($target['role'] === Auth::ROLE_SUPER) {
    json_error('Super admin accounts cannot be modified here.', 403);
}
if ((int)$target['id'] === (int)$actor['id']) {
    json_error('You cannot modify your own account here.', 403);
}

Csrf::verifyApiOrFail();
$in = request_input();
$errors = [];

$name = $target['name'];
if (array_key_exists('name', $in)) {
    $name = Validators::str($in['name'], 120);
    if (!$name) $errors['name'] = 'Name is required.';
}
$email = $target['email'];
if (array_key_exists('email', $in)) {
    $email = Validators::email($in['email']);
    if (!$email) $errors['email'] = 'A valid email is required.';
    $dup = $email ? AdminRepository::findByEmail($email) : null;
    if ($dup && (int)$dup['id'] !== $id) $errors['email'] = 'Email already in use.';
}
$status = $target['status'];
if (array_key_exists('status', $in)) {
    $status = Validators::in($in['status'], ['active', 'suspended']);
    if (!$status) $errors['status'] = 'Status must be active or suspended.';
}
if ($errors) json_error('Validation failed.', 422, $errors);

AdminRepository::updateProfile($id, $name, $email);
if ($status !== $target['status']) {
    AdminRepository::setStatus($id, $status);
    if ($status === 'suspended') Auth::bumpSessionVersion($id);
}
AuditService::log('admin_updated', 'admin', $id, ['status' => $status]);
json_ok([], 'Admin updated.');
