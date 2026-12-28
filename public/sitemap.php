<?php
// GET /sitemap.xml — dynamic XML sitemap: public pages, project categories, published projects.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
$row = function (string $loc, string $freq, string $priority, ?string $modified = null, ?string $image = null): void {
    echo '  <url><loc>' . e($loc) . '</loc>'
        . ($modified ? '<lastmod>' . date('Y-m-d', strtotime($modified)) . '</lastmod>' : '')
        . "<changefreq>$freq</changefreq><priority>$priority</priority>"
        . ($image ? '<image:image><image:loc>' . e($image) . '</image:loc></image:image>' : '')
        . "</url>\n";
};

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
$careerOn = true;
try { $careerOn = CareerRepository::enabled(); } catch (Throwable $e) { /* keep default */ }
foreach (SeoService::PAGES as $key => [, , $freq, $priority]) {
    if ($key === 'career' && !$careerOn) continue;
    $row(SeoService::pageUrl($key), $freq, $priority);
}
try {
    foreach (Database::all('SELECT DISTINCT category FROM projects WHERE is_published = 1 ORDER BY category') as $c) {
        $row(SeoService::pageUrl('projects') . '?category=' . $c['category'], 'weekly', '0.7');
    }
    foreach (Database::all('SELECT slug, updated_at, cover_image FROM projects WHERE is_published = 1 ORDER BY id') as $p) {
        $row(SeoService::projectUrl($p['slug']), 'weekly', '0.8', $p['updated_at'],
            $p['cover_image'] ? SeoService::absoluteImage($p['cover_image']) : null);
    }
    foreach (Database::all("SELECT slug, updated_at, image_path FROM blog_posts WHERE status = 'published' ORDER BY id") as $b) {
        $row(SeoService::blogUrl($b['slug']), 'weekly', '0.7', $b['updated_at'],
            $b['image_path'] ? SeoService::absoluteImage($b['image_path']) : null);
    }
} catch (Throwable $e) { /* DB unavailable — still emit static urls */ }
echo "</urlset>\n";
