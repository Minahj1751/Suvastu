<?php
// One-off: add scrollbar.js to public HTML pages.
$public = dirname(__DIR__) . '/public';
$pages = ['about.html','contact.html','index.html','land-owner.html','landmark.html','project.html','projects.html','studio.html'];
foreach ($pages as $f) {
    $p = $public . '/' . $f;
    $c = file_get_contents($p);
    if (str_contains($c, 'scrollbar.js')) { echo "$f already done\n"; continue; }
    $c = str_replace('</body>', '<script src="assets/js/scrollbar.js"></script>' . "\n</body>", $c);
    file_put_contents($p, $c);
    echo "$f ok\n";
}
$p = $public . '/404.html';
$c = file_get_contents($p);
if (!str_contains($c, 'scrollbar.js')) {
    $c = str_replace('</body>', '<script src="{{base}}assets/js/scrollbar.js"></script>' . "\n</body>", $c);
    file_put_contents($p, $c);
    echo "404.html ok\n";
}
