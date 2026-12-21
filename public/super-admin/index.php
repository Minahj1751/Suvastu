<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
if (!Auth::isSuper()) {
    if (Auth::check()) redirect(url('admin/dashboard.php'));
    redirect(url('super-admin/login.php'));
}
redirect(url('super-admin/dashboard.php'));
