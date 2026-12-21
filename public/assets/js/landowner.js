// Landowner enquiry form → POST /api/v1/landowner-queries
(function () {
    'use strict';

    var form = document.getElementById('landownerForm');
    var status = document.getElementById('landownerStatus');
    var submitBtn = document.getElementById('landownerSubmit');
    if (!form) return;

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        status.className = 'form-status';
        status.textContent = '';

        function val(n) {
            var el = form.elements[n];
            if (!el) return '';
            if (el instanceof RadioNodeList) {
                var c = el.value;
                return c || '';
            }
            return el.value == null ? '' : String(el.value);
        }
        var payload = {
            name: val('name').trim(),
            phone: val('phone').trim(),
            email: val('email').trim(),
            location_name: val('location_name').trim(),
            land_size: val('land_size'),
            land_unit: val('land_unit'),
            map_location: val('map_location').trim(),
            ownership_type: val('ownership_type'),
            message: val('message').trim(),
            website: val('website') // honeypot — always empty for humans
        };

        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting…';

        fetch(window.SUVASTU_PUBLIC_API + '/landowner-queries.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, status: r.status, body: j }; }); })
        .then(function (res) {
            if (res.ok && res.body.success) {
                status.className = 'form-status ok';
                status.textContent = res.body.message || 'Submitted successfully. Thank you!';
                form.reset();
            } else {
                var msg = res.body.message || 'Submission failed. Please try again.';
                if (res.body.errors) {
                    var first = Object.values(res.body.errors)[0];
                    if (first) msg += ' ' + first;
                }
                status.className = 'form-status err';
                status.textContent = msg;
            }
        })
        .catch(function () {
            status.className = 'form-status err';
            status.textContent = 'Network error. Please check your connection and try again.';
        })
        .finally(function () {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Submit Land Information';
        });
    });
})();
