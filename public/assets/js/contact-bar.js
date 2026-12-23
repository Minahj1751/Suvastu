/* Fixed floating contact action bar — Call / WhatsApp / Inquiry.
   Self-contained component: drops a glassmorphic pill stack on the
   right-center edge of every public page. Uses window.SUVASTU settings
   when the site-static.js bootstrap is present, otherwise fetches
   /api/v1/site-settings.php once (e.g. the 404 page). */
(function () {
    'use strict';

    var script = document.currentScript;
    var basePath = '/';
    if (script && script.src) {
        try {
            var u = new URL(script.src, location.href);
            var p = u.pathname.replace(/\/assets\/js\/contact-bar\.js.*$/, '/');
            if (p && p.charAt(p.length - 1) !== '/') p += '/';
            basePath = p || '/';
        } catch (e) { /* keep '/' */ }
    }
    var SUV = window.SUVASTU || null;
    if (SUV && typeof SUV.path === 'string' && SUV.path) basePath = SUV.path;

    var WA_FALLBACK = '8801730077331';
    var WA_MESSAGE = 'Hello Suvastu Real Estate, I would like to inquire about your projects.';

    /* Lucide-style stroke icons; WhatsApp keeps its brand glyph. */
    var ICONS = {
        phone: '<svg class="cb-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
        wa: '<svg class="cb-ic cb-ic-fill" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>',
        mail: '<svg class="cb-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>'
    };

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function page(name) { return location.origin + basePath + name; }

    function savedPosition() {
        try {
            var raw = localStorage.getItem('suvastu-contact-position');
            if (!raw) return null;
            var values = raw.split(',');
            var x = Number(values[0]);
            var y = Number(values[1]);
            if (values.length !== 2 || !isFinite(x) || !isFinite(y)) {
                console.warn('Ignoring an invalid saved contact bar position.');
                return null;
            }
            return { x: Math.max(0, Math.min(1, x)), y: Math.max(0, Math.min(1, y)) };
        } catch (error) {
            console.warn('Could not read the saved contact bar position.', error);
            return null;
        }
    }

    function setPosition(bar, position) {
        var maxLeft = Math.max(0, window.innerWidth - bar.offsetWidth);
        var maxTop = Math.max(0, window.innerHeight - bar.offsetHeight);
        bar.classList.add('is-positioned');
        bar.style.left = (maxLeft * position.x) + 'px';
        bar.style.top = (maxTop * position.y) + 'px';
    }

    function savePosition(bar, left, top) {
        var maxLeft = Math.max(0, window.innerWidth - bar.offsetWidth);
        var maxTop = Math.max(0, window.innerHeight - bar.offsetHeight);
        try {
            localStorage.setItem('suvastu-contact-position', (maxLeft ? left / maxLeft : 0) + ',' + (maxTop ? top / maxTop : 0));
        } catch (error) {
            console.warn('Could not save the contact bar position.', error);
        }
    }

    function enableDrag(bar) {
        var drag = null;
        var suppressClickUntil = 0;

        bar.addEventListener('pointerdown', function (event) {
            if (!event.isPrimary || event.button !== 0) return;
            var rect = bar.getBoundingClientRect();
            drag = {
                pointerId: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                startLeft: rect.left,
                startTop: rect.top,
                moved: false
            };
        });

        window.addEventListener('pointermove', function (event) {
            if (!drag || event.pointerId !== drag.pointerId) return;
            var deltaX = event.clientX - drag.startX;
            var deltaY = event.clientY - drag.startY;
            if (!drag.moved && Math.abs(deltaX) < 8 && Math.abs(deltaY) < 8) return;
            drag.moved = true;
            bar.classList.add('is-positioned');
            bar.classList.add('is-dragging');

            var maxLeft = Math.max(0, window.innerWidth - bar.offsetWidth - 12);
            var maxTop = Math.max(0, window.innerHeight - bar.offsetHeight - 12);
            bar.style.left = Math.max(Math.min(12, maxLeft), Math.min(drag.startLeft + deltaX, maxLeft)) + 'px';
            bar.style.top = Math.max(Math.min(12, maxTop), Math.min(drag.startTop + deltaY, maxTop)) + 'px';
            bar.style.right = 'auto';
            if (event.cancelable) event.preventDefault();
        }, { passive: false });

        function finishDrag(event) {
            if (!drag || event.pointerId !== drag.pointerId) return;
            if (drag.moved) {
                var rect = bar.getBoundingClientRect();
                var minLeft = Math.min(12, Math.max(0, window.innerWidth - rect.width - 12));
                var maxLeft = Math.max(minLeft, window.innerWidth - rect.width - 12);
                var minTop = Math.min(12, Math.max(0, window.innerHeight - rect.height - 12));
                var maxTop = Math.max(minTop, window.innerHeight - rect.height - 12);
                var edges = [
                    { distance: rect.left - minLeft, left: minLeft, top: Math.max(minTop, Math.min(rect.top, maxTop)) },
                    { distance: maxLeft - rect.left, left: maxLeft, top: Math.max(minTop, Math.min(rect.top, maxTop)) },
                    { distance: rect.top - minTop, left: Math.max(minLeft, Math.min(rect.left, maxLeft)), top: minTop },
                    { distance: maxTop - rect.top, left: Math.max(minLeft, Math.min(rect.left, maxLeft)), top: maxTop }
                ];
                edges.sort(function (a, b) { return a.distance - b.distance; });
                bar.classList.remove('is-dragging');
                bar.style.left = edges[0].left + 'px';
                bar.style.top = edges[0].top + 'px';
                savePosition(bar, edges[0].left, edges[0].top);
                suppressClickUntil = Date.now() + 500;
            }
            drag = null;
            bar.classList.remove('is-dragging');
        }

        window.addEventListener('pointerup', finishDrag);
        window.addEventListener('pointercancel', finishDrag);
        window.addEventListener('resize', function () {
            if (!bar.classList.contains('is-positioned')) return;
            var position = savedPosition();
            if (position) setPosition(bar, position);
            else {
                var rect = bar.getBoundingClientRect();
                var maxLeft = Math.max(0, window.innerWidth - rect.width);
                var maxTop = Math.max(0, window.innerHeight - rect.height);
                setPosition(bar, {
                    x: maxLeft ? rect.left / maxLeft : 0,
                    y: maxTop ? rect.top / maxTop : 0
                });
            }
        });
        bar.addEventListener('click', function (event) {
            if (Date.now() > suppressClickUntil || !bar.contains(event.target)) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            suppressClickUntil = 0;
        }, true);
    }

    var ready;
    if (SUV && SUV.ready) {
        ready = SUV.ready;
    } else {
        ready = fetch(basePath + 'api/v1/site-settings.php', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) { return (res && res.success && res.data && res.data.settings) ? res.data.settings : {}; })
            .catch(function () { return {}; });
    }

    function render(s) {
        if (!document.body) return;
        s = s || {};
        var phone = String(s.contact_phone || '').replace(/[^0-9+]/g, '');
        var wa = String(s.whatsapp_number || '').replace(/[^0-9]/g, '') || WA_FALLBACK;
        var waUrl = 'https://wa.me/' + wa + '?text=' + encodeURIComponent(WA_MESSAGE);
        var inquiry = page('contact.html') + '#enquiry';

        var html = '';
        if (phone) {
            html += '<a class="cb-btn" href="tel:' + esc(phone) + '" aria-label="Call Suvastu Real Estate">' + ICONS.phone + '<span class="cb-label">Call</span></a>';
        }
        html += '<a class="cb-btn" href="' + esc(waUrl) + '" target="_blank" rel="noopener noreferrer" aria-label="Chat with Suvastu Real Estate on WhatsApp">' + ICONS.wa + '<span class="cb-label">WhatsApp</span></a>';
        html += '<a class="cb-btn" href="' + esc(inquiry) + '" aria-label="Go to the inquiry form">' + ICONS.mail + '<span class="cb-label">Inquiry</span></a>';

        var bar = document.getElementById('contactBar');
        if (!bar) {
            bar = document.createElement('nav');
            bar.id = 'contactBar';
            bar.className = 'contact-bar';
            bar.setAttribute('aria-label', 'Quick contact actions');
            document.body.appendChild(bar);
        }
        bar.setAttribute('title', 'Drag in any direction; release to snap to the nearest edge');
        bar.setAttribute('aria-label', 'Quick contact actions. Drag in any direction; releasing snaps to the nearest screen edge.');
        bar.innerHTML = html;
        var position = savedPosition();
        if (position) setPosition(bar, position);
        enableDrag(bar);
    }

    ready.then(render);
})();
