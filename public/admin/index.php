<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
if (!Auth::check()) redirect(url('admin/login.php'));
redirect(url(Auth::isSuper() ? 'super-admin/dashboard.php' : 'admin/dashboard.php'));
