<?php
/** Create the resized WebP copies for every image now, instead of on first visit.
 *  Useful before uploading to a host with a low PHP memory limit. CLI only.
 *  Usage: php tools/build-image-cache.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
require_once dirname(__DIR__) . '/app/bootstrap.php';
@ini_set('memory_limit', '1024M');

$paths = array_map(fn($f) => 'assets/img/' . basename($f), glob(SUVASTU_PUBLIC . '/assets/img/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: []);
$base = SUVASTU_STORAGE . '/uploads/';
foreach (glob($base . '*/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [] as $f) $paths[] = str_replace('\\', '/', substr($f, strlen($base)));

$ok = 0; $failed = [];
foreach ($paths as $p) {
    if (preg_match('#^assets/img/(icon-|favicon-|suvastu_logo)#', $p)) continue;
    foreach (ImageService::WIDTHS as $w) ImageService::variant($p, $w) ? $ok++ : $failed[] = "$p @ $w";
}
echo "$ok resized copies ready in app/storage/cache/img/\n";
if ($failed) echo "Could not create (the original is served instead):\n  " . implode("\n  ", $failed) . "\n";
