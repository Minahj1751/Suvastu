<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$settings = SettingsRepository::all();
$siteName = $settings['site_name'] ?? 'Suvastu Real Estate';
$pageTitle = 'Studio';
$pageDescription = 'Since ' . ($settings['founded_year'] ?? '1994') . ', ' . $siteName . ' has shaped modern, functional and valuable addresses across Dhaka.';
$projects = ProjectRepository::publicList([], 1, 4)['items'] ?? [];
$founded = (int)($settings['founded_year'] ?? 1994);
$img = $projects[0]['cover_image_url'] ?? asset('img/akber-center.webp');
$places = array_values(array_unique(array_filter(array_map(fn($p) => trim($p['location_name'] ?? ''), $projects))));
if (!$places) $places = ['Gulshan', 'Dhanmondi', 'Bashundhara', 'New Eskaton'];
$marqueeItems = array_merge($places, $places);

$principles = [
    ['Location', 'We begin with the ground. Every site is chosen for connectivity, community and the value it will hold for decades.'],
    ['Design', 'Light, air and proportion before ornament. Plans that are efficient, facades that age with dignity.'],
    ['Trust', 'Transparent agreements, honest timelines and a handover that is the beginning of a relationship — not the end.'],
];
$process = [
    ['Land', 'Site study, landowner partnership and feasibility.'],
    ['Design', 'Architecture, structure and services developed in-house with trusted consultants.'],
    ['Build', 'Quality-controlled construction with regular site reporting to clients.'],
    ['Handover', 'Documentation, registration and after-sales care for every unit.'],
];
include __DIR__ . '/includes/site-header.php';
?>

<section class="page-intro split-onview">
    <div class="wrap">
        <p class="eyebrow"><span>( 01 )</span><span class="rule" aria-hidden="true"></span>Studio</p>
        <h1><span data-split>We build places that</span> <span class="accent" data-split>become the city.</span></h1>
        <p class="lead reveal">Suvastu Real Estate Ltd. was founded in <?= $founded ?> with a simple conviction: that a well-made building is a long-term promise to the people who live in it and the street it stands on.</p>
    </div>
</section>

<section class="section-tight" style="padding-top:0">
    <div class="wrap">
        <div class="studio-grid">
            <div class="img-col reveal">
                <div class="studio-hero-img">
                    <img src="<?= e($img) ?>" alt="Suvastu development — architectural rendering" loading="lazy">
                </div>
            </div>
            <div class="side-col">
                <div class="reveal">
                    <p class="eyebrow muted">Since</p>
                    <p class="founded"><span class="counter" data-from="1960" data-to="<?= $founded ?>" data-grouping="false" data-duration="2.6"><?= $founded ?></span></p>
                </div>
                <p class="reveal d2 muted" style="font-size:1.125rem;line-height:1.6">
                    Three decades on, we have completed hundreds of projects and welcomed thousands of
                    residents home — each one shaped by the same care for location, design and trust.
                </p>
            </div>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="principles">
    <div class="wrap">
        <h2 id="principles" class="eyebrow reveal" style="color:var(--primary)">Principles</h2>
        <div class="principles" style="margin-top:40px">
            <?php foreach ($principles as $i => $p): ?>
            <div class="principle reveal<?= $i ? ' d' . $i : '' ?>">
                <p class="n">0<?= $i + 1 ?></p>
                <h3><?= e($p[0]) ?></h3>
                <p><?= e($p[1]) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" aria-labelledby="process">
    <div class="wrap">
        <div class="studio-grid" style="align-items:start">
            <h2 id="process" class="reveal" style="font-family:var(--font-serif);font-size:clamp(36px,6vw,60px);line-height:1">
                From a plot of land<br><em style="font-style:italic;color:var(--primary)">to a set of keys.</em>
            </h2>
            <ol class="process-list reveal d2">
                <?php foreach ($process as $i => $p): ?>
                <li>
                    <span class="step-n"><?= $i + 1 ?>.</span>
                    <div><h3><?= e($p[0]) ?></h3><p><?= e($p[1]) ?></p></div>
                </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="landowners">
    <div class="wrap">
        <div class="studio-grid" style="align-items:end">
            <div style="grid-column:span 7">
                <p class="eyebrow reveal" style="color:var(--primary)">For landowners</p>
                <h2 id="landowners" class="reveal" style="margin-top:24px;font-family:var(--font-serif);font-size:clamp(40px,7vw,72px);line-height:.95;text-wrap:balance">
                    Your land, our craft — <em style="font-style:italic">a shared legacy.</em>
                </h2>
            </div>
            <div class="reveal d2" style="grid-column:span 4;grid-column-start:9">
                <p class="muted">We partner with landowners across Dhaka through transparent joint-venture agreements, handling design, approvals and construction end to end.</p>
                <a class="btn" style="margin-top:32px" href="<?= url('land-owner.php') ?>">Discuss your land <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>
    </div>
</section>

<div class="marquee" aria-hidden="true">
    <div class="marquee-track">
        <?php foreach ($marqueeItems as $place): ?><span><?= e($place) ?><span class="dot"></span></span><?php endforeach; ?>
    </div>
</div>
<div style="height:96px"></div>

<?php include __DIR__ . '/includes/site-footer.php'; ?>
