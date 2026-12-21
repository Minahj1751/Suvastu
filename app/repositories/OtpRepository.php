<?php
final class OtpRepository
{
    public static function create(int $adminId, string $otp): void
    {
        // Invalidate previous unused OTPs for this admin
        Database::run('UPDATE password_reset_otps SET used_at = NOW() WHERE admin_id = ? AND used_at IS NULL', [$adminId]);
        Database::insert(
            'INSERT INTO password_reset_otps (admin_id, otp_hash, expires_at, attempts) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE), 0)',
            [$adminId, hash('sha256', $otp . Config::get('JWT_SECRET', ''))]
        );
    }

    public static function latestUnused(int $adminId): ?array
    {
        return Database::one(
            'SELECT * FROM password_reset_otps WHERE admin_id = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1',
            [$adminId]
        );
    }

    public static function incrementAttempts(int $otpId): void
    {
        Database::run('UPDATE password_reset_otps SET attempts = attempts + 1 WHERE id = ?', [$otpId]);
    }

    /** Returns true if OTP matches, not expired, attempts < 5, not used. Marks it used. */
    public static function consume(int $adminId, string $otp): bool
    {
        $row = self::latestUnused($adminId);
        if (!$row) return false;
        if (strtotime($row['expires_at']) < time()) return false;
        if ((int)$row['attempts'] >= 5) return false;
        $hash = hash('sha256', $otp . Config::get('JWT_SECRET', ''));
        if (!hash_equals($row['otp_hash'], $hash)) {
            self::incrementAttempts((int)$row['id']);
            return false;
        }
        Database::run('UPDATE password_reset_otps SET used_at = NOW() WHERE id = ?', [$row['id']]);
        return true;
    }
}
