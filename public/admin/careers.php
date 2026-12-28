<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER], false);
$pageTitle = 'Career Management';
$editId = (int)($_GET['edit'] ?? 0);
$enabled = CareerRepository::enabled();
$typeOptions = ['' => '— Select —', 'full_time' => 'Full-time', 'part_time' => 'Part-time', 'contractual' => 'Contractual', 'internship' => 'Internship', 'temporary' => 'Temporary'];
$deptOptions = CareerRepository::departments();
include __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-head">
    <div><h1>Career Management</h1></div>
    <div class="actions">
        <a href="<?= url('admin/career-applications.php') ?>" class="btn btn-outline">Job Applications</a>
        <button type="button" class="btn" id="newBtn">+ New Job Post</button>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>Career Page</h3></div>
    <p class="muted" style="margin-bottom:14px">Controls whether the public <a href="<?= url('career') ?>" target="_blank" rel="noopener">Career page</a> and its navbar link are visible. Job posts and applications are kept when disabled.</p>
    <div class="actions">
        <button type="button" class="btn <?= $enabled ? 'btn-outline' : '' ?>" id="careerToggle"><?= $enabled ? 'Disable Career Page' : 'Enable Career Page' ?></button>
        <span class="badge-status <?= $enabled ? 'badge-active' : 'badge-suspended' ?>" id="careerState"><?= $enabled ? 'Enabled' : 'Disabled' ?></span>
    </div>
</div>

