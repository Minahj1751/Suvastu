<?php
// One-off codemod: inline public/assets/css/site.css into the static public HTML pages.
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
];

$needle = '<link rel="stylesheet" href="assets/css/site.css">';
$replacement = "<style>\n" . $css . "\n</style>";

foreach ($pages as $page) {
    $file = $public . '/' . $page;
    $html = file_get_contents($file);
    if ($html === false) {
        echo "skip missing $page\n";
        continue;
    }
    if (strpos($html, $needle) === false) {
        echo "skip no-link $page\n";
        continue;
    }
    $html = str_replace($needle, $replacement, $html);
    file_put_contents($file, $html);
    echo "inlined $page\n";
}
