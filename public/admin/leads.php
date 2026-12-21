<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Leads CRM';
$statuses = LeadRepository::STATUSES;
$sources = LeadRepository::SOURCES;
$admins = Database::all("SELECT id, name FROM admins WHERE status = 'active' ORDER BY name");
include __DIR__ . '/../includes/admin-header.php';
?>
<h1>Leads CRM</h1>

<div class="card">
    <div class="toolbar">
        <input type="search" id="fQ" placeholder="Search name / phone / email…" style="min-width:220px">
        <select id="fStatus"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"><?= e(LeadRepository::statusLabel($s)) ?></option><?php endforeach; ?></select>
        <select id="fSource"><option value="">All sources</option><?php foreach ($sources as $s): ?><option value="<?= $s ?>"><?= e(ucfirst(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?></select>
        <select id="fAssigned"><option value="">Anyone</option><option value="me">Assigned to me</option><?php foreach ($admins as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select>
        <span class="spacer"></span>
        <button class="btn btn-outline btn-sm" id="exportBtn">Export CSV</button>
        <button class="btn btn-primary btn-sm" id="newLeadBtn">+ New Lead</button>
    </div>
    <table class="data" id="leadsTable">
        <thead><tr><th>Date</th><th>Name</th><th>Phone</th><th>Interest</th><th>Project</th><th>Source</th><th>Status</th><th>Assignee</th></tr></thead>
        <tbody><tr><td colspan="8" class="muted">Loading…</td></tr></tbody>
    </table>
    <div class="pager" id="leadsPager"></div>
</div>

<div class="card" id="leadCard" style="display:none">
    <h3>Lead #<span id="ldId"></span> — <span id="ldName"></span></h3>
    <div id="ldMeta" class="muted" style="margin-bottom:1rem"></div>
    <div class="toolbar">
        <select id="ldStatus"><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"><?= e(LeadRepository::statusLabel($s)) ?></option><?php endforeach; ?></select>
        <select id="ldAssign"><option value="">Unassigned</option><?php foreach ($admins as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select>
        <input type="datetime-local" id="ldFollowup" title="Follow-up date">
        <button class="btn btn-primary btn-sm" id="ldFollowupBtn">Schedule follow-up</button>
    </div>
    <div id="ldFollowups" style="margin:.75rem 0"></div>
    <form id="ldNoteForm" class="toolbar">
        <input type="text" id="ldNote" placeholder="Add a note…" style="flex:1;min-width:200px" maxlength="5000">
        <button class="btn btn-outline btn-sm" type="submit">Add note</button>
    </form>
    <div id="ldNotes"></div>
</div>

<div class="card" id="newLeadCard" style="display:none">
    <h3>New Lead (manual entry)</h3>
    <form id="newLeadForm">
        <div class="form-row">
            <div class="form-group"><label>Name *</label><input id="nlName" required maxlength="120"></div>
            <div class="form-group"><label>Phone *</label><input id="nlPhone" required maxlength="40"></div>
        </div>
        <div class="form-group"><label>Email</label><input id="nlEmail" type="email" maxlength="190"></div>
        <div class="form-row">
            <div class="form-group"><label>Interest</label><select id="nlInterest"><option value="">—</option><option value="buy">Buying</option><option value="office">Commercial</option><option value="landowner">Landowner</option><option value="other">Other</option></select></div>
            <div class="form-group"><label>Assign to</label><select id="nlAssign"><option value="">—</option><?php foreach ($admins as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label>Message</label><textarea id="nlMessage" rows="3" maxlength="3000"></textarea></div>
        <button class="btn btn-primary" type="submit">Create Lead</button>
        <button class="btn btn-outline" type="button" id="nlCancel">Cancel</button>
    </form>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var tbody = document.querySelector('#leadsTable tbody');
    var pager = document.getElementById('leadsPager');
    var state = { status: '', source: '', q: '', assigned: '', page: 1 };
    var currentLead = 0;

    function qs() {
        var q = new URLSearchParams({ page: state.page, per_page: 20 });
        if (state.status) q.set('status', state.status);
        if (state.source) q.set('source', state.source);
        if (state.q) q.set('q', state.q);
        if (state.assigned) q.set('assigned', state.assigned);
        return q.toString();
    }

    function load() {
        Admin.api('admin/leads?' + qs()).then(function (res) {
            if (!res.ok || !res.body.success) { tbody.innerHTML = '<tr><td colspan="8">Failed to load.</td></tr>'; return; }
            var rows = res.body.items || [];
            var p = res.body;
            if (!rows.length) { tbody.innerHTML = '<tr><td colspan="8" class="muted">No leads found.</td></tr>'; }
            else tbody.innerHTML = rows.map(function (l) {
                return '<tr style="cursor:pointer" data-id="' + l.id + '">' +
                    '<td class="muted">' + Admin.esc((l.created_at || '').slice(0, 10)) + '</td>' +
                    '<td><strong>' + Admin.esc(l.full_name) + '</strong></td>' +
                    '<td>' + Admin.esc(l.phone) + '</td>' +
                    '<td>' + Admin.esc(l.interest || '—') + '</td>' +
                    '<td>' + Admin.esc(l.project_name || l.project_slug || '—') + '</td>' +
                    '<td>' + Admin.esc(l.source) + '</td>' +
                    '<td><span class="badge-status badge-' + Admin.esc(l.lead_status) + '">' + Admin.esc(l.lead_status) + '</span></td>' +
                    '<td>' + Admin.esc(l.assignee_name || '—') + '</td></tr>';
            }).join('');
            var pages = Math.ceil(p.total / p.per_page);
            pager.innerHTML = pages > 1 ? Array.from({length: pages}, function (_, i) {
                return '<button class="btn btn-sm ' + (i + 1 === p.page ? 'btn-primary' : 'btn-outline') + ' pg" data-p="' + (i + 1) + '">' + (i + 1) + '</button>';
            }).join(' ') : '';
            pager.querySelectorAll('.pg').forEach(function (b) { b.onclick = function () { state.page = +b.dataset.p; load(); }; });
            tbody.querySelectorAll('tr[data-id]').forEach(function (tr) {
                tr.onclick = function () { openLead(+tr.dataset.id); };
            });
        });
    }

    function openLead(id) {
        currentLead = id;
        Admin.api('admin/leads/item.php?id=' + id).then(function (res) {
            if (!res.ok || !res.body.success) return;
            var l = res.body.lead;
            document.getElementById('leadCard').style.display = 'block';
            document.getElementById('ldId').textContent = l.id;
            document.getElementById('ldName').textContent = l.full_name;
            document.getElementById('ldMeta').innerHTML =
                'Phone: ' + Admin.esc(l.phone) + ' · Email: ' + Admin.esc(l.email || '—') +
                ' · Interest: ' + Admin.esc(l.interest || '—') +
                ' · Project: ' + Admin.esc(l.project_name || l.project_slug || '—') +
                ' · Source: ' + Admin.esc(l.source) +
                (l.utm_source ? ' · UTM: ' + Admin.esc([l.utm_source, l.utm_medium, l.utm_campaign].filter(Boolean).join('/')) : '') +
                (l.landing_page ? '<br>Landing: ' + Admin.esc(l.landing_page) : '') +
                (l.message ? '<br><em>' + Admin.esc(l.message) + '</em>' : '');
            document.getElementById('ldStatus').value = l.lead_status;
            document.getElementById('ldAssign').value = l.assigned_to || '';
            document.getElementById('ldNotes').innerHTML = (l.notes || []).map(function (n) {
                return '<div style="border-left:3px solid var(--line);padding:.4rem .8rem;margin:.4rem 0;font-size:.9rem">' +
                    Admin.esc(n.note) + '<br><span class="muted">' + Admin.esc(n.admin_name || '') + ' · ' + Admin.esc((n.created_at || '').slice(0, 16)) + '</span></div>';
            }).join('') || '<p class="muted">No notes yet.</p>';
            document.getElementById('ldFollowups').innerHTML = (l.followups || []).map(function (f) {
                return '<div style="font-size:.85rem">' + (f.done_at ? '✓ ' : '⏰ ') + Admin.esc(f.followup_at || 'unscheduled') +
                    (f.note ? ' — ' + Admin.esc(f.note) : '') + ' <span class="muted">(' + Admin.esc(f.admin_name || '') + ')</span>' +
                    (!f.done_at ? ' <button class="btn btn-sm btn-outline" data-fu="' + f.id + '">Done</button>' : '') + '</div>';
            }).join('');
            document.getElementById('ldFollowups').querySelectorAll('[data-fu]').forEach(function (b) {
                b.onclick = function () {
                    Admin.api('admin/leads/followup-done.php', { method: 'POST', body: { id: +b.dataset.fu } }).then(function () { openLead(id); });
                };
            });
            document.getElementById('leadCard').scrollIntoView({ behavior: 'smooth' });
        });
    }

    document.getElementById('ldStatus').onchange = function () {
        Admin.api('admin/leads/item.php?id=' + currentLead, { method: 'PATCH', body: { lead_status: this.value } }).then(load);
    };
    document.getElementById('ldAssign').onchange = function () {
        Admin.api('admin/leads/item.php?id=' + currentLead, { method: 'PATCH', body: { assigned_to: this.value || 0 } }).then(load);
    };
    document.getElementById('ldNoteForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var n = document.getElementById('ldNote');
        if (!n.value.trim()) return;
        Admin.api('admin/leads/note.php', { method: 'POST', body: { lead_id: currentLead, note: n.value } }).then(function () { n.value = ''; openLead(currentLead); });
    });
    document.getElementById('ldFollowupBtn').onclick = function () {
        var at = document.getElementById('ldFollowup').value;
        Admin.api('admin/leads/followup.php', { method: 'POST', body: { lead_id: currentLead, followup_at: at || null } }).then(function () { openLead(currentLead); });
    };

    ['fQ', 'fStatus', 'fSource', 'fAssigned'].forEach(function (id) {
        var el = document.getElementById(id);
        el.onchange = el.oninput = function () {
            state.q = document.getElementById('fQ').value.trim();
            state.status = document.getElementById('fStatus').value;
            state.source = document.getElementById('fSource').value;
            var a = document.getElementById('fAssigned').value;
            state.assigned = a === 'me' ? 'me' : a;
            state.page = 1; load();
        };
    });
    // "me" filter needs server support — map to current admin id if provided
    document.getElementById('fAssigned').addEventListener('change', function () {
        if (this.value === 'me' && window.SUVASTU && SUVASTU.adminId) { state.assigned = SUVASTU.adminId; load(); }
    });

    document.getElementById('exportBtn').onclick = function () {
        var q = new URLSearchParams();
        if (state.status) q.set('status', state.status);
        if (state.source) q.set('source', state.source);
        if (state.q) q.set('q', state.q);
        location.href = window.SUVASTU.api + 'admin/leads/export.php' + (q.toString() ? '?' + q : '');
    };

    document.getElementById('newLeadBtn').onclick = function () {
        var c = document.getElementById('newLeadCard');
        c.style.display = c.style.display === 'none' ? 'block' : 'none';
    };
    document.getElementById('nlCancel').onclick = function () {
        document.getElementById('newLeadCard').style.display = 'none';
    };
    document.getElementById('newLeadForm').addEventListener('submit', function (e) {
        e.preventDefault();
        Admin.api('admin/leads', { method: 'POST', body: {
            full_name: document.getElementById('nlName').value,
            phone: document.getElementById('nlPhone').value,
            email: document.getElementById('nlEmail').value || null,
            interest: document.getElementById('nlInterest').value || null,
            message: document.getElementById('nlMessage').value || null,
            assigned_to: document.getElementById('nlAssign').value || 0
        }}).then(function (res) {
            alert(res.body.message || 'Done.');
            if (res.ok) { document.getElementById('newLeadCard').style.display = 'none'; document.getElementById('newLeadForm').reset(); load(); }
        });
    });

    load();
})();
</script>
