// Static contact page: fills office details + project dropdown, then the
// shared assets/js/contact.js handles the enquiry submit.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    var DEFAULT_MAP = 'https://www.google.com/maps?q=Suvastu+Imam+Square,+65+Gulshan+Avenue,+Dhaka&output=embed';
    var params = new URLSearchParams(location.search);
    var preProject = params.get('project') || '';
    var preInterest = params.get('interest') || '';

    function fillAddress(s) {
        var el = document.getElementById('ctAddress');
        if (!el) return;
        var lines = String(s.company_address || s.contact_address || '').split('\n').map(function (x) { return x.trim(); }).filter(Boolean);
        el.innerHTML = lines.length
            ? lines.map(function (l) { return '<span class="line" style="display:block">' + SUV.esc(l) + '</span>'; }).join('')
            : '<span class="line">Address available on request</span>';
    }

    function fillDirect(s) {
        var phone = document.getElementById('ctPhone');
        var phoneEmpty = document.getElementById('ctPhoneEmpty');
        if (phone) {
            if (s.contact_phone) {
                phone.hidden = false;
                phone.setAttribute('href', 'tel:' + s.contact_phone.replace(/[^0-9+]/g, ''));
                phone.textContent = s.contact_phone;
            } else {
                phone.hidden = true;
            }
        }
        if (phoneEmpty) phoneEmpty.hidden = !!s.contact_phone;
        var wa = document.getElementById('ctWhatsapp');
        if (wa) {
            if (s.whatsapp_number) {
                wa.hidden = false;
                wa.setAttribute('href', 'https://wa.me/' + s.whatsapp_number.replace(/[^0-9]/g, ''));
                var small = wa.querySelector('small');
                if (small) small.textContent = s.whatsapp_number;
            } else {
                wa.hidden = true;
            }
        }
        var email = document.getElementById('ctEmail');
        var emailEmpty = document.getElementById('ctEmailEmpty');
        if (email) {
            if (s.contact_email) {
                email.hidden = false;
                email.setAttribute('href', 'mailto:' + s.contact_email);
                email.textContent = s.contact_email;
            } else {
                email.hidden = true;
            }
        }
        if (emailEmpty) emailEmpty.hidden = !!s.contact_email;
        var hours = document.getElementById('ctHours');
        if (hours) hours.textContent = s.office_hours || 'Saturday – Thursday, 9:00 – 18:00';
        var map = document.getElementById('ctMap');
        if (map && SUV.safeUrl(s.map_embed_url)) map.setAttribute('src', SUV.safeUrl(s.map_embed_url));
        else if (map && !map.getAttribute('src')) map.setAttribute('src', DEFAULT_MAP);
    }

    function fillInterest() {
        if (!preInterest) return;
        var radio = document.querySelector('input[name="interest"][value="' + preInterest + '"]');
        if (radio) radio.checked = true;
    }

    function fillProjects(projects) {
        var select = document.getElementById('enqProject');
        if (!select) return;
        // Hidden input (new sales form): carry the ?project= slug through.
        if (select.tagName !== 'SELECT') {
            if (preProject) select.value = preProject;
            return;
        }
        select.innerHTML = '<option value="">Project — not sure yet</option>';
        projects.forEach(function (p) {
            var opt = document.createElement('option');
            opt.value = p.slug || ('id-' + p.id);
            opt.textContent = 'Suvastu ' + (p.name || '') + ' — ' + (p.location_name || '');
            if (preProject && (p.slug === preProject || String(p.id) === preProject || ('id-' + p.id) === preProject)) {
                opt.selected = true;
                select.classList.add('filled');
            }
            select.appendChild(opt);
        });
        if (!preProject) select.classList.remove('filled');
    }

    SUV.ready.then(function (s) {
        fillAddress(s);
        fillDirect(s);
        fillInterest();
        var projInput = document.getElementById('enqProject');
        if (preProject && projInput && projInput.tagName !== 'SELECT') projInput.value = preProject;
        return fetch(SUV.api('projects/index.php?per_page=50'), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.success && res.data && res.data.projects) fillProjects(res.data.projects);
            })
            .catch(function () {});
    });
})();
