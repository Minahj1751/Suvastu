// Admin panel helpers: authenticated fetch wrapper with CSRF.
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
                return r.json().then(function (j) { return { ok: r.ok, status: r.status, body: j }; });
            });
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    return { api: api, esc: esc };
})();
