<?php
// One-off codemod: inject a self-contained custom cursor (inline CSS+JS)
// into the static public HTML pages.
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

$css = <<<'CSS'
/* Custom cursor — injected for static public pages */
@media (hover: none), (pointer: coarse) {
    .cursor-dot, .cursor-ring { display: none !important; }
}
html.has-custom-cursor, html.has-custom-cursor * { cursor: none !important; }
.cursor-dot, .cursor-ring {
    position: fixed; top: 0; left: 0; pointer-events: none; z-index: 9999;
    border-radius: 50%; transform: translate(-50%, -50%);
}
.cursor-dot { width: 6px; height: 6px; background: var(--primary); }
.cursor-ring {
    width: 34px; height: 34px; border: 1px solid var(--primary); opacity: .55;
    transition: width .25s var(--ease-out), height .25s var(--ease-out), opacity .25s ease, background-color .25s ease;
}
.cursor-ring.is-hover { width: 56px; height: 56px; opacity: .9; background: color-mix(in srgb, var(--primary) 12%, transparent); }
.cursor-ring.is-down { width: 26px; height: 26px; }
@media (prefers-reduced-motion: reduce) { .cursor-ring { transition: none; } }
CSS;

$js = <<<'JS'
// Custom cursor — dot + trailing ring, hover-aware.
(function () {
    'use strict';
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    document.documentElement.classList.add('has-custom-cursor');

    var dot = document.createElement('div');
    dot.className = 'cursor-dot';
    dot.setAttribute('aria-hidden', 'true');
    var ring = document.createElement('div');
    ring.className = 'cursor-ring';
    ring.setAttribute('aria-hidden', 'true');
    document.body.appendChild(dot);
    document.body.appendChild(ring);

    var x = window.innerWidth / 2;
    var y = window.innerHeight / 2;
    var rx = x;
    var ry = y;

    var hoverSel = 'a,button,.btn,input,select,textarea,.theme-toggle,.nav-toggle,.project-card,.index-item a,label,.filter-pills a,summary,[role="button"]';

    window.addEventListener('pointermove', function (e) {
        x = e.clientX;
        y = e.clientY;
        dot.style.left = x + 'px';
        dot.style.top = y + 'px';
    }, { passive: true });

    (function loop() {
        rx += (x - rx) * 0.18;
        ry += (y - ry) * 0.18;
        ring.style.left = rx + 'px';
        ring.style.top = ry + 'px';
        requestAnimationFrame(loop);
    })();

    document.addEventListener('pointerover', function (e) {
        var t = e.target && e.target.closest ? e.target.closest(hoverSel) : null;
        ring.classList.toggle('is-hover', !!t);
    }, { passive: true });

    window.addEventListener('pointerdown', function () { ring.classList.add('is-down'); }, { passive: true });
    window.addEventListener('pointerup', function () { ring.classList.remove('is-down'); }, { passive: true });
})();
JS;

$styleBlock = '<style data-custom-cursor="1">' . "\n" . $css . "\n" . '</style>';
$scriptBlock = '<script data-custom-cursor="1">' . "\n" . $js . "\n" . '</script>';

foreach ($pages as $page) {
    $file = $public . '/' . $page;
    $html = file_get_contents($file);
    if ($html === false) {
        echo "skip missing $page\n";
        continue;
    }
    if (strpos($html, 'data-custom-cursor') !== false) {
        echo "skip already $page\n";
        continue;
    }

    $html = preg_replace('/<\/head>/', $styleBlock . "\n</head>", $html, 1);
    $html = preg_replace('/<\/body>/', $scriptBlock . "\n</body>", $html, 1);
    file_put_contents($file, $html);
    echo "cursor added $page\n";
}
