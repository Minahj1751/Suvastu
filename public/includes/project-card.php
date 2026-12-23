<?php
// Renders one project card. Expects $p (project row) and optionally $index (position in the list).
// Keep in step with SITE.projectCard() in assets/js/site-static.js, which draws the same card in the browser.
$index = $p['_index'] ?? ($index ?? 0);
$href = url('project/' . rawurlencode($p['slug'] ?? ''));
$statusLabel = ['ongoing' => 'Ongoing', 'upcoming' => 'Upcoming', 'completed' => 'Completed'][$p['status'] ?? ''] ?? ($p['status'] ?? '');
$typeLabel = ['residential' => 'Residential', 'commercial' => 'Commercial', 'residential_commercial' => 'Residential cum Commercial'][$p['category'] ?? ''] ?? ($p['category'] ?? '');
$location = $p['location_name'] ?? '';
$name = $p['name'] ?? '';
$short = $p['short_description'] ?? '';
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
        </div>
        <div class="body">
            <p class="loc"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?> — <?= e($location) ?></p>
            <h3>Suvastu <em><?= e($name) ?></em></h3>
            <?php if ($short): ?><p class="desc"><?= e(mb_strimwidth($short, 0, 110, '…')) ?></p><?php endif; ?>
            <div class="foot"><span class="ptype"><?= e($typeLabel) ?></span><span class="go"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></div>
        </div>
    </a>
</article>
