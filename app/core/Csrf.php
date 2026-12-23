<?php
/** CSRF protection for state-changing browser (cookie-session) requests. */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function check(): bool
    {
        $sent = $_POST['_csrf'] ?? (request_input()['_csrf'] ?? null);
        return is_string($sent) && !empty($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $sent);
    }

    /** Abort if CSRF token missing/invalid (for HTML form posts). */
    public static function verifyOrFail(): void
    {
        if (!self::check()) {
            header('HTTP/1.1 419 Page Expired', true, 419);
            exit('Invalid or expired form token. Please go back and try again.');
        }
    }

    /** For JSON API calls made with fetch(): token sent via X-CSRF-Token header. */
    public static function verifyApiOrFail(): void
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? (request_input()['_csrf'] ?? null);
        if (!is_string($sent) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $sent)) {
            json_error('Invalid CSRF token.', 419);
        }
    }
}
