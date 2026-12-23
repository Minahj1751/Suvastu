<?php
// Project detail → static Project detail page (same approach as about.php). One address per page keeps
// search engines from indexing two copies.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__) . '/app/bootstrap.php';
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: ' . url('project.html') . ($query !== '' ? '?' . $query : ''), true, 301);
exit;
