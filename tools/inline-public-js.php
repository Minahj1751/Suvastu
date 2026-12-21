<?php
// One-off codemod: inline assets/js/*.js into the static public HTML pages.
$root = dirname(__DIR__);
$public = $root . '/public';

$pages = [
    'index.html',
    'projects.html',
    'project.html',
    'contact.html',
    'land-owner.html',
    'studio.html',
    'landmark.html',
];

$pattern = '~<script\s+src="assets/js/([^"]+)"[^>]*>\s*</script>~';

foreach ($pages as $page) {
    $file = $public . '/' . $page;
    $html = file_get_contents($file);
    if ($html === false) {
        echo "skip missing $page\n";
        continue;
    }

    $count = 0;
    $html = preg_replace_callback($pattern, function ($m) use ($public, &$count) {
        $rel = $m[1];
        $js = file_get_contents($public . '/assets/js/' . $rel);
        if ($js === false) {
            fwrite(STDERR, "missing js: $rel\n");
            return $m[0];
        }
        if (stripos($js, '</script') !== false) {
            fwrite(STDERR, "skip $rel: contains </script\n");
            return $m[0];
        }
        $count++;
        return '<script>' . "\n" . $js . "\n" . '</script>';
    }, $html);

    if ($count > 0) {
        file_put_contents($file, $html);
    }
    echo "$page: inlined $count script(s)\n";
}
