/* PDF flipbook — renders a brochure PDF as an open book (two-page spread)
   with a 3D page-turn animation around the spine.
   Usage: <div class="sflip" data-pdf="URL"></div>
   Auto-scans on load; also exposes window.SuvastuFlipbook.scan() for
   dynamically injected markup. Loads pdf.js on demand from
   assets/vendor/pdfjs/. */
(function () {
    'use strict';

    var pdfjsLib = null;
    var pdfjsLoading = null;

    function basePath() {
        if (window.SUVASTU && typeof window.SUVASTU.path === 'string' && window.SUVASTU.path) {
            return window.SUVASTU.path;
        }
        var s = document.currentScript || document.querySelector('script[src*="pdf-flipbook.js"]');
        if (s && s.src) {
            try {
                var p = new URL(s.src, location.href).pathname;
                var i = p.indexOf('/assets/js/pdf-flipbook.js');
                if (i >= 0) return p.substring(0, i + 1);
                var j = p.lastIndexOf('/');
                if (j >= 0) return p.substring(0, j + 1);
            } catch (e) { /* fall through */ }
        }
        var loc = location.pathname;
        var idx = loc.lastIndexOf('/');
        return idx >= 0 ? loc.substring(0, idx + 1) : '/';
    }

    function loadScript(src) {
        return new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = src;
            s.onload = resolve;
            s.onerror = function () { reject(new Error('Failed to load ' + src)); };
            document.head.appendChild(s);
        });
    }

    function ensurePdfjs() {
        if (pdfjsLib) return Promise.resolve(pdfjsLib);
        if (pdfjsLoading) return pdfjsLoading;
        var base = basePath();
        pdfjsLoading = loadScript(base + 'assets/vendor/pdfjs/pdf.min.js').then(function () {
            if (!window.pdfjsLib) throw new Error('pdf.js unavailable');
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = base + 'assets/vendor/pdfjs/pdf.worker.min.js';
            pdfjsLib = window.pdfjsLib;
            return pdfjsLib;
        });
        return pdfjsLoading;
    }

    /* ---------- Styles (injected so static HTML pages need no CSS edits) ---------- */
    var CSS = ''
        + '.sflip{max-width:920px;margin:0 auto}\n'
        + '.sflip-stage{position:relative;width:100%;aspect-ratio:10/7;background:var(--muted,#f2f4f9);border:1px solid var(--border,#e3e6ee);border-radius:14px;overflow:hidden;box-shadow:0 24px 60px -30px rgba(16,24,43,.35),inset 0 0 0 1px rgba(255,255,255,.6);perspective:2200px}\n'
        + '.sflip-stage:before{content:"";position:absolute;top:0;bottom:0;left:50%;width:2px;margin-left:-1px;background:linear-gradient(180deg,transparent,rgba(16,24,43,.18),transparent);z-index:6;pointer-events:none}\n'
        + '.sflip-slot{position:absolute;top:0;bottom:0;width:50%;overflow:hidden}\n'
        + '.sflip-left{left:0}\n'
        + '.sflip-right{left:50%}\n'
        + '.sflip-slot canvas,.sflip-face canvas{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;display:block;background:#fff}\n'
        + '.sflip-leaf{position:absolute;top:0;bottom:0;left:50%;width:50%;transform-origin:left center;transform-style:preserve-3d;z-index:5;will-change:transform}\n'
        + '.sflip-face{position:absolute;inset:0;backface-visibility:hidden;-webkit-backface-visibility:hidden;background:#fff}\n'
        + '.sflip-back{transform:rotateY(180deg)}\n'
        + '.sflip-shade{position:absolute;inset:0;z-index:4;pointer-events:none;opacity:0;background:linear-gradient(90deg,rgba(16,24,43,.5) 0%,rgba(16,24,43,.15) 50%,transparent 80%)}\n'
        + '.sflip-status{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:var(--muted-foreground,#5b6478);font-size:.9rem;letter-spacing:.04em;z-index:7;text-align:center;padding:0 2rem}\n'
        + '.sflip-bar{display:flex;align-items:center;justify-content:center;gap:.75rem;margin-top:1.1rem;flex-wrap:wrap}\n'
        + '.sflip-btn{appearance:none;border:1px solid var(--border,#e3e6ee);background:var(--card,#fff);color:var(--foreground,#1b2436);font:inherit;font-size:.85rem;padding:.55rem 1.1rem;border-radius:999px;cursor:pointer;transition:background .2s,border-color .2s}\n'
        + '.sflip-btn:hover:not(:disabled){background:var(--accent,#e4eaf8);border-color:var(--primary,#2e4bd7)}\n'
        + '.sflip-btn:disabled{opacity:.4;cursor:default}\n'
        + '.sflip-count{font-size:.85rem;color:var(--muted-foreground,#5b6478);min-width:6rem;text-align:center}\n'
        + '.sflip-dl{font-size:.85rem;color:var(--primary,#2e4bd7);text-decoration:none;border-bottom:1px solid currentColor;padding-bottom:1px}\n'
        + '.sflip-dl:hover{color:var(--primary-hover,#2740b8)}\n'
        + '@media (max-width:640px){.sflip-stage{border-radius:10px}.sflip-btn{padding:.5rem .8rem;font-size:.8rem}.sflip{max-width:100%}}\n';

    function injectCss() {
        if (document.getElementById('sflip-css')) return;
        var st = document.createElement('style');
        st.id = 'sflip-css';
        st.textContent = CSS;
        document.head.appendChild(st);
    }

    function mount(el) {
        if (el.dataset.sflipInit) return;
        el.dataset.sflipInit = '1';
        injectCss();

        var pdfUrl = el.getAttribute('data-pdf');
        if (!pdfUrl) return;

        el.innerHTML = ''
            + '<div class="sflip-stage">'
            +   '<div class="sflip-slot sflip-left"><canvas></canvas></div>'
            +   '<div class="sflip-slot sflip-right"><canvas></canvas></div>'
            +   '<div class="sflip-leaf">'
            +     '<div class="sflip-face sflip-front"><canvas></canvas></div>'
            +     '<div class="sflip-face sflip-back"><canvas></canvas></div>'
            +     '<div class="sflip-shade"></div>'
            +   '</div>'
            +   '<div class="sflip-status">Loading brochure…</div>'
            + '</div>'
            + '<div class="sflip-bar">'
            +   '<button type="button" class="sflip-btn" data-prev aria-label="Previous spread">&lsaquo; Prev</button>'
            +   '<span class="sflip-count"></span>'
            +   '<button type="button" class="sflip-btn" data-next aria-label="Next spread">Next &rsaquo;</button>'
            +   '<a class="sflip-dl" href="' + pdfUrl.replace(/"/g, '&quot;') + '" download>Download PDF</a>'
            + '</div>';

        var stage = el.querySelector('.sflip-stage');
        var leftC = el.querySelector('.sflip-left canvas');
        var rightC = el.querySelector('.sflip-right canvas');
        var frontC = el.querySelector('.sflip-front canvas');
        var backC = el.querySelector('.sflip-back canvas');
        var shade = el.querySelector('.sflip-shade');
        var leaf = el.querySelector('.sflip-leaf');
        var status = el.querySelector('.sflip-status');
        var count = el.querySelector('.sflip-count');
        var prevBtn = el.querySelector('[data-prev]');
        var nextBtn = el.querySelector('[data-next]');

        var doc = null;
        var numPages = 0;
        var spreads = 0;             // ceil(numPages / 2)
        var spread = 0;              // 0-based spread index
        var pageCanvases = {};       // 1-based page number -> canvas
        var flipping = false;
        var destroyed = false;
        var blankProto = null;

        // Spread s shows pages (2s+1, 2s+2); missing pages render blank.
        function leftPage() { return spread * 2 + 1; }
        function rightPage() { return spread * 2 + 2; }

        function blankCanvas() {
            if (!blankProto && pageCanvases[1]) blankProto = pageCanvases[1];
            var ref = blankProto || { width: 600, height: 850 };
            var c = document.createElement('canvas');
            c.width = ref.width || 600;
            c.height = ref.height || 850;
            var ctx = c.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, c.width, c.height);
            return c;
        }

        function fail(msg) {
            status.textContent = msg || 'Could not load the brochure.';
            status.style.display = 'flex';
            leaf.style.display = 'none';
            stage.style.minHeight = '280px';
            stage.style.aspectRatio = 'auto';
        }

        function renderPage(n) {
            // n is the 1-based pdf page number; out-of-range -> blank
            if (n < 1 || n > numPages) return Promise.resolve(blankCanvas());
            if (pageCanvases[n]) return Promise.resolve(pageCanvases[n]);
            return doc.getPage(n).then(function (page) {
                var baseVp = page.getViewport({ scale: 1 });
                // One page occupies half the book width; render ~2x for retina.
                var pageW = Math.min(460, Math.max(200, (stage.clientWidth || 920) / 2));
                var scale = Math.min(3, Math.max(1, (pageW * 2) / baseVp.width));
                var vp = page.getViewport({ scale: scale });
                var c = document.createElement('canvas');
                c.width = Math.floor(vp.width);
                c.height = Math.floor(vp.height);
                var ctx = c.getContext('2d');
                return page.render({ canvasContext: ctx, viewport: vp }).promise.then(function () {
                    pageCanvases[n] = c;
                    return c;
                });
            });
        }

        function drawTo(target, srcCanvas) {
            var ctx = target.getContext('2d');
            target.width = srcCanvas.width;
            target.height = srcCanvas.height;
            ctx.drawImage(srcCanvas, 0, 0);
        }

        function updateUI() {
            var l = leftPage(), r = rightPage();
            var label = numPages <= 2
                ? 'Page ' + Math.min(l, numPages) + ' / ' + numPages
                : 'Pages ' + l + '–' + Math.min(r, numPages) + ' / ' + numPages;
            count.textContent = label;
            prevBtn.disabled = spread <= 0 || flipping;
            nextBtn.disabled = spread >= spreads - 1 || flipping;
        }

        // Animate the leaf around the spine. dir = -1 flips forward
        // (right -> left, 0 -> -180deg), dir = +1 flips back (-180 -> 0).
        function animateFlip(dir, onDone) {
            var DURATION = 800;
            var start = null;
            var from = dir < 0 ? 0 : -180;
            var to = dir < 0 ? -180 : 0;
            flipping = true;
            updateUI();

            function frame(ts) {
                if (destroyed) return;
                if (start === null) start = ts;
                var p = Math.min(1, (ts - start) / DURATION);
                var e = p < 0.5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2;
                leaf.style.transform = 'rotateY(' + (from + (to - from) * e) + 'deg)';
                shade.style.opacity = String(Math.sin(Math.PI * e) * 0.4);
                if (p < 1) {
                    requestAnimationFrame(frame);
                } else {
                    shade.style.opacity = '0';
                    flipping = false;
                    if (onDone) onDone();
                    updateUI();
                }
            }
            requestAnimationFrame(frame);
        }

        // Parked state: leaf on right slot at rotateY(0) showing front =
        // rightPage; back = rightPage+1 (next spread's left page);
        // rightUnder = rightPage+2; leftStatic = leftPage.
        function paint() {
            var lp = leftPage(), rp = rightPage();
            Promise.all([renderPage(lp), renderPage(rp), renderPage(rp + 1), renderPage(rp + 2)]).then(function (cs) {
                if (destroyed) return;
                drawTo(leftC, cs[0]);
                drawTo(frontC, cs[1]);
                drawTo(backC, cs[2]);
                drawTo(rightC, cs[3]);
                leaf.style.transform = 'rotateY(0deg)';
                shade.style.opacity = '0';
            });
        }

        function goNext() {
            if (flipping || spread >= spreads - 1) return;
            var lp = leftPage(), rp = rightPage();
            // Leaf back = next left page (rp+1); right under = next right page (rp+2).
            Promise.all([renderPage(rp + 1), renderPage(rp + 2), renderPage(rp + 3), renderPage(rp + 4)]).then(function () {
                if (destroyed || flipping) return;
                drawTo(backC, pageCanvases[rp + 1] || blankCanvas());
                drawTo(rightC, pageCanvases[rp + 2] || blankCanvas());
                animateFlip(-1, function () {
                    spread++;
                    // After landing on the left stack, normalize to parked state.
                    paint();
                });
            });
        }

        function goPrev() {
            if (flipping || spread <= 0) return;
            var lp = leftPage(), rp = rightPage();
            var nlp = lp - 2, nrp = lp - 1; // previous spread's pages
            Promise.all([renderPage(nlp), renderPage(nrp), renderPage(lp), renderPage(nrp + 2)]).then(function () {
                if (destroyed || flipping) return;
                // Leaf swings in from the left stack: back shows current left
                // page while turning, front lands as the new right page.
                drawTo(backC, pageCanvases[lp] || blankCanvas());
                drawTo(frontC, pageCanvases[nrp] || blankCanvas());
                drawTo(leftC, pageCanvases[nlp] || blankCanvas());
                drawTo(rightC, pageCanvases[nrp] || blankCanvas());
                leaf.style.transform = 'rotateY(-180deg)';
                shade.style.opacity = '0';
                void leaf.offsetWidth;
                animateFlip(1, function () {
                    spread--;
                    paint();
                });
            });
        }

        prevBtn.addEventListener('click', goPrev);
        nextBtn.addEventListener('click', goNext);

        stage.addEventListener('click', function (ev) {
            if (flipping || spreads <= 1) return;
            var r = stage.getBoundingClientRect();
            if (ev.clientX < r.left + r.width / 2) goPrev();
            else goNext();
        });

        document.addEventListener('keydown', function (ev) {
            if (!el.isConnected || flipping) return;
            if (ev.key === 'ArrowRight') goNext();
            else if (ev.key === 'ArrowLeft') goPrev();
        });

        ensurePdfjs().then(function () {
            return pdfjsLib.getDocument({ url: pdfUrl }).promise;
        }).then(function (pdf) {
            if (destroyed) return;
            doc = pdf;
            numPages = doc.numPages;
            spreads = Math.ceil(numPages / 2);
            status.style.display = 'none';
            // Warm the first spread + look-ahead pages, then set book aspect.
            return Promise.all([renderPage(1), renderPage(2), renderPage(3), renderPage(4)]).then(function () {
                if (destroyed) return;
                var p1 = pageCanvases[1] || blankCanvas();
                // Book is two pages wide, one page tall.
                stage.style.aspectRatio = (p1.width * 2) + ' / ' + p1.height;
                paint();
                updateUI();
            });
        }).catch(function (err) {
            console.warn('Flipbook failed:', err);
            fail('Could not display the brochure. ');
            var a = document.createElement('a');
            a.href = pdfUrl;
            a.setAttribute('download', '');
            a.textContent = 'Download PDF';
            a.className = 'sflip-dl';
            a.style.position = 'static';
            status.appendChild(document.createTextNode(' '));
            status.appendChild(a);
        });
    }

    function scan() {
        document.querySelectorAll('.sflip[data-pdf]:not([data-sflip-init])').forEach(mount);
    }

    window.SuvastuFlipbook = { scan: scan, mount: mount };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scan);
    } else {
        scan();
    }
})();
