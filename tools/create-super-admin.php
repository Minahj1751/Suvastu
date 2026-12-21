<?php
/**
 * Secure one-time Super Admin provisioning.
 *
 * Usage (CLI only):
 *   php tools/create-super-admin.php
 *
 * Prompts for name, email and password (hidden input). Creates or updates
 * a super_admin account. Refuses to run over the web.
 * Additional super admins can be created the same way.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}
require_once dirname(__DIR__) . '/app/bootstrap.php';

function prompt(string $label, bool $hidden = false): string
{
    echo $label;
    if ($hidden && function_exists('shell_exec') && stripos(PHP_OS, 'win') === false) {
        shell_exec('stty -echo');
        $line = fgets(STDIN);
        shell_exec('stty echo');
        echo "\n";
    } else {
        $line = fgets(STDIN);
    }
    return trim((string)$line);
}

echo "=== Suvastu Super Admin setup ===\n";
$name = prompt('Name: ');
$email = prompt('Email: ');
$password = prompt('Password (min 10 chars): ', true);
$confirm = prompt('Confirm password: ', true);

$errors = [];
if ($name === '') $errors[] = 'Name is required.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
if (strlen($password) < 10) $errors[] = 'Password must be at least 10 characters.';
if ($password !== $confirm) $errors[] = 'Passwords do not match.';
if ($errors) { foreach ($errors as $e) fwrite(STDERR, "ERROR: $e\n"); exit(1); }

$existing = AdminRepository::findByEmail($email);
if ($existing) {
    if ($existing['role'] !== 'super_admin') {
        fwrite(STDERR, "ERROR: {$email} exists as a normal admin. Use a different email.\n");
        exit(1);
    }
    AdminRepository::setPassword((int)$existing['id'], $password);
    AdminRepository::setStatus((int)$existing['id'], 'active');
    echo "Updated existing super admin: {$email}\n";
    exit(0);
}

$id = AdminRepository::create($name, $email, $password, 'super_admin');
AuditService::log('super_admin_provisioned', 'admin', $id, ['email' => $email]);
echo "Super admin created: {$name} <{$email}> (id={$id})\n";
echo "Log in at: " . url('super-admin/login.php') . "\n";
