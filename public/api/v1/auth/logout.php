<?php
// POST /api/v1/auth/logout
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'POST') json_error('Method not allowed.', 405);
if (Auth::check()) {
    AuditService::log('logout', 'admin', $_SESSION['admin_id'] ?? null);
}
Auth::logout();
json_ok([], 'Logged out.');
