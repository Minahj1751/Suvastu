// Landowner enquiry form → POST /api/v1/landowner-queries.php
(function () {
    'use strict';

    var form = document.getElementById('landownerForm');
    var status = document.getElementById('landownerStatus');
    var submitBtn = document.getElementById('landownerSubmit');
    if (!form) return;

    var FIELDS = ['name', 'phone', 'email', 'location_name', 'land_size', 'land_unit', 'map_location', 'ownership_type', 'message'];

    function val(n) {
        var el = form.elements[n];
        return el && el.value != null ? String(el.value).trim() : '';
    }
    function holder(n) {
        var el = form.elements[n];
        if (!el) return null;
        if (el instanceof RadioNodeList) el = el[0];
        return el.closest('.sf-field');
    }
    function clearErrors() {
        form.querySelectorAll('.error').forEach(function (e) { e.remove(); });
        form.querySelectorAll('[aria-invalid]').forEach(function (e) { e.removeAttribute('aria-invalid'); });
    }
    function showErrors(errors) {
        var first = null;
        Object.keys(errors).forEach(function (n) {
            var box = holder(n);
            if (!box) return;
            var s = document.createElement('span');
            s.className = 'error';
            s.textContent = errors[n];
            box.appendChild(s);
            var el = form.elements[n];
            if (el instanceof RadioNodeList) el = el[0]; else el.setAttribute('aria-invalid', 'true');
            first = first || el;
        });
        if (first) first.focus();
    }

    form.addEventListener('input', function (e) {
        var box = e.target.closest('.sf-field');
        var err = box && box.querySelector('.error');
        if (err) err.remove();
        e.target.removeAttribute('aria-invalid');
    });

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        clearErrors();
        status.className = 'form-status';
        status.textContent = '';

        var payload = { website: val('website') }; // honeypot — always empty for humans
        FIELDS.forEach(function (n) { payload[n] = val(n); });

        submitBtn.disabled = true;
        submitBtn.classList.add('is-busy');

        fetch(window.SUVASTU_PUBLIC_API + '/landowner-queries.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
        .then(function (res) {
            if (res.ok && res.body.success) {
                status.className = 'form-status ok';
                status.textContent = res.body.message || 'Submitted successfully. Thank you!';
                form.reset();
            } else if (res.body.errors) {
                showErrors(res.body.errors);
                status.className = 'form-status err';
                status.textContent = 'Please check the highlighted fields.';
            } else {
                status.className = 'form-status err';
                status.textContent = res.body.message || 'Submission failed. Please try again.';
            }
        })
        .catch(function () {
            status.className = 'form-status err';
            status.textContent = 'Network error. Please check your connection and try again.';
        })
        .finally(function () {
            submitBtn.disabled = false;
            submitBtn.classList.remove('is-busy');
        });
    });
})();
