<?php
// Streams an uploaded file (project images, logo) stored outside the web root.
// Usage: /api/v1/file.php?path=projects/abc123.jpg
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

$path = $_GET['path'] ?? '';
UploadService::stream((string)$path);
