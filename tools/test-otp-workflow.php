<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::pdo();
$pdo->exec('CREATE TEMPORARY TABLE admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM("admin","super_admin") NOT NULL DEFAULT "admin",
    status ENUM("active","suspended") NOT NULL DEFAULT "active"
) ENGINE=InnoDB');
$pdo->exec('CREATE TEMPORARY TABLE password_reset_otps (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    otp_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    used_at DATETIME NULL,
    active_admin_id INT UNSIGNED GENERATED ALWAYS AS (
        CASE WHEN used_at IS NULL THEN admin_id ELSE NULL END
    ) STORED,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_otp_active_admin (active_admin_id),
    KEY idx_otp_admin (admin_id)
) ENGINE=InnoDB');
$pdo->exec('CREATE TEMPORARY TABLE password_reset_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    jti_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_prt_jti (jti_hash),
    KEY idx_prt_admin (admin_id)
) ENGINE=InnoDB');

function assertOtpTest(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
    echo "PASS: $message\n";
}

$adminId = (int)Database::insert(
    'INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)',
    ['OTP integration test', 'otp-test-' . bin2hex(random_bytes(5)) . '@example.invalid', 'unused']
);
$send = static function (string $code): bool { return true; };
$otpOne = '123456';
$result = OtpRepository::issue($adminId, $otpOne, $send);
$active = Database::one('SELECT * FROM password_reset_otps WHERE admin_id = ? AND used_at IS NULL', [$adminId]);
assertOtpTest($result['sent'] && $active !== null, 'One request activates one OTP');
assertOtpTest($active['otp_hash'] !== $otpOne && strlen($active['otp_hash']) === 64, 'OTP is stored as a hash');
$remaining = (int)Database::one(
    'SELECT TIMESTAMPDIFF(SECOND, NOW(), expires_at) AS seconds FROM password_reset_otps WHERE id = ?',
    [(int)$active['id']]
)['seconds'];
assertOtpTest($remaining > 0 && $remaining <= 180, 'OTP expires within the exact 180-second lifetime');
try {
    Database::insert(
        'INSERT INTO password_reset_otps (admin_id, otp_hash, expires_at, attempts)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 180 SECOND), 0)',
        [$adminId, str_repeat('0', 64)]
    );
    assertOtpTest(false, 'The database rejects a second active OTP');
} catch (PDOException $e) {
    assertOtpTest(true, 'The database rejects a second active OTP');
}

$blocked = OtpRepository::issue($adminId, '234567', $send);
assertOtpTest(!$blocked['sent'] && (int)$blocked['retry_after'] > 0, 'Resend is blocked during the 60-second cooldown');
$activeAgain = Database::one('SELECT otp_hash FROM password_reset_otps WHERE admin_id = ? AND used_at IS NULL', [$adminId]);
assertOtpTest(hash_equals($active['otp_hash'], $activeAgain['otp_hash']), 'A blocked resend does not replace the active OTP');

Database::run(
    'UPDATE password_reset_otps SET created_at = DATE_SUB(NOW(), INTERVAL 61 SECOND) WHERE id = ?',
    [(int)$active['id']]
);
$otpTwo = '234567';
$result = OtpRepository::issue($adminId, $otpTwo, $send);
$active = Database::one('SELECT * FROM password_reset_otps WHERE admin_id = ? AND used_at IS NULL', [$adminId]);
assertOtpTest($result['sent'] && $active !== null && hash_equals(
    hash_hmac('sha256', $otpTwo, (string)Config::get('JWT_SECRET', '')),
    $active['otp_hash']
), 'A resend after cooldown activates a replacement OTP');
assertOtpTest(OtpRepository::consume($adminId, $otpOne) === null, 'The replaced OTP is invalid');
$otpId = OtpRepository::consume($adminId, $otpTwo);
assertOtpTest($otpId === (int)$active['id'], 'A valid OTP verifies before expiration');
assertOtpTest(OtpRepository::consume($adminId, $otpTwo) === null, 'A verified OTP cannot be reused');

$otpThree = '345678';
Database::run(
    'UPDATE password_reset_otps SET created_at = DATE_SUB(NOW(), INTERVAL 61 SECOND) WHERE id = ?',
    [(int)$active['id']]
);
OtpRepository::issue($adminId, $otpThree, $send);
$expired = Database::one('SELECT id FROM password_reset_otps WHERE admin_id = ? AND used_at IS NULL', [$adminId]);
Database::run('UPDATE password_reset_otps SET expires_at = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE id = ?', [(int)$expired['id']]);
assertOtpTest(OtpRepository::consume($adminId, $otpThree) === null, 'An OTP past its expiry is rejected');

