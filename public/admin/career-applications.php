<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Job Applications';
$stats = CareerRepository::stats();
$prePost = (int)($_GET['post_id'] ?? 0);
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head">
    <div><h1>Job Applications</h1></div>
    <div class="actions">
        <a href="<?= url('admin/careers.php') ?>" class="btn btn-outline">Career Management</a>
    </div>
</div>

<div class="card">
    <div class="stat-grid">
        <div class="stat-card"><div class="num"><?= (int)$stats['applications'] ?></div><div class="lbl">Total applications</div></div>
        <div class="stat-card"><div class="num"><?= (int)$stats['new_applications'] ?></div><div class="lbl">New</div></div>
        <div class="stat-card"><div class="num"><?= (int)$stats['open_posts'] ?> / <?= (int)$stats['posts'] ?></div><div class="lbl">Open positions</div></div>
        <div class="stat-card"><div class="num"><?= (int)$stats['failed_emails'] ?></div><div class="lbl">Failed emails</div></div>
    </div>
</div>

<div class="card flush">
    <div class="toolbar">
        <input type="search" id="fQ" placeholder="Search name / email…" maxlength="120" aria-label="Search applications">
        <select id="fPost" aria-label="Position"><option value="">All positions</option></select>
        <select id="fStatus" aria-label="Application status">
            <option value="">All statuses</option>
            <option value="new">New</option><option value="under_review">Under Review</option>
            <option value="shortlisted">Shortlisted</option><option value="rejected">Rejected</option>
            <option value="hired">Hired</option>
        </select>
        <select id="fEmail" aria-label="Email status">
            <option value="">Any email status</option>
            <option value="sent">Email sent</option><option value="failed">Email failed</option>
            <option value="pending">Email pending</option>
        </select>
        <input type="date" id="fFrom" aria-label="From date">
        <input type="date" id="fTo" aria-label="To date">
        <span class="spacer"></span>
        <button type="button" class="btn btn-outline btn-sm" id="zipFiltered">Download filtered (ZIP)</button>
        <button type="button" class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
    </div>
    <div class="toolbar" style="border-top:1px solid var(--line)">
        <label style="display:flex;align-items:center;gap:8px;font-size:.875rem"><input type="checkbox" id="selAll"> Select all on this page</label>
        <button type="button" class="btn btn-outline btn-sm" id="zipSelected" disabled>Download selected (ZIP)</button>
        <span class="muted" id="selCount"></span>
    </div>
    <div class="table-wrap">
    <table class="data" id="appsTable">
        <thead><tr><th></th><th>Candidate</th><th>Email</th><th>Position</th><th>Applied</th><th>CV</th><th>Email</th><th>Status</th></tr></thead>
        <tbody></tbody>
    </table>
    </div>
    <div class="pager" id="appsPager"></div>
</div>

