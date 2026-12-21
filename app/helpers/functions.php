<?php
/** Global helper functions: escaping, JSON responses, requests, flash, etc. */

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Send a JSON response and exit. */
function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_ok($data = [], string $message = 'OK', int $status = 200): void
{
    json_response(['success' => true, 'message' => $message, 'data' => $data], $status);
}

function json_error(string $message, int $status = 400, array $errors = []): void
{
    $payload = ['success' => false, 'message' => $message];
    if ($errors) $payload['errors'] = $errors;
    json_response($payload, $status);
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

/** Read JSON body or fall back to POST form fields. */
function request_input(): array
{
    static $input = null;
    if ($input !== null) return $input;
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    $input = is_array($decoded) ? $decoded : $_POST;
    return $input;
}

function input(string $key, $default = null)
{
    $in = request_input();
    return $in[$key] ?? $default;
}

function client_ip(): string
{
    // Do NOT trust arbitrary X-Forwarded-For; shared hosts usually set REMOTE_ADDR correctly.
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

// ---------- Flash messages (one-time, for HTML pages) ----------
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

/** Base URL path of the app ('' at domain root, '/real-estate' in subdir deploy). */
function base_url(): string
{
    return rtrim((string)Config::get('APP_BASE_PATH', ''), '/');
}

function asset(string $path): string
{
    return base_url() . '/assets/' . ltrim($path, '/');
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** Slugify a project name. */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'project';
}

function log_line(string $level, string $message, array $context = []): void
{
    $dir = defined('SUVASTU_STORAGE') ? SUVASTU_STORAGE . '/logs' : sys_get_temp_dir();
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    $ctx = $context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES) : '';
    @file_put_contents(
        $dir . '/app-' . date('Y-m-d') . '.log',
        date('c') . " [$level] $message$ctx" . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}
