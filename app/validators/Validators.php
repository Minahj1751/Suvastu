<?php
/** Shared input validators. All return trimmed/normalized values or null. */
final class Validators
{
    public static function str($v, int $max = 255): ?string
    {
        if (!is_string($v)) return null;
        $v = trim(preg_replace('/\s+/u', ' ', $v));
        if ($v === '') return null;
        if (mb_strlen($v) > $max) return null;
        return $v;
    }

    public static function email($v): ?string
    {
        $v = self::str($v, 190);
        if ($v === null) return null;
        return filter_var($v, FILTER_VALIDATE_EMAIL) ? strtolower($v) : null;
    }

    public static function phone($v): ?string
    {
        $v = self::str($v, 40);
        if ($v === null) return null;
        // Allow digits, +, spaces, dashes, parentheses
        return preg_match('/^[0-9+\-\s()]{6,40}$/', $v) ? $v : null;
    }

    public static function url($v): ?string
    {
        $v = self::str($v, 500);
        if ($v === null) return null;
        if (!preg_match('#^https?://#i', $v)) $v = 'https://' . $v;
        return filter_var($v, FILTER_VALIDATE_URL) ? $v : null;
    }

    public static function in($v, array $allowed): ?string
    {
        return is_string($v) && in_array($v, $allowed, true) ? $v : null;
    }

    public static function decimal($v, float $min = 0, float $max = 999999999): ?float
    {
        if (!is_numeric($v)) return null;
        $f = (float)$v;
        return ($f >= $min && $f <= $max) ? $f : null;
    }

    public static function text($v, int $max = 5000): ?string
    {
        if (!is_string($v)) return null;
        $v = trim($v);
        if ($v === '') return null;
        if (mb_strlen($v) > $max) return null;
        return $v;
    }

    /** Accept either a Google Maps URL or "lat,lng" pair. */
    public static function mapLocation($v): ?string
    {
        if (!is_string($v)) return null;
        $v = trim($v);
        if ($v === '') return null;
        if (mb_strlen($v) > 500) return null;
        // lat,lng form
        if (preg_match('/^\s*(-?\d{1,2}\.\d{3,})\s*,\s*(-?\d{1,3}\.\d{3,})\s*$/', $v, $m)) {
            $lat = (float)$m[1]; $lng = (float)$m[2];
            if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
                return $lat . ',' . $lng;
            }
            return null;
        }
        return self::url($v);
    }

    public static function password($v): ?string
    {
        if (!is_string($v) || strlen($v) < 10 || strlen($v) > 200) return null;
        return $v;
    }
}
