<?php
final class ResetTokenRepository
{
    public static function invalidateForAdmin(int $adminId): void
    {
        Database::run(
            'UPDATE password_reset_tokens SET used_at = NOW() WHERE admin_id = ? AND used_at IS NULL',
            [$adminId]
        );
    }

    public static function create(int $adminId, string $rawJwt, int $ttlSeconds, int $otpId): bool
    {
        $payload = Jwt::decode($rawJwt, 'password_reset');
        $jti = $payload['jti'] ?? '';
        if (!is_string($jti) || $jti === '') return false;

        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $admin = Database::one('SELECT id, status FROM admins WHERE id = ? FOR UPDATE', [$adminId]);
            if (!$admin || $admin['status'] !== 'active') {
                $pdo->rollBack();
                return false;
            }
            $latestOtp = Database::one(
                'SELECT id, used_at FROM password_reset_otps WHERE admin_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [$adminId]
            );
            if (!$latestOtp || (int)$latestOtp['id'] !== $otpId || $latestOtp['used_at'] === null) {
                $pdo->rollBack();
                return false;
            }

            self::invalidateForAdmin($adminId);
            Database::insert(
                'INSERT INTO password_reset_tokens (admin_id, jti_hash, expires_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))',
                [$adminId, hash_hmac('sha256', $jti, (string)Config::get('JWT_SECRET', '')), $ttlSeconds]
            );
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /** Atomic single-use consume; a token expires at its exact expires_at time. */
    public static function consume(string $jti, int $adminId): bool
    {
        $hash = hash_hmac('sha256', $jti, (string)Config::get('JWT_SECRET', ''));
        return Database::run(
            'UPDATE password_reset_tokens SET used_at = NOW()
             WHERE jti_hash = ? AND admin_id = ? AND used_at IS NULL AND expires_at > NOW()',
            [$hash, $adminId]
        ) === 1;
    }
}
