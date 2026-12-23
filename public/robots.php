<?php
// GET /robots.txt — dynamic so the Sitemap line always carries the real domain.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__) . '/app/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /super-admin/\n";
// Images, brochures and page data are served from /api/, so those stay crawlable
echo "Allow: /api/v1/file.php\nAllow: /api/v1/projects\nAllow: /api/v1/site-settings.php\nAllow: /api/v1/landmark.php\nDisallow: /api/\n";
echo "\nSitemap: " . absolute_base() . "/sitemap.xml\n";
