<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$settings = SettingsRepository::all();
$siteName = $settings['site_name'] ?? 'Suvastu Real Estate';

// Landmark record (admin-managed); fallback = Skyline Avenue showcase.
$landmark = null;
try {
    $landmark = Database::one(
        "SELECT * FROM landmarks WHERE is_published = 1 ORDER BY is_featured DESC, sort_order, id LIMIT 1"
    );
} catch (Throwable $e) { /* table may not exist yet */ }

$name = $landmark['name'] ?? 'Skyline Avenue';
$location = $landmark['location'] ?? 'Gulshan Avenue';
$tagline = $landmark['tagline'] ?? 'The ultimate business address in Gulshan';
$description = $landmark['description'] ?? '32 storeys of flexible office space with extensive basement parking.';
$floors = (int)($landmark['floors'] ?? 32);
$heroVideo = $landmark['hero_video'] ?? 'video/30468.mp4';
$heroImage = $landmark['hero_image'] ?? 'img/skyline-avenue.webp';
$heroVideoUrl = str_starts_with($heroVideo, 'http') ? $heroVideo : asset($heroVideo);
$heroImageUrl = str_starts_with($heroImage, 'http') ? $heroImage : asset($heroImage);
$ctaProject = $landmark['cta_project_slug'] ?? 'skyline-avenue';

$numbers = [
    ['to' => $floors, 'suffix' => '', 'pad' => 0, 'label' => 'Storeys above ' . $location],
    ['to' => 1, 'suffix' => '', 'pad' => 2, 'label' => 'Address that defines a skyline'],
    ['to' => 360, 'suffix' => '°', 'pad' => 0, 'label' => 'Degree views across the city'],
];

$zones = [
    ['from' => 1, 'to' => max(1, (int)($floors * 0.13)), 'title' => 'Arrival', 'body' => 'A double-height lobby facing ' . $location . ', with retail and concierge at street level.'],
    ['from' => max(2, (int)($floors * 0.13) + 1), 'to' => (int)($floors * 0.5), 'title' => 'Workplace', 'body' => 'Flexible, column-light floorplates that adapt from a single tenant to multiple suites.'],
    ['from' => (int)($floors * 0.5) + 1, 'to' => (int)($floors * 0.88), 'title' => 'Executive', 'body' => 'Higher floors with long city views, generous ceiling heights and daylight on every side.'],
    ['from' => (int)($floors * 0.88) + 1, 'to' => $floors, 'title' => 'Crown', 'body' => 'The top of the tower — a signature address visible across the city.'],
];

$pageTitle = 'Landmark — ' . $name;
$pageDescription = 'Suvastu ' . $name . ': ' . $description;
include __DIR__ . '/includes/site-header.php';
?>

<section class="landmark-hero grain" aria-label="<?= e($name) ?>">
    <video autoplay muted loop playsinline poster="<?= e($heroImageUrl) ?>" aria-hidden="true">
        <source src="<?= e($heroVideoUrl) ?>" type="video/mp4">
    </video>
    <div class="shade"></div>
    <div class="content">
        <p class="eyebrow">( 03 ) — The landmark · <?= e($location) ?></p>
        <h1>
            <span class="line" data-split><?= e($name) ?></span>
        </h1>
        <p class="sub"><?= e($description) ?></p>
    </div>
</section>

<section class="section" aria-label="<?= e($name) ?> in numbers">
    <div class="wrap">
        <div class="big-numbers">
            <?php foreach ($numbers as $i => $n): ?>
            <div class="big-number reveal<?= $i ? ' d' . min($i, 3) : '' ?>">
                <p class="num"><span class="counter" data-to="<?= $n['to'] ?>" data-suffix="<?= e($n['suffix']) ?>" data-pad="<?= $n['pad'] ?>"><?= str_pad((string)$n['to'], $n['pad'], '0', STR_PAD_LEFT) . $n['suffix'] ?></span></p>
                <p class="lbl"><?= e($n['label']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="floor-scrub" data-floors="<?= $floors ?>" aria-label="Explore <?= e($name) ?> floor by floor">
    <div class="sticky">
        <div class="grid">
            <div class="media">
                <img src="<?= e($heroImageUrl) ?>" alt="<?= e($name) ?>, architectural view" loading="lazy">
                <div class="marker" aria-hidden="true"></div>
            </div>
            <div class="readout">
                <div class="rail" aria-hidden="true"><div class="fill"></div></div>
                <div>
                    <p class="eyebrow muted">Floor</p>
                    <p class="floor-num"><span class="num">01</span><small>/<?= $floors ?></small></p>
                    <?php foreach ($zones as $i => $z): ?>
                    <div class="zone<?= $i === 0 ? ' zone-in' : '' ?>" data-from="<?= $z['from'] ?>" data-to="<?= $z['to'] ?>"<?= $i ? ' hidden' : '' ?>>
                        <h3><?= e($z['title']) ?></h3>
                        <p><?= e($z['body']) ?></p>
                        <p class="eyebrow">Levels <?= str_pad((string)$z['from'], 2, '0', STR_PAD_LEFT) ?>–<?= str_pad((string)$z['to'], 2, '0', STR_PAD_LEFT) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section" style="text-align:center">
    <div class="wrap">
        <div class="reveal">
            <p class="eyebrow" style="color:var(--primary)">Leasing &amp; sales now open</p>
            <h2 style="margin-top:24px;font-family:var(--font-serif);font-size:clamp(40px,7vw,72px);line-height:.95;text-wrap:balance;margin-left:auto;margin-right:auto;max-width:56rem">
                Put your name on <em style="font-style:italic">the skyline.</em>
            </h2>
            <a class="btn reveal" style="margin-top:40px" href="<?= url('contact.php?project=' . rawurlencode($ctaProject)) ?>">Book a private briefing <span aria-hidden="true">&rarr;</span></a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/site-footer.php'; ?>
