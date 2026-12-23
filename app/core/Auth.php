<?php
/** Server-side session auth for admin panels + RBAC enforcement. */
final class Auth
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPER = 'super_admin';

    public static function attempt(string $email, string $password): ?array
    {
        $admin = Database::one(
            'SELECT * FROM admins WHERE email = ? LIMIT 1',
            [strtolower(trim($email))]
        );
        if (!$admin || $admin['status'] !== 'active') {
            return null;
        }
        if (!password_verify($password, $admin['password_hash'])) {
            return null;
        }
        $sv = Database::one('SELECT version FROM session_versions WHERE admin_id = ?', [$admin['id']]);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_role'] = $admin['role'];
        $_SESSION['sess_ver'] = $sv ? (int)$sv['version'] : 1;
        $_SESSION['login_at'] = time();
        $_SESSION['last_activity'] = time();
        Database::run('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [$admin['id']]);
        AuditService::log('login', 'admin', $admin['id']);
        return $admin;
    }

    public static function check(): bool
    {
        return isset($_SESSION['admin_id']);
    }

    public static function user(): ?array
    {
        if (!self::check()) return null;
        static $cached = null;
        if ($cached !== null) return $cached;
        // Verify session version still valid (password change invalidates)
        $sv = Database::one('SELECT version FROM session_versions WHERE admin_id = ?', [$_SESSION['admin_id']]);
        if ($sv && (int)$_SESSION['sess_ver'] !== (int)$sv['version']) {
            self::logout();
            return null;
        }
        $cached = Database::one(
            'SELECT id, name, email, role, status FROM admins WHERE id = ? AND status = "active" LIMIT 1',
            [$_SESSION['admin_id']]
        );
        if (!$cached) { self::logout(); return null; }
        return $cached;
    }

    public static function role(): ?string
    {
        $u = self::user();
        return $u['role'] ?? null;
    }

    /** Require any authenticated admin; abort JSON or redirect for pages. */
    public static function requireAuth(bool $api = true): array
    {
        // Inactivity timeout
        $idle = Config::int('SESSION_IDLE_TIMEOUT', 1800);
        $absolute = Config::int('SESSION_ABSOLUTE_TIMEOUT', 28800);
        if (isset($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > $idle
                || (isset($_SESSION['login_at']) && time() - $_SESSION['login_at'] > $absolute)) {
                self::logout();
                self::deny($api, 'Session expired. Please log in again.');
            }
        }
        $_SESSION['last_activity'] = time();

        $u = self::user();
        if (!$u) {
            unset($_SESSION['last_activity']);
            self::deny($api, 'Authentication required.');
        }
        return $u;
    }

    /** Require a specific role (or one of several). */
    public static function requireRole(array $roles, bool $api = true): array
    {
        $u = self::requireAuth($api);
        if (!in_array($u['role'], $roles, true)) {
            self::deny($api, 'You do not have permission to perform this action.', 403);
        }
        return $u;
    }

    public static function isSuper(): bool
    {
        return self::role() === self::ROLE_SUPER;
    }

    private static function deny(bool $api, string $msg, int $status = 401): void
    {
        if ($api) {
            json_error($msg, $status);
        }
        // logout() destroys the session, so the reason travels in the URL instead of a flash
        redirect(url('admin/login.php' . (str_starts_with($msg, 'Session expired') ? '?expired=1' : '')));
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Invalidate all sessions for an admin (e.g. after password change). */
    public static function bumpSessionVersion(int $adminId): void
    {
        // Sessions opened before any row exists carry version 1, so the first bump must be 2.
        Database::run(
            'INSERT INTO session_versions (admin_id, version) VALUES (?, 2)
             ON DUPLICATE KEY UPDATE version = version + 1',
            [$adminId]
        );
    }
}
