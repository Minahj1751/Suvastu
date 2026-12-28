<?php
// POST /api/v1/careers/apply.php — submit a job application (multipart/form-data).
// Fields: career_post_id, name, email, cv (PDF, max 10 MB), website (honeypot).
// The application is saved first; the notification email (with CV attached) is
// sent afterwards and its delivery status tracked on the row.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'POST') json_error('Method not allowed.', 405);
reject_oversized_upload();

// Honeypot: silently accept bot submissions
if (!empty(input('website'))) {
    json_ok([], 'Thank you. Your application has been received.');
}

$ip = client_ip();
if (!RateLimiter::hit('career_apply:' . $ip, Config::int('RATE_LIMIT_CAREER_MAX', 5), Config::int('RATE_LIMIT_CAREER_WINDOW', 3600))) {
    json_error('Too many applications. Please try again later.', 429);
}

if (!CareerRepository::enabled()) {
    json_error('The career page is currently unavailable.', 403);
}

$postId = (int)input('career_post_id', 0);
$name = Validators::str(input('name'), 120);
$email = Validators::email(input('email'));

$errors = [];
if ($postId <= 0) $errors['career_post_id'] = 'Please choose a position.';
if (!$name) $errors['name'] = 'Full name is required.';
if (!$email) $errors['email'] = 'A valid email address is required.';

// Server-side deadline/status check: expired or unpublished posts reject applications
// even if someone posts to an old URL.
$post = $postId > 0 ? CareerRepository::findPublic($postId) : null;
if ($postId > 0 && !$post) {
    $errors['career_post_id'] = 'This position is no longer accepting applications.';
}
if ($errors) json_error('Validation failed.', 422, $errors);

// Duplicate guard: same candidate email may not apply twice to the same post within 24h.
$dup = Database::one(
    "SELECT id FROM job_applications
     WHERE career_post_id = ? AND candidate_email = ? AND created_at > (NOW() - INTERVAL 1 DAY) LIMIT 1",
    [$postId, $email]
);
if ($dup) {
    json_error('An application with this email was already submitted for this position. If you need to update it, please contact us.', 409);
}

$cv = $_FILES['cv'] ?? null;
if (!$cv || ($cv['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    json_error('Please upload your CV (PDF, max 10 MB).', 422, ['cv' => 'CV is required.']);
}
$up = UploadService::storeCv($cv);
if (!$up['ok']) {
    json_error($up['error'], 422, ['cv' => $up['error']]);
}

$appId = CareerRepository::createApplication(
    $postId,
    $name,
    $email,
    $up['path'],
    basename((string)($cv['name'] ?? 'CV.pdf'))
);

// Notify the job post's configured address with the CV attached (best-effort;
// the application is already safely stored).
$app = CareerRepository::findApplication((int)$appId);
$cvReal = $app ? CareerRepository::cvPath($app) : null;
$sent = Mailer::sendJobApplication($post, $app ?: ['id' => $appId, 'candidate_name' => $name, 'candidate_email' => $email, 'created_at' => date('Y-m-d H:i:s')], $cvReal);
if ($sent) {
    CareerRepository::markEmailSent((int)$appId);
} else {
    CareerRepository::markEmailFailed((int)$appId, 'Notification email could not be delivered.');
    log_line('warning', 'Job application saved but notification email failed', ['application_id' => $appId, 'post_id' => $postId]);
}

AuditService::log('job_application', 'career_post', $postId, ['application_id' => $appId]);
json_ok(['id' => (int)$appId], 'Thank you. Your application has been received.', 201);
