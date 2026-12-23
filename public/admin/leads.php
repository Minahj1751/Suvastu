<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Leads CRM';
$statuses = LeadRepository::STATUSES;
$sources = LeadRepository::SOURCES;
$admins = Database::all("SELECT id, name FROM admins WHERE status = 'active' ORDER BY name");
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head"><div><h1>Leads CRM</h1></div>
    <div class="actions"><button type="button" class="btn btn-outline" id="exportBtn">Export CSV</button><button type="button" class="btn" id="newLeadBtn">+ New Lead</button></div></div>

<div class="card" id="newLeadCard" hidden>
    <h3>New Lead (manual entry)</h3>
    <form id="newLeadForm" novalidate>
        <div class="form-row">
            <div class="form-group"><label for="nlName">Name *</label><input id="nlName" required maxlength="120"></div>
            <div class="form-group"><label for="nlPhone">Phone *</label><input id="nlPhone" required maxlength="40"></div>
        </div>
        <div class="form-group"><label for="nlEmail">Email</label><input id="nlEmail" type="email" maxlength="190"></div>
        <div class="form-row">
            <div class="form-group"><label for="nlInterest">Interest</label><select id="nlInterest"><option value="">—</option><option value="buy">Buying</option><option value="office">Commercial</option><option value="landowner">Landowner</option><option value="other">Other</option></select></div>
            <div class="form-group"><label for="nlAssign">Assign to</label><select id="nlAssign"><option value="">—</option><?php foreach ($admins as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label for="nlMessage">Message</label><textarea id="nlMessage" rows="3" maxlength="3000"></textarea></div>
        <button class="btn" type="submit">Create Lead</button>
        <button class="btn btn-outline" type="button" id="nlCancel">Cancel</button>
    </form>
</div>

<div class="card flush">
    <div class="toolbar">
        <input type="search" id="fQ" placeholder="Search name / phone / email…" aria-label="Search leads">
        <select id="fStatus" aria-label="Status"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"><?= e(LeadRepository::statusLabel($s)) ?></option><?php endforeach; ?></select>
        <select id="fSource" aria-label="Source"><option value="">All sources</option><?php foreach ($sources as $s): ?><option value="<?= $s ?>"><?= e(ucfirst(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?></select>
        <select id="fAssigned" aria-label="Assignee"><option value="">Anyone</option><option value="me">Assigned to me</option><?php foreach ($admins as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="table-wrap"><table class="data" id="leadsTable">
        <thead><tr><th>Date</th><th>Name</th><th>Phone</th><th>Interest</th><th>Project</th><th>Source</th><th>Status</th><th>Assignee</th></tr></thead>
        <tbody><tr><td colspan="8" class="muted">Loading…</td></tr></tbody>
    </table></div>
    <div class="pager" id="leadsPager"></div>
</div>

<div class="card" id="leadCard" hidden>
    <div class="card-head"><h3>Lead #<span id="ldId"></span> — <span id="ldName"></span></h3><button type="button" class="btn btn-outline btn-sm" id="ldClose">Close</button></div>
    <div class="split">
        <table class="kv"><tbody id="ldMeta"></tbody></table>
        <div>
            <div class="form-group"><label for="ldStatus">Status</label>
                <select id="ldStatus"><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"><?= e(LeadRepository::statusLabel($s)) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="ldAssign">Assignee</label>
                <select id="ldAssign"><option value="">Unassigned</option><?php foreach ($admins as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="ldFollowup">Follow-up date</label>
                <input type="datetime-local" id="ldFollowup"></div>
            <div class="form-group"><label for="ldFollowupNote">Follow-up note</label><input type="text" id="ldFollowupNote" maxlength="500" placeholder="Optional"></div>
            <button type="button" class="btn btn-outline" id="ldFollowupBtn">Schedule follow-up</button>
        </div>
    </div>
    <h4>Follow-ups</h4>
    <div id="ldFollowups"></div>
    <h4>Notes</h4>
    <form id="ldNoteForm" class="toolbar">
        <input type="text" id="ldNote" placeholder="Add a note…" aria-label="Add a note" style="flex:1;min-width:200px" maxlength="5000">
        <button class="btn btn-outline" type="submit">Add note</button>
    </form>
    <div id="ldNotes"></div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = Admin.esc;
    var STATUS = <?= json_encode(array_combine($statuses, array_map([LeadRepository::class, 'statusLabel'], $statuses))) ?>;
    var tbody = document.querySelector('#leadsTable tbody');
    var state = { status: '', source: '', q: '', assigned: '', page: 1 };
    var current = 0;
    var words = function (v) { v = String(v || '').replace(/_/g, ' '); return v ? v.charAt(0).toUpperCase() + v.slice(1) : '—'; };
    var badge = function (s) { return '<span class="badge-status badge-' + esc(s) + '">' + esc(STATUS[s] || s) + '</span>'; };

    function filters() {
        var q = new URLSearchParams();
        ['status', 'source', 'q', 'assigned'].forEach(function (k) { if (state[k]) q.set(k, state[k]); });
        return q;
    }

    function load() {
        var q = filters();
        q.set('page', state.page);
        q.set('per_page', 20);
        return Admin.api('admin/leads/index.php?' + q).then(function (res) {
            if (!res.ok) { tbody.innerHTML = Admin.row(8, res.body.message || 'Failed to load.'); return; }
            var d = res.body.data;
            tbody.innerHTML = d.items.length ? d.items.map(function (l) {
                return '<tr data-id="' + l.id + '"' + (l.id === current ? ' class="is-open"' : '') + '>' +
                    '<td data-label="Date" class="muted nowrap">' + esc((l.created_at || '').slice(0, 10)) + '</td>' +
                    '<td data-label="Name"><strong>' + esc(l.full_name) + '</strong></td>' +
                    '<td data-label="Phone" class="nowrap">' + esc(l.phone) + '</td>' +
                    '<td data-label="Interest">' + esc(words(l.interest)) + '</td>' +
                    '<td data-label="Project">' + esc(l.project_name || l.project_slug || '—') + '</td>' +
                    '<td data-label="Source">' + esc(words(l.source)) + '</td>' +
                    '<td data-label="Status">' + badge(l.lead_status) + '</td>' +
                    '<td data-label="Assignee">' + esc(l.assignee_name || '—') + '</td></tr>';
            }).join('') : Admin.row(8, 'No leads found.');
            tbody.querySelectorAll('tr[data-id]').forEach(function (tr) {
                tr.tabIndex = 0;
                tr.onclick = function () { openLead(+tr.dataset.id, true); };
                tr.onkeydown = function (e) { if (e.key === 'Enter') openLead(+tr.dataset.id, true); };
            });
            Admin.pager($('leadsPager'), d, function (p) { state.page = p; load(); });
        });
    }

    function openLead(id, scroll) {
        current = id;
        return Admin.api('admin/leads/item.php?id=' + id).then(function (res) {
            if (!res.ok) { Admin.report(res); return; }
            var l = res.body.data.lead;
            $('leadCard').hidden = false;
            $('ldId').textContent = l.id;
            $('ldName').textContent = l.full_name;
            var tel = String(l.phone || '').replace(/[^0-9+]/g, '');
            var utm = [l.utm_source, l.utm_medium, l.utm_campaign].filter(Boolean).join(' / ');
            $('ldMeta').innerHTML = [
                ['Phone', '<a href="tel:' + esc(tel) + '">' + esc(l.phone) + '</a>'],
                ['Email', l.email ? '<a href="mailto:' + esc(l.email) + '">' + esc(l.email) + '</a>' : '—'],
                ['Interest', esc(words(l.interest))],
                ['Project', esc(l.project_name || l.project_slug || '—')],
                ['Message', l.message ? esc(l.message).replace(/\n/g, '<br>') : '—'],
                ['Source', esc(words(l.source))],
                utm ? ['Campaign', esc(utm)] : null,
                l.landing_page ? ['Page', esc(l.landing_page)] : null,
                ['Received', esc((l.created_at || '').slice(0, 16))]
            ].filter(Boolean).map(function (r) { return '<tr><th>' + r[0] + '</th><td>' + r[1] + '</td></tr>'; }).join('');
            $('ldStatus').value = l.lead_status;
            $('ldAssign').value = l.assigned_to || '';
            $('ldNotes').innerHTML = (l.notes || []).map(function (n) {
                return '<div class="note">' + esc(n.note) + '<span class="muted">' + esc(n.admin_name || '') + ', ' + esc((n.created_at || '').slice(0, 16)) + '</span></div>';
            }).join('') || '<p class="muted">No notes yet.</p>';
            $('ldFollowups').innerHTML = (l.followups || []).map(function (f) {
                return '<div class="note"><div class="actions" style="justify-content:space-between"><span><strong>' + esc((f.followup_at || 'No date set').slice(0, 16)) + '</strong>' + (f.note ? ' — ' + esc(f.note) : '') + '</span>' +
                    (f.done_at ? '<span class="badge-status badge-completed">Done</span>' : '<button type="button" class="btn btn-sm btn-outline" data-fu="' + f.id + '">Mark done</button>') +
                    '</div><span class="muted">' + esc(f.admin_name || '') + '</span></div>';
            }).join('') || '<p class="muted">No follow-ups scheduled.</p>';
            tbody.querySelectorAll('tr[data-id]').forEach(function (tr) { tr.classList.toggle('is-open', +tr.dataset.id === id); });
            if (scroll) $('leadCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }
    function after(res) { if (Admin.report(res)) { openLead(current); load(); } }

    $('ldClose').onclick = function () { $('leadCard').hidden = true; current = 0; load(); };
    $('ldFollowups').addEventListener('click', function (e) {
        var b = e.target.closest('[data-fu]');
        if (b) Admin.busy(b, Admin.api('admin/leads/followup-done.php', { method: 'POST', body: { id: +b.dataset.fu } })).then(after);
    });
    $('ldStatus').onchange = function () {
        Admin.api('admin/leads/item.php?id=' + current, { method: 'PATCH', body: { lead_status: this.value } }).then(after);
    };
    $('ldAssign').onchange = function () {
        Admin.api('admin/leads/item.php?id=' + current, { method: 'PATCH', body: { assigned_to: +this.value || 0 } }).then(after);
    };
    $('ldNoteForm').addEventListener('submit', function (e) {
        e.preventDefault();
        if (!$('ldNote').value.trim()) return;
        Admin.busy(e.submitter, Admin.api('admin/leads/note.php', { method: 'POST', body: { lead_id: current, note: $('ldNote').value } })).then(function (res) { if (res.ok) $('ldNote').value = ''; after(res); });
    });
    $('ldFollowupBtn').onclick = function () {
        if (!$('ldFollowup').value) { Admin.toast('Choose a follow-up date first.', false); $('ldFollowup').focus(); return; }
        Admin.busy(this, Admin.api('admin/leads/followup.php', { method: 'POST', body: { lead_id: current, followup_at: $('ldFollowup').value, note: $('ldFollowupNote').value || null } })).then(function (res) {
            if (res.ok) { $('ldFollowup').value = ''; $('ldFollowupNote').value = ''; }
            after(res);
        });
    };

    var refilter = Admin.debounce(function () {
        state.q = $('fQ').value.trim();
        state.status = $('fStatus').value;
        state.source = $('fSource').value;
        state.assigned = $('fAssigned').value;
        state.page = 1;
        load();
    }, 250);
    ['fQ', 'fStatus', 'fSource', 'fAssigned'].forEach(function (id) { $(id).addEventListener('input', refilter); });

    $('exportBtn').onclick = function () {
        var q = filters().toString();
        location.href = window.SUVASTU.api + 'admin/leads/export.php' + (q ? '?' + q : '');
    };

    $('newLeadBtn').onclick = function () { $('newLeadCard').hidden = !$('newLeadCard').hidden; if (!$('newLeadCard').hidden) $('nlName').focus(); };
    $('nlCancel').onclick = function () { $('newLeadCard').hidden = true; };
    $('newLeadForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var map = { full_name: 'nlName', phone: 'nlPhone', email: 'nlEmail' };
        Admin.clearErrors(map);
        Admin.busy(e.submitter, Admin.api('admin/leads/index.php', { method: 'POST', body: {
            full_name: $('nlName').value, phone: $('nlPhone').value, email: $('nlEmail').value || null,
            interest: $('nlInterest').value || null, message: $('nlMessage').value || null, assigned_to: +$('nlAssign').value || 0
        } })).then(function (res) {
            if (!res.ok && res.body.errors) { Admin.fieldErrors(map, res.body.errors); return; }
            if (Admin.report(res)) { $('newLeadCard').hidden = true; $('newLeadForm').reset(); state.page = 1; load(); }
        });
    });

    load();
})();
</script>
