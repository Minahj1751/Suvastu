<?php
// GET   /api/v1/admin/leads/item.php?id=
// PATCH /api/v1/admin/leads/item.php?id=  {lead_status?, assigned_to?}
require_once dirname(__DIR__, 6) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();
$id = (int)($_GET['id'] ?? input('id'));
$lead = $id ? LeadRepository::find($id) : null;
if (!$lead) json_error('Lead not found.', 404);

if ($method === 'GET') json_ok(['lead' => $lead, 'statuses' => LeadRepository::STATUSES]);

if ($method === 'PATCH') {
    Csrf::verifyApiOrFail();
    $in = request_input();
    if (isset($in['lead_status'])) {
        if (!LeadRepository::updateStatus($id, (string)$in['lead_status'])) {
            json_error('Invalid status.', 422);
        }
    }
    if (array_key_exists('assigned_to', $in)) {
        $aid = (int)($in['assigned_to'] ?? 0);
        if ($aid) {
            $a = Database::one("SELECT id FROM admins WHERE id = ? AND status = 'active'", [$aid]);
            if (!$a) json_error('Invalid assignee.', 422);
        }
        LeadRepository::assign($id, $aid ?: null);
    }
    AuditService::log('lead_updated', 'lead', $id);
    json_ok(['lead' => LeadRepository::find($id)], 'Lead updated.');
}

json_error('Method not allowed.', 405);
