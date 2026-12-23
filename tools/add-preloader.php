<?php
// One-off: inject the branded preloader markup + script into public HTML pages,
// and add the early 'loading' scroll-lock class in the existing head script.
$public = dirname(__DIR__) . '/public';

$markup = <<<'HTML'
<div class="preloader" id="preloader" aria-hidden="true">
    <div class="pl-mark">
        <span class="pl-glow" aria-hidden="true"></span>
        <img class="preloader-logo" src="assets/img/suvastu_logo.webp" alt="" width="218" height="39">
    </div>
    <p class="pl-tag">Crafting spaces, building dreams</p>
    <div class="pl-bar" aria-hidden="true"><i></i></div>
</div>
HTML;

$pages = ['about.html','contact.html','index.html','land-owner.html','landmark.html','project.html','projects.html','studio.html'];
foreach ($pages as $f) {
    $p = $public . '/' . $f;
    $c = file_get_contents($p);
    if (str_contains($c, 'id="preloader"')) { echo "$f already done\n"; continue; }

    // Scroll lock as early as the theme script (before first paint).
    $c = str_replace(
        "document.documentElement.classList.add('js');",
        "document.documentElement.classList.add('js');document.documentElement.classList.add('loading');",
        $c
    );

    // Markup immediately after <body ...>.
    $c = preg_replace('/<body[^>]*>/', "$0\n" . $markup, $c, 1);

    // Loader script before </body>.
    $c = str_replace('</body>', '<script src="assets/js/preloader.js"></script>' . "\n</body>", $c);

    file_put_contents($p, $c);
    echo "$f ok\n";
}

// 404.html: no head bootstrap script — add a minimal one, {{base}} for the script src.
$p = $public . '/404.html';
$c = file_get_contents($p);
if (!str_contains($c, 'id="preloader"')) {
    $c = str_replace(
        '<meta name="robots" content="noindex">',
        '<meta name="robots" content="noindex">' . "\n" . '<script>document.documentElement.classList.add(\'js\');document.documentElement.classList.add(\'loading\')</script>',
        $c
    );
    $c = preg_replace('/<body>/', "<body>\n" . $markup, $c, 1);
    $c = str_replace('</body>', '<script src="{{base}}assets/js/preloader.js"></script>' . "\n</body>", $c);
    file_put_contents($p, $c);
    echo "404.html ok\n";
}
