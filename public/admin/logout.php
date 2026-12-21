<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
if (Auth::check()) {
    AuditService::log('logout', 'admin', $_SESSION['admin_id'] ?? null);
}
Auth::logout();
redirect(url('admin/login.php'));
