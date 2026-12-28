<?php
// GET /api/v1/admin/career/applications/cv.php?id=123[&dl=1]
// Streams a candidate CV to an authenticated admin only. Default: inline
// preview; dl=1 forces a download. Files live outside the web root.
require_once dirname(__DIR__, 6) . '/app/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$id = (int)($_GET['id'] ?? 0);
$app = $id > 0 ? CareerRepository::findApplication($id) : null;
if (!$app) { http_response_code(404); exit('Not found'); }

$real = CareerRepository::cvPath($app);
if (!$real || !is_file($real)) { http_response_code(404); exit('CV file not found.'); }

$download = !empty($_GET['dl']);
$fname = preg_replace('/[^\w.\- ]+/', '_', (string)($app['cv_file_name'] ?: 'CV.pdf'));
if (!str_ends_with(strtolower($fname), '.pdf')) $fname .= '.pdf';

header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($real));
header('Accept-Ranges: bytes');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . str_replace('"', '', $fname) . '"');

$fp = fopen($real, 'rb');
fpassthru($fp);
fclose($fp);
exit;
