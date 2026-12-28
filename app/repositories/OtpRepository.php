<?php
final class OtpRepository
{
    private const TTL_SECONDS = 180;
    private const RESEND_COOLDOWN_SECONDS = 60;
    private const MAX_ATTEMPTS = 5;

    /**
     * Reserve the account's cooldown and invalidate old credentials before
     * sending. The reservation is activated only after successful delivery.
     */
    public static function issue(int $adminId, string $otp, callable $deliver): array
    {
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $admin = Database::one('SELECT id, status FROM admins WHERE id = ? FOR UPDATE', [$adminId]);
            if (!$admin || $admin['status'] !== 'active') {
                $pdo->rollBack();
                return ['sent' => false, 'retry_after' => 0];
            }

            $latest = Database::one(
                'SELECT id, GREATEST(0, ? - TIMESTAMPDIFF(SECOND, created_at, NOW())) AS retry_after
                 FROM password_reset_otps WHERE admin_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [self::RESEND_COOLDOWN_SECONDS, $adminId]
            );
            if ($latest && (int)$latest['retry_after'] > 0) {
                $pdo->rollBack();
                return ['sent' => false, 'retry_after' => (int)$latest['retry_after']];
            }

            Database::run(
                'UPDATE password_reset_otps SET used_at = NOW() WHERE admin_id = ? AND used_at IS NULL',
                [$adminId]
            );
            ResetTokenRepository::invalidateForAdmin($adminId);
            $reservationId = (int)Database::insert(
                'INSERT INTO password_reset_otps (admin_id, otp_hash, expires_at, attempts, used_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), 0, NOW())',
                [$adminId, self::hashOtp($otp), self::TTL_SECONDS]
            );
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        if (!$deliver($otp)) {
            return ['sent' => false, 'retry_after' => self::RESEND_COOLDOWN_SECONDS];
        }

        try {
            $pdo->beginTransaction();
            Database::one('SELECT id FROM admins WHERE id = ? FOR UPDATE', [$adminId]);
            $latest = Database::one(
                'SELECT id FROM password_reset_otps WHERE admin_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [$adminId]
            );
            if (!$latest || (int)$latest['id'] !== $reservationId) {
                $pdo->commit();
                return ['sent' => false, 'retry_after' => self::RESEND_COOLDOWN_SECONDS];
            }

            $activated = Database::run(
                'UPDATE password_reset_otps
                 SET expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND), used_at = NULL
                 WHERE id = ? AND admin_id = ? AND used_at IS NOT NULL',
                [self::TTL_SECONDS, $reservationId, $adminId]
            );
            if ($activated !== 1) {
                $pdo->rollBack();
                return ['sent' => false, 'retry_after' => self::RESEND_COOLDOWN_SECONDS];
            }
            $pdo->commit();
            return ['sent' => true, 'retry_after' => self::RESEND_COOLDOWN_SECONDS];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Atomically consume the newest active OTP. Returns its row ID on success.
     */
    public static function consume(int $adminId, string $otp): ?int
    {
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $admin = Database::one('SELECT id, status FROM admins WHERE id = ? FOR UPDATE', [$adminId]);
            if (!$admin || $admin['status'] !== 'active') {
                $pdo->rollBack();
                return null;
            }
            $row = Database::one(
                'SELECT id, otp_hash, attempts, (expires_at <= NOW()) AS expired
                 FROM password_reset_otps
                 WHERE admin_id = ? AND used_at IS NULL
                 ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [$adminId]
            );
            if (!$row) {
                $pdo->commit();
                return null;
            }
            if ((int)$row['expired'] === 1 || (int)$row['attempts'] >= self::MAX_ATTEMPTS) {
                Database::run('UPDATE password_reset_otps SET used_at = NOW() WHERE id = ?', [(int)$row['id']]);
                $pdo->commit();
                return null;
            }

            $hash = self::hashOtp($otp);
            if (!hash_equals((string)$row['otp_hash'], $hash)) {
                $attempts = (int)$row['attempts'] + 1;
                Database::run(
                    'UPDATE password_reset_otps SET attempts = ?, used_at = IF(? >= ?, NOW(), NULL) WHERE id = ?',
                    [$attempts, $attempts, self::MAX_ATTEMPTS, (int)$row['id']]
                );
                $pdo->commit();
                return null;
            }

            Database::run(
                'UPDATE password_reset_otps SET used_at = NOW()
                 WHERE id = ? AND used_at IS NULL AND expires_at > NOW()',
                [(int)$row['id']]
            );
            $pdo->commit();
            return (int)$row['id'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    private static function hashOtp(string $otp): string
    {
        return hash_hmac('sha256', $otp, (string)Config::get('JWT_SECRET', ''));
    }
}
