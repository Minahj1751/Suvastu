<?php
// Shared admin panel header. Expects $pageTitle. Requires Auth session.
$admin = Auth::user();
$isSuperPanel = str_contains($_SERVER['REQUEST_URI'], '/super-admin/');
$adminBase = $isSuperPanel ? url('super-admin/') : url('admin/');
$panel = $isSuperPanel ? 'Super Admin' : 'Admin';

$navItems = $isSuperPanel ? [
    ['dashboard.php', 'Dashboard', 'grid'],
    ['admins.php', 'Manage Admins', 'users'],
    ['settings.php', 'Site Settings', 'sliders'],
    ['seo.php', 'SEO & Analytics', 'search'],
    ['audit-logs.php', 'Audit Logs', 'list'],
    ['system.php', 'System Health', 'pulse'],
    null,
    ['../admin/hero.php', 'Hero Media', 'image'],
    ['../admin/landmark-hero.php', 'Landmark Hero', 'image'],
    ['../admin/projects.php', 'Manage Projects', 'building'],
    ['../admin/blogs.php', 'Blogs', 'list'],
    ['../admin/careers.php', 'Career Management', 'briefcase'],
    ['../admin/career-applications.php', 'Job Applications', 'file'],
    ['../admin/testimonials.php', 'Testimonials', 'star'],
    ['../admin/leads.php', 'Leads CRM', 'chat'],
    ['../admin/queries.php', 'Manage Queries', 'pin'],
    ['../admin/account.php', 'My Account', 'key'],
] : [
    ['dashboard.php', 'Dashboard', 'grid'],
    ['hero.php', 'Hero Media', 'image'],
    ['landmark-hero.php', 'Landmark Hero', 'image'],
    ['projects.php', 'Projects', 'building'],
    ['blogs.php', 'Blogs', 'list'],
    ['blog-categories.php', 'Blog Categories', 'sliders'],
    ['careers.php', 'Career Management', 'briefcase'],
    ['career-applications.php', 'Job Applications', 'file'],
    ['testimonials.php', 'Testimonials', 'star'],
    ['leads.php', 'Leads CRM', 'chat'],
    ['queries.php', 'Landowner Queries', 'pin'],
    ['settings.php', 'Settings', 'sliders'],
    ['account.php', 'My Account', 'key'],
];
if (!$isSuperPanel && Auth::isSuper()) {
    $navItems[] = null;
    $navItems[] = ['../super-admin/dashboard.php', 'Super Admin Panel', 'shield'];
}
$currentPage = basename((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$icon = static fn(string $n): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . [
    'grid' => '<path d="M4 4h7v7H4zM13 4h7v4h-7zM13 11h7v9h-7zM4 14h7v6H4z"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5a3.5 3.5 0 0 1 0 6.5M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
    'sliders' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.3-4.3"/>',
    'list' => '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
    'pulse' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
    'image' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="m4 18 5.5-5 4 3.5 3-2.5 4.5 4"/>',
    'building' => '<path d="M5 21V4h9v17M14 9h5v12M3 21h18M8 8h3M8 12h3M8 16h3"/>',
    'chat' => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>',
    'pin' => '<path d="M12 21s7-6.3 7-11.5A7 7 0 0 0 5 9.500C5 14.700 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
    'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 8-8M16 7l3 3"/>',
    'shield' => '<path d="M12 3 5 6v5c0 5 3 8.500 7 10 4-1.500 7-5 7-10V6z"/>',
    'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
    'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M9 13h6M9 17h6"/>',
    'star' => '<path d="m12 3 2.7 5.6 6.1.8-4.5 4.2 1.2 6L12 16.9l-5.5 2.7 1.2-6-4.5-4.2 6.1-.8z"/>',
    'out' => '<path d="M14 4h5v16h-5M10 8l-4 4 4 4M6 12h9"/>',
    'open' => '<path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/>',
    'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
][$n] . '</svg>';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Dashboard') ?> — <?= e($panel) ?> — Suvastu</title>
<meta name="robots" content="noindex,nofollow">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="icon" type="image/png" sizes="48x48" href="<?= asset('img/favicon-48.png') ?>">
</head>
<body class="admin-body">
<div class="admin-topbar">
    <img src="<?= asset('img/suvastu_logo.webp') ?>" alt="Suvastu Real Estate">
    <button type="button" class="menu-btn" id="menuBtn" aria-label="Menu" aria-expanded="false" aria-controls="adminNav"><?= $icon('menu') ?></button>
</div>
<div class="admin-layout">
    <aside class="admin-sidebar" id="adminNav">
        <div class="admin-brand"><img class="admin-logo" src="<?= asset('img/suvastu_logo.webp') ?>" alt="Suvastu Real Estate"><small><?= e($panel) ?></small></div>
        <nav aria-label="Admin">
            <?php foreach ($navItems as $item): if ($item === null): ?><hr><?php continue; endif; [$href, $label, $ic] = $item; $isActive = $href === $currentPage; ?>
                <a href="<?= e($adminBase . $href) ?>"<?= $isActive ? ' class="active" aria-current="page"' : '' ?>><?= $icon($ic) ?><?= e($label) ?></a>
            <?php endforeach; ?>
            <hr>
            <a href="<?= url() ?>" target="_blank" rel="noopener"><?= $icon('open') ?>View Site</a>
            <a href="<?= url('admin/logout.php') ?>"><?= $icon('out') ?>Log out</a>
        </nav>
        <div class="admin-user">
            <strong><?= e($admin['name'] ?? '') ?></strong>
            <span><?= e($admin['role'] === 'super_admin' ? 'Super Admin' : 'Admin') ?></span>
        </div>
    </aside>
    <main class="admin-main">
        <?php foreach (flashes() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
