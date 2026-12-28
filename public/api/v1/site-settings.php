<?php
// GET /api/v1/site-settings.php — public site settings for static HTML pages.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$pub = SettingsRepository::publicSettings();
try {
    $pub['career_enabled'] = CareerRepository::enabled();
} catch (Throwable $e) {
    $pub['career_enabled'] = true;
}
json_ok(['settings' => (object)$pub]);
