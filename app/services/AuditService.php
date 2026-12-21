<?php
/** Audit log writer — safe metadata only, never secrets. */
final class AuditService
{
    public static function log(string $action, ?string $targetType = null, $targetId = null, array $metadata = []): void
    {
        try {
            // Strip anything that looks sensitive
            $safe = self::sanitize($metadata);
            Database::run(
                'INSERT INTO audit_logs (actor_admin_id, action, target_type, target_id, metadata, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $_SESSION['admin_id'] ?? null,
                    substr($action, 0, 80),
                    $targetType ? substr($targetType, 0, 40) : null,
                    $targetId !== null ? substr((string)$targetId, 0, 60) : null,
                    $safe ? json_encode($safe, JSON_UNESCAPED_SLASHES) : null,
                    client_ip(),
                ]
            );
        } catch (Throwable $e) {
            log_line('error', 'audit log failed', ['err' => $e->getMessage()]);
        }
    }

    private static function sanitize(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if (preg_match('/pass|secret|token|otp|key|hash/i', (string)$k)) continue;
            $out[$k] = is_scalar($v) ? $v : json_encode($v);
        }
        return $out;
    }
}
