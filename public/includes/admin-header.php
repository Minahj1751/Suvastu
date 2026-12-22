<?php
// Shared admin panel header. Expects $pageTitle. Requires Auth session.
$admin = Auth::user();
$isSuperPanel = str_contains($_SERVER['REQUEST_URI'], '/super-admin/');
$adminBase = $isSuperPanel ? url('super-admin/') : url('admin/');
$panel = $isSuperPanel ? 'Super Admin' : 'Admin';

if ($isSuperPanel) {
    $navItems = [
        ['dashboard.php', 'Dashboard'],
        ['admins.php', 'Manage Admins'],
        ['settings.php', 'Site Settings'],
        ['audit-logs.php', 'Audit Logs'],
        ['system.php', 'System Health'],
        ['../admin/projects.php', 'Manage Projects'],
        ['../admin/leads.php', 'Leads CRM'],
        ['../admin/queries.php', 'Manage Queries'],
        ['../admin/account.php', 'My Account'],
    ];
} else {
    $navItems = [
        ['dashboard.php', 'Dashboard'],
        ['hero.php', 'Hero Media'],
        ['projects.php', 'Projects'],
        ['leads.php', 'Leads CRM'],
        ['queries.php', 'Landowner Queries'],
        ['settings.php', 'Settings'],
        ['account.php', 'My Account'],
    ];
    if (Auth::isSuper()) {
        $navItems[] = ['../super-admin/dashboard.php', 'Super Admin Panel'];
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Dashboard') ?> — <?= e($panel) ?> — Suvastu</title>
<meta name="robots" content="noindex,nofollow">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-brand"><img class="admin-logo" src="<?= asset('img/suvastu_logo.webp') ?>" alt="Suvastu Real Estate"></div>
        <nav>
            <?php foreach ($navItems as [$href, $label]): ?>
                <a href="<?= e($adminBase . $href) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <a href="<?= url('index.php') ?>" target="_blank" rel="noopener">View Site</a>
            <a href="<?= url('admin/logout.php') ?>" class="logout-link">Log out</a>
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
