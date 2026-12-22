<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$settings = SettingsRepository::all();
$siteName = $settings['site_name'] ?? 'Suvastu Real Estate';
$pageTitle = '';
$pageDescription = $settings['meta_description_home'] ?? 'Suvastu Real Estate Ltd. has shaped modern, functional and valuable addresses across Dhaka since 1994.';
$projects = ProjectRepository::publicList([], 1, 12)['items'] ?? [];
$featured = array_slice($projects, 0, 3);
$stats = [
    ['value' => (int)($settings['stat_years'] ?? 30), 'suffix' => '+', 'label' => 'Years of practice', 'note' => 'Since ' . ($settings['founded_year'] ?? '1994')],
    ['value' => (int)($settings['stat_projects'] ?? 300), 'suffix' => '+', 'label' => 'Completed projects', 'note' => 'Across Bangladesh'],
    ['value' => (int)($settings['stat_residents'] ?? 10), 'suffix' => 'K+', 'label' => 'Happy residents', 'note' => 'And counting'],
];
// Locations marquee — derived from published projects, fallback list
$places = array_values(array_unique(array_filter(array_map(fn($p) => trim($p['location_name'] ?? ''), $projects))));
if (!$places) $places = ['Gulshan', 'Dhanmondi', 'Bashundhara', 'New Eskaton', 'Lalmatia', 'Jolshiri Abashan', 'Mohakhali DOHS'];
$marqueeItems = array_merge($places, $places);
// Index list previews — reuse project imagery where possible
$indexItems = [
    ['href' => 'studio.php', 'label' => 'Studio', 'note' => 'Who we are, how we build', 'img' => $projects[0]['cover_image_url'] ?? asset('img/akber-center.webp'), 'caption' => isset($projects[0]) ? $projects[0]['name'] . ' — ' . $projects[0]['location_name'] : ''],
    ['href' => 'projects.php', 'label' => 'Projects', 'note' => 'Ongoing addresses', 'img' => $projects[1]['cover_image_url'] ?? asset('img/aminul-palace.webp'), 'caption' => isset($projects[1]) ? $projects[1]['name'] . ' — ' . $projects[1]['location_name'] : ''],
    ['href' => 'landmark.php', 'label' => 'Landmark', 'note' => 'Our signature tower', 'img' => $projects[2]['cover_image_url'] ?? asset('img/skyline-avenue.webp'), 'caption' => isset($projects[2]) ? $projects[2]['name'] . ' — ' . $projects[2]['location_name'] : ''],
    ['href' => 'contact.php', 'label' => 'Contact', 'note' => 'Visit us on Gulshan Avenue', 'img' => $projects[3]['cover_image_url'] ?? asset('img/bashanto-bilash.webp'), 'caption' => isset($projects[3]) ? $projects[3]['name'] . ' — ' . $projects[3]['location_name'] : ''],
];
include __DIR__ . '/includes/site-header.php';
?>

<!-- ============ HERO ============ -->
<?php
$heroMode = ($settings['hero_mode'] ?? 'video') === 'images' ? 'images' : 'video';
$heroVideoPath = trim((string)($settings['hero_video'] ?? ''));
$heroImgList = json_decode((string)($settings['hero_images'] ?? '[]'), true);
$heroImgList = is_array($heroImgList) ? array_values(array_filter($heroImgList)) : [];
$useHeroImages = $heroMode === 'images' && !empty($heroImgList);
$useHeroVideo = !$useHeroImages && $heroVideoPath !== '';
?>
<section class="hero" aria-label="Introduction">
    <div class="hero-media grain">
        <?php if ($useHeroImages): ?>
        <div class="slides" data-interval="3000">
            <?php foreach ($heroImgList as $hi => $hp): ?>
            <img class="slide<?= $hi === 0 ? ' active' : '' ?>" src="<?= e(url('api/v1/file.php?path=' . rawurlencode($hp))) ?>" alt="<?= e($siteName) ?>"<?= $hi === 0 ? '' : ' loading="lazy"' ?>>
            <?php endforeach; ?>
        </div>
        <?php elseif ($useHeroVideo): ?>
        <video autoplay muted loop playsinline preload="auto" poster="<?= asset('img/skyline-avenue.webp') ?>" aria-hidden="true">
            <source src="<?= e(url('api/v1/file.php?path=' . rawurlencode($heroVideoPath))) ?>">
        </video>
        <?php else: ?>
        <video autoplay muted loop playsinline preload="auto" poster="<?= asset('img/skyline-avenue.webp') ?>" aria-hidden="true">
            <source src="<?= asset('video/suvastu-hero-cinematic-mobile.mp4') ?>" type="video/mp4" media="(max-width: 767px)">
            <source src="<?= asset('video/suvastu-hero-cinematic.mp4') ?>" type="video/mp4">
        </video>
        <?php endif; ?>
        <div class="hero-shade"></div>
    </div>
    <div class="hero-content">
        <div class="hero-meta">
            <span class="eyebrow">Est. <?= e($settings['founded_year'] ?? '1994') ?></span>
            <span class="rule" aria-hidden="true"></span>
            <span class="eyebrow">Dhaka, Bangladesh</span>
        </div>
        <?php
        $heroTitleRaw = trim((string)($settings['hero_title'] ?? ''));
        if ($heroTitleRaw === '') $heroTitleRaw = 'Building legacy,' . "\n" . 'since ' . ($settings['founded_year'] ?? '1994') . '.';
        $heroLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $heroTitleRaw)), fn($l) => $l !== ''));
        $heroLast = count($heroLines) - 1;
        ?>
        <?php if (($settings['hero_show_title'] ?? '1') !== '0'): ?>
        <h1 class="hero-title" aria-label="<?= e(implode(' ', $heroLines)) ?>">
            <?php foreach ($heroLines as $li => $heroLine): ?>
            <span class="line"><span<?= $li === $heroLast && $heroLast > 0 ? ' class="dim"' : ($li > 0 ? ' class="indent"' : '') ?> data-split><?= e($heroLine) ?></span></span>
            <?php endforeach; ?>
        </h1>
        <?php endif; ?>
        <div class="hero-foot">
            <?php if (($settings['hero_show_subtitle'] ?? '1') !== '0'): ?>
            <p><?= e($settings['hero_subtitle'] ?? 'Creating spaces that become part of the city — guided by location, considered design and three decades of trust.') ?></p>
            <?php endif; ?>
            <a class="scroll-cue" href="#index">
                <span class="eyebrow">Scroll to explore</span>
                <span class="track" aria-hidden="true"></span>
            </a>
        </div>
    </div>
