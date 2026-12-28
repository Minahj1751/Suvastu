<?php
// POST /api/v1/auth/verify-otp { email, otp }
// On success returns a short-lived single-use JWT reset token.
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'POST') json_error('Method not allowed.', 405);

$ip = client_ip();
if (!RateLimiter::hit(
    'otp_verify:' . $ip,
    Config::int('RATE_LIMIT_OTP_VERIFY_MAX', Config::int('RATE_LIMIT_OTP_MAX', 5)),
    Config::int('RATE_LIMIT_OTP_WINDOW', 600)
)) {
    json_error('Too many attempts. Please try again later.', 429);
}

$email = Validators::email(input('email'));
$otp = input('otp');
if (!$email || !is_string($otp) || !preg_match('/^\d{6}$/', $otp)) {
    json_error('Validation failed.', 422, ['otp' => 'A valid 6-digit code is required.']);
}

$admin = AdminRepository::findByEmail($email);
if (!$admin || $admin['status'] !== 'active') {
    json_error('The code is invalid or expired. If the timer has ended, request a new code.', 400);
}
$otpId = OtpRepository::consume((int)$admin['id'], $otp);
if ($otpId === null) {
    json_error('The code is invalid or expired. If the timer has ended, request a new code.', 400);
}

// Issue short-lived single-use JWT
$jti = bin2hex(random_bytes(16));
$now = time();
$ttl = Config::int('JWT_TTL_SECONDS', 300);
$token = Jwt::encode([
    'iss' => Config::get('JWT_ISSUER', 'suvastu-real-estate'),
    'aud' => Config::get('JWT_AUDIENCE', 'suvastu-real-estate'),
    'sub' => (string)$admin['id'],
    'purpose' => 'password_reset',
    'jti' => $jti,
    'iat' => $now,
    'nbf' => $now,
    'exp' => $now + $ttl,
]);
if (!ResetTokenRepository::create((int)$admin['id'], $token, $ttl, $otpId)) {
    json_error('The code is invalid or expired. Please request a new code.', 400);
}
AuditService::log('otp_verified', 'admin', $admin['id']);

json_ok(['reset_token' => $token, 'expires_in' => $ttl]);
