<?php
// POST /api/v1/admin/leads/note.php      {lead_id, note}
// POST /api/v1/admin/leads/followup.php  {lead_id, note?, followup_at?}
// PATCH /api/v1/admin/leads/followup-done.php {id}
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'POST' && request_method() !== 'PATCH') json_error('Method not allowed.', 405);
Csrf::verifyApiOrFail();
$in = request_input();
$script = $leadAction ?? 'note.php'; // followup.php / followup-done.php set $leadAction and include this file

if (in_array($script, ['note.php', 'followup.php'], true)) {
    $leadId = (int)($in['lead_id'] ?? 0);
    if (!$leadId || !LeadRepository::find($leadId)) json_error('Lead not found.', 404);
    if ($script === 'note.php') {
        $note = Validators::text($in['note'] ?? null, 5000);
        if (!$note) json_error('Note is required.', 422);
        LeadRepository::addNote($leadId, (int)$admin['id'], $note);
        json_ok([], 'Note added.', 201);
    }
    $note = Validators::text($in['note'] ?? null, 5000);
    $at = Validators::str($in['followup_at'] ?? null, 40);
    if ($at && !strtotime($at)) json_error('Invalid follow-up date.', 422);
    LeadRepository::addFollowup($leadId, (int)$admin['id'], $note, $at ? date('Y-m-d H:i:s', strtotime($at)) : null);
    AuditService::log('lead_followup_added', 'lead', $leadId);
    json_ok([], 'Follow-up scheduled.', 201);
}

// followup-done.php
$fid = (int)($in['id'] ?? 0);
if (!$fid) json_error('Missing id.', 422);
$fu = Database::one('SELECT id FROM lead_followups WHERE id = ?', [$fid]);
if (!$fu) json_error('Follow-up not found.', 404);
LeadRepository::completeFollowup($fid);
json_ok([], 'Follow-up completed.');
