<div class="dashboard-welcome">
    <h1 class="dashboard-title">Job Orders</h1>
    <p class="dashboard-subtitle">Field service requests — track work assignments from open to completion</p>
</div>

<!-- Notification modal -->
<div id="jo-notif" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="jo-notif-title" style="font-size:1rem;"></strong>
            <button id="jo-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="jo-notif-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;white-space:pre-wrap;"></p>
        <div style="text-align:right;">
            <button id="jo-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button>
        </div>
    </div>
</div>

<!-- Confirm modal -->
<div id="jo-confirm" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="jo-confirm-title" style="font-size:1rem;"></strong>
            <button id="jo-confirm-cancel-x" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="jo-confirm-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="display:flex;gap:.5rem;justify-content:flex-end;">
            <button id="jo-confirm-yes" class="btn btn-primary">Confirm</button>
            <button id="jo-confirm-no" class="btn btn-secondary">Cancel</button>
        </div>
    </div>
</div>

<!-- Complete modal (field worker completion notes) -->
<div id="jo-complete-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:340px;max-width:480px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <strong style="font-size:1rem;"><i class="bi bi-check-circle" style="color:var(--success,#16a34a);margin-right:6px;"></i>Mark Job Completed</strong>
            <button id="jo-complete-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="jo-complete-jo-num" style="font-size:.85rem;color:var(--muted,#64748b);margin-bottom:14px;"></p>
        <div class="form-group" style="margin-bottom:16px;">
            <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Completion Notes <span style="color:var(--muted,#64748b);font-weight:400;">(optional)</span></label>
            <textarea id="jo-complete-notes" class="form-control" rows="3" placeholder="Describe what was done, parts replaced, observations..."></textarea>
        </div>
        <div class="form-actions" style="justify-content:flex-end;">
            <button id="jo-complete-save" class="btn btn-success"><i class="bi bi-check-circle"></i> Mark Completed</button>
            <button id="jo-complete-cancel" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</button>
        </div>
        <input type="hidden" id="jo-complete-id">
    </div>
</div>

<!-- Assign modal (admin) -->
<div id="jo-assign-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:340px;max-width:480px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <strong style="font-size:1rem;"><i class="bi bi-person-check" style="color:var(--primary,#3b82f6);margin-right:6px;"></i>Assign Job Order</strong>
            <button id="jo-assign-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="jo-assign-jo-num" style="font-size:.85rem;color:var(--muted,#64748b);margin-bottom:14px;"></p>
        <div class="form-group" style="margin-bottom:14px;">
            <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Assign To</label>
            <select id="jo-assign-user" class="form-control">
                <option value="">— Unassigned —</option>
                <?php foreach ($joUsers as $u): ?>
                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['full_name']) ?> (<?= htmlspecialchars($u['role']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:16px;">
            <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Scheduled Date</label>
            <input type="date" id="jo-assign-date" class="form-control">
        </div>
        <div class="form-actions" style="justify-content:flex-end;">
            <button id="jo-assign-save" class="btn btn-success"><i class="bi bi-check-circle"></i> Save</button>
            <button id="jo-assign-cancel" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</button>
        </div>
        <input type="hidden" id="jo-assign-id">
    </div>
</div>

<!-- Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Filter Job Orders</h3>
    </div>
    <form id="jo-filter-form" class="report-filters">
        <div class="form-group">
            <label>Status</label>
            <select id="jo-filter-status" name="status" class="form-control">
                <option value="">All Statuses</option>
                <option value="open">Open</option>
                <option value="in_progress">In Progress</option>
                <option value="completed">Completed</option>
                <option value="closed">Closed</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>
        <div class="form-group">
            <label>Job Type</label>
            <select id="jo-filter-type" name="job_type" class="form-control">
                <option value="">All Types</option>
                <?php foreach ($jobTypes as $k => $v): ?>
                <option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($joIsAdmin): ?>
        <div class="form-group">
            <label>Assigned To</label>
            <select id="jo-filter-assigned" name="assigned_to" class="form-control">
                <option value="">All Staff</option>
                <option value="0">Unassigned</option>
                <?php foreach ($joUsers as $u): ?>
                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="form-group">
            <label>Search</label>
            <input type="text" id="jo-filter-search" name="search" class="form-control" placeholder="JO#, CIC, customer name">
        </div>
        <div class="form-group">
            <label>Date From</label>
            <input type="date" id="jo-filter-from" name="date_from" class="form-control">
        </div>
        <div class="form-group">
            <label>Date To</label>
            <input type="date" id="jo-filter-to" name="date_to" class="form-control">
        </div>
        <div class="form-group" style="align-self:flex-end;">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Search</button>
        </div>
    </form>
</div>

<!-- Stats -->
<div id="jo-stats" style="display:none;grid-template-columns:repeat(4,1fr);gap:1rem;margin-top:1rem;">
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="jo-stat-open" style="font-size:2rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Open</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="jo-stat-progress" style="font-size:2rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">In Progress</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="jo-stat-completed" style="font-size:2rem;font-weight:700;color:var(--success,#16a34a);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Completed</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="jo-stat-urgent" style="font-size:2rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Urgent (Active)</div>
    </div>
</div>

<!-- Add Job Order form (admin only) -->
<?php if ($joIsAdmin): ?>
<div id="jo-add-form-wrap" class="card" style="display:none;margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-plus-circle"></i> New Job Order</h3>
    </div>
    <div style="padding:16px;">
        <!-- Customer search -->
        <div class="form-group" style="margin-bottom:14px;">
            <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Customer <span style="color:var(--muted,#64748b);font-weight:400;">(optional — for non-customer work leave blank)</span></label>
            <div style="display:flex;gap:8px;align-items:flex-start;">
                <input type="text" id="jo-cust-search" class="form-control" placeholder="Type CIC or customer name to search..." style="flex:1;">
                <button type="button" id="jo-cust-search-btn" class="btn btn-secondary"><i class="bi bi-search"></i></button>
            </div>
            <div id="jo-cust-results" style="display:none;border:1px solid var(--border,#e2e8f0);border-radius:6px;margin-top:6px;max-height:200px;overflow-y:auto;background:var(--card,#fff);"></div>
            <div id="jo-cust-selected" style="display:none;margin-top:8px;padding:8px 12px;background:var(--success-bg,#f0fdf4);border:1px solid var(--success-border,#bbf7d0);border-radius:6px;font-size:.875rem;align-items:center;justify-content:space-between;">
                <span id="jo-cust-selected-label"></span>
                <button type="button" id="jo-cust-clear" style="background:none;border:none;cursor:pointer;color:var(--muted,#64748b);font-size:1rem;">&times;</button>
            </div>
            <input type="hidden" id="jo-cust-id" name="customer_id" value="">
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:14px;">
            <div class="form-group">
                <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Job Type <span style="color:var(--danger,#dc3545);">*</span></label>
                <select id="jo-form-type" class="form-control">
                    <option value="">— Select Type —</option>
                    <?php foreach ($jobTypes as $k => $v): ?>
                    <option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Priority</label>
                <select id="jo-form-priority" class="form-control">
                    <option value="normal">Normal</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>
            <div class="form-group">
                <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Scheduled Date</label>
                <input type="date" id="jo-form-scheduled" class="form-control">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
            <div class="form-group">
                <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Assign To</label>
                <select id="jo-form-assigned" class="form-control">
                    <option value="">— Unassigned —</option>
                    <?php foreach ($joUsers as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['full_name']) ?> (<?= htmlspecialchars($u['role']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Location Notes <span style="color:var(--muted,#64748b);font-weight:400;">(if no customer)</span></label>
                <input type="text" id="jo-form-location" class="form-control" placeholder="Street, area, or landmark">
            </div>
        </div>

        <div class="form-group" style="margin-bottom:16px;">
            <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Description / Work Details</label>
            <textarea id="jo-form-description" class="form-control" rows="3" placeholder="Describe the work to be done..."></textarea>
        </div>

        <div class="form-actions">
            <button type="button" id="jo-form-save" class="btn btn-success"><i class="bi bi-check-circle"></i> Create Job Order</button>
            <button type="button" id="jo-form-cancel" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Results -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-tools"></i> Job Orders</h3>
        <div style="display:flex;align-items:center;gap:.75rem;">
            <span id="jo-count" style="color:var(--muted,#64748b);font-size:.875rem;"></span>
            <?php if ($joIsAdmin): ?>
            <button id="jo-add-btn" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Job Order</button>
            <?php endif; ?>
        </div>
    </div>

    <div id="jo-loading" style="display:none;padding:32px;text-align:center;color:var(--muted,#64748b);">
        <i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;display:inline-block;font-size:1.4rem;"></i>
        <span style="margin-left:8px;font-size:.9rem;">Loading...</span>
    </div>

    <div id="jo-empty" class="empty-state" style="display:none;">
        <i class="bi bi-tools" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>No job orders found.</p>
        <p style="font-size:.85rem;">Try adjusting your filters or create a new job order.</p>
    </div>

    <div id="jo-grid-wrap" style="display:none;">
        <div class="grid-header jo-grid">
            <div>#</div>
            <div>JO Number</div>
            <div>Customer / Location</div>
            <div>Job Type</div>
            <div>Priority</div>
            <div>Status</div>
            <div>Assigned To</div>
            <div>Scheduled</div>
            <div>Actions</div>
        </div>
        <div id="jo-grid-body" class="grid-body"></div>
    </div>
</div>

<style>
.jo-grid {
    grid-template-columns: 40px 130px 1fr 150px 80px 110px 150px 100px 120px;
}
@media (max-width: 900px) {
    .jo-grid { grid-template-columns: 1fr; }
    .grid-header.jo-grid { display: none; }
}
@keyframes spin { to { transform: rotate(360deg); } }

.jo-priority-urgent { color: var(--danger, #dc3545); font-weight: 700; font-size: .78rem; }
.jo-priority-normal { color: var(--muted, #64748b); font-size: .78rem; }

.jo-status-open       { background: #dbeafe; color: #1d4ed8; }
.jo-status-in_progress{ background: #fef3c7; color: #92400e; }
.jo-status-completed  { background: #dcfce7; color: #15803d; }
.jo-status-closed     { background: #f1f5f9; color: #64748b; }
.jo-status-cancelled  { background: #fee2e2; color: #b91c1c; }

.jo-notes-row {
    padding: 10px 16px 14px 56px;
    font-size: .82rem;
    color: var(--muted, #64748b);
    border-bottom: 1px solid var(--border, #e2e8f0);
    background: var(--row-hover, #f8fafc);
    display: none;
}
.jo-notes-row.open { display: block; }

.jo-cust-result-item {
    padding: 8px 12px;
    cursor: pointer;
    font-size: .875rem;
    border-bottom: 1px solid var(--border, #e2e8f0);
}
.jo-cust-result-item:last-child { border-bottom: none; }
.jo-cust-result-item:hover { background: var(--row-hover, #f8fafc); }
</style>

<script>
(function () {
    const IS_ADMIN  = <?= json_encode($joIsAdmin) ?>;
    const IS_READER = <?= json_encode($joIsReader) ?>;
    const CUR_USER  = <?= json_encode($joUserId) ?>;
    const PAGE_URL  = '?page=job-orders';

    const JOB_TYPES = <?= json_encode($jobTypes) ?>;

    const STATUS_LABELS = {
        open:        'Open',
        in_progress: 'In Progress',
        completed:   'Completed',
        closed:      'Closed',
        cancelled:   'Cancelled'
    };

    // ── DOM refs ──
    const loading   = document.getElementById('jo-loading');
    const empty     = document.getElementById('jo-empty');
    const gridWrap  = document.getElementById('jo-grid-wrap');
    const gridBody  = document.getElementById('jo-grid-body');
    const countEl   = document.getElementById('jo-count');
    const statsEl   = document.getElementById('jo-stats');
    const filterForm= document.getElementById('jo-filter-form');

    // ── Notification modal ──
    function showNotif(title, msg, isError) {
        const el = document.getElementById('jo-notif');
        document.getElementById('jo-notif-title').textContent = title;
        document.getElementById('jo-notif-msg').textContent   = msg;
        el.style.display = 'flex';
    }
    document.getElementById('jo-notif-close').onclick =
    document.getElementById('jo-notif-ok').onclick = () =>
        document.getElementById('jo-notif').style.display = 'none';

    // ── Confirm modal ──
    let confirmCallback = null;
    function showConfirm(title, msg, btnLabel, btnClass, cb) {
        document.getElementById('jo-confirm-title').textContent = title;
        document.getElementById('jo-confirm-msg').textContent   = msg;
        const yes = document.getElementById('jo-confirm-yes');
        yes.textContent  = btnLabel;
        yes.className    = 'btn ' + btnClass;
        confirmCallback  = cb;
        document.getElementById('jo-confirm').style.display = 'flex';
    }
    function closeConfirm() { document.getElementById('jo-confirm').style.display = 'none'; }
    document.getElementById('jo-confirm-cancel-x').onclick =
    document.getElementById('jo-confirm-no').onclick = closeConfirm;
    document.getElementById('jo-confirm-yes').onclick = () => {
        closeConfirm();
        if (confirmCallback) confirmCallback();
    };

    // ── Complete modal ──
    document.getElementById('jo-complete-close').onclick =
    document.getElementById('jo-complete-cancel').onclick = () =>
        document.getElementById('jo-complete-modal').style.display = 'none';

    document.getElementById('jo-complete-save').onclick = () => {
        const id    = document.getElementById('jo-complete-id').value;
        const notes = document.getElementById('jo-complete-notes').value.trim();
        updateStatus(id, 'completed', notes, () => {
            document.getElementById('jo-complete-modal').style.display = 'none';
        });
    };

    function openCompleteModal(id, joNum) {
        document.getElementById('jo-complete-id').value   = id;
        document.getElementById('jo-complete-jo-num').textContent = 'Job Order: ' + joNum;
        document.getElementById('jo-complete-notes').value = '';
        document.getElementById('jo-complete-modal').style.display = 'flex';
    }

    // ── Assign modal ──
    document.getElementById('jo-assign-close').onclick =
    document.getElementById('jo-assign-cancel').onclick = () =>
        document.getElementById('jo-assign-modal').style.display = 'none';

    document.getElementById('jo-assign-save').onclick = () => {
        const id       = document.getElementById('jo-assign-id').value;
        const assigned = document.getElementById('jo-assign-user').value;
        const scheduled= document.getElementById('jo-assign-date').value;
        ajax({ action: 'assign_job_order', jo_id: id, assigned_to: assigned, scheduled_date: scheduled }, res => {
            document.getElementById('jo-assign-modal').style.display = 'none';
            showNotif('Assigned', res.message);
            loadJOs();
            window.refreshNotifBadges();
        });
    };

    function openAssignModal(id, joNum, currentAssigned, currentScheduled) {
        document.getElementById('jo-assign-id').value     = id;
        document.getElementById('jo-assign-jo-num').textContent = 'Job Order: ' + joNum;
        document.getElementById('jo-assign-user').value   = currentAssigned || '';
        document.getElementById('jo-assign-date').value   = currentScheduled || '';
        document.getElementById('jo-assign-modal').style.display = 'flex';
    }

    // ── AJAX helper ──
    function ajax(data, onSuccess) {
        const fd = new FormData();
        Object.entries(data).forEach(([k, v]) => fd.append(k, v ?? ''));
        fetch(PAGE_URL, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'ok') {
                if (onSuccess) onSuccess(res);
            } else {
                showNotif('Error', res.message || 'An error occurred.', true);
            }
        })
        .catch(() => showNotif('Error', 'Network error. Please try again.', true));
    }

    // ── Update status ──
    function updateStatus(joId, newStatus, notes, afterCb) {
        ajax({ action: 'update_status', jo_id: joId, new_status: newStatus, completion_notes: notes || '' }, res => {
            showNotif('Updated', res.message);
            if (afterCb) afterCb();
            loadJOs();
            window.refreshNotifBadges();
        });
    }

    // ── Render helpers ──
    function esc(s) {
        if (s == null) return '';
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function statusBadge(s) {
        const label = STATUS_LABELS[s] || s;
        return `<span class="status-badge jo-status-${s}">${esc(label)}</span>`;
    }

    function priorityBadge(p) {
        if (p === 'urgent') return `<span class="jo-priority-urgent"><i class="bi bi-exclamation-triangle-fill"></i> Urgent</span>`;
        return `<span class="jo-priority-normal">Normal</span>`;
    }

    function actionButtons(jo) {
        const id     = jo.id;
        const jnum   = esc(jo.jo_number);
        const status = jo.status;
        const assignedTo = jo.assigned_to;
        const btns = [];

        if (IS_ADMIN) {
            if (status !== 'closed' && status !== 'cancelled') {
                btns.push(`<button class="action-btn" title="Assign / Schedule" onclick="JO.assign(${id},'${jnum}',${assignedTo||0},'${esc(jo.scheduled_date||'')}')"><i class="bi bi-person-check"></i></button>`);
            }
            if (status === 'completed') {
                btns.push(`<button class="action-btn" title="Close" onclick="JO.close(${id},'${jnum}')"><i class="bi bi-lock"></i></button>`);
            }
            if (status !== 'closed' && status !== 'cancelled') {
                btns.push(`<button class="action-btn" title="Cancel" style="color:var(--danger,#dc3545)" onclick="JO.cancel(${id},'${jnum}')"><i class="bi bi-x-circle"></i></button>`);
            }
        }

        if (IS_READER && !IS_ADMIN && parseInt(assignedTo) === CUR_USER) {
            if (status === 'open') {
                btns.push(`<button class="action-btn" title="Start Work" style="color:var(--warning,#f59e0b)" onclick="JO.start(${id})"><i class="bi bi-play-circle"></i></button>`);
            }
            if (status === 'in_progress') {
                btns.push(`<button class="action-btn" title="Mark Complete" style="color:var(--success,#16a34a)" onclick="JO.complete(${id},'${jnum}')"><i class="bi bi-check-circle"></i></button>`);
            }
        }

        // Toggle notes row
        const hasNotes = jo.description || jo.completion_notes || jo.location_notes;
        if (hasNotes) {
            btns.push(`<button class="action-btn" title="Details" onclick="JO.toggleNotes(${id})"><i class="bi bi-info-circle"></i></button>`);
        }

        return `<div class="action-buttons">${btns.join('')}</div>`;
    }

    function renderRow(jo, i) {
        const customerCell = jo.cic
            ? `<div><strong>${esc(jo.customer_name)}</strong><br><small style="color:var(--muted,#64748b)">${esc(jo.cic)}</small></div>`
            : `<div style="color:var(--muted,#64748b)">${esc(jo.location_notes) || '—'}</div>`;

        const scheduled = jo.scheduled_date
            ? new Date(jo.scheduled_date).toLocaleDateString('en-PH', {month:'short',day:'numeric',year:'numeric'})
            : '—';

        const row = `<div class="grid-row jo-grid" id="jo-row-${jo.id}">
            <div data-label="#">${i}</div>
            <div data-label="JO Number"><strong style="font-family:monospace;font-size:.85rem">${esc(jo.jo_number)}</strong></div>
            <div data-label="Customer">${customerCell}</div>
            <div data-label="Job Type">${esc(JOB_TYPES[jo.job_type] || jo.job_type)}</div>
            <div data-label="Priority">${priorityBadge(jo.priority)}</div>
            <div data-label="Status">${statusBadge(jo.status)}</div>
            <div data-label="Assigned To">${esc(jo.assigned_name) || '<span style="color:var(--muted,#64748b)">Unassigned</span>'}</div>
            <div data-label="Scheduled">${scheduled}</div>
            <div data-label="Actions">${actionButtons(jo)}</div>
        </div>`;

        const notesLines = [];
        if (jo.description)        notesLines.push('<strong>Description:</strong> ' + esc(jo.description));
        if (jo.location_notes)     notesLines.push('<strong>Location:</strong> '    + esc(jo.location_notes));
        if (jo.completion_notes)   notesLines.push('<strong>Completion Notes:</strong> ' + esc(jo.completion_notes));
        if (jo.completed_date)     notesLines.push('<strong>Completed:</strong> ' + esc(jo.completed_date));
        if (jo.requested_name)     notesLines.push('<strong>Requested by:</strong> ' + esc(jo.requested_name));

        const notesRow = notesLines.length
            ? `<div class="jo-notes-row" id="jo-notes-${jo.id}">${notesLines.join(' &nbsp;|&nbsp; ')}</div>`
            : '';

        return row + notesRow;
    }

    // ── Load JOs ──
    function loadJOs() {
        const fd = new FormData(filterForm);
        const data = { action: 'load_job_orders' };
        fd.forEach((v, k) => { data[k] = v; });

        loading.style.display   = 'block';
        empty.style.display     = 'none';
        gridWrap.style.display  = 'none';
        countEl.textContent     = '';

        ajax(data, res => {
            loading.style.display = 'none';
            const rows = res.rows || [];

            if (rows.length === 0) {
                empty.style.display = 'block';
                statsEl.style.display = 'none';
                return;
            }

            gridBody.innerHTML = rows.map((r, i) => renderRow(r, i + 1)).join('');
            gridWrap.style.display = 'block';
            countEl.textContent = rows.length + ' record' + (rows.length !== 1 ? 's' : '');

            // Stats
            const s = res.stats || {};
            document.getElementById('jo-stat-open').textContent      = s.open_count      || 0;
            document.getElementById('jo-stat-progress').textContent  = s.in_progress_count || 0;
            document.getElementById('jo-stat-completed').textContent = s.completed_count  || 0;
            document.getElementById('jo-stat-urgent').textContent    = s.urgent_count     || 0;
            statsEl.style.display = 'grid';
        });
    }

    filterForm.addEventListener('submit', e => { e.preventDefault(); loadJOs(); });

    // ── Add form (admin) ──
    <?php if ($joIsAdmin): ?>
    const addFormWrap = document.getElementById('jo-add-form-wrap');
    document.getElementById('jo-add-btn').onclick = () => {
        addFormWrap.style.display = addFormWrap.style.display === 'none' ? 'block' : 'none';
    };
    document.getElementById('jo-form-cancel').onclick = () => {
        addFormWrap.style.display = 'none';
    };

    // Customer search
    const custSearch    = document.getElementById('jo-cust-search');
    const custResults   = document.getElementById('jo-cust-results');
    const custSelected  = document.getElementById('jo-cust-selected');
    const custSelLabel  = document.getElementById('jo-cust-selected-label');
    const custIdInput   = document.getElementById('jo-cust-id');

    document.getElementById('jo-cust-search-btn').onclick = searchCustomer;
    custSearch.addEventListener('keypress', e => { if (e.key === 'Enter') { e.preventDefault(); searchCustomer(); } });

    function searchCustomer() {
        const q = custSearch.value.trim();
        if (q.length < 2) { showNotif('Search', 'Type at least 2 characters.'); return; }
        ajax({ action: 'search_customers', q }, res => {
            const results = res.results || [];
            if (results.length === 0) {
                custResults.innerHTML = '<div style="padding:10px 12px;color:var(--muted,#64748b);font-size:.875rem;">No matching customers found.</div>';
            } else {
                custResults.innerHTML = results.map(r =>
                    `<div class="jo-cust-result-item" onclick="JO.selectCustomer(${r.id},'${esc(r.cic)}','${esc(r.lastname)}, ${esc(r.firstname)}')">
                        <strong>${esc(r.cic)}</strong> — ${esc(r.lastname)}, ${esc(r.firstname)}
                        <small style="color:var(--muted,#64748b);margin-left:8px;">${esc(r.village_code)}</small>
                    </div>`
                ).join('');
            }
            custResults.style.display = 'block';
        });
    }

    document.getElementById('jo-cust-clear').onclick = () => {
        custIdInput.value       = '';
        custSearch.value        = '';
        custSelected.style.display = 'none';
        custResults.style.display  = 'none';
        custSearch.disabled        = false;
    };

    document.getElementById('jo-form-save').onclick = () => {
        const job_type = document.getElementById('jo-form-type').value;
        if (!job_type) { showNotif('Validation', 'Please select a job type.'); return; }

        ajax({
            action:         'create_job_order',
            customer_id:    custIdInput.value,
            job_type,
            priority:       document.getElementById('jo-form-priority').value,
            scheduled_date: document.getElementById('jo-form-scheduled').value,
            assigned_to:    document.getElementById('jo-form-assigned').value,
            location_notes: document.getElementById('jo-form-location').value,
            description:    document.getElementById('jo-form-description').value
        }, res => {
            showNotif('Created', res.message);
            addFormWrap.style.display = 'none';
            // Reset form
            custIdInput.value = '';
            custSearch.value  = '';
            custSelected.style.display = 'none';
            document.getElementById('jo-form-type').value        = '';
            document.getElementById('jo-form-priority').value    = 'normal';
            document.getElementById('jo-form-scheduled').value   = '';
            document.getElementById('jo-form-assigned').value    = '';
            document.getElementById('jo-form-location').value    = '';
            document.getElementById('jo-form-description').value = '';
            loadJOs();
        });
    };
    <?php endif; ?>

    // ── Public action handlers ──
    window.JO = {
        start(id) {
            showConfirm('Start Work', 'Mark this job order as In Progress?', 'Start Work', 'btn-primary', () => {
                updateStatus(id, 'in_progress', '');
            });
        },
        complete(id, joNum) { openCompleteModal(id, joNum); },
        close(id, joNum) {
            showConfirm('Close Job Order', `Close job order ${joNum}? This cannot be undone.`, 'Close', 'btn-success', () => {
                updateStatus(id, 'closed', '');
            });
        },
        cancel(id, joNum) {
            showConfirm('Cancel Job Order', `Cancel job order ${joNum}? This cannot be undone.`, 'Cancel JO', 'btn-secondary', () => {
                updateStatus(id, 'cancelled', '');
            });
        },
        assign(id, joNum, currentAssigned, currentScheduled) {
            openAssignModal(id, joNum, currentAssigned, currentScheduled);
        },
        selectCustomer(id, cic, name) {
            document.getElementById('jo-cust-id').value = id;
            document.getElementById('jo-cust-selected-label').textContent = cic + ' — ' + name;
            const sel = document.getElementById('jo-cust-selected');
            sel.style.display = 'flex';
            document.getElementById('jo-cust-results').style.display = 'none';
            document.getElementById('jo-cust-search').disabled = true;
        },
        toggleNotes(id) {
            const el = document.getElementById('jo-notes-' + id);
            if (el) el.classList.toggle('open');
        }
    };

    // Auto-load on page open
    loadJOs();
})();
</script>