$otpFour = '456789';
Database::run(
    'UPDATE password_reset_otps SET created_at = DATE_SUB(NOW(), INTERVAL 61 SECOND)
     WHERE admin_id = ? ORDER BY id DESC LIMIT 1',
    [$adminId]
);
$otpFourOld = '456700';
OtpRepository::issue($adminId, $otpFourOld, $send);
Database::run(
    'UPDATE password_reset_otps SET created_at = DATE_SUB(NOW(), INTERVAL 61 SECOND)
     WHERE admin_id = ? ORDER BY id DESC LIMIT 1',
    [$adminId]
);
$failedDelivery = OtpRepository::issue($adminId, $otpFour, static function (): bool { return false; });
assertOtpTest(!$failedDelivery['sent'], 'A failed email delivery is reported as not sent');
assertOtpTest(
    Database::one('SELECT id FROM password_reset_otps WHERE admin_id = ? AND used_at IS NULL', [$adminId]) === null,
    'A failed email delivery leaves no active OTP'
);
assertOtpTest(OtpRepository::consume($adminId, $otpFourOld) === null, 'Failed resend invalidates the previous OTP');

$otpFive = '567890';
Database::run(
    'UPDATE password_reset_otps SET created_at = DATE_SUB(NOW(), INTERVAL 61 SECOND)
     WHERE admin_id = ? ORDER BY id DESC LIMIT 1',
    [$adminId]
);
OtpRepository::issue($adminId, $otpFive, $send);
$latest = Database::one('SELECT id FROM password_reset_otps WHERE admin_id = ? AND used_at IS NULL', [$adminId]);
$otpId = OtpRepository::consume($adminId, $otpFive);
$now = time();
$jti = bin2hex(random_bytes(16));
$jwt = Jwt::encode([
    'iss' => Config::get('JWT_ISSUER', 'suvastu-real-estate'),
    'aud' => Config::get('JWT_AUDIENCE', 'suvastu-real-estate'),
    'sub' => (string)$adminId,
    'purpose' => 'password_reset',
    'jti' => $jti,
    'iat' => $now,
    'nbf' => $now,
    'exp' => $now + 300,
]);
assertOtpTest(ResetTokenRepository::create($adminId, $jwt, 300, (int)$otpId), 'A successful verification issues a reset token');
assertOtpTest(ResetTokenRepository::consume($jti, $adminId), 'A reset token can be consumed once');
assertOtpTest(!ResetTokenRepository::consume($jti, $adminId), 'A consumed reset token cannot be reused');

$otpSix = '678901';
Database::run(
    'UPDATE password_reset_otps SET created_at = DATE_SUB(NOW(), INTERVAL 61 SECOND)
     WHERE admin_id = ? ORDER BY id DESC LIMIT 1',
    [$adminId]
);
OtpRepository::issue($adminId, $otpSix, $send);
$otpId = OtpRepository::consume($adminId, $otpSix);
$expiredJti = bin2hex(random_bytes(16));
$expiredJwt = Jwt::encode([
    'iss' => Config::get('JWT_ISSUER', 'suvastu-real-estate'),
    'aud' => Config::get('JWT_AUDIENCE', 'suvastu-real-estate'),
    'sub' => (string)$adminId,
    'purpose' => 'password_reset',
    'jti' => $expiredJti,
    'iat' => $now,
    'nbf' => $now,
    'exp' => $now + 300,
]);
assertOtpTest(ResetTokenRepository::create($adminId, $expiredJwt, 300, (int)$otpId), 'A fresh verification can issue another reset token');
Database::run(
    'UPDATE password_reset_tokens SET expires_at = DATE_SUB(NOW(), INTERVAL 1 SECOND)
     WHERE admin_id = ? AND jti_hash = ?',
    [$adminId, hash_hmac('sha256', $expiredJti, (string)Config::get('JWT_SECRET', ''))]
);
assertOtpTest(!ResetTokenRepository::consume($expiredJti, $adminId), 'An expired reset token is rejected');

$pdo->exec('DROP TEMPORARY TABLE password_reset_otps');
$pdo->exec('CREATE TEMPORARY TABLE password_reset_otps (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    otp_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_otp_admin (admin_id)
) ENGINE=InnoDB');
Database::run(
    'INSERT INTO password_reset_otps (admin_id, otp_hash, expires_at, created_at)
     VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 180 SECOND), DATE_SUB(NOW(), INTERVAL 2 SECOND)),
            (?, ?, DATE_ADD(NOW(), INTERVAL 180 SECOND), DATE_SUB(NOW(), INTERVAL 1 SECOND))',
    [$adminId, str_repeat('a', 64), $adminId, str_repeat('b', 64)]
);
$migration = (string)file_get_contents(dirname(__DIR__) . '/database/migrations/upgrade-2026-12-password-reset-otp.sql');
$migration = preg_replace('/^--.*\\R/m', '', $migration);
foreach (explode(';', $migration) as $statement) {
    if (trim($statement) !== '') $pdo->exec($statement);
}
$activeCount = Database::one(
    'SELECT COUNT(*) AS count FROM password_reset_otps WHERE admin_id = ? AND used_at IS NULL',
    [$adminId]
);
assertOtpTest((int)$activeCount['count'] === 1, 'The upgrade retains only the newest existing active OTP');
try {
    Database::insert(
        'INSERT INTO password_reset_otps (admin_id, otp_hash, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 180 SECOND))',
        [$adminId, str_repeat('c', 64)]
    );
    assertOtpTest(false, 'The upgrade adds a single-active-OTP database constraint');
} catch (PDOException $e) {
    assertOtpTest(true, 'The upgrade adds a single-active-OTP database constraint');
}

echo "OTP workflow integration tests completed.\n";
