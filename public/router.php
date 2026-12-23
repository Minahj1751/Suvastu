<?php
// Front controller fallback: reached only for URLs that don't map to a real
// file/dir (per public/.htaccess). Routes /api/v1/* to endpoint files;
// old WordPress addresses are redirected
// (app/config/redirects.php); everything else returns a friendly 404.
if (!str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_url();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = '/' . ltrim($path, '/');

// API routing: /api/v1/<area>/<name> -> public/api/v1/<area>/<name>.php or <area>/<name>/index.php
if (preg_match('#^/api/v1/(.+)$#', $path, $m)) {
    $rel = trim($m[1], '/');
    $candidates = [
        SUVASTU_PUBLIC . '/api/v1/' . $rel . '.php',
        SUVASTU_PUBLIC . '/api/v1/' . $rel . '/index.php',
        SUVASTU_PUBLIC . '/api/v1/' . dirname($rel) . '/' . basename($rel) . '.php',
    ];
    foreach (array_unique($candidates) as $file) {
        if (is_file($file)) {
            require $file;
            exit;
        }
    }
    json_error('API endpoint not found.', 404);
}

// Addresses from the previous website
RedirectService::handle($path);

// Anything else: the site's own 404 page
http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
$html = (string)@file_get_contents(SUVASTU_PUBLIC . '/404.html');
echo str_replace(['href="assets/', 'src="assets/', '{{base}}'], ['href="' . url('assets/'), 'src="' . url('assets/'), url()], $html);
