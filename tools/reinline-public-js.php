<?php
// Re-inline all public JS sources into the static public HTML pages.
// For every source file, finds the inlined <script> block containing its
// opening signature (first line) and replaces the block content.
$root = dirname(__DIR__);
$public = $root . '/public';

$jsFiles = [
    'assets/js/site-static.js',
    'assets/js/site.js',
    'assets/js/static/home.js',
    'assets/js/static/projects.js',
    'assets/js/static/project.js',
    'assets/js/static/contact.js',
    'assets/js/static/landowner.js',
    'assets/js/static/studio.js',
    'assets/js/static/landmark.js',
    'assets/js/contact.js',
    'assets/js/landowner.js',
];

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

$sources = [];
foreach ($jsFiles as $rel) {
    $js = file_get_contents($public . '/' . $rel);
    if ($js === false) {
        fwrite(STDERR, "missing $rel\n");
        continue;
    }
    if (strpos($js, '</script') !== false) {
        fwrite(STDERR, "$rel contains </script — aborting\n");
        exit(1);
    }
    $firstLine = strtok($js, "\n");
    $sources[$rel] = [
        'signature' => substr(trim($firstLine), 0, 60),
        'content' => "<script>\n" . $js . "\n</script>",
    ];
}

foreach ($pages as $page) {
    $file = $public . '/' . $page;
    $html = file_get_contents($file);
    if ($html === false) {
        echo "skip missing $page\n";
        continue;
    }
    $changed = 0;
    foreach ($sources as $rel => $src) {
        $sig = $src['signature'];
        if ($sig === '' || strpos($html, $sig) === false) continue;
        $replacement = $src['content'];
        $html = preg_replace_callback(
            '/<script>(.*?)<\/script>/s',
            function ($m) use ($sig, $replacement) {
                return strpos($m[1], $sig) !== false ? $replacement : $m[0];
            },
            $html
        );
        $changed++;
    }
    file_put_contents($file, $html);
    echo "re-inlined $page ($changed scripts)\n";
}
