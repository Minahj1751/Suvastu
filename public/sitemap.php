<?php
// GET /sitemap.xml — dynamic XML sitemap (public pages + published projects).
require_once dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$base = rtrim(Config::get('APP_URL', ''), '/');
if ($base === '') {
    $base = (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_url();
}

$pages = [
    ['index.php', '1.0', 'daily'],
    ['studio.php', '0.8', 'monthly'],
    ['projects.php', '0.9', 'weekly'],
    ['landmark.php', '0.8', 'monthly'],
    ['contact.php', '0.7', 'monthly'],
    ['land-owner.php', '0.6', 'monthly'],
];
foreach ($pages as [$p, $pri, $freq]) {
    echo "  <url><loc>" . e($base . '/' . $p) . "</loc><priority>$pri</priority><changefreq>$freq</changefreq></url>\n";
}

try {
    $projects = Database::all('SELECT slug, updated_at FROM projects WHERE is_published = 1 ORDER BY id');
    foreach ($projects as $p) {
        echo "  <url><loc>" . e($base . '/project/' . $p['slug']) . "</loc><priority>0.8</priority><changefreq>weekly</changefreq></url>\n";
    }
} catch (Throwable $e) { /* DB unavailable — still emit static urls */ }
echo "</urlset>\n";
