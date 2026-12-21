<?php
// Merge hero title lines: "Building" + "legacy," -> "Building legacy,"
$f = dirname(__DIR__) . '/public/index.html';
$c = file_get_contents($f);
$old = <<<'HTML'
<span class="line"><span data-split>Building</span></span>
                <span class="line"><span class="indent" data-split>legacy,</span></span>
                <span class="line"><span class="dim" data-split>since 1994.</span></span>
HTML;
$new = <<<'HTML'
<span class="line"><span data-split>Building legacy,</span></span>
                <span class="line"><span class="dim" data-split>since 1994.</span></span>
HTML;
if (strpos($c, $old) === false) { fwrite(STDERR, "pattern not found\n"); exit(1); }
file_put_contents($f, str_replace($old, $new, $c));
echo "done\n";
