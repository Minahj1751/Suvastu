<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$id = (int)($_GET['id'] ?? 0);
$project = null;
if ($slug !== '') {
    $project = ProjectRepository::findPublicBySlug($slug);
} elseif ($id > 0) {
    $project = ProjectRepository::findPublic($id);
}
if (!$project) {
    http_response_code(404);
    $pageTitle = 'Project not found';
    include __DIR__ . '/includes/site-header.php';
    echo '<section class="section"><div class="wrap"><p class="empty-state">This project could not be found.</p></div></section>';
    include __DIR__ . '/includes/site-footer.php';
    exit;
}

$settings = SettingsRepository::all();
$typeLabel = ['residential' => 'Residential', 'commercial' => 'Commercial', 'residential_commercial' => 'Residential cum Commercial'][$project['category'] ?? ''] ?? ($project['category'] ?? '');
$statusLabel = ['ongoing' => 'Ongoing', 'upcoming' => 'Upcoming', 'completed' => 'Completed'][$project['status'] ?? ''] ?? ($project['status'] ?? '');
$tagline = $project['tagline'] ?? '';
$description = $project['description'] ?? '';
$short = $project['short_description'] ?? '';
$units = ProjectRepository::units((int)$project['id']);
$next = ProjectRepository::nextPublished((int)$project['id']);
if ($next && (int)$next['id'] === (int)$project['id']) $next = null;

$pageTitle = 'Suvastu ' . $project['name'];
$pageDescription = $project['meta_description'] ?? ($short ?: 'Suvastu ' . $project['name'] . ' — ' . $project['location_name']);
$pageCanonical = url('project.php?slug=' . rawurlencode($project['slug']));
$heroImg = $project['cover_image_url'] ?? asset('img/skyline-avenue.webp');
$pageScripts = ($project['brochure_path'] ?? null) ? ['js/pdf-flipbook.js'] : [];

$facts = [
    ['Location', $project['location_name'] . ', Dhaka'],
    ['Category', $typeLabel],
    ['Status', $statusLabel],
    ['Unit sizes', $project['unit_sizes'] ?? 'On request'],
];
if (!empty($project['storeys'])) $facts[] = ['Storeys', (string)$project['storeys']];

include __DIR__ . '/includes/site-header.php';
?>

<article>
    <header class="wrap project-hero split-onview">
        <a class="back-link" href="<?= url('projects.php') ?>">&larr; All projects</a>
        <h1 class="project-title">
            <span class="first" data-split>Suvastu</span>
            <span class="second" data-split><?= e($project['name']) ?></span>
        </h1>
    </header>

    <?php
    $slideImgs = [];
    if ($heroImg) $slideImgs[] = $heroImg;
    foreach ($project['images'] ?? [] as $im) {
        if (!empty($im['image_url'])) $slideImgs[] = $im['image_url'];
    }
    $slideImgs = array_values(array_unique($slideImgs));
    ?>
    <div class="parallax-media" aria-hidden="false">
        <div class="slides">
            <?php foreach ($slideImgs as $si => $src): ?>
            <img class="slide<?= $si === 0 ? ' active' : '' ?>" src="<?= e($src) ?>" alt="Suvastu <?= e($project['name']) ?> — architectural rendering"<?= $si === 0 ? '' : ' loading="lazy"' ?>>
            <?php endforeach; ?>
        </div>
    </div>

    <section class="wrap project-body">
        <div class="lead-col">
            <?php if ($tagline): ?>
            <p class="project-tagline reveal"><?= e($tagline) ?></p>
            <?php endif; ?>
            <p class="project-summary reveal"><?= e($description ?: $short) ?></p>
            <div class="project-cta reveal">
                <a class="btn" href="<?= url('contact.php?project=' . rawurlencode($project['slug'])) ?>">Enquire about <?= e($project['name']) ?> <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>
        <div class="project-facts reveal">
            <dl>
                <?php foreach ($facts as [$k, $v]): ?>
                <div class="fact"><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </div>
    </section>

    <?php if (!empty($project['images'])): ?>
    <section class="wrap section-tight" style="padding-top:0">
        <h2 class="eyebrow" style="color:var(--primary);margin-bottom:32px">Gallery</h2>
        <div class="gallery-grid">
            <?php foreach ($project['images'] as $im): ?>
            <figure><img src="<?= e($im['image_url']) ?>" alt="<?= e($im['alt_text'] ?: $project['name']) ?>" loading="lazy"></figure>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($project['brochure_path'] ?? null): ?>
    <section class="wrap section-tight" style="padding-top:0">
        <h2 style="text-align:center;font-size:clamp(1.6rem,3vw,2.4rem);margin-bottom:36px"><?= e($project['name']) ?> <span class="eyebrow" style="display:block;color:var(--primary);margin-bottom:10px">Brochure</span></h2>
        <div class="sflip" data-pdf="<?= e(url('api/v1/file.php?path=' . rawurlencode($project['brochure_path']))) ?>"></div>
    </section>
    <?php endif; ?>

    <?php if ($units): ?>
    <section class="wrap section-tight" style="padding-top:0">
        <h2 class="eyebrow" style="color:var(--primary);margin-bottom:32px">Units</h2>
        <div class="filter-bar" style="position:static;margin-bottom:24px">
            <table style="width:100%;border-collapse:collapse;font-size:.875rem">
                <thead><tr style="text-align:left;border-bottom:1px solid var(--border)">
                    <th style="padding:8px 0">Unit</th><th>Floor</th><th>Type</th><th>Size</th><th>Beds</th><th>Baths</th><th>Status</th><th>Price</th>
                </tr></thead>
                <tbody>
                <?php foreach ($units as $u): ?>
                <tr style="border-bottom:1px solid var(--border)">
                    <td style="padding:10px 0"><?= e($u['unit_number'] ?? '') ?></td>
                    <td><?= e($u['floor'] ?? '') ?></td>
                    <td><?= e($u['unit_type'] ?? '') ?></td>
                    <td><?= e($u['area'] ?? '') ?></td>
                    <td><?= e($u['bedrooms'] ?? '') ?></td>
                    <td><?= e($u['bathrooms'] ?? '') ?></td>
                    <td><?= e(ucfirst($u['status'] ?? '')) ?></td>
                    <td><?= e($u['price'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($next): ?>
    <a class="next-project" href="<?= url('project.php?slug=' . rawurlencode($next['slug'])) ?>">
        <div class="inner">
            <div>
                <p class="eyebrow">Next project</p>
                <p class="name"><?= e($next['name']) ?> <span aria-hidden="true">&rarr;</span></p>
            </div>
            <?php if ($next['cover_image_url']): ?>
            <div class="thumb"><img src="<?= e($next['cover_image_url']) ?>" alt="" loading="lazy"></div>
            <?php endif; ?>
        </div>
    </a>
    <?php endif; ?>
</article>

<?php include __DIR__ . '/includes/site-footer.php'; ?>
