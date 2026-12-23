<?php
// Streams an uploaded file (project images, logo, hero media, brochures) stored
// outside the web root.
// Usage: /api/v1/file.php?path=projects/abc123.jpg        original file
//        /api/v1/file.php?path=projects/abc123.jpg&w=800  resized WebP (480|800|1200|1800)
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

$width = isset($_GET['w']) ? (int)$_GET['w'] : null;
UploadService::stream((string)($_GET['path'] ?? ''), $width);
