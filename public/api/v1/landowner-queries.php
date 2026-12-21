<?php
// POST /api/v1/landowner-queries — public landowner enquiry form.
// Spam protection: honeypot field "website" + per-IP rate limit + optional reCAPTCHA.
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

if (request_method() !== 'POST') json_error('Method not allowed.', 405);

// Honeypot: bots fill hidden "website" field; humans never see it
if (!empty(input('website'))) {
    json_ok([], 'Thank you. Your information has been received.'); // silently accept
}

$ip = client_ip();
if (!RateLimiter::hit('landquery:' . $ip, Config::int('RATE_LIMIT_QUERY_MAX', 5), Config::int('RATE_LIMIT_QUERY_WINDOW', 3600))) {
    json_error('Too many submissions. Please try again later.', 429);
}

// Optional reCAPTCHA verification
$rcSecret = Config::get('RECAPTCHA_SECRET_KEY');
if ($rcSecret) {
    $token = input('recaptcha_token');
    if (!is_string($token) || $token === '') json_error('CAPTCHA verification required.', 422);
    $resp = @file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret='
        . urlencode($rcSecret) . '&response=' . urlencode($token));
    $res = $resp ? json_decode($resp, true) : null;
    if (!($res['success'] ?? false)) json_error('CAPTCHA verification failed.', 422);
}

$name = Validators::str(input('name'), 120);
$phone = Validators::phone(input('phone'));
$email = Validators::email(input('email'));
$location = Validators::str(input('location_name'), 190);
$landSize = Validators::decimal(input('land_size'), 0.01, 999999999);
$unit = Validators::in(input('land_unit'), ['katha', 'bigha', 'square_feet']);
$map = Validators::mapLocation(input('map_location'));
$ownership = Validators::in(input('ownership_type'), ['owner', 'on_behalf']);
$message = Validators::text(input('message'), 2000);

$errors = [];
if (!$name) $errors['name'] = 'Name is required (max 120 chars).';
if (!$phone) $errors['phone'] = 'A valid phone number is required.';
if (!$email) $errors['email'] = 'A valid email address is required.';
if (!$location) $errors['location_name'] = 'Location name is required.';
if (!$landSize) $errors['land_size'] = 'Land size must be a positive number.';
if (!$unit) $errors['land_unit'] = 'Land unit must be Katha, Bigha or Square Feet.';
if (input('map_location') && !$map) $errors['map_location'] = 'Enter a valid Google Maps URL or "latitude, longitude".';
if (!$ownership) $errors['ownership_type'] = 'Ownership type is required.';
if ($errors) json_error('Validation failed.', 422, $errors);

$id = QueryRepository::create([
    'name' => $name, 'phone' => $phone, 'email' => $email,
    'location_name' => $location, 'land_size' => $landSize, 'land_unit' => $unit,
    'map_location' => $map, 'ownership_type' => $ownership, 'message' => $message,
]);

$sent = Mailer::notifyLandownerQuery([
    'name' => $name, 'phone' => $phone, 'email' => $email, 'location_name' => $location,
    'land_size' => $landSize, 'land_unit' => $unit, 'map_location' => $map,
    'ownership_type' => $ownership, 'message' => $message,
]);
if (!$sent) log_line('warning', 'Landowner notification email failed', ['query_id' => $id]);

AuditService::log('landowner_query_created', 'landowner_query', $id);
json_ok(['id' => $id], 'Thank you. Your land information has been submitted successfully.', 201);
