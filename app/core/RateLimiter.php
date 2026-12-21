<?php
/** File-based rate limiter — no DB table needed, works on shared hosting. */
final class RateLimiter
{
    private static function file(string $bucket): string
    {
        $dir = SUVASTU_STORAGE . '/ratelimit';
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        return $dir . '/' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $bucket) . '.json';
    }

    /**
     * Returns true if the request is allowed; false if limit exceeded.
     * $key identifies the limiter scope+subject, e.g. "login:1.2.3.4".
     */
    public static function hit(string $key, int $max, int $windowSeconds): bool
    {
        $file = self::file($key);
        $now = time();
        $data = ['count' => 0, 'reset' => $now + $windowSeconds];
        if (is_file($file)) {
            $decoded = json_decode((string)@file_get_contents($file), true);
            if (is_array($decoded)) $data = $decoded;
        }
        if ($now > (int)$data['reset']) {
            $data = ['count' => 0, 'reset' => $now + $windowSeconds];
        }
        $data['count']++;
        @file_put_contents($file, json_encode($data), LOCK_EX);
        return $data['count'] <= $max;
    }

    /** Check without incrementing. */
    public static function check(string $key, int $max, int $windowSeconds): bool
    {
        $file = self::file($key);
        if (!is_file($file)) return true;
        $data = json_decode((string)@file_get_contents($file), true);
        if (!is_array($data) || time() > (int)$data['reset']) return true;
        return (int)$data['count'] < $max;
    }

    public static function clear(string $key): void
    {
        $f = self::file($key);
        if (is_file($f)) @unlink($f);
    }
}
