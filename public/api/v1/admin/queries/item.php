<?php
// GET   /api/v1/admin/queries/item.php?id=123
// PATCH /api/v1/admin/queries/item.php?id=123  { query_status }
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();
$id = (int)($_GET['id'] ?? input('id', 0));
if ($id <= 0) json_error('Query id is required.', 422);

$query = QueryRepository::find($id);
if (!$query) json_error('Query not found.', 404);

if ($method === 'GET') {
    json_ok(['query' => $query]);
}

if ($method === 'PATCH' || $method === 'PUT') {
    Csrf::verifyApiOrFail();
    $status = Validators::in(input('query_status'), ['new', 'contacted', 'in_progress', 'closed']);
    if (!$status) json_error('query_status must be new, contacted, in_progress or closed.', 422);
    QueryRepository::updateStatus($id, $status);
    AuditService::log('query_status_updated', 'landowner_query', $id, ['status' => $status]);
    json_ok(['query_status' => $status], 'Status updated.');
}

json_error('Method not allowed.', 405);
