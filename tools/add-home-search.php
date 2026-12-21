<?php
// Insert the featured-projects search form into index.html.
$f = dirname(__DIR__) . '/public/index.html';
$c = file_get_contents($f);

$anchor = '            <div class="card-grid cols-3" id="featuredGrid">';
$form = <<<'HTML'
            <form class="search-form featured-search" id="projectSearch" role="search">
                <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" id="projectSearchInput" placeholder="Search by project name or location…" aria-label="Search projects" autocomplete="off">
            </form>
HTML;

if (strpos($c, 'id="projectSearchInput"') !== false) { echo "already present\n"; exit(0); }
if (strpos($c, $anchor) === false) { fwrite(STDERR, "anchor not found\n"); exit(1); }

file_put_contents($f, str_replace($anchor, $form . "\n" . $anchor, $c));
echo "done\n";
