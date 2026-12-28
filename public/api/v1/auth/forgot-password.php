<?php
// POST /api/v1/auth/forgot-password { email }
// Always returns a generic response — never reveals whether the email exists.
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'POST') json_error('Method not allowed.', 405);

$ip = client_ip();
if (!RateLimiter::hit(
    'otp_req:' . $ip,
    Config::int('RATE_LIMIT_OTP_REQUEST_MAX', Config::int('RATE_LIMIT_OTP_MAX', 10)),
    Config::int('RATE_LIMIT_OTP_WINDOW', 600)
)) {
    json_error('Too many requests. Please try again later.', 429);
}

$email = Validators::email(input('email'));
if (!$email) json_error('Validation failed.', 422, ['email' => 'A valid email is required.']);

$admin = AdminRepository::findByEmail($email);
if ($admin && $admin['status'] === 'active') {
    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $result = OtpRepository::issue(
        (int)$admin['id'],
        $otp,
        static function (string $code) use ($admin): bool {
            return Mailer::sendOtp($admin['email'], $code);
        }
    );
    if ($result['sent']) {
        AuditService::log('otp_sent', 'admin', $admin['id']);
    }
}
// Generic response either way
json_ok(
    ['resend_after' => 60],
    'If an account exists for that email, a reset code has been sent.'
);
