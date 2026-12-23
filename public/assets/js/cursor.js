/* Custom cursor: a dot with a trailing ring. Over project cards (and anything
   marked data-cursor="view") the ring opens into a "VIEW" disc.
   Both elements ignore pointer events, so they can never block a click.
   Not loaded into the page on touch devices. */
(function () {
    'use strict';
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    var root = document.documentElement;
    var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    root.classList.add('has-custom-cursor');

    var dot = document.createElement('div');
    dot.className = 'cursor-dot';
    var ring = document.createElement('div');
    ring.className = 'cursor-ring';
    ring.innerHTML = '<i></i>';
    [dot, ring].forEach(function (el) {
        el.setAttribute('aria-hidden', 'true');
        document.body.appendChild(el);
    });

    var VIEW = '.project-card, [data-cursor="view"]';
    var HOVER = 'a, button, summary, label, [role="button"], input[type=radio], input[type=checkbox]';
    var NATIVE = 'input:not([type=radio]):not([type=checkbox]), textarea, select, iframe';

    var x = 0, y = 0, rx = 0, ry = 0, running = false, last = 0;

    function place(el, px, py) { el.style.transform = 'translate3d(' + px + 'px,' + py + 'px,0)'; }

    function loop(now) {
        // Time-based easing: the trail feels the same on 60 Hz and 144 Hz screens
        var dt = Math.min(50, now - last || 16);
        last = now;
        var k = still ? 1 : 1 - Math.pow(0.0009, dt / 420);
        rx += (x - rx) * k;
        ry += (y - ry) * k;
        place(ring, rx, ry);
        if (Math.abs(x - rx) + Math.abs(y - ry) > 0.15) requestAnimationFrame(loop);
        else { running = false; last = 0; }
    }

    function read(target) {
        var el = target && target.closest ? target : null;
        var view = !!(el && el.closest(VIEW));
        ring.classList.toggle('is-view', view);
        ring.classList.toggle('is-hover', !view && !!(el && el.closest(HOVER)));
        root.classList.toggle('cursor-view', view);
        root.classList.toggle('cursor-native', !!(el && el.closest(NATIVE)));
    }

    window.addEventListener('pointermove', function (e) {
        if (e.pointerType === 'touch') return;
        x = e.clientX; y = e.clientY;
        if (!root.classList.contains('cursor-on')) { rx = x; ry = y; root.classList.add('cursor-on'); }
        place(dot, x, y);
        if (!running) { running = true; requestAnimationFrame(loop); }
    }, { passive: true });

    document.addEventListener('pointerover', function (e) { read(e.target); }, { passive: true });

    // Scrolling moves cards under a still pointer, so check again
    var pending = false;
    window.addEventListener('scroll', function () {
        if (pending || !root.classList.contains('cursor-on')) return;
        pending = true;
        setTimeout(function () { pending = false; read(document.elementFromPoint(x, y)); }, 90);
    }, { passive: true });

    window.addEventListener('pointerdown', function () { ring.classList.add('is-down'); }, { passive: true });
    window.addEventListener('pointerup', function () { ring.classList.remove('is-down'); }, { passive: true });
    document.addEventListener('mouseleave', function () { root.classList.remove('cursor-on'); });

    // A modal dialog sits above everything else, so the cursor moves into it
    window.SuvastuCursorHost = function (host) { (host || document.body).appendChild(dot); (host || document.body).appendChild(ring); };
})();
