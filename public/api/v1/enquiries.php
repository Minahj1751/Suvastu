<?php
// POST /api/v1/enquiries.php — public contact / project / unit enquiry.
// Creates a CRM lead. Spam protection: honeypot + per-IP rate limit.
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

if (request_method() !== 'POST') json_error('Method not allowed.', 405);

// Honeypot: silently accept bot submissions
if (!empty(input('website'))) {
    json_ok([], 'Thank you. Your enquiry has been received.');
}

$ip = client_ip();
if (!RateLimiter::hit('enquiry:' . $ip, Config::int('RATE_LIMIT_QUERY_MAX', 5), Config::int('RATE_LIMIT_QUERY_WINDOW', 3600))) {
    json_error('Too many submissions. Please try again later.', 429);
}

$name = Validators::str(input('name'), 120);
$phone = Validators::phone(input('phone'));
$email = Validators::email(input('email'));
$interest = Validators::in(input('interest'), ['buy', 'office', 'landowner', 'other', 'project', 'unit', 'career']);
$projectSlug = Validators::str(input('project_slug'), 220);
$message = Validators::text(input('message'), 3000);
$landing = Validators::str(input('landing_page'), 500);
$utmSource = Validators::str(input('utm_source'), 120);
$utmMedium = Validators::str(input('utm_medium'), 120);
$utmCampaign = Validators::str(input('utm_campaign'), 120);
$utmTerm = Validators::str(input('utm_term'), 120);
$utmContent = Validators::str(input('utm_content'), 120);
$source = Validators::in(input('source'), LeadRepository::SOURCES) ?: 'website';

$errors = [];
if (!$name) $errors['name'] = 'Name is required.';
if (!$phone) $errors['phone'] = 'A valid phone number is required.';
if (input('email') && !$email) $errors['email'] = 'A valid email address is required.';
if ($errors) json_error('Validation failed.', 422, $errors);

// Resolve project slug → id when possible
$projectId = null;
if ($projectSlug) {
    $p = Database::one('SELECT id FROM projects WHERE slug = ?', [$projectSlug]);
    $projectId = $p ? (int)$p['id'] : null;
}

$leadId = LeadRepository::create([
    'full_name' => $name,
    'phone' => $phone,
    'email' => $email,
    'interest' => $interest ?: 'other',
    'project_id' => $projectId,
    'project_slug' => $projectSlug,
    'message' => $message,
    'source' => $source,
    'lead_status' => 'new',
    'utm_source' => $utmSource,
    'utm_medium' => $utmMedium,
    'utm_campaign' => $utmCampaign,
    'utm_term' => $utmTerm,
    'utm_content' => $utmContent,
    'landing_page' => $landing,
    'ip_hash' => hash('sha256', $ip . Config::get('JWT_SECRET', '')),
]);

// Notify sales team by email (best-effort)
$body = "New website enquiry received.\n\n"
    . "Name: $name\nPhone: $phone\nEmail: " . ($email ?? '—') . "\n"
    . "Interest: " . ($interest ?? '—') . "\nProject: " . ($projectSlug ?? '—') . "\n"
    . "Source: $source\nUTM: " . implode('/', array_filter([$utmSource, $utmMedium, $utmCampaign])) . "\n"
    . "Message: " . ($message ?? '—') . "\n\nLead #$leadId";
$sent = Mailer::send(
    Config::get('MAIL_RECIPIENT', Config::get('SMTP_FROM_EMAIL')),
    'New enquiry — ' . $name . ($projectSlug ? ' (' . $projectSlug . ')' : ''),
    nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')),
    $body
);
if (!$sent) log_line('warning', 'Enquiry notification email failed', ['lead_id' => $leadId]);

AuditService::log('lead_created', 'lead', $leadId);
json_ok(['id' => $leadId], 'Thank you. Your enquiry has been received.', 201);