<div class="card" id="appCard" hidden>
    <div class="card-head"><h3>Application #<span id="adId"></span> — <span id="adName"></span></h3><button type="button" class="btn btn-outline btn-sm" id="adClose">Close</button></div>
    <div class="split">
        <table class="kv"><tbody id="adMeta"></tbody></table>
        <div>
            <div class="form-group"><label for="adStatus">Application status</label>
                <select id="adStatus">
                    <option value="new">New</option><option value="under_review">Under Review</option>
                    <option value="shortlisted">Shortlisted</option><option value="rejected">Rejected</option>
                    <option value="hired">Hired</option>
                </select></div>
            <div class="actions" style="margin-top:10px">
                <a class="btn btn-outline btn-sm" id="adViewCv" href="#" target="_blank" rel="noopener">View CV</a>
                <a class="btn btn-outline btn-sm" id="adDlCv" href="#">Download CV</a>
                <button type="button" class="btn btn-outline btn-sm" id="adResend" hidden>Resend email</button>
            </div>
            <p class="hint" id="adEmailInfo"></p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = Admin.esc;
    var tbody = document.querySelector('#appsTable tbody');
    var state = { q: '', post_id: <?= $prePost ?: 0 ?>, status: '', email_status: '', from: '', to: '', page: 1 };
    var posts = [];
    var selected = {};

    var APP_BADGE = { new: 'badge-new', under_review: 'badge-contacted', shortlisted: 'badge-in_progress', rejected: 'badge-lost', hired: 'badge-completed' };
    var APP_LABEL = { new: 'New', under_review: 'Under Review', shortlisted: 'Shortlisted', rejected: 'Rejected', hired: 'Hired' };
    var EM_BADGE = { sent: 'badge-active', failed: 'badge-suspended', pending: 'badge-draft' };
    function fmtDate(dt) { return dt ? String(dt).slice(0, 16).replace('T', ' ') : '—'; }

    function filters() {
        var q = new URLSearchParams();
        ['post_id', 'status', 'email_status', 'from', 'to', 'q'].forEach(function (k) { if (state[k]) q.set(k, state[k]); });
        return q;
    }

    function load() {
        var q = filters();
        q.set('page', state.page); q.set('per_page', 20);
        return Admin.api('admin/career/applications/index.php?' + q).then(function (res) {
            if (!res.ok) { tbody.innerHTML = Admin.row(8, res.body.message || 'Failed to load.'); return; }
            var d = res.body.data;
            posts = d.posts || posts;
            fillPosts();
            tbody.innerHTML = d.applications.length ? d.applications.map(function (a) {
                return '<tr data-id="' + a.id + '">' +
                    '<td data-label=""><input type="checkbox" data-sel="' + a.id + '"' + (selected[a.id] ? ' checked' : '') + ' aria-label="Select application"></td>' +
                    '<td data-label="Candidate"><strong>' + esc(a.candidate_name || a.full_name || '—') + '</strong></td>' +
                    '<td data-label="Email">' + esc(a.candidate_email || a.email || '—') + '</td>' +
                    '<td data-label="Position">' + esc(a.job_title || '—') + '</td>' +
                    '<td data-label="Applied" class="nowrap muted">' + esc(fmtDate(a.created_at)) + '</td>' +
                    '<td data-label="CV"><div class="actions" style="flex-wrap:nowrap">' +
                        '<a class="btn btn-sm btn-outline" href="' + window.SUVASTU.api + 'admin/career/applications/cv.php?id=' + a.id + '" target="_blank" rel="noopener">View</a>' +
                        '<a class="btn btn-sm btn-outline" href="' + window.SUVASTU.api + 'admin/career/applications/cv.php?id=' + a.id + '&dl=1">CV</a></div></td>' +
                    '<td data-label="Email"><span class="badge-status ' + (EM_BADGE[a.email_delivery_status] || 'badge-draft') + '">' + esc(a.email_delivery_status || 'pending') + '</span></td>' +
                    '<td data-label="Status"><select class="app-status" data-id="' + a.id + '">' +
                        Object.keys(APP_LABEL).map(function (s) {
                            return '<option value="' + s + '"' + ((a.application_status || a.status) === s ? ' selected' : '') + '>' + APP_LABEL[s] + '</option>';
                        }).join('') + '</select></td></tr>';
            }).join('') : Admin.row(8, 'No applications match the current filters.');
            tbody.querySelectorAll('tr[data-id]').forEach(function (tr) {
                tr.tabIndex = 0;
                tr.onclick = function (e) {
                    if (e.target.closest('a,button,select,input')) return;
                    openApp(+tr.dataset.id, true);
                };
                tr.onkeydown = function (e) { if (e.key === 'Enter' && !e.target.closest('a,button,select,input')) openApp(+tr.dataset.id, true); };
            });
            updateSelUI();
            Admin.pager($('appsPager'), d, function (p) { state.page = p; load(); });
        });
    }

    function fillPosts() {
        var keep = $('fPost').value;
        $('fPost').innerHTML = '<option value="">All positions</option>' + posts.map(function (p) {
            return '<option value="' + p.id + '">' + esc(p.job_title) + '</option>';
        }).join('');
        $('fPost').value = keep || (state.post_id ? String(state.post_id) : '');
    }

    /* ---- Detail panel ---- */
    var current = 0;
    function openApp(id, scroll) {
        current = id;
        return Admin.api('admin/career/applications/item.php?id=' + id).then(function (res) {
            if (!res.ok) { Admin.report(res); return; }
            var a = res.body.data.application;
            $('appCard').hidden = false;
            $('adId').textContent = a.id;
            $('adName').textContent = a.candidate_name || a.full_name || '';
            $('adMeta').innerHTML = [
                ['Candidate', esc(a.candidate_name || a.full_name || '—')],
                ['Email', a.candidate_email || a.email ? '<a href="mailto:' + esc(a.candidate_email || a.email) + '">' + esc(a.candidate_email || a.email) + '</a>' : '—'],
                ['Position', esc(a.job_title || '—')],
                ['Applied', esc(fmtDate(a.created_at))],
                ['CV file', esc(a.cv_file_name || '—')],
                ['Notification email', esc(a.application_email || '—') + ' — ' + esc(a.email_delivery_status || 'pending') + (a.email_sent_at ? ' at ' + esc(String(a.email_sent_at).slice(0, 16)) : '')],
                a.email_last_error ? ['Email error', esc(a.email_last_error)] : null
            ].filter(Boolean).map(function (r) { return '<tr><th>' + r[0] + '</th><td>' + r[1] + '</td></tr>'; }).join('');
            $('adStatus').value = a.application_status || a.status || 'new';
            $('adViewCv').href = window.SUVASTU.api + 'admin/career/applications/cv.php?id=' + a.id;
            $('adDlCv').href = window.SUVASTU.api + 'admin/career/applications/cv.php?id=' + a.id + '&dl=1';
            $('adResend').hidden = a.email_delivery_status !== 'failed';
            $('adEmailInfo').textContent = a.cv_storage_path ? '' : 'CV file is missing on the server.';
            if (scroll) $('appCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }
    $('adClose').onclick = function () { $('appCard').hidden = true; current = 0; load(); };
    $('adStatus').onchange = function () {
        Admin.api('admin/career/applications/item.php?id=' + current, { method: 'PATCH', body: { application_status: this.value } })
            .then(function (res) { if (Admin.report(res)) { openApp(current); load(); } });
    };
    $('adResend').onclick = function () {
        Admin.busy(this, Admin.api('admin/career/applications/resend.php', { method: 'POST', body: { id: current } }))
            .then(function (res) { Admin.report(res); openApp(current); load(); });
    };
    tbody.addEventListener('change', function (e) {
        var s = e.target.closest('select.app-status');
        if (s) {
            Admin.api('admin/career/applications/item.php?id=' + s.dataset.id, { method: 'PATCH', body: { application_status: s.value } })
                .then(function (res) { Admin.report(res); });
        }
        var c = e.target.closest('input[data-sel]');
        if (c) { selected[+c.dataset.sel] = c.checked; updateSelUI(); }
    });

    /* ---- Selection & ZIP downloads ---- */
    function updateSelUI() {
        var n = Object.keys(selected).filter(function (k) { return selected[k]; }).length;
        $('selCount').textContent = n ? n + ' selected' : '';
        $('zipSelected').disabled = n === 0;
        var all = document.querySelectorAll('input[data-sel]');
        $('selAll').checked = all.length > 0 && Array.prototype.every.call(all, function (c) { return selected[+c.dataset.sel]; });
    }
    $('selAll').onchange = function () {
        document.querySelectorAll('input[data-sel]').forEach(function (c) { selected[+c.dataset.sel] = $('selAll').checked; c.checked = $('selAll').checked; });
        updateSelUI();
    };
    $('zipSelected').onclick = function () {
        var ids = Object.keys(selected).filter(function (k) { return selected[k]; });
        if (!ids.length) return;
        location.href = window.SUVASTU.api + 'admin/career/applications/cv-zip.php?ids=' + ids.join(',');
    };
    $('zipFiltered').onclick = function () {
        var q = filters().toString();
        location.href = window.SUVASTU.api + 'admin/career/applications/cv-zip.php' + (q ? '?' + q : '');
    };

    var refilter = Admin.debounce(function () {
        state.q = $('fQ').value.trim(); state.status = $('fStatus').value; state.email_status = $('fEmail').value;
        state.from = $('fFrom').value; state.to = $('fTo').value;
        state.post_id = +$('fPost').value || 0; state.page = 1; load();
    }, 300);
    ['fQ', 'fStatus', 'fEmail', 'fFrom', 'fTo', 'fPost'].forEach(function (id) { $(id).addEventListener('input', refilter); $(id).addEventListener('change', refilter); });
    $('reloadBtn').onclick = function () { Admin.busy(this, load()); };

    load();
})();
</script>
