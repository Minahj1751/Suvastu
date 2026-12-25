<?php
// Renders one project card. Expects $p (project row) and optionally $index (position in the list).
// Keep in step with SITE.projectCard() in assets/js/site-static.js, which draws the same card in the browser.
$index = $p['_index'] ?? ($index ?? 0);
$href = url('project/' . rawurlencode($p['slug'] ?? ''));
$statusLabel = ['ongoing' => 'Ongoing', 'upcoming' => 'Upcoming', 'completed' => 'Completed'][$p['status'] ?? ''] ?? ($p['status'] ?? '');
$typeLabel = ['residential' => 'Residential', 'commercial' => 'Commercial', 'residential_commercial' => 'Residential cum Commercial'][$p['category'] ?? ''] ?? ($p['category'] ?? '');
$location = $p['location_name'] ?? '';
$name = $p['name'] ?? '';
$description = trim((string)($p['description_excerpt'] ?? ''));
$projectInfo = [];
foreach ([
    'Land Size' => $p['land_size'] ?? null,
    'Apartment Size' => $p['apartment_size'] ?? null,
    'Bed' => $p['bedrooms'] ?? null,
    'Bath' => $p['bathrooms'] ?? null,
    'Balconies' => $p['balconies'] ?? null,
] as $label => $value) {
    if ($value !== null && trim((string)$value) !== '') $projectInfo[$label] = $value;
}
?>
<article class="project-card-wrap reveal rise" style="--d:<?= $index % 3 * 0.1 ?>s">
    <a class="project-card" href="<?= e($href) ?>">
        <div class="media">
            <?php if (!empty($p['cover_image_url'])): ?>
                <img src="<?= e($p['cover_image_large'] ?? $p['cover_image_url']) ?>"<?php if (!empty($p['cover_image_srcset'])): ?> srcset="<?= e($p['cover_image_srcset']) ?>" sizes="(min-width: 1200px) 420px, (min-width: 640px) 46vw, 92vw"<?php endif; ?> alt="<?= e($name . ', ' . $location) ?> — architectural rendering" width="800" height="800" loading="<?= $index < 3 ? 'eager' : 'lazy' ?>" decoding="async">
            <?php else: ?>
                <div class="no-image">No image</div>
            <?php endif; ?>
            <span class="status status-<?= e($p['status'] ?? 'none') ?>"><?= e($statusLabel) ?></span>
            <?php if ($projectInfo): ?>
            <div class="project-card-info" aria-label="Project information">
                <?php foreach ($projectInfo as $label => $value): ?>
                    <div class="project-card-info-item<?= in_array($label, ['Bed', 'Bath'], true) ? ' project-card-info-item-compact' : '' ?>">
                        <span class="info-label"><?= e($label) ?></span><span class="info-value"><?= e($value) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="body">
            <div class="project-card-heading">
                <h3>Suvastu <em><?= e($name) ?></em></h3>
                <span class="project-card-category"><?= e($typeLabel) ?></span>
            </div>
            <p class="loc"><?= e($location) ?></p>
            <?php if ($description): ?>
                <p class="desc"><?= e($description) ?></p>
                <span class="read-more">Read more</span>
            <?php endif; ?>
            <div class="foot"><span class="go"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></div>
        </div>
    </a>
</article>
