<?php
// Shared public site header — approved Next.js design port.
// Expects $pageTitle, optional $pageDescription, $pageScripts.
$settings = SettingsRepository::all();
$siteName = $settings['site_name'] ?? 'Suvastu Real Estate';
$nav = [
    ['studio.php', 'Studio', '01'],
    ['projects.php', 'Projects', '02'],
    ['landmark.php', 'Landmark', '03'],
    ['contact.php', 'Contact', '04'],
    ['about.php', 'About', '05'],
];
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$base = base_url();
$rel = $base !== '' && str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
$rel = trim($rel, '/');
$relFile = basename($rel);
$isHome = ($rel === '' || $rel === 'index.php');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(isset($pageTitle) && $pageTitle ? $pageTitle . ' — ' : '') ?><?= e($siteName) ?></title>
<meta name="description" content="<?= e($pageDescription ?? 'Suvastu Real Estate Ltd. has shaped modern, functional and valuable addresses across Dhaka since 1994.') ?>">
<?php if (!empty($pageCanonical)): ?><link rel="canonical" href="<?= e($pageCanonical) ?>"><?php endif; ?>
<link rel="icon" type="image/webp" href="<?= asset('img/logo.webp') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<?php if (!empty($pageHead)) echo $pageHead; ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header<?= $isHome || $relFile === 'landmark.php' ? '' : ' scrolled' ?>" id="siteHeader">
    <div class="header-inner">
        <a class="brand" href="<?= url('index.php') ?>" aria-label="<?= e($siteName) ?> home">
            <img src="<?= asset('img/suvastu_logo.webp') ?>" alt="<?= e($siteName) ?>" height="28">
        </a>
        <nav class="site-nav" aria-label="Primary">
            <?php foreach ($nav as [$href, $label, $idx]):
                $active = ($relFile === $href); ?>
                <a href="<?= url($href) ?>" class="<?= $active ? 'active' : '' ?>"><span class="idx"><?= $idx ?></span><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="header-tools">
            <p class="dhaka-clock"><span class="dot" aria-hidden="true"></span>Dhaka <time>--:--:--</time> GMT+6</p>
            <button type="button" class="theme-toggle" aria-label="Toggle dark mode"><span class="knob"></span></button>
            <button type="button" class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu">
                <span></span><span></span>
            </button>
        </div>
    </div>
</header>

<div class="mobile-menu" id="mobileMenu">
    <nav aria-label="Mobile">
        <?php foreach ($nav as [$href, $label, $idx]): ?>
            <a href="<?= url($href) ?>"><?= e($label) ?><span class="idx"><?= $idx ?></span></a>
        <?php endforeach; ?>
    </nav>
    <p class="clock"><span class="dot" aria-hidden="true"></span>Dhaka <time>--:--:--</time> GMT+6</p>
</div>

<main id="main">
