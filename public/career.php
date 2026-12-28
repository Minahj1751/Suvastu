<?php
// Career → canonical /career address. One address per page keeps
// search engines from indexing two copies.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__) . '/app/bootstrap.php';
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: ' . url('career') . ($query !== '' ? '?' . $query : ''), true, 301);
exit;
