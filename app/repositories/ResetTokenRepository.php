<?php
final class ResetTokenRepository
{
    public static function create(int $adminId, string $rawJwt, int $ttlSeconds): void
    {
        // Invalidate previous unused tokens
        Database::run('UPDATE password_reset_tokens SET used_at = NOW() WHERE admin_id = ? AND used_at IS NULL', [$adminId]);
        // Store hash of the jti claim, not the whole token
        $payload = Jwt::decode($rawJwt, 'password_reset'); // verify our own token first
        $jti = $payload['jti'] ?? '';
        Database::insert(
            'INSERT INTO password_reset_tokens (admin_id, jti_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))',
            [$adminId, hash('sha256', $jti . Config::get('JWT_SECRET', '')), $ttlSeconds]
        );
    }

    /** Mark jti used; returns false if already used or expired. */
    public static function consume(string $jti, int $adminId): bool
    {
        $hash = hash('sha256', $jti . Config::get('JWT_SECRET', ''));
        $row = Database::one(
            'SELECT * FROM password_reset_tokens WHERE jti_hash = ? AND admin_id = ? AND used_at IS NULL LIMIT 1',
            [$hash, $adminId]
        );
        if (!$row) return false;
        if (strtotime($row['expires_at']) < time()) return false;
        Database::run('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?', [$row['id']]);
        return true;
    }
}
