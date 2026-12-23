<?php
// GET /api/v1/super-admin/system — health info. NEVER exposes secrets.
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_SUPER]);
if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$dbOk = false;
try { Database::pdo()->query('SELECT 1'); $dbOk = true; } catch (Throwable $e) {}

$uploadDir = SUVASTU_STORAGE . '/uploads';
$logDir = SUVASTU_STORAGE . '/logs';
$freeBytes = @disk_free_space(SUVASTU_STORAGE);

// Recent failed logins (last 24h) — safe metadata only
$failedLogins = (int)(Database::one(
    "SELECT COUNT(*) c FROM audit_logs WHERE action = 'login_failed' AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)"
)['c'] ?? 0);

$cacheDir = SUVASTU_STORAGE . '/cache';
$smtp = Config::get('SMTP_HOST') && Config::get('SMTP_USERNAME') && Config::get('SMTP_PASSWORD');
$warnings = [];
if (Config::isDebug()) $warnings[] = 'APP_DEBUG is on. Set APP_DEBUG=false in .env on a live website: error details are visible to visitors.';
if (!Config::isProduction()) $warnings[] = 'APP_ENV is "' . Config::get('APP_ENV') . '". Set APP_ENV=production in .env on a live website.';
if (!$smtp) $warnings[] = 'Email is not configured. Enquiries are saved, but no notification or password-reset email is sent.';
if (!is_writable($uploadDir)) $warnings[] = 'app/storage/uploads is not writable, so uploads will fail.';

json_ok([
    'warnings' => $warnings,
    'mysql_version' => $dbOk ? (string)Database::pdo()->getAttribute(PDO::ATTR_SERVER_VERSION) : '',
    'webp' => function_exists('imagewebp'),
    'cache_writable' => is_dir($cacheDir) ? is_writable($cacheDir) : is_writable(SUVASTU_STORAGE),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'memory_limit' => ini_get('memory_limit'),
    'smtp_configured' => (bool)$smtp,
    'noindex' => SeoService::isNoindex(),
    'php_version' => PHP_VERSION,
    'app_env' => Config::get('APP_ENV'),
    'debug' => Config::isDebug(),
    'database' => $dbOk ? 'ok' : 'error',
    'storage_writable' => is_writable(SUVASTU_STORAGE),
    'uploads_writable' => is_dir($uploadDir) ? is_writable($uploadDir) : false,
    'logs_writable' => is_dir($logDir) ? is_writable($logDir) : false,
    'disk_free_bytes' => $freeBytes === false ? null : $freeBytes,
    'failed_logins_24h' => $failedLogins,
    'counts' => [
        'admins' => (int)(Database::one('SELECT COUNT(*) c FROM admins')['c'] ?? 0),
        'super_admins' => (int)(Database::one("SELECT COUNT(*) c FROM admins WHERE role='super_admin'")['c'] ?? 0),
        'projects' => (int)(Database::one('SELECT COUNT(*) c FROM projects')['c'] ?? 0),
        'queries' => QueryRepository::total(),
        'audit_logs' => (int)(Database::one('SELECT COUNT(*) c FROM audit_logs')['c'] ?? 0),
    ],
    'time' => date('c'),
]);
