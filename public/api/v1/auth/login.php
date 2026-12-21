<?php
// POST /api/v1/auth/login  { email, password }
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'POST') json_error('Method not allowed.', 405);

$ip = client_ip();
if (!RateLimiter::hit('login:' . $ip, Config::int('RATE_LIMIT_LOGIN_MAX', 5), Config::int('RATE_LIMIT_LOGIN_WINDOW', 300))) {
    json_error('Too many login attempts. Please try again later.', 429);
}

$email = Validators::email(input('email'));
$password = input('password');
$errors = [];
if (!$email) $errors['email'] = 'A valid email is required.';
if (!is_string($password) || $password === '') $errors['password'] = 'Password is required.';
if ($errors) json_error('Validation failed.', 422, $errors);

$admin = Auth::attempt($email, $password);
if (!$admin) {
    AuditService::log('login_failed', 'admin', null, ['email' => $email]);
    json_error('Invalid email or password.', 401);
}
RateLimiter::clear('login:' . $ip);

json_ok([
    'admin' => ['id' => (int)$admin['id'], 'name' => $admin['name'], 'email' => $admin['email'], 'role' => $admin['role']],
    'csrf_token' => Csrf::token(),
]);
