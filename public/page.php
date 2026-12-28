<?php
// Public page entry point. public/.htaccess sends /, /*.html and /project/{slug} here.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$page = (string)($_GET['p'] ?? 'index');
if (!in_array($page, ['index', 'projects', 'project', 'studio', 'landmark', 'about', 'contact', 'land-owner', 'blogs', 'blog', 'career'], true)) {
    require __DIR__ . '/router.php';
    exit;
}
PageRenderer::render($page);
