// Career page: job cards, detail modal and the Apply Now form.
// The server renders the first list for crawlers; this script owns
// filtering-free display, the modal and the application upload.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;

    var grid = document.getElementById('jobsGrid');
    var note = document.getElementById('jobsNote');
    var modal = document.getElementById('jobModal');
    var jmBody = document.getElementById('jmBody');
    var jmApply = document.getElementById('jmApply');
    var success = document.getElementById('jmSuccess');
    if (!grid || !modal) return;

    var esc = SUV.esc;
    var TYPE_LABELS = {
        full_time: 'Full-time', part_time: 'Part-time', contractual: 'Contractual',
        internship: 'Internship', temporary: 'Temporary'
    };
    var currentJob = null;

    function fmtDate(d) {
        if (!d) return '';
        var t = new Date(String(d).replace(' ', 'T'));
        return isNaN(t) ? String(d) : t.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    }
    function typeLabel(t) { return TYPE_LABELS[t] || (t ? String(t).replace(/_/g, ' ') : ''); }

    function metaRow(icon, label, value) {
        if (!value) return '';
        return '<div class="job-meta-item"><span class="job-meta-ic" aria-hidden="true">' + icon + '</span>' +
            '<span class="job-meta-lbl">' + esc(label) + '</span><span class="job-meta-val">' + esc(value) + '</span></div>';
    }
    var IC = {
        dept: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/></svg>',
        type: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
        loc: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.3 7-11.5A7 7 0 0 0 5 9.5C5 14.7 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
        vac: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5a3.5 3.5 0 0 1 0 6.5M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/></svg>',
        pub: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 11h18"/></svg>',
        dl: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>'
    };

    function jobCard(j, i) {
        var meta =
            metaRow(IC.dept, 'Department', j.department) +
            metaRow(IC.type, 'Type', typeLabel(j.employment_type)) +
            metaRow(IC.loc, 'Location', j.location) +
            (j.vacancies ? metaRow(IC.vac, 'Vacancies', String(j.vacancies)) : '') +
            metaRow(IC.pub, 'Published', fmtDate(j.published_at)) +
            metaRow(IC.dl, 'Deadline', fmtDate(j.application_deadline));
        return '<article class="job-card reveal rise" style="--d:' + (i % 3 * 0.08) + 's" data-job="' + j.id + '">' +
            '<div class="job-card-top"><span class="job-card-dept">' + esc(j.department || 'Suvastu') + '</span>' +
            '<span class="job-card-type">' + esc(typeLabel(j.employment_type) || 'Open') + '</span></div>' +
            '<h3>' + esc(j.job_title) + '</h3>' +
            '<p class="job-card-desc">' + esc(j.short_description || '') + '</p>' +
            '<div class="job-card-meta">' + meta + '</div>' +
            '<div class="job-card-foot">' +
            '<span class="job-card-deadline">Apply by ' + esc(fmtDate(j.application_deadline)) + '</span>' +
            '<button type="button" class="btn btn-ghost btn-sm" data-view="' + j.id + '">View &amp; Apply</button>' +
            '</div></article>';
    }

    function section(title, html) {
        if (!html) return '';
        return '<section class="job-section"><h4>' + esc(title) + '</h4><div class="job-rich">' + html + '</div></section>';
    }

    function jobDetails(j) {
        var rows = [
            j.department ? ['Department', j.department] : null,
            j.employment_type ? ['Employment type', typeLabel(j.employment_type)] : null,
            j.location ? ['Location', j.location] : null,
            j.vacancies ? ['Vacancies', String(j.vacancies)] : null,
            j.salary ? ['Salary / Compensation', j.salary] : null
        ].filter(Boolean);
        var meta = '<div class="job-detail-meta">' +
            '<span>Published ' + esc(fmtDate(j.published_at)) + '</span>' +
            '<span class="job-detail-deadline">Apply by ' + esc(fmtDate(j.application_deadline)) + '</span>' +
            '</div>' +
            (rows.length ? '<dl class="job-facts">' + rows.map(function (r) {
                return '<div><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>';
            }).join('') + '</dl>' : '');
        return '<header class="job-detail-head"><p class="eyebrow"><span>( ' + esc(j.department || 'Position') + ' )</span></p>' +
            '<h2 id="jmTitle">' + esc(j.job_title) + '</h2>' + meta + '</header>' +
            section('About the role', j.full_description || '') +
            section('Responsibilities', j.responsibilities || '') +
            section('Educational requirements', j.education_requirements || '') +
            section('Experience requirements', j.experience_requirements || '') +
            section('Additional requirements', j.additional_requirements || '') +
            section('Benefits', j.benefits || '');
    }

    function applyForm(j) {
        return '<form class="apply-form" id="applyForm" novalidate>' +
            '<h3>Apply for this position</h3>' +
            '<input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">' +
            '<div class="form-row">' +
            '<div class="form-group"><label for="apName">Full name *</label><input id="apName" name="name" type="text" required maxlength="120" autocomplete="name"></div>' +
            '<div class="form-group"><label for="apEmail">Email address *</label><input id="apEmail" name="email" type="email" required maxlength="190" autocomplete="email"></div>' +
            '</div>' +
            '<div class="form-group"><label for="apPosition">Position</label>' +
            '<input id="apPosition" type="text" value="' + esc(j.job_title) + '" readonly></div>' +
            '<div class="form-group"><label for="apCv">Upload CV (PDF, max 10 MB) *</label>' +
            '<input id="apCv" name="cv" type="file" accept="application/pdf,.pdf" required>' +
            '<p class="hint">PDF only, up to 10 MB.</p><p class="err" id="apCvErr" hidden></p></div>' +
            '<button type="submit" class="btn" id="apSubmit">Submit application</button>' +
            '<p class="apply-note" id="apNote" role="status"></p>' +
            '</form>';
    }

    function openJob(j) {
        currentJob = j;
        jmBody.innerHTML = jobDetails(j);
        jmApply.innerHTML = applyForm(j);
        bindApply(j);
        if (typeof modal.showModal === 'function') modal.showModal();
        else modal.setAttribute('open', '');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        if (modal.open) modal.close();
        modal.removeAttribute('open');
        document.body.style.overflow = '';
        currentJob = null;
    }

    function bindApply(j) {
        var form = document.getElementById('applyForm');
        if (!form) return;
        var cv = document.getElementById('apCv');
        var cvErr = document.getElementById('apCvErr');
        cv.addEventListener('change', function () {
            var f = cv.files && cv.files[0];
            cvErr.hidden = true;
            if (!f) return;
            if (f.type !== 'application/pdf' && !/\.pdf$/i.test(f.name)) {
                cvErr.textContent = 'Only PDF files are accepted.';
                cvErr.hidden = false; cv.value = ''; return;
            }
            if (f.size > 10 * 1024 * 1024) {
                cvErr.textContent = 'File is larger than 10 MB.';
                cvErr.hidden = false; cv.value = ''; return;
            }
        });
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var noteEl = document.getElementById('apNote');
            var btn = document.getElementById('apSubmit');
            var f = cv.files && cv.files[0];
            noteEl.textContent = '';
            if (!form.name.value.trim() || !form.email.value.trim()) {
                noteEl.textContent = 'Please fill in your name and email.';
                return;
            }
            if (!f) { cvErr.textContent = 'Please choose your CV.'; cvErr.hidden = false; return; }
            if (f.type !== 'application/pdf' && !/\.pdf$/i.test(f.name)) {
                cvErr.textContent = 'Only PDF files are accepted.'; cvErr.hidden = false; return;
            }
            if (f.size > 10 * 1024 * 1024) {
                cvErr.textContent = 'File is larger than 10 MB.'; cvErr.hidden = false; return;
            }

            var fd = new FormData();
            fd.append('career_post_id', j.id);
            fd.append('name', form.name.value.trim());
            fd.append('email', form.email.value.trim());
            fd.append('website', form.website.value); // honeypot
            fd.append('cv', f);

            btn.disabled = true;
            btn.textContent = 'Submitting…';
            fetch(SUV.api('careers/apply.php'), { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); })
                .then(function (res) {
                    if (res.ok && res.body && res.body.success) {
                        closeModal();
                        document.getElementById('jsText').textContent =
                            'Thank you, ' + form.name.value.trim().split(' ')[0] +
                            '. Your application for “' + j.job_title + '” has been received. Our team will contact you if your profile matches.';
                        success.hidden = false;
                        if (typeof success.showModal === 'function') success.showModal();
                        else success.setAttribute('open', '');
                        document.body.style.overflow = 'hidden';
                    } else {
                        var msg = (res.body && res.body.message) || 'Submission failed. Please try again.';
                        if (res.body && res.body.errors) {
                            var first = Object.keys(res.body.errors)[0];
                            if (res.body.errors[first]) msg = res.body.errors[first];
                        }
                        noteEl.textContent = msg;
                    }
                })
                .catch(function () { noteEl.textContent = 'Could not reach the server. Please try again.'; })
                .finally(function () { btn.disabled = false; btn.textContent = 'Submit application'; });
        });
    }

    document.getElementById('jmClose').addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
    modal.addEventListener('close', function () { document.body.style.overflow = ''; });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && success && !success.hidden) { success.hidden = true; success.removeAttribute('open'); document.body.style.overflow = ''; }
    });
    document.getElementById('jsClose').addEventListener('click', function () {
        success.hidden = true; success.removeAttribute('open'); document.body.style.overflow = '';
    });
    document.getElementById('jsDone').addEventListener('click', function () {
        success.hidden = true; success.removeAttribute('open'); document.body.style.overflow = '';
    });

    grid.addEventListener('click', function (e) {
        var b = e.target.closest('[data-view]');
        if (!b || !window.__careerJobs) return;
        var j = window.__careerJobs.filter(function (x) { return String(x.id) === b.dataset.view; })[0];
        if (j) openJob(j);
    });

    function load() {
        grid.setAttribute('aria-busy', 'true');
        return fetch(SUV.api('careers/index.php'), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success || !res.data) throw new Error('API error');
                if (res.data.enabled === false) {
                    window.__careerJobs = [];
                    grid.innerHTML = '<p class="empty-state">Our career page is temporarily unavailable. Please check back soon.</p>';
                    if (note) note.textContent = '';
                    return;
                }
                var jobs = res.data.jobs || [];
                window.__careerJobs = jobs;
                grid.innerHTML = jobs.length
                    ? jobs.map(jobCard).join('')
                    : '<p class="empty-state">There are no open positions right now. Please check back soon.</p>';
                if (note) note.textContent = jobs.length ? jobs.length + (jobs.length === 1 ? ' open position' : ' open positions') : '';
                if (window.SuvastuReveal) window.SuvastuReveal(grid);
            })
            .catch(function () {
                grid.innerHTML = '<p class="empty-state">Could not load openings. Please try again later.</p>';
            })
            .finally(function () { grid.removeAttribute('aria-busy'); });
    }

    load();
})();
