<?php
// Normal Admin login — also used by Super Admin (role checked after auth).
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

if (Auth::check()) {
    redirect(url(Auth::isSuper() ? 'super-admin/dashboard.php' : 'admin/dashboard.php'));
}

$error = null;
if (request_method() === 'POST') {
    Csrf::verifyOrFail();
    $email = Validators::email($_POST['email'] ?? null);
    $password = $_POST['password'] ?? '';

    if (!RateLimiter::hit('login:' . client_ip(), Config::int('RATE_LIMIT_LOGIN_MAX', 5), Config::int('RATE_LIMIT_LOGIN_WINDOW', 300))) {
        $error = 'Too many login attempts. Please try again later.';
    } elseif (!$email || !is_string($password) || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $admin = Auth::attempt($email, $password);
        if ($admin) {
            RateLimiter::clear('login:' . client_ip());
            redirect(url($admin['role'] === 'super_admin' ? 'super-admin/dashboard.php' : 'admin/dashboard.php'));
        }
        AuditService::log('login_failed', 'admin', null, ['email' => $email]);
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Suvastu</title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" type="image/png" sizes="48x48" href="<?= asset('img/favicon-48.png') ?>">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="brand-row"><img class="auth-logo" src="<?= asset('img/suvastu_logo.webp') ?>" alt="Suvastu Real Estate"></div>
        <h1>Admin Login</h1>
        <?php if (isset($_GET['expired'])): ?><div class="alert alert-info">Your session expired. Please log in again.</div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="">
            <?= Csrf::field() ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log In</button>
        </form>
        <div class="auth-links">
            <a href="<?= url('admin/forgot-password.php') ?>">Forgot password?</a>
        </div>
    </div>
</div>
</body>
</html>
