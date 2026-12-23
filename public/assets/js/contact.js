// Contact enquiry form → POST /api/v1/enquiries.php (JSON). UTM capture included.
(function () {
    'use strict';
    var form = document.getElementById('enquiryForm');
    var success = document.getElementById('enqSuccess');
    var status = document.getElementById('enqStatus');
    if (!form) return;

    var base = window.SUVASTU_PUBLIC_API;
    if (!base) {
        var scriptEl = document.currentScript || document.querySelector('script[src*="assets/js/contact.js"]');
        var bp = '/';
        if (scriptEl && scriptEl.src) {
            try {
                bp = new URL(scriptEl.src, location.href).pathname.replace(/\/assets\/js\/contact\.js.*$/, '/');
            } catch (e) { /* keep '/' */ }
        }
        base = (bp || '/') + 'api/v1';
    }

    // Capture UTM params once
    var params = new URLSearchParams(location.search);
    var utm = {};
    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(function (k) {
        if (params.get(k)) utm[k] = params.get(k);
    });

    function setError(input, msg) {
        var f = input.closest('.field, .sf-field');
        if (!f) return;
        var old = f.querySelector('.error');
        if (old) old.remove();
        if (msg) {
            var s = document.createElement('span');
            s.className = 'error'; s.textContent = msg;
            f.appendChild(s);
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
    }

    // Floating labels for <select> fields (they can't use :placeholder-shown)
    form.querySelectorAll('.field select').forEach(function (sel) {
        var sync = function () { sel.classList.toggle('filled', !!sel.value); };
        sync();
        sel.addEventListener('change', sync);
    });

    var PROPERTY_INTEREST = { apartment: 'buy', duplex: 'buy', commercial: 'office', office: 'office' };

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var name = document.getElementById('enqName');
        var phone = document.getElementById('enqPhone');
        var email = document.getElementById('enqEmail');
        var area = document.getElementById('enqArea');
        var ptype = form.querySelector('input[name="property_type"]:checked');
        var budget = document.getElementById('enqBudget');
        var project = document.getElementById('enqProject');
        var message = document.getElementById('enqMessage');
        var website = document.getElementById('enqWebsite');
        var parking = form.querySelector('input[name="parking"]:checked');
        var interest = form.querySelector('input[name="interest"]:checked');
        var btn = document.getElementById('enqSubmit');

        setError(name, ''); setError(phone, ''); setError(email, '');
        var ok = true;
        if (!name.value.trim()) { setError(name, 'Please enter your name.'); ok = false; }
        if (!phone.value.trim()) { setError(phone, 'Please enter your phone number.'); ok = false; }
        else if (!/^[+0-9][0-9\s\-()]{7,19}$/.test(phone.value.trim())) { setError(phone, 'Please enter a valid phone number.'); ok = false; }
        if (email.value && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email.value)) { setError(email, 'Please enter a valid email.'); ok = false; }
        if (!ok) { var bad = form.querySelector('[aria-invalid="true"]'); if (bad) bad.focus(); return; }

        btn.disabled = true;
        btn.classList.add('is-busy');
        status.textContent = '';
        status.className = '';

        var ptypeVal = ptype ? ptype.value : '';
        var ptypeLabel = '';
        if (ptype) {
            var pl = ptype.closest('label');
            ptypeLabel = pl ? pl.textContent.trim() : ptypeVal;
        }
        var detailLines = [];
        if (area && area.value.trim()) detailLines.push('Preferred area: ' + area.value.trim());
        if (ptypeLabel && ptypeVal) detailLines.push('Property type: ' + ptypeLabel);
        if (budget && budget.value.trim()) detailLines.push('Budget (BDT): ' + budget.value.trim());
        if (parking) detailLines.push('Parking needed: ' + (parking.value === 'yes' ? 'Yes' : 'No'));
        var freeText = message ? message.value.trim() : '';
        var composed = detailLines.join('\n') + (freeText ? (detailLines.length ? '\n\n' : '') + freeText : '');

        var payload = {
            name: name.value.trim(),
            phone: phone.value.trim(),
            email: email.value.trim() || null,
            interest: (ptypeVal && PROPERTY_INTEREST[ptypeVal]) || (interest ? interest.value : 'buy'),
            project_slug: project ? (project.value || null) : null,
            message: composed || null,
            website: website.value,           // honeypot
            landing_page: location.pathname + location.search,
            utm_source: utm.utm_source || null,
            utm_medium: utm.utm_medium || null,
            utm_campaign: utm.utm_campaign || null,
            utm_term: utm.utm_term || null,
            utm_content: utm.utm_content || null
        };

        fetch(base + '/enquiries.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
        .then(function (res) {
            if (res.ok && res.body.success) {
                form.hidden = true;
                success.hidden = false;
                success.setAttribute('tabindex', '-1');
                success.focus({ preventScroll: true });
                success.scrollIntoView({ block: 'center' });
            } else {
                status.textContent = res.body.message || 'Something went wrong. Please try again.';
                status.className = 'form-status err';
            }
        }).catch(function () {
            status.textContent = 'Network error. Please try again.';
            status.className = 'form-status err';
        }).finally(function () {
            btn.disabled = false;
            btn.classList.remove('is-busy');
        });
    });

    var again = document.getElementById('enqAgain');
    if (again) {
        again.addEventListener('click', function () {
            success.hidden = true;
            form.hidden = false;
            form.reset();
        });
    }
})();
