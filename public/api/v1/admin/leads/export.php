<?php
// GET /api/v1/admin/leads/export.php?status=&source=&q= — CSV download
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$f = [
    'status' => $_GET['status'] ?? null,
    'source' => $_GET['source'] ?? null,
    'q' => $_GET['q'] ?? null,
    'assigned' => ($_GET['assigned'] ?? '') === 'me' ? (int)$admin['id'] : ($_GET['assigned'] ?? null),
];
$rows = LeadRepository::allForExport($f);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="leads-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Bangla names correctly
// Prefix cells that a spreadsheet would run as a formula
$safe = static fn($v): string => preg_match('/^[=@\t\r]|^[+\-](?![0-9 ()\-]+$)/', (string)$v) ? "'" . $v : (string)$v;
fputcsv($out, ['ID', 'Name', 'Phone', 'Email', 'Interest', 'Project', 'Source', 'Status', 'Assignee', 'UTM Source', 'UTM Medium', 'UTM Campaign', 'Landing Page', 'Created']);
foreach ($rows as $r) {
    fputcsv($out, array_map($safe, [
        $r['id'], $r['full_name'], $r['phone'], $r['email'] ?? '', $r['interest'] ?? '',
        $r['project_name'] ?? $r['project_slug'] ?? '', $r['source'],
        LeadRepository::statusLabel($r['lead_status']), $r['assignee_name'] ?? '',
        $r['utm_source'] ?? '', $r['utm_medium'] ?? '', $r['utm_campaign'] ?? '',
        $r['landing_page'] ?? '', $r['created_at'],
    ]));
}
fclose($out);
AuditService::log('leads_exported', 'lead', null, ['count' => count($rows)]);
exit;
