<?php
// Re-inline public/assets/css/site.css into the static public HTML pages.
// Replaces the content of the first plain <style> block (the design-system
// copy). The <style data-custom-cursor="1"> block is left untouched.
$root = dirname(__DIR__);
$public = $root . '/public';

$css = file_get_contents($public . '/assets/css/site.css');
if ($css === false) {
    fwrite(STDERR, "site.css not found\n");
    exit(1);
}
if (stripos($css, '</style') !== false) {
    fwrite(STDERR, "site.css contains </style — aborting\n");
    exit(1);
}

$pages = [
    'index.html',
    'projects.html',
    'project.html',
    'contact.html',
    'land-owner.html',
    'studio.html',
    'landmark.html',
    'about.html',
];

foreach ($pages as $page) {
    $file = $public . '/' . $page;
    $html = file_get_contents($file);
    if ($html === false) {
        echo "skip missing $page\n";
        continue;
    }

    $start = strpos($html, '<style>');
    if ($start === false) {
        echo "skip no-style $page\n";
        continue;
    }
    $contentStart = $start + strlen('<style>');
    $end = strpos($html, '</style>', $contentStart);
    if ($end === false) {
        echo "skip no-close $page\n";
        continue;
    }

    $html = substr($html, 0, $contentStart) . "\n" . $css . "\n" . substr($html, $end);
    file_put_contents($file, $html);
    echo "re-inlined $page\n";
}
