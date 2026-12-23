// Admin panel helpers: authenticated fetch with CSRF, toasts, confirm dialog, form errors.
window.Admin = (function () {
    'use strict';

    function api(path, options) {
        options = options || {};
        var headers = Object.assign({
            'Accept': 'application/json',
            'X-CSRF-Token': window.SUVASTU.csrfToken || ''
        }, options.headers || {});

        var init = {
            method: options.method || 'GET',
            headers: headers,
            credentials: 'same-origin'
        };
        if (options.body !== undefined) {
            if (options.body instanceof FormData) {
                init.body = options.body; // browser sets multipart boundary
            } else {
                headers['Content-Type'] = 'application/json';
                init.body = JSON.stringify(options.body);
            }
        }
        return fetch(window.SUVASTU.api + path, init)
            .then(function (r) {
                if (r.status === 401) {
                    location.href = window.SUVASTU.baseUrl + '/admin/login.php?expired=1';
                    return Promise.reject(new Error('Session expired'));
                }
                return r.text().then(function (t) {
                    var body;
                    try { body = JSON.parse(t); } catch (e) {
                        body = { success: false, message: 'The server returned an unexpected response (HTTP ' + r.status + '). Check app/storage/logs/.' };
                    }
                    return { ok: r.ok && body.success !== false, status: r.status, body: body };
                });
            }, function () {
                return { ok: false, status: 0, body: { success: false, message: 'Could not reach the server. Check your connection and try again.' } };
            });
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    /* ---------- Feedback ---------- */
    function toast(message, ok) {
        var box = document.querySelector('.toasts');
        if (!box) {
            box = document.createElement('div');
            box.className = 'toasts';
            box.setAttribute('role', 'status');
            box.setAttribute('aria-live', 'polite');
            document.body.appendChild(box);
        }
        var t = document.createElement('div');
        t.className = 'toast' + (ok === false ? ' err' : '');
        t.textContent = message;
        box.appendChild(t);
        setTimeout(function () { t.remove(); }, ok === false ? 8000 : 4200);
    }

    /** Toast for an api() result. Returns res.ok so callers can branch on it. */
    function report(res, fallback) {
        var msg = res.body.message || fallback || (res.ok ? 'Saved.' : 'Something went wrong.');
        if (!res.ok && res.body.errors) msg = Object.keys(res.body.errors).map(function (k) { return res.body.errors[k]; }).join(' ');
        toast(msg, res.ok);
        return res.ok;
    }

    /** Promise<boolean>. o: {title, text, action, danger} */
    function ask(o) {
        return new Promise(function (resolve) {
            var d = document.createElement('dialog');
            d.className = 'confirm';
            d.innerHTML = '<form method="dialog"><h2>' + esc(o.title) + '</h2>' + (o.text ? '<p>' + esc(o.text) + '</p>' : '') +
                '<div class="actions"><button class="btn btn-outline" value="no">Cancel</button>' +
                '<button class="btn ' + (o.danger ? 'btn-danger solid' : '') + '" value="yes">' + esc(o.action || 'Continue') + '</button></div></form>';
            document.body.appendChild(d);
            d.addEventListener('close', function () { resolve(d.returnValue === 'yes'); d.remove(); });
            d.addEventListener('click', function (e) { if (e.target === d) d.close('no'); });
            d.showModal();
        });
    }

    /** Disable a button and show a spinner until the promise settles. */
    function busy(btn, promise) {
        if (btn) { btn.classList.add('is-busy'); btn.disabled = true; }
        var done = function () { if (btn) { btn.classList.remove('is-busy'); btn.disabled = false; } };
        promise.then(done, done);
        return promise;
    }

    /** Show API validation errors next to fields. map: {api_field: elementId} */
    function fieldErrors(map, errors) {
        clearErrors(map);
        var first = null;
        Object.keys(errors || {}).forEach(function (k) {
            var el = document.getElementById(map[k]);
            if (!el) return;
            el.setAttribute('aria-invalid', 'true');
            var p = document.createElement('p');
            p.className = 'err';
            p.textContent = errors[k];
            el.closest('.form-group').appendChild(p);
            first = first || el;
        });
        if (first) first.focus();
    }
    function clearErrors(map) {
        Object.keys(map).forEach(function (k) {
            var el = document.getElementById(map[k]);
            if (!el) return;
            el.removeAttribute('aria-invalid');
            el.closest('.form-group').querySelectorAll('.err').forEach(function (e) { e.remove(); });
        });
    }

    function pager(el, p, go) {
        var pages = Math.max(1, Math.ceil(p.total / p.per_page));
        if (pages <= 1) { el.innerHTML = ''; return; }
        el.innerHTML = '<button class="btn btn-sm btn-outline" data-go="-1"' + (p.page <= 1 ? ' disabled' : '') + '>Previous</button>' +
            '<span class="muted">Page ' + p.page + ' of ' + pages + '</span>' +
            '<button class="btn btn-sm btn-outline" data-go="1"' + (p.page >= pages ? ' disabled' : '') + '>Next</button>';
        el.querySelectorAll('[data-go]').forEach(function (b) { b.onclick = function () { go(p.page + (+b.dataset.go)); }; });
    }

    function row(cols, text) { return '<tr><td class="empty" colspan="' + cols + '">' + esc(text) + '</td></tr>'; }
    function debounce(fn, ms) { var t; return function () { clearTimeout(t); t = setTimeout(fn, ms || 300); }; }
    function fileUrl(path, w) { return window.SUVASTU.api + 'file.php?path=' + encodeURIComponent(path) + (w ? '&w=' + w : ''); }

    /** Live preview of a chosen image file. */
    function previewFile(input, img) {
        input.addEventListener('change', function () {
            var f = input.files[0];
            if (!f || !/^image\//.test(f.type)) return;
            img.src = URL.createObjectURL(f);
            img.hidden = false;
        });
    }
    /** "42 / 60" counter under a text field. */
    function counter(input, ideal) {
        var out = document.createElement('span');
        out.className = 'count hint';
        input.closest('.form-group').querySelector('label').appendChild(out);
        var show = function () { out.textContent = input.value.length + ' / ' + ideal; out.classList.toggle('over', input.value.length > ideal); };
        input.addEventListener('input', show);
        input.refreshCount = show;
        show();
    }

    /* ---------- Mobile navigation ---------- */
    document.addEventListener('DOMContentLoaded', function () {
        var btn = document.getElementById('menuBtn');
        if (!btn) return;
        var scrim = null;
        var set = function (open) {
            document.body.classList.toggle('nav-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) { scrim = document.createElement('div'); scrim.className = 'nav-scrim'; scrim.onclick = function () { set(false); }; document.body.appendChild(scrim); }
            else if (scrim) { scrim.remove(); scrim = null; }
        };
        btn.onclick = function () { set(!document.body.classList.contains('nav-open')); };
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && scrim) { set(false); btn.focus(); } });
    });

    return { api: api, esc: esc, toast: toast, report: report, ask: ask, busy: busy, fieldErrors: fieldErrors, clearErrors: clearErrors,
        pager: pager, row: row, debounce: debounce, fileUrl: fileUrl, previewFile: previewFile, counter: counter };
})();