<div class="card" id="formCard" hidden>
    <div class="card-head"><h3 id="formTitle">New Job Post</h3><button type="button" class="btn btn-outline btn-sm" id="cCancel">Close</button></div>
    <form id="postForm" novalidate>
        <input type="hidden" id="pId">
        <fieldset>
            <legend>Position</legend>
            <div class="form-row">
                <div class="form-group"><label for="pTitle">Job Title *</label><input type="text" id="pTitle" required maxlength="160" placeholder="e.g. Senior Sales Executive"></div>
                <div class="form-group"><label for="pDept">Department</label>
                    <input type="text" id="pDept" maxlength="120" list="deptList" placeholder="e.g. Sales & Marketing">
                    <datalist id="deptList"><?php foreach ($deptOptions as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?></datalist>
                </div>
                <div class="form-group"><label for="pType">Employment Type</label>
                    <select id="pType"><?php foreach ($typeOptions as $v => $l): ?><option value="<?= $v ?>"><?= e($l) ?></option><?php endforeach; ?></select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="pLocation">Job Location</label><input type="text" id="pLocation" maxlength="120" placeholder="e.g. Dhaka Head Office"></div>
                <div class="form-group"><label for="pVacancies">Number of Vacancies</label><input type="number" id="pVacancies" min="1" max="999" placeholder="e.g. 2"></div>
                <div class="form-group"><label for="pSalary">Salary / Compensation</label><input type="text" id="pSalary" maxlength="190" placeholder="e.g. Competitive, based on experience"></div>
            </div>
            <div class="form-group"><label for="pShort">Short Description</label><textarea id="pShort" rows="2" maxlength="500" placeholder="One or two sentences shown on the job card."></textarea></div>
        </fieldset>

        <fieldset>
            <legend>Job Circular (rich text)</legend>
            <div class="rte-toolbar" role="toolbar" aria-label="Formatting">
                <button type="button" data-cmd="formatBlock" data-val="h2" title="Heading 2">H2</button>
                <button type="button" data-cmd="formatBlock" data-val="h3" title="Heading 3">H3</button>
                <button type="button" data-cmd="formatBlock" data-val="p" title="Paragraph">¶</button>
                <span class="sep" aria-hidden="true"></span>
                <button type="button" data-cmd="bold" title="Bold"><b>B</b></button>
                <button type="button" data-cmd="italic" title="Italic"><i>I</i></button>
                <button type="button" data-cmd="insertUnorderedList" title="Bullet list">• List</button>
                <button type="button" data-cmd="insertOrderedList" title="Numbered list">1. List</button>
                <button type="button" data-cmd="formatBlock" data-val="blockquote" title="Quote">Quote</button>
                <span class="sep" aria-hidden="true"></span>
                <button type="button" data-cmd="createLink" title="Insert link">Link</button>
                <button type="button" data-cmd="removeFormat" title="Clear formatting">Clear</button>
            </div>
            <?php
            $rteFields = [
                'pFull' => 'full_description|Full Job Description',
                'pResp' => 'responsibilities|Job Responsibilities',
                'pEdu'  => 'education_requirements|Educational Requirements',
                'pExp'  => 'experience_requirements|Experience Requirements',
                'pAdd'  => 'additional_requirements|Additional Requirements',
                'pBen'  => 'benefits|Benefits (optional)',
            ];
            foreach ($rteFields as $id => $spec): [$name, $label] = explode('|', $spec);
            ?>
            <div class="form-group">
                <label for="<?= $id ?>"><?= e($label) ?></label>
                <div class="rte-editor rte-sm" id="<?= $id ?>" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="<?= e($label) ?>…"></div>
            </div>
            <?php endforeach; ?>
            <p class="hint">Click into a field, then use the toolbar above to format it. Headings, lists, quotes and links are supported.</p>
        </fieldset>

        <fieldset>
            <legend>Application &amp; Publishing</legend>
            <div class="form-row">
                <div class="form-group"><label for="pEmail">Application Email Address *</label><input type="email" id="pEmail" required maxlength="190" placeholder="e.g. careers@suvasturealestate.com.bd"><p class="hint">Notifications with the candidate's CV are sent here.</p></div>
                <div class="form-group"><label for="pDeadline">Application Deadline *</label><input type="date" id="pDeadline" required><p class="hint">The post hides automatically after this date.</p></div>
                <div class="form-group"><label for="pStatus">Publication Status</label>
                    <select id="pStatus">
                        <option value="draft">Draft (hidden)</option>
                        <option value="published">Published</option>
                    </select>
                </div>
            </div>
            <div class="form-group"><label><input type="checkbox" id="pActive" checked> Active — show on the Career page (uncheck to temporarily hide)</label></div>
        </fieldset>
        <div class="form-foot">
            <button type="submit" class="btn" id="pSubmit">Save Job Post</button>
        </div>
    </form>
</div>

<div class="card flush">
    <div class="toolbar">
        <input type="search" id="fQ" placeholder="Search title / department / location…" maxlength="120" aria-label="Search job posts">
        <select id="fStatus" aria-label="Status">
            <option value="">All statuses</option>
            <option value="published">Published</option>
            <option value="draft">Draft</option>
            <option value="inactive">Inactive</option>
            <option value="expired">Expired</option>
        </select>
        <select id="fDept" aria-label="Department"><option value="">All departments</option><?php foreach ($deptOptions as $d): ?><option value="<?= e($d) ?>"><?= e($d) ?></option><?php endforeach; ?></select>
        <span class="spacer"></span>
        <button type="button" class="btn btn-outline btn-sm" id="reloadBtn">Refresh</button>
    </div>
    <div class="table-wrap">
    <table class="data" id="postsTable">
        <thead><tr><th>Position</th><th>Department</th><th>Type</th><th>Location</th><th>Deadline</th><th>Status</th><th>Applications</th><th></th></tr></thead>
        <tbody></tbody>
    </table>
    </div>
    <div class="pager" id="postsPager"></div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = Admin.esc;
    var pageUrl = '<?= url('admin/careers.php') ?>';
    var tbody = document.querySelector('#postsTable tbody');
    var TYPE = { full_time: 'Full-time', part_time: 'Part-time', contractual: 'Contractual', internship: 'Internship', temporary: 'Temporary' };
    var BADGE = { published: 'badge-active', draft: 'badge-draft', inactive: 'badge-contacted', expired: 'badge-suspended' };
    var LABEL = { published: 'Published', draft: 'Draft', inactive: 'Inactive', expired: 'Expired' };
    var state = { q: '', status: '', department: '', page: 1 };
    var RTE_IDS = ['pFull', 'pResp', 'pEdu', 'pExp', 'pAdd', 'pBen'];
    var lastEditor = null;

    function fmtDate(d) { return d ? String(d).slice(0, 10) : '—'; }

    /* ---- Shared rich-text toolbar: formats whichever editor was focused last ---- */
    RTE_IDS.forEach(function (id) {
        var el = $(id);
        el.addEventListener('focus', function () { lastEditor = el; });
        el.addEventListener('mouseup', function () { lastEditor = el; });
        el.addEventListener('keyup', function () { lastEditor = el; });
    });
    document.querySelector('.rte-toolbar').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-cmd]');
        if (!b) return;
        e.preventDefault();
        var ed = lastEditor || $(RTE_IDS[0]);
        ed.focus();
        if (b.dataset.cmd === 'createLink') {
            var url = window.prompt('Link URL (https://, mailto: or /path):', 'https://');
            if (url) document.execCommand('createLink', false, url.trim());
            return;
        }
        if (b.dataset.cmd === 'formatBlock') document.execCommand('formatBlock', false, '<' + b.dataset.val + '>');
        else document.execCommand(b.dataset.cmd, false, null);
    });
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's' && !$('formCard').hidden) {
            e.preventDefault(); $('postForm').requestSubmit();
        }
    });

    /* ---- Career page toggle ---- */
    $('careerToggle').onclick = function () {
        var enable = $('careerState').textContent.trim() === 'Disabled';
        Admin.busy(this, Admin.api('admin/career/settings.php', { method: 'POST', body: { enabled: enable } }))
            .then(function (res) {
                if (!Admin.report(res)) return;
                var on = res.body.data.enabled;
                $('careerState').textContent = on ? 'Enabled' : 'Disabled';
                $('careerState').className = 'badge-status ' + (on ? 'badge-active' : 'badge-suspended');
                $('careerToggle').textContent = on ? 'Disable Career Page' : 'Enable Career Page';
                $('careerToggle').classList.toggle('btn-outline', on);
            });
    };

    /* ---- List ---- */
    function load() {
        var q = new URLSearchParams();
        if (state.q) q.set('q', state.q);
        if (state.status) q.set('status', state.status);
        if (state.department) q.set('department', state.department);
        q.set('page', state.page); q.set('per_page', 20);
        return Admin.api('admin/career/posts/index.php?' + q).then(function (res) {
            if (!res.ok) { tbody.innerHTML = Admin.row(8, res.body.message || 'Failed to load.'); return; }
            var d = res.body.data;
            var statuses = d.statuses || {};
            tbody.innerHTML = d.posts.length ? d.posts.map(function (p) {
                var ds = statuses[p.id] || 'draft';
                var acts = '';
                if (ds === 'draft') acts += '<button type="button" class="btn btn-sm btn-outline" data-pub="' + p.id + '">Publish</button>';
                if (ds === 'published') acts += '<button type="button" class="btn btn-sm btn-outline" data-draft="' + p.id + '">Unpublish</button>';
                if (ds === 'published' || ds === 'inactive') {
                    acts += p.is_active == 1
                        ? '<button type="button" class="btn btn-sm btn-outline" data-off="' + p.id + '">Deactivate</button>'
                        : '<button type="button" class="btn btn-sm btn-outline" data-on="' + p.id + '">Reactivate</button>';
                }
                acts += '<button type="button" class="btn btn-sm btn-outline" data-edit="' + p.id + '">Edit</button>' +
                    '<button type="button" class="btn btn-sm btn-danger" data-del="' + p.id + '" data-name="' + esc(p.job_title) + '">Delete</button>';
                return '<tr>' +
                    '<td class="wide"><strong>' + esc(p.job_title) + '</strong><span class="muted mono">#' + p.id + '</span></td>' +
                    '<td data-label="Department">' + esc(p.department || '—') + '</td>' +
                    '<td data-label="Type">' + esc(TYPE[p.employment_type] || '—') + '</td>' +
                    '<td data-label="Location">' + esc(p.location || '—') + '</td>' +
                    '<td data-label="Deadline" class="nowrap">' + esc(fmtDate(p.application_deadline)) + '</td>' +
                    '<td data-label="Status"><span class="badge-status ' + (BADGE[ds] || 'badge-draft') + '">' + esc(LABEL[ds] || ds) + '</span></td>' +
                    '<td data-label="Applications"><a href="<?= url('admin/career-applications.php') ?>?post_id=' + p.id + '">' + (p.app_count || 0) + '</a></td>' +
                    '<td><div class="actions">' + acts + '</div></td></tr>';
            }).join('') : Admin.row(8, 'No job posts match. Clear the filters or add a post.');
            Admin.pager($('postsPager'), d, function (pg) { state.page = pg; load(); });
        });
    }

    tbody.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) return;
        var quick = b.dataset.pub || b.dataset.draft || b.dataset.off || b.dataset.on;
        if (quick) {
            var body = b.dataset.pub ? { publication_status: 'published' }
                : b.dataset.draft ? { publication_status: 'draft' }
                : b.dataset.off ? { is_active: 0 } : { is_active: 1 };
            Admin.busy(b, Admin.api('admin/career/posts/item.php?id=' + quick, { method: 'PATCH', body: body }))
                .then(function (res) { Admin.report(res); load(); });
            return;
        }
        if (b.dataset.edit) edit(+b.dataset.edit);
        if (b.dataset.del) {
            Admin.ask({ title: 'Delete “' + b.dataset.name + '”?', text: 'The job post and its applications are deleted. This cannot be undone.', action: 'Delete post', danger: true })
                .then(function (yes) {
                    if (!yes) return;
                    Admin.busy(b, Admin.api('admin/career/posts/item.php?id=' + b.dataset.del, { method: 'DELETE' })).then(function (res) { Admin.report(res); load(); });
                });
        }
    });

    var refilter = Admin.debounce(function () {
        state.q = $('fQ').value.trim(); state.status = $('fStatus').value; state.department = $('fDept').value; state.page = 1; load();
    }, 300);
    $('fQ').addEventListener('input', refilter);
    $('fStatus').onchange = refilter;
    $('fDept').onchange = refilter;
    $('reloadBtn').onclick = function () { Admin.busy(this, load()); };

    /* ---- Create / edit ---- */
    var FIELD_MAP = {
        job_title: 'pTitle', department: 'pDept', employment_type: 'pType', location: 'pLocation',
        vacancies: 'pVacancies', salary: 'pSalary', short_description: 'pShort',
        application_email: 'pEmail', application_deadline: 'pDeadline', publication_status: 'pStatus'
    };
    function openForm(p) {
        $('postForm').reset();
        Admin.clearErrors(FIELD_MAP);
        RTE_IDS.forEach(function (id) { $(id).innerHTML = ''; });
        $('pId').value = p ? p.id : '';
        if (p) {
            $('pTitle').value = p.job_title || '';
            $('pDept').value = p.department || '';
            $('pType').value = p.employment_type || '';
            $('pLocation').value = p.location || '';
            $('pVacancies').value = p.vacancies || '';
            $('pSalary').value = p.salary || '';
            $('pShort').value = p.short_description || '';
            $('pEmail').value = p.application_email || '';
            $('pDeadline').value = p.application_deadline ? String(p.application_deadline).slice(0, 10) : '';
            $('pStatus').value = (p.publication_status === 'expired') ? 'published' : (p.publication_status || 'draft');
            $('pActive').checked = p.is_active == 1;
            $('pFull').innerHTML = p.full_description || '';
            $('pResp').innerHTML = p.responsibilities || '';
            $('pEdu').innerHTML = p.education_requirements || '';
            $('pExp').innerHTML = p.experience_requirements || '';
            $('pAdd').innerHTML = p.additional_requirements || '';
            $('pBen').innerHTML = p.benefits || '';
            $('formTitle').textContent = 'Edit: ' + p.job_title;
            $('pSubmit').textContent = 'Update Job Post';
        } else {
            var d = new Date(); d.setDate(d.getDate() + 30);
            $('pDeadline').value = d.toISOString().slice(0, 10);
            $('pStatus').value = 'draft';
            $('formTitle').textContent = 'New Job Post';
            $('pSubmit').textContent = 'Save Job Post';
        }
        $('formCard').hidden = false;
        $('formCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        history.replaceState(null, '', pageUrl + (p ? '?edit=' + p.id : ''));
    }
    function closeForm() { $('formCard').hidden = true; history.replaceState(null, '', pageUrl); }
    function edit(id) {
        Admin.api('admin/career/posts/item.php?id=' + id).then(function (res) {
            if (Admin.report(res) && res.body.data && res.body.data.post) openForm(res.body.data.post);
        });
    }
    $('newBtn').onclick = function () { openForm(null); };
    $('cCancel').onclick = closeForm;

    $('postForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var id = $('pId').value;
        var body = {
            job_title: $('pTitle').value, department: $('pDept').value || null,
            employment_type: $('pType').value || null, location: $('pLocation').value || null,
            vacancies: $('pVacancies').value || null, salary: $('pSalary').value || null,
            short_description: $('pShort').value || null,
            full_description: $('pFull').innerHTML, responsibilities: $('pResp').innerHTML,
            education_requirements: $('pEdu').innerHTML, experience_requirements: $('pExp').innerHTML,
            additional_requirements: $('pAdd').innerHTML, benefits: $('pBen').innerHTML,
            application_email: $('pEmail').value, application_deadline: $('pDeadline').value,
            publication_status: $('pStatus').value, is_active: $('pActive').checked ? 1 : 0
        };
        var url = id ? 'admin/career/posts/item.php?id=' + id : 'admin/career/posts/index.php';
        Admin.busy($('pSubmit'), Admin.api(url, { method: 'POST', body: body })).then(function (res) {
            if (!res.ok && res.body.errors) { Admin.fieldErrors(FIELD_MAP, res.body.errors); return; }
            if (Admin.report(res)) { closeForm(); state.page = 1; load(); }
        });
    });

    load();
    if (<?= $editId ?: 0 ?>) edit(<?= $editId ?: 0 ?>);
})();
</script>
