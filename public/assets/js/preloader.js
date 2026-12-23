/* Full-screen branded preloader.
   Hides on window load after a minimum brand moment (~2.2s), with a
   hard fallback timeout so visitors are never stuck. The scroll lock
   ('loading' class on <html>) is released here as well. */
(function () {
    'use strict';
    var pl = document.getElementById('preloader');
    if (!document.body || document.body.getAttribute('data-page') !== 'home') {
        document.documentElement.classList.remove('loading');
        if (pl && pl.parentNode) pl.parentNode.removeChild(pl);
        return;
    }
    if (!pl) return;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var MIN_MS = reduce ? 300 : 2200;
    var FALLBACK_MS = reduce ? 800 : 4200;
    var t0 = Date.now();
    var done = false;

    function hide() {
        if (done) return;
        done = true;
        document.documentElement.classList.remove('loading');
        pl.classList.add('done');
        setTimeout(function () { if (pl.parentNode) pl.parentNode.removeChild(pl); }, 800);
    }
    function schedule() {
        var wait = Math.max(0, MIN_MS - (Date.now() - t0)) + (reduce ? 0 : 120);
        setTimeout(hide, wait);
    }
    window.addEventListener('load', schedule);
    setTimeout(hide, FALLBACK_MS);
    if (document.readyState === 'complete') schedule();
})();
