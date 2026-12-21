<?php
/**
 * Minimal, reviewed JWT implementation (HS256 only).
 *
 * Used ONLY for short-lived password-reset authorization tokens issued
 * after OTP verification. NOT used for session authentication.
 *
 * Format: base64url(header).base64url(payload).base64url(HMAC-SHA256)
 * Claims enforced on verify: alg=HS256, iss, aud, exp, purpose, jti.
 */
final class Jwt
{
    private const ALG = 'HS256';

    public static function encode(array $payload): string
    {
        $secret = self::secret();
        $header = ['typ' => 'JWT', 'alg' => self::ALG];
        $h = self::b64(json_encode($header));
        $p = self::b64(json_encode($payload));
        $sig = self::b64(hash_hmac('sha256', "$h.$p", $secret, true));
        return "$h.$p.$sig";
    }

    /**
     * Verify signature + claims. Returns payload array or null.
     * $expectedPurpose e.g. 'password_reset'.
     */
    public static function decode(string $token, string $expectedPurpose): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        [$h, $p, $s] = $parts;

        // Verify signature first
        $expected = self::b64(hash_hmac('sha256', "$h.$p", self::secret(), true));
        if (!hash_equals($expected, $s)) return null;

        $header = json_decode(self::b64dec($h), true);
        if (!is_array($header) || ($header['alg'] ?? '') !== self::ALG) return null;

        $payload = json_decode(self::b64dec($p), true);
        if (!is_array($payload)) return null;

        $now = time();
        if (($payload['exp'] ?? 0) < $now) return null;
        if (($payload['nbf'] ?? 0) > $now) return null;
        if (($payload['iss'] ?? '') !== Config::get('JWT_ISSUER', 'suvastu-real-estate')) return null;
        if (($payload['aud'] ?? '') !== Config::get('JWT_AUDIENCE', 'suvastu-real-estate')) return null;
        if (($payload['purpose'] ?? '') !== $expectedPurpose) return null;
        if (empty($payload['sub']) || empty($payload['jti'])) return null;

        return $payload;
    }

    /** Hash a raw JWT for single-use tracking (never store the raw token). */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function secret(): string
    {
        $s = (string)Config::get('JWT_SECRET', '');
        if (strlen($s) < 32) {
            throw new RuntimeException('JWT_SECRET is missing or too short. Set a strong secret in .env.');
        }
        return $s;
    }

    private static function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64dec(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad) $data .= str_repeat('=', 4 - $pad);
        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }
}
