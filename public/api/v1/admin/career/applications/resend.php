<?php
// POST /api/v1/admin/career/applications/resend.php — retry the notification
// email for one application (used after a failed delivery).
require_once dirname(__DIR__, 6) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'POST') json_error('Method not allowed.', 405);
Csrf::verifyApiOrFail();

$id = (int)input('id', 0);
$app = $id > 0 ? CareerRepository::findApplication($id) : null;
if (!$app) json_error('Application not found.', 404);
$post = $app['career_post_id'] ? CareerRepository::find((int)$app['career_post_id']) : null;
if (!$post) json_error('The job post for this application no longer exists.', 404);

$cvReal = CareerRepository::cvPath($app);
$sent = Mailer::sendJobApplication($post, $app, $cvReal);
if ($sent) {
    CareerRepository::markEmailSent($id);
    AuditService::log('job_application_email_resent', 'job_application', $id);
    json_ok([], 'Notification email sent.');
}
CareerRepository::markEmailFailed($id, 'Manual resend failed.');
json_error('Email could not be sent. Check SMTP settings and try again.', 502);