</section>

<!-- ============ STATS ============ -->
<section class="section" aria-labelledby="stats-heading">
    <div class="wrap">
        <div class="stats-grid">
            <div>
                <p class="eyebrow" style="color:var(--primary)">( 01 ) — The practice</p>
                <h2 id="stats-heading" class="reveal" style="margin-top:24px;font-family:var(--font-serif);font-size:clamp(36px,4vw,60px);line-height:1.02;text-wrap:balance">
                    Three decades of building Dhaka,<br><em style="font-style:italic;color:var(--muted-foreground)">one address at a time.</em>
                </h2>
            </div>
            <p class="lead reveal d2" style="font-size:1.125rem;line-height:1.6;color:var(--muted-foreground);text-wrap:pretty">
                We see real estate as more than construction. Every project is an opportunity to build trust, support
                modern life and create value that lasts — for the families who live in our buildings and the city that
                grows around them.
            </p>
        </div>
        <div class="stats-row">
            <?php foreach ($stats as $i => $s): ?>
            <div class="stat-item reveal<?= $i ? ' d' . $i : '' ?>">
                <p class="lbl"><span><?= e($s['label']) ?></span><span class="n">0<?= $i + 1 ?></span></p>
                <p class="num"><span class="counter" data-count="<?= $s['value'] ?>" data-suffix="<?= e($s['suffix']) ?>"><?= $s['value'] . $s['suffix'] ?></span></p>
                <p class="note"><?= e($s['note']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ FEATURED ============ -->
<section class="section-tight" aria-labelledby="featured-heading" style="padding-bottom:96px">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow">( 02 ) — Selected work</p>
                <h2 id="featured-heading" class="reveal">Addresses with <em style="font-style:italic">intent.</em></h2>
            </div>
            <a class="link-arrow reveal" href="<?= url('projects.php') ?>">All <?= count($projects) ?> projects <span class="arrow" aria-hidden="true">&rarr;</span></a>
        </div>
        <?php if ($featured): ?>
        <div class="card-grid cols-3">
            <?php foreach ($featured as $i => $p): include __DIR__ . '/includes/project-card.php'; endforeach; ?>
        </div>
        <?php else: ?>
        <p class="empty-state">No projects published yet. Check back soon.</p>
        <?php endif; ?>
    </div>
</section>

<!-- ============ MARQUEE ============ -->
<div class="marquee" aria-label="Locations: <?= e(implode(', ', array_unique($places))) ?>">
    <div class="marquee-track" aria-hidden="true">
        <?php foreach ($marqueeItems as $i => $place): ?>
            <span><?= e($place) ?><span class="dot"></span></span>
        <?php endforeach; ?>
    </div>
</div>

<div style="height:96px"></div>

<!-- ============ INDEX LIST ============ -->
<section class="section-tight" id="index" aria-labelledby="index-heading" style="padding-bottom:96px;scroll-margin-top:80px">
    <div class="wrap">
        <p id="index-heading" class="eyebrow reveal" style="color:var(--primary);margin-bottom:32px">( 03 ) — Index</p>
        <div class="index-list">
            <ul>
                <?php foreach ($indexItems as $i => $item): ?>
                <li class="index-item">
                    <a href="<?= url($item['href']) ?>" data-caption="<?= e($item['caption']) ?>">
                        <span class="num">0<?= $i + 1 ?></span>
                        <span>
                            <span class="label"><?= e($item['label']) ?></span>
                            <span class="note mobile"><?= e($item['note']) ?></span>
                        </span>
                        <span class="thumb-m"><img src="<?= e($item['img']) ?>" alt="" loading="lazy"></span>
                        <span class="side">
                            <span class="note"><?= e($item['note']) ?></span>
                            <span class="arrow-badge" aria-hidden="true">&rarr;</span>
                        </span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <figure class="index-preview" aria-hidden="true">
                <div class="frame">
                    <?php foreach ($indexItems as $i => $item): ?>
                    <div class="slide<?= $i === 0 ? ' active' : '' ?>"><img src="<?= e($item['img']) ?>" alt="" loading="lazy"></div>
                    <?php endforeach; ?>
                </div>
                <figcaption>
                    <span class="num">01 / 04</span>
                    <span class="cap"><?= e($indexItems[0]['caption']) ?></span>
                </figcaption>
            </figure>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/site-footer.php'; ?>
