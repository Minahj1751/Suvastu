<?php
// POST /api/v1/auth/reset-password { reset_token, password, password_confirm }
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'POST') json_error('Method not allowed.', 405);

$token = input('reset_token');
$password = input('password');
$confirm = input('password_confirm');

if (!is_string($token) || $token === '') json_error('Reset token is required.', 422);
$pw = Validators::password($password);
if (!$pw) json_error('Password must be 10-200 characters.', 422, ['password' => 'Too weak or invalid.']);
if ($password !== $confirm) json_error('Passwords do not match.', 422);

$payload = Jwt::decode($token, 'password_reset');
if (!$payload) json_error('Invalid or expired reset token.', 400);

$adminId = (int)$payload['sub'];
$admin = AdminRepository::find($adminId);
if (!$admin || $admin['status'] !== 'active') json_error('Account not found or inactive.', 400);

$pdo = Database::pdo();
try {
    $pdo->beginTransaction();
    $lockedAdmin = Database::one('SELECT id, status FROM admins WHERE id = ? FOR UPDATE', [$adminId]);
    if (!$lockedAdmin || $lockedAdmin['status'] !== 'active') {
        $pdo->rollBack();
        json_error('Account not found or inactive.', 400);
    }
    if (!ResetTokenRepository::consume($payload['jti'], $adminId)) {
        $pdo->rollBack();
        json_error('Reset token already used or expired.', 400);
    }

    AdminRepository::setPassword($adminId, $pw);
    Auth::bumpSessionVersion($adminId);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}

Mailer::sendPasswordChanged($admin['email']);
AuditService::log('password_reset', 'admin', $adminId);

json_ok([], 'Password updated. Please log in with your new password.');
