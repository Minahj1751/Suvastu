<?php
// One-off: add contact-bar.js + theme-color + #enquiry anchor to public HTML pages.
$public = dirname(__DIR__) . '/public';
$files = ['about.html','contact.html','index.html','land-owner.html','landmark.html','project.html','projects.html','studio.html'];
foreach ($files as $f) {
    $p = $public . '/' . $f;
    $c = file_get_contents($p);
    $c = str_replace('#0e1a2b', '#1062ab', $c);
    $c = str_replace(
        '<script src="assets/js/site-static.js"></script>',
        '<script src="assets/js/site-static.js"></script>' . "\n" . '<script src="assets/js/contact-bar.js"></script>',
        $c
    );
    if ($f === 'contact.html') {
        $c = preg_replace('/<section class="section">(\s*<div class="wrap contact-grid">)/', '<section class="section" id="enquiry">$1', $c, 1);
    }
    file_put_contents($p, $c);
    echo $f, " ok\n";
}
