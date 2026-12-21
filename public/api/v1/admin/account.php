<?php
// POST /api/v1/admin/account — change own password { current_password, new_password, new_password_confirm }
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'POST') json_error('Method not allowed.', 405);
Csrf::verifyApiOrFail();

$current = input('current_password');
$new = Validators::password(input('new_password'));
$confirm = input('new_password_confirm');

$errors = [];
if (!is_string($current) || $current === '') $errors['current_password'] = 'Current password is required.';
if (!$new) $errors['new_password'] = 'New password must be 10-200 characters.';
if ($new && $new !== $confirm) $errors['new_password_confirm'] = 'Passwords do not match.';
if ($errors) json_error('Validation failed.', 422, $errors);

$full = AdminRepository::find((int)$admin['id']);
if (!$full || !password_verify($current, $full['password_hash'])) {
    json_error('Current password is incorrect.', 403);
}

AdminRepository::setPassword((int)$admin['id'], $new);
Auth::bumpSessionVersion((int)$admin['id']);
// Current session is now invalidated by version bump; log the user out cleanly
AuditService::log('password_changed', 'admin', (int)$admin['id']);
Auth::logout();
json_ok([], 'Password changed. Please log in again.');
