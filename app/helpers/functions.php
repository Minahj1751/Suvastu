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
    // Apache's mod_php turns codes it has no name for into 500, so spell this one out
    if ($status === 419) header('HTTP/1.1 419 Page Expired', true, 419);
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
    $path = ltrim($path, '/');
    // CSS and JS are cached for a year; the file's timestamp in the URL makes updates show at once
    $v = preg_match('/\.(css|js)$/', $path) ? '?v=' . (@filemtime(SUVASTU_PUBLIC . '/assets/' . $path) ?: '1') : '';
    return base_url() . '/assets/' . $path . $v;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** Absolute site origin + base path, no trailing slash. APP_URL wins when set. */
function absolute_base(): string
{
    $app = rtrim((string)Config::get('APP_URL', ''), '/');
    if ($app !== '') return $app;
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_url();
}

/**
 * PHP silently discards the whole body when an upload is larger than
 * post_max_size, which would otherwise surface as "Name is required".
 */
function reject_oversized_upload(): void
{
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && !$_POST && !$_FILES
        && str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'multipart/form-data')) {
        json_error('The upload is larger than this server allows (post_max_size is ' . ini_get('post_max_size')
            . '). Use smaller files or raise the PHP upload limits.', 413);
    }
}

/** Human-readable reason for a failed file upload. */
function upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is larger than this server allows (upload_max_filesize is ' . ini_get('upload_max_filesize') . ').',
        UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not save the file. Check disk space and folder permissions.',
        default => 'Upload failed or no file received.',
    };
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
