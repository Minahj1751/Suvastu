<?php
// GET /api/v1/super-admin/audit-logs?page=&per_page=&action=
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_SUPER]);
if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(100, max(1, (int)($_GET['per_page'] ?? 50)));
$offset = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];
if (!empty($_GET['action'])) {
    $where[] = 'action = ?';
    $params[] = substr((string)$_GET['action'], 0, 80);
}
$w = implode(' AND ', $where);

$total = (int)(Database::one("SELECT COUNT(*) c FROM audit_logs WHERE $w", $params)['c'] ?? 0);
$rows = Database::all(
    "SELECT a.id, a.action, a.target_type, a.target_id, a.metadata, a.ip_address, a.created_at,
            ad.name AS actor_name, ad.email AS actor_email
     FROM audit_logs a LEFT JOIN admins ad ON ad.id = a.actor_admin_id
     WHERE $w ORDER BY a.id DESC LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $offset])
);
json_ok(['logs' => $rows, 'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => $total]]);
