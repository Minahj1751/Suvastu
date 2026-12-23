<?php
/**
 * Application bootstrap. Every public entry point (pages, API endpoints,
 * admin panels) requires this file first.
 *
 * Defines SUVASTU_ROOT / SUVASTU_APP / SUVASTU_STORAGE / SUVASTU_PUBLIC,
 * loads config, registers a simple PSR-4-ish autoloader for app/ classes,
 * starts a hardened session, and sets security headers.
 */

define('SUVASTU_ROOT', dirname(__DIR__));          // project root (outside web root)
define('SUVASTU_APP', SUVASTU_ROOT . '/app');
define('SUVASTU_STORAGE', SUVASTU_APP . '/storage');
define('SUVASTU_PUBLIC', SUVASTU_ROOT . '/public');

require_once SUVASTU_APP . '/config/Config.php';
require_once SUVASTU_APP . '/helpers/functions.php';

Config::load(SUVASTU_ROOT);

// Composer autoloader (PHPMailer). Optional but recommended.
$autoload = SUVASTU_ROOT . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

// Simple autoloader: ClassName -> app/{core,services,repositories,validators,config,database}/ClassName.php
spl_autoload_register(function (string $class): void {
    foreach (['core', 'services', 'repositories', 'validators', 'config', 'database'] as $dir) {
        $file = SUVASTU_APP . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});

// Timezone
$tz = Config::get('APP_TIMEZONE', 'UTC');
if ($tz) date_default_timezone_set($tz);

// Error reporting
if (Config::isDebug()) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
}
ini_set('log_errors', '1');

// ---------------- Session ----------------
// Public read-only entry points define SUVASTU_NO_SESSION: visitors then get no
// cookie, pages stay cacheable, and parallel requests don't queue on the session lock.
if (!defined('SUVASTU_NO_SESSION') && session_status() === PHP_SESSION_NONE) {
    $name = Config::get('SESSION_NAME', 'suvastu_admin');
    session_name($name);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------------- Global error handling ----------------
// Never leak stack traces/secrets in production responses.
set_exception_handler(function (Throwable $e): void {
    log_line('critical', 'Uncaught exception: ' . $e->getMessage(), [
        'file' => $e->getFile() . ':' . $e->getLine(),
    ]);
    if (!headers_sent()) {
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            json_error('Internal server error.', 500);
        }
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    if (Config::isDebug()) {
        echo '<pre>' . e($e->__toString()) . '</pre>';
    } else {
        echo '<!DOCTYPE html><html><body style="font-family:sans-serif;text-align:center;padding:4rem">'
           . '<h1>Something went wrong</h1><p>Please try again later.</p></body></html>';
    }
    exit;
});

// ---------------- Security headers ----------------
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    // CSP: allow self + inline styles/scripts minimal. Adjust per deployment.
    if (Config::bool('CSP_ENABLED', true)) {
        $csp = "default-src 'self'; "
             . "script-src 'self' 'unsafe-inline' https://www.googletagmanager.com https://*.google-analytics.com https://connect.facebook.net; "
             . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
             . "font-src 'self' https://fonts.gstatic.com; "
             . "img-src 'self' data: blob: https://*.google-analytics.com https://www.googletagmanager.com https://www.facebook.com; "
             . "media-src 'self'; "
             . "frame-src https://www.google.com https://maps.google.com https://www.googletagmanager.com; "
             . "connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://www.facebook.com; "
             . "frame-ancestors 'self'; "
             . "base-uri 'self'; "
             . "form-action 'self'; ";
        header("Content-Security-Policy: $csp");
    }

    // Force HTTPS in production when behind a proxy that sets the header
    if (Config::isProduction() && !is_https() && PHP_SAPI !== 'cli') {
        // Only redirect if we are confident; some shared hosts terminate TLS upstream.
        header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }
}
