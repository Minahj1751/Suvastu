<?php
// GET /api/v1/admin/career/applications/cv-zip.php
// Bulk CV download as a ZIP. Either ?ids=1,2,3 (selected rows) or the same
// filters as the list endpoint (post_id, status, email_status, from, to, q)
// to download every matching application. Missing files are skipped.
require_once dirname(__DIR__, 6) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$ids = [];
if (!empty($_GET['ids'])) {
    $ids = array_filter(array_map('intval', explode(',', (string)$_GET['ids'])));
}
$f = [
    'post_id'       => (int)($_GET['post_id'] ?? 0) ?: null,
    'status'        => Validators::in($_GET['status'] ?? null, CareerRepository::APP_STATUSES),
    'email_status'  => Validators::in($_GET['email_status'] ?? null, CareerRepository::EMAIL_STATUSES),
    'from'          => Validators::str($_GET['from'] ?? null, 10),
    'to'            => Validators::str($_GET['to'] ?? null, 10),
    'q'             => Validators::str($_GET['q'] ?? null, 120),
];
foreach (['from', 'to'] as $d) {
    if ($f[$d] !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$d])) $f[$d] = null;
}
if (!$ids && !$f['post_id'] && !$f['status'] && !$f['email_status'] && !$f['from'] && !$f['to'] && !$f['q']) {
    json_error('Select applications or apply filters before downloading.', 422);
}

$apps = CareerRepository::applicationsForDownload($f, $ids);

$entries = [];
$used = [];
$skipped = 0;
$totalBytes = 0;
$maxTotal = 150 * 1024 * 1024; // keep memory bounded on shared hosting
foreach ($apps as $app) {
    $real = CareerRepository::cvPath($app);
    if (!$real || !is_file($real)) { $skipped++; continue; }
    $size = (int)filesize($real);
    if ($size > 50 * 1024 * 1024 || $totalBytes + $size > $maxTotal) { $skipped++; continue; }

    // Safe, unique entry name: "Candidate Name - Position.pdf"
    $base = trim(($app['candidate_name'] ?? 'candidate') . ' - ' . ($app['job_title'] ?? 'application'), " -");
    $base = preg_replace('/[^\w.\- ]+/u', '_', $base);
    $base = trim(preg_replace('/\s+/', ' ', $base)) ?: 'cv';
    $name = $base . '.pdf';
    $i = 2;
    while (isset($used[strtolower($name)])) {
        $name = $base . ' (' . $i++ . ').pdf';
    }
    $used[strtolower($name)] = true;

    $entries[] = ['name' => $name, 'data' => (string)@file_get_contents($real)];
    $totalBytes += $size;
    if (count($entries) >= 200) break; // sane ceiling for shared hosting memory
}

if (!$entries) {
    json_error('No CV files found for the selected applications' . ($skipped ? " ($skipped missing file(s) skipped)" : '') . '.', 404);
}

$zip = SimpleZip::build($entries);
$fname = 'suvastu-cvs-' . date('Ymd-His') . '.zip';

header('Content-Type: application/zip');
header('Content-Length: ' . strlen($zip));
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo $zip;
exit;
