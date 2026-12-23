/* Architectural scrollbar — slim building-elevation indicator on the
   right edge. Purely visual (pointer-events: none): native scrolling,
   wheel, touch and keyboard are untouched. */
(function () {
    'use strict';

    var scroll = document.createElement('div');
    scroll.className = 'arch-scroll';
    scroll.setAttribute('aria-hidden', 'true');
    scroll.innerHTML = '<div class="arch-line"></div><span class="arch-thumb">'
        + '<svg viewBox="0 0 16 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
        + '<path class="b-main" d="M2 0H14V12H11V24H14V38H11V52H14V66H10V80H14V100H2Z"/>'
        + '<path class="b-fine" d="M4 8H9M4 20H8M4 34H8M4 48H7M4 62H8M4 76H7M4 92H9"/>'
        + '<path class="b-fine" d="M6 88V100H9V88"/>'
        + '<path class="b-accent" d="M2 0H14"/>'
        + '</svg></span>';

    function mount() {
        if (document.body) document.body.appendChild(scroll);
    }
    if (document.body) mount();
    else document.addEventListener('DOMContentLoaded', mount);

    var line = scroll.querySelector('.arch-line');
    var thumb = scroll.querySelector('.arch-thumb');
    var MIN_THUMB = 56;
    var queued = false;

    function update() {
        queued = false;
        var doc = document.documentElement;
        var max = doc.scrollHeight - window.innerHeight;
        if (max <= 4) { scroll.classList.remove('on'); return; }
        scroll.classList.add('on');

        var lineH = line.clientHeight || Math.max(0, window.innerHeight - 168);
        var ratio = window.innerHeight / doc.scrollHeight;
        var thumbH = Math.max(MIN_THUMB, Math.min(lineH, ratio * lineH));
        var travel = Math.max(0, lineH - thumbH);
        var progress = Math.min(1, Math.max(0, (window.scrollY || doc.scrollTop || 0) / max));

        thumb.style.height = thumbH + 'px';
        thumb.style.transform = 'translateY(' + (progress * travel) + 'px)';
    }
    function queue() { if (!queued) { queued = true; requestAnimationFrame(update); } }

    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue, { passive: true });
    window.addEventListener('load', queue);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(queue);
    if ('ResizeObserver' in window) {
        var ro = new ResizeObserver(queue);
        ro.observe(document.body);
        ro.observe(document.documentElement);
    }
    update();
})();
