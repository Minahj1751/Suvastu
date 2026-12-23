<?php
/**
 * Configuration loader.
 *
 * Loads .env from a path OUTSIDE the web root when available
 * (APP_ENV_FILE env var or ../.env relative to project root),
 * otherwise falls back to <project-root>/.env. Never exposes values
 * to the browser.
 */
final class Config
{
    private static ?array $env = null;

    public static function load(string $projectRoot): void
    {
        if (self::$env !== null) {
            return;
        }
        self::$env = [];

        // Preferred: environment file one level above the public dir (shared hosting safe)
        $candidates = [
            getenv('SUVASTU_ENV_FILE') ?: null,
            dirname($projectRoot) . '/.env',
            $projectRoot . '/.env',
        ];
        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                self::parse($path);
                break;
            }
        }
    }

    private static function parse(string $path): void
    {
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v);
            if ($v !== '' && ($v[0] === '"' || $v[0] === "'")) {
                // Quoted value: take everything up to the closing quote
                $end = strpos($v, $v[0], 1);
                $v = $end === false ? substr($v, 1) : substr($v, 1, $end - 1);
            } else {
                // Unquoted value: drop an inline comment (" # like this")
                $v = trim((string)preg_replace('/(^|\s+)#.*$/', '', $v));
            }
            self::$env[$k] = $v;
            // Also export to getenv so libraries can read it
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }

    public static function get(string $key, $default = null)
    {
        return self::$env[$key] ?? getenv($key) ?: $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::get($key);
        if ($v === null) return $default;
        return in_array(strtolower((string)$v), ['1', 'true', 'yes', 'on'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        $v = self::get($key);
        return $v === null ? $default : (int)$v;
    }

    public static function isProduction(): bool
    {
        return strtolower((string)self::get('APP_ENV', 'production')) === 'production';
    }

    public static function isDebug(): bool
    {
        return self::bool('APP_DEBUG', false);
    }
}
