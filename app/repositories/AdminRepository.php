<?php
final class AdminRepository
{
    public static function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM admins WHERE email = ?', [strtolower($email)]);
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT id, name, email, role, status, last_login_at, created_at FROM admins WHERE id = ?', [$id]);
    }

    /** Stored password hash only — never included in find()/all(). */
    public static function passwordHash(int $id): string
    {
        return (string)(Database::one('SELECT password_hash FROM admins WHERE id = ?', [$id])['password_hash'] ?? '');
    }

    public static function all(): array
    {
        return Database::all('SELECT id, name, email, role, status, last_login_at, created_at FROM admins ORDER BY id');
    }

    public static function create(string $name, string $email, string $password, string $role): int
    {
        return (int)Database::insert(
            'INSERT INTO admins (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, "active")',
            [$name, strtolower($email), password_hash($password, PASSWORD_DEFAULT), $role]
        );
    }

    public static function updateProfile(int $id, string $name, string $email): void
    {
        Database::run('UPDATE admins SET name = ?, email = ? WHERE id = ?', [$name, strtolower($email), $id]);
    }

    public static function setPassword(int $id, string $password): void
    {
        Database::run('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::run('UPDATE admins SET status = ? WHERE id = ?', [$status, $id]);
    }
}
