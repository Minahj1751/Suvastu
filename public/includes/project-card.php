<?php
// Renders one editorial project card. Expects $p (project row); index via $p['_index'] or $index.
$index = $p['_index'] ?? ($index ?? 0);
$slug = $p['slug'] ?? '';
$href = url('project/' . rawurlencode($slug));
$img = $p['cover_image_url'] ?? null;
$statusLabel = ['ongoing' => 'Ongoing', 'upcoming' => 'Upcoming', 'completed' => 'Completed'][$p['status'] ?? ''] ?? ($p['status'] ?? '');
$typeLabel = ['residential' => 'Residential', 'commercial' => 'Commercial', 'residential_commercial' => 'Residential cum Commercial'][$p['category'] ?? ''] ?? ($p['category'] ?? '');
$location = $p['location_name'] ?? '';
$name = $p['name'] ?? '';
$short = $p['short_description'] ?? '';
$offset = $index % 3 === 1 ? ' reveal d2 offset-md' : ' reveal' . ($index % 3 === 2 ? ' d1' : '');
?>
<article class="project-card-wrap<?= $offset ?>">
    <a class="project-card" href="<?= e($href) ?>">
        <div class="media">
            <?php if ($img): ?>
                <img src="<?= e($img) ?>" alt="<?= e($name . ', ' . $location) ?> — architectural rendering" loading="<?= $index < 3 ? 'eager' : 'lazy' ?>">
            <?php else: ?>
                <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:var(--muted-foreground);font-size:.85rem">No image</div>
            <?php endif; ?>
            <span class="status"><?= e(ucfirst($statusLabel)) ?></span>
            <span class="view-badge" aria-hidden="true">View</span>
        </div>
        <div class="meta">
            <div>
                <p class="loc"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?> — <?= e($location) ?></p>
                <h3>Suvastu <em><?= e($name) ?></em></h3>
            </div>
            <p class="ptype"><?= e($typeLabel) ?></p>
        </div>
        <?php if ($short): ?><p class="muted" style="margin-top:8px;font-size:.875rem"><?= e(mb_strimwidth($short, 0, 110, '…')) ?></p><?php endif; ?>
    </a>
</article>
