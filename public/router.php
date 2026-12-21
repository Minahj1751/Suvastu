<?php
// Front controller fallback: reached only for URLs that don't map to a real
// file/dir (per public/.htaccess). Routes /api/v1/* to endpoint files;
// everything else returns a friendly 404.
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

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>404 — Suvastu</title>'
   . '<style>body{font-family:sans-serif;display:flex;min-height:100vh;align-items:center;justify-content:center;background:#f6f4ef}'
   . 'div{text-align:center}a{color:#a8841c}</style></head><body><div>'
   . '<h1>Page not found</h1><p><a href="' . e(url('index.php')) . '">Back to home</a></p>'
   . '</div></body></html>';
