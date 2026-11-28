<div class="dashboard-welcome">
    <h1 class="dashboard-title">Bank Transfer Payments</h1>
    <p class="dashboard-subtitle">Submit bank transfer receipts for verification · Accounting verifies and issues O.R.</p>
</div>

<!-- Stats (4 cards) -->
<div class="bt-stats-grid" id="bt-stats">
    <div class="stat-card">
        <div class="stat-number warning" id="bt-stat-pending">—</div>
        <div class="stat-label">Pending Verification</div>
    </div>
    <div class="stat-card">
        <div class="stat-number info" id="bt-stat-or-ready">—</div>
        <div class="stat-label">OR Ready to Send</div>
    </div>
    <div class="stat-card">
        <div class="stat-number success" id="bt-stat-sent">—</div>
        <div class="stat-label">Completed</div>
    </div>
    <div class="stat-card">
        <div class="stat-number danger" id="bt-stat-rejected">—</div>
        <div class="stat-label">Rejected</div>
    </div>
</div>

<?php if ($btCanSubmit): ?>
<!-- Submit Form -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-bank"></i> Submit Bank Transfer Receipt</h3>
        <button class="btn btn-primary" id="bt-toggle-form-btn" type="button">
            <i class="bi bi-plus-circle"></i> New Submission
        </button>
    </div>
    <div id="bt-form-wrap" style="display:none;padding:1rem;">

        <!-- Step 1: Customer Search -->
        <div class="bt-step-label">1 · Search Customer</div>
        <div style="position:relative;margin-bottom:0.5rem;">
            <input type="text" id="bt-customer-search" class="form-control" placeholder="Type name or CIC number…" autocomplete="off">
            <div id="bt-customer-results" class="bt-autocomplete" style="display:none;"></div>
        </div>
        <div id="bt-customer-info" class="bt-info-box" style="display:none;margin-bottom:1rem;"></div>

        <!-- Step 2: Transfer Details (shown after customer selected) -->
        <div id="bt-details-wrap" style="display:none;border-top:1px solid var(--border);padding-top:1rem;margin-top:0.25rem;">
            <div class="bt-step-label" style="margin-bottom:0.75rem;">2 · Transfer Details</div>
            <div class="bt-details-grid">
                <div class="form-group">
                    <label>Receiving Bank <span class="required">*</span></label>
                    <?php if (!empty($btBanks)): ?>
                    <select id="bt-bank-name" class="form-control" required>
                        <option value="">— select bank —</option>
                        <?php foreach ($btBanks as $bk): ?>
                        <option value="<?= htmlspecialchars($bk['bank_code']) ?>"><?= htmlspecialchars($bk['bank_code']) ?> — <?= htmlspecialchars($bk['bank_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php else: ?>
                    <input type="text" id="bt-bank-name" class="form-control" placeholder="e.g. BDO, Unionbank…" required>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Transfer Date <span class="required">*</span></label>
                    <input type="date" id="bt-transfer-date" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Amount Transferred <span class="required">*</span></label>
                    <input type="number" id="bt-transfer-amount" class="form-control" step="0.01" min="0.01" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Reference / Transaction No. <span class="required">*</span></label>
                    <input type="text" id="bt-reference" class="form-control" placeholder="Bank reference or transaction number" required>
                </div>
                <div class="form-group">
                    <label>Screenshot of Receipt <span style="font-size:0.78rem;color:var(--muted);">(JPG / PNG / WebP, max 5MB)</span></label>
                    <input type="file" id="bt-screenshot" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                </div>
                <div class="form-group">
                    <label>Notes (optional)</label>
                    <input type="text" id="bt-notes" class="form-control" placeholder="Additional notes for accounting…">
                </div>
            </div>
            <div class="form-actions" style="margin-top:0.75rem;">
                <button class="btn btn-success" id="bt-submit-btn" type="button">
                    <i class="bi bi-check-circle"></i> Submit for Verification
                </button>
                <button class="btn btn-secondary" id="bt-cancel-btn" type="button">
                    <i class="bi bi-x-circle"></i> Cancel
                </button>
            </div>
        </div>

        <input type="hidden" id="bt-customer-id" value="">
    </div>
</div>
<?php endif; ?>

<!-- Submissions List -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-list-ul"></i> Submissions</h3>
        <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
            <select id="bt-filter-status" class="form-control" style="width:140px;">
                <option value="">All Status</option>
                <option value="pending">Pending</option>
                <option value="verified">Verified</option>
                <option value="rejected">Rejected</option>
            </select>
            <input type="date" id="bt-filter-from" class="form-control" style="width:140px;">
            <input type="date" id="bt-filter-to" class="form-control" style="width:140px;">
            <button class="btn btn-primary" id="bt-load-btn" type="button"><i class="bi bi-funnel"></i> Load</button>
        </div>
    </div>
    <div class="panel">
        <div class="grid-header bt-grid">
            <div>#</div>
            <div>Date</div>
            <div>Customer</div>
            <div>Bank</div>
            <div class="right">Amount</div>
            <div>Reference</div>
            <div>Receipt</div>
            <div>Submitted By</div>
            <div>Status / O.R.</div>
            <div>Actions</div>
        </div>
        <div id="bt-body" class="grid-body">
            <div class="empty-state"><i class="bi bi-bank"></i><p>Use the filters above and click Load</p></div>
        </div>
    </div>
</div>

<!-- Verify Modal -->
<div class="modal-overlay" id="bt-verify-modal" style="display:none;">
    <div class="modal-content" style="max-width:500px;">
        <div class="modal-header">
            <h3><i class="bi bi-check-circle" style="color:#059669;"></i> Verify Bank Transfer</h3>
            <button class="modal-close" id="bt-verify-close">&times;</button>
        </div>
        <div style="padding:1rem;">
            <div id="bt-verify-details" style="font-size:0.875rem;line-height:1.9;"></div>
            <div id="bt-verify-screenshot" style="margin-top:0.75rem;display:none;">
                <img id="bt-verify-img" src="" alt="Transfer receipt" style="max-width:100%;max-height:260px;border-radius:6px;border:1px solid var(--border);">
            </div>
            <p style="margin-top:0.75rem;font-size:0.82rem;color:var(--muted);">
                Confirming will apply this transfer to the customer's outstanding bills and/or credit their advance balance. This cannot be undone.
            </p>
        </div>
        <div class="modal-content form-actions" style="padding:0 1rem 1rem;border-top:none;">
            <button class="btn btn-success" id="bt-verify-confirm-btn"><i class="bi bi-check-circle"></i> Confirm Verified</button>
            <button class="btn btn-secondary" id="bt-verify-cancel-btn">Cancel</button>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal-overlay" id="bt-reject-modal" style="display:none;">
    <div class="modal-content" style="max-width:440px;">
        <div class="modal-header">
            <h3><i class="bi bi-x-circle" style="color:#dc2626;"></i> Reject Submission</h3>
            <button class="modal-close" id="bt-reject-close">&times;</button>
        </div>
        <div style="padding:1rem;">
            <p style="font-size:0.875rem;color:var(--muted);margin-bottom:0.75rem;">Provide a reason so billing can correct and resubmit.</p>
            <div class="form-group">
                <label>Reason <span class="required">*</span></label>
                <input type="text" id="bt-reject-reason" class="form-control" placeholder="e.g. Amount mismatch, wrong reference number…">
            </div>
        </div>
        <div class="modal-content form-actions" style="padding:0 1rem 1rem;border-top:none;">
            <button class="btn btn-danger" id="bt-reject-confirm-btn"><i class="bi bi-x-circle"></i> Reject</button>
            <button class="btn btn-secondary" id="bt-reject-cancel-btn">Cancel</button>
        </div>
    </div>
</div>

<!-- OR Print Area (hidden on screen, shown only when printing) -->
<div id="bt-or-print-area" style="display:none;"></div>

<!-- Toast -->
<div id="bt-toast" class="notification-toast" style="display:none;">
    <i class="bi notification-icon"></i>
    <span id="bt-toast-msg"></span>
    <button class="notification-close" onclick="btHideToast()">&times;</button>
</div>

<style>
.bt-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin-top: 1rem;
}
.stat-number.info   { color: #0891b2; }
.stat-number.danger { color: #dc2626; }

.bt-step-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--primary, #3b82f6);
    margin-bottom: 0.5rem;
}

.bt-autocomplete {
    position: absolute;
    z-index: 500;
    background: white;
    border: 1px solid var(--border);
    border-radius: 6px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    max-height: 220px;
    overflow-y: auto;
    min-width: 340px;
    width: 100%;
}
.bt-autocomplete-item {
    padding: 0.5rem 0.75rem;
    cursor: pointer;
    font-size: 0.85rem;
    border-bottom: 1px solid var(--border);
}
.bt-autocomplete-item:hover { background: var(--row-hover); }
.bt-autocomplete-item:last-child { border-bottom: none; }

.bt-info-box {
    background: var(--header-bg);
    border: 1px solid var(--border);
    border-radius: 6px;
    padding: 0.6rem 0.75rem;
    font-size: 0.82rem;
    line-height: 1.7;
}

.bt-details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.75rem;
}

/* Grid: #  Date  Customer  Bank  Amount  Reference  Receipt  SubmittedBy  Status/OR  Actions */
.bt-grid {
    grid-template-columns: 36px 95px 1fr 75px 90px 115px 60px 110px 140px 130px;
}

.bt-status-pending  { background: #fef3c7; color: #92400e; border-radius: 4px; padding: 2px 7px; font-size: 0.75rem; }
.bt-status-verified { background: #dcfce7; color: #166534; border-radius: 4px; padding: 2px 7px; font-size: 0.75rem; }
.bt-status-rejected { background: #fee2e2; color: #991b1b; border-radius: 4px; padding: 2px 7px; font-size: 0.75rem; }
.bt-or-ready        { background: #dbeafe; color: #1e40af; border-radius: 4px; padding: 2px 7px; font-size: 0.72rem; display:inline-block; margin-top:3px; }
.bt-or-sent         { background: #dcfce7; color: #166534; border-radius: 4px; padding: 2px 7px; font-size: 0.72rem; display:inline-block; margin-top:3px; }

.bt-screenshot-thumb { width: 36px; height: 36px; object-fit: cover; border-radius: 4px; border: 1px solid var(--border); cursor: pointer; }

.bt-field-invalid { border-color: #ef4444 !important; box-shadow: 0 0 0 3px rgba(239,68,68,0.15) !important; }

.btn-danger {
    background: #dc2626; color: white; border: none;
    padding: 0.5rem 1rem; border-radius: 6px; cursor: pointer;
    font-size: 0.875rem; font-weight: 500;
    display: inline-flex; align-items: center; gap: 0.35rem;
}
.btn-danger:hover { background: #b91c1c; }

.modal-overlay {
    position: fixed; top:0; left:0; right:0; bottom:0;
    background: rgba(0,0,0,0.5);
    display: flex; align-items: center; justify-content: center;
    z-index: 1000;
}
.modal-content { background: white; border-radius: 8px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
.modal-header  { display:flex; justify-content:space-between; align-items:center; padding:1rem; border-bottom:1px solid #e5e7eb; }
.modal-header h3 { margin:0; font-size:1.05rem; }
.modal-close   { background:none; border:none; font-size:1.5rem; cursor:pointer; color:#6b7280; }

/* OR print layout — A4 document style for PDF email */
@media print {
    * { visibility: hidden !important; }
    #bt-or-print-area,
    #bt-or-print-area * { visibility: visible !important; }
    #bt-or-print-area {
        display: block !important;
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
    }
}
.bt-or-doc {
    font-family: Arial, sans-serif;
    font-size: 13px;
    color: #000;
    padding: 40px 50px;
    max-width: 680px;
    margin: 0 auto;
    page-break-after: always;
}
.bt-or-doc:last-child { page-break-after: auto; }
.bt-or-doc-header {
    text-align: center;
    border-bottom: 3px solid #000;
    padding-bottom: 14px;
    margin-bottom: 16px;
}
.bt-or-doc-header img { display: block; margin: 0 auto 6px; height: 40px; }
.bt-or-doc-header-info p { margin: 2px 0; font-size: 12px; color: #333; }
.bt-or-doc-title-block {
    text-align: center;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 1px solid #ccc;
}
.bt-or-doc-title { font-size: 17px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 6px; }
.bt-or-doc-meta { font-size: 12px; line-height: 1.9; }
.bt-or-doc-meta strong { font-size: 13px; }
.bt-or-section { margin-bottom: 20px; }
.bt-or-section-label {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #666;
    border-bottom: 1px solid #ccc;
    padding-bottom: 4px;
    margin-bottom: 10px;
}
.bt-or-row {
    display: flex;
    gap: 8px;
    margin-bottom: 5px;
    font-size: 13px;
}
.bt-or-row-label { color: #555; min-width: 160px; }
.bt-or-row-value { font-weight: 500; flex: 1; }
.bt-or-amount-line {
    font-size: 22px;
    font-weight: 700;
    margin: 6px 0 0;
}
.bt-or-partial-note {
    font-size: 11px;
    color: #b45309;
    margin-top: 4px;
}
.bt-or-doc-footer {
    margin-top: 36px;
    border-top: 1px solid #ccc;
    padding-top: 12px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    font-size: 11px;
    color: #555;
}
.bt-or-doc-footer-note { max-width: 60%; line-height: 1.5; }
.bt-or-doc-footer-processor { text-align: right; }

@media (max-width: 768px) {
    .bt-stats-grid  { grid-template-columns: 1fr 1fr; }
    .bt-details-grid { grid-template-columns: 1fr; }
    .bt-grid { display: none; }
    .grid-row { grid-template-columns: 1fr; gap: 8px; }
}
</style>

<script>
const BT_CAN_SUBMIT = <?= json_encode($btCanSubmit) ?>;
const BT_CAN_VERIFY = <?= json_encode($btCanVerify) ?>;
const BT_UPLOADS_BASE = 'uploads/';

document.addEventListener('DOMContentLoaded', function () {
    loadSubmissions();
    document.getElementById('bt-load-btn').addEventListener('click', loadSubmissions);

    if (BT_CAN_SUBMIT) {
        document.getElementById('bt-toggle-form-btn').addEventListener('click', function () {
            const w = document.getElementById('bt-form-wrap');
            w.style.display = w.style.display === 'none' ? 'block' : 'none';
        });
        document.getElementById('bt-cancel-btn').addEventListener('click', resetSubmitForm);
        initCustomerSearch();
    }

    document.getElementById('bt-verify-close').addEventListener('click',  () => closeModal('bt-verify-modal'));
    document.getElementById('bt-verify-cancel-btn').addEventListener('click', () => closeModal('bt-verify-modal'));
    document.getElementById('bt-reject-close').addEventListener('click',  () => closeModal('bt-reject-modal'));
    document.getElementById('bt-reject-cancel-btn').addEventListener('click', () => closeModal('bt-reject-modal'));
});

// ── Customer search & selection ───────────────────────────────────────────────

function initCustomerSearch() {
    let timer = null;
    const searchEl = document.getElementById('bt-customer-search');
    searchEl.addEventListener('input', function () {
        clearTimeout(timer);
        const q = this.value.trim();
        if (q.length < 2) { document.getElementById('bt-customer-results').style.display = 'none'; return; }
        timer = setTimeout(() => searchCustomers(q), 300);
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#bt-customer-search') && !e.target.closest('#bt-customer-results')) {
            document.getElementById('bt-customer-results').style.display = 'none';
        }
    });
}

function searchCustomers(q) {
    const fd = new FormData();
    fd.append('action', 'search_customers');
    fd.append('q', q);
    fetch('?page=bank-transfers', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(r => r.json()).then(data => {
        const box = document.getElementById('bt-customer-results');
        if (!data.customers || data.customers.length === 0) {
            box.innerHTML = '<div class="bt-autocomplete-item" style="color:var(--muted);">No results</div>';
            box.style.display = 'block';
            return;
        }
        box.innerHTML = data.customers.map(c => {
            const adv = parseFloat(c.advance_payment);
            const advStr = adv > 0 ? ` · Advance: ₱${adv.toLocaleString('en-PH',{minimumFractionDigits:2})}` : '';
            const billStr = parseInt(c.unpaid_count) > 0 ? ` · ${c.unpaid_count} unpaid bill(s)` : ' · No unpaid bills';
            return `<div class="bt-autocomplete-item" onclick="selectCustomer(${c.id},'${escHtml(c.cic)}','${escHtml(c.full_name)}','${c.connection_status}',${adv},${parseInt(c.unpaid_count)})">
                <strong>${escHtml(c.cic)}</strong> — ${escHtml(c.full_name)}
                <span style="font-size:0.75rem;color:var(--muted);">${c.connection_status}${advStr}${billStr}</span>
            </div>`;
        }).join('');
        box.style.display = 'block';
    });
}

function selectCustomer(id, cic, name, status, advance, unpaidCount) {
    document.getElementById('bt-customer-id').value = id;
    document.getElementById('bt-customer-search').value = name;
    document.getElementById('bt-customer-results').style.display = 'none';

    const advStr = advance > 0
        ? `<span style="color:#0891b2;font-weight:600;">Advance balance: ₱${advance.toLocaleString('en-PH',{minimumFractionDigits:2})}</span> · `
        : '';
    const billMsg = unpaidCount > 0
        ? `<span style="color:#d97706;">${unpaidCount} unpaid bill(s) — transfer will be applied oldest first</span>`
        : `<span style="color:#0891b2;">No unpaid bills — transfer will be credited as advance payment</span>`;

    const info = document.getElementById('bt-customer-info');
    info.innerHTML = `<strong>${escHtml(name)}</strong> · CIC: ${escHtml(cic)} · Status: ${status}<br>${advStr}${billMsg}`;
    info.style.display = 'block';

    document.getElementById('bt-details-wrap').style.display = 'block';
}

// ── Submit form ───────────────────────────────────────────────────────────────

function submitTransfer() {
    const customerId = document.getElementById('bt-customer-id').value;
    if (!customerId) { btShowToast('Please search and select a customer first.', 'error'); return; }

    const bankEl = document.getElementById('bt-bank-name');
    const bankName = bankEl ? bankEl.value.trim() : '';
    if (!bankName) { btFieldError('bt-bank-name', 'Bank is required'); return; }

    const date   = document.getElementById('bt-transfer-date').value;
    const amount = document.getElementById('bt-transfer-amount').value;
    const ref    = document.getElementById('bt-reference').value.trim();

    if (!date)                  { btFieldError('bt-transfer-date',   'Transfer date is required'); return; }
    if (!amount || amount <= 0) { btFieldError('bt-transfer-amount', 'Amount must be greater than zero'); return; }
    if (!ref)                   { btFieldError('bt-reference',       'Reference / transaction number is required'); return; }

    const fd = new FormData();
    fd.append('action', 'submit');
    fd.append('customer_id', customerId);
    fd.append('bank_name', bankName);
    fd.append('transfer_date', date);
    fd.append('transfer_amount', amount);
    fd.append('reference_number', ref);
    fd.append('notes', document.getElementById('bt-notes').value.trim());

    const screenshotFile = document.getElementById('bt-screenshot').files[0];
    if (screenshotFile) fd.append('screenshot', screenshotFile);

    const btn = document.getElementById('bt-submit-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass"></i> Submitting…';

    fetch('?page=bank-transfers', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(r => r.json()).then(data => {
        if (data.success) {
            btShowToast(data.message, 'success');
            resetSubmitForm();
            document.getElementById('bt-form-wrap').style.display = 'none';
            loadSubmissions();
        } else {
            btShowToast(data.message, 'error');
        }
    }).catch(() => btShowToast('Submission failed. Please try again.', 'error'))
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle"></i> Submit for Verification';
    });
}

function resetSubmitForm() {
    document.getElementById('bt-customer-id').value = '';
    document.getElementById('bt-customer-search').value = '';
    document.getElementById('bt-customer-results').style.display = 'none';
    document.getElementById('bt-customer-info').style.display = 'none';
    document.getElementById('bt-details-wrap').style.display = 'none';
    document.getElementById('bt-transfer-date').value = '<?= date('Y-m-d') ?>';
    document.getElementById('bt-transfer-amount').value = '';
    document.getElementById('bt-reference').value = '';
    document.getElementById('bt-notes').value = '';
    document.getElementById('bt-screenshot').value = '';
    const bankEl = document.getElementById('bt-bank-name');
    if (bankEl && bankEl.tagName === 'SELECT') bankEl.value = '';
}

// ── Submissions list ──────────────────────────────────────────────────────────

function loadSubmissions() {
    const fd = new FormData();
    fd.append('action', 'load_submissions');
    fd.append('status',    document.getElementById('bt-filter-status').value);
    fd.append('date_from', document.getElementById('bt-filter-from').value);
    fd.append('date_to',   document.getElementById('bt-filter-to').value);

    const body = document.getElementById('bt-body');
    body.innerHTML = '<div style="padding:1.5rem;text-align:center;color:var(--muted);font-size:0.875rem;"><i class="bi bi-hourglass"></i> Loading…</div>';

    fetch('?page=bank-transfers', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(r => r.json()).then(data => {
        if (!data.success) { body.innerHTML = '<div class="empty-state"><p>' + escHtml(data.message) + '</p></div>'; return; }

        const s = data.stats;
        document.getElementById('bt-stat-pending').textContent  = s.pending  ?? 0;
        document.getElementById('bt-stat-or-ready').textContent = s.or_ready ?? 0;
        document.getElementById('bt-stat-sent').textContent     = s.sent     ?? 0;
        document.getElementById('bt-stat-rejected').textContent = s.rejected ?? 0;

        if (!data.submissions.length) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-inbox"></i><p>No submissions found</p></div>';
            return;
        }

        body.innerHTML = data.submissions.map((s, i) => {
            const amt = parseFloat(s.transfer_amount).toLocaleString('en-PH', { minimumFractionDigits: 2 });

            // Status cell — icon only with tooltips
            let statusCell = '';
            if (s.status === 'pending') {
                const days = parseInt(s.days_pending) || 0;
                const pendingTitle = days > 0 ? `Pending · ${days} day${days !== 1 ? 's' : ''}` : 'Pending';
                statusCell = `<i class="bi bi-hourglass-split" style="color:#92400e;font-size:1rem;" title="${pendingTitle}"></i>`;
                if (days >= 3) statusCell += ` <i class="bi bi-exclamation-triangle" style="color:#dc2626;font-size:1rem;" title="${days} days pending — follow up needed"></i>`;
            } else if (s.status === 'verified') {
                const ors = (s.or_number || '').split(',').filter(Boolean).map(o => o.trim()).join(', ');
                const verifiedTitle = ors ? `Verified · OR: ${ors}` : 'Verified';
                statusCell = `<i class="bi bi-check-circle-fill" style="color:#059669;font-size:1rem;" title="${escHtml(verifiedTitle)}"></i>`;
                if (!s.or_sent_at) {
                    statusCell += ` <i class="bi bi-clock" style="color:#d97706;font-size:1rem;" title="OR to Send"></i>`;
                } else {
                    const sentDate = s.or_sent_at.substring(0, 10);
                    statusCell += ` <i class="bi bi-check2-all" style="color:#059669;font-size:1rem;" title="OR Sent · ${sentDate}"></i>`;
                }
            } else if (s.status === 'rejected') {
                const reason = s.reject_reason ? ` · ${escHtml(s.reject_reason)}` : '';
                statusCell = `<i class="bi bi-x-circle-fill" style="color:#dc2626;font-size:1rem;" title="Rejected${reason}"></i>`;
            }

            // Screenshot cell
            const thumbCell = s.screenshot_path
                ? `<img class="bt-screenshot-thumb" src="${BT_UPLOADS_BASE}${escHtml(s.screenshot_path)}" alt="Receipt" onclick="window.open(this.src,'_blank')" title="Click to enlarge">`
                : `<span style="color:var(--muted);font-size:0.75rem;">—</span>`;

            // Actions cell
            let actions = '';
            if (BT_CAN_VERIFY && s.status === 'pending') {
                actions = `
                    <button class="action-btn" title="Verify" onclick="showVerifyModal(${s.id},'${escHtml(s.customer_name)}','₱${amt}','${escHtml(s.bank_name)}','${escHtml(s.reference_number||'')}','${escHtml(s.screenshot_path||'')}')">
                        <i class="bi bi-check-circle" style="color:#059669;"></i>
                    </button>
                    <button class="action-btn" title="Reject" onclick="showRejectModal(${s.id})">
                        <i class="bi bi-x-circle" style="color:#dc2626;"></i>
                    </button>`;
            }
            if (s.status === 'verified') {
                actions += `<button class="action-btn" title="Print O.R." onclick="printOR(${s.id})"><i class="bi bi-printer"></i></button>`;
                if (BT_CAN_SUBMIT && !s.or_sent_at) {
                    actions += `<button class="action-btn" title="Mark O.R. as Sent" style="color:#0891b2;" onclick="markORSent(${s.id}, this)"><i class="bi bi-envelope-check"></i></button>`;
                }
            }

            return `<div class="grid-row bt-grid">
                <div data-label="#">${i + 1}</div>
                <div data-label="Date" style="font-size:0.75rem;">${escHtml(s.transfer_date)}</div>
                <div data-label="Customer">
                    <strong>${escHtml(s.customer_name)}</strong>
                    <br><span style="font-size:0.65rem;color:var(--color-primary-500);">${escHtml(s.cic)}</span>
                </div>
                <div data-label="Bank" style="font-size:0.75rem;">${escHtml(s.bank_name)}</div>
                <div data-label="Amount" class="right" style="font-size:0.75rem;">₱${amt}</div>
                <div data-label="Reference" style="font-size:0.75rem;">${escHtml(s.reference_number || '—')}</div>
                <div data-label="Receipt">${thumbCell}</div>
                <div data-label="Submitted By" style="font-size:0.75rem;">${escHtml(s.submitted_by_name)}</div>
                <div data-label="Status / O.R.">${statusCell}</div>
                <div data-label="Actions"><div class="action-buttons">${actions}</div></div>
            </div>`;
        }).join('');
    }).catch(() => {
        body.innerHTML = '<div class="empty-state"><p>Failed to load submissions.</p></div>';
    });
}

// ── Verify / Reject modals ────────────────────────────────────────────────────

let btActiveId = null;

function showVerifyModal(id, customer, amount, bank, ref, screenshotPath) {
    btActiveId = id;
    document.getElementById('bt-verify-details').innerHTML =
        `<strong>Customer:</strong> ${escHtml(customer)}<br>
         <strong>Bank:</strong> ${escHtml(bank)}<br>
         <strong>Reference:</strong> ${escHtml(ref) || '—'}<br>
         <strong>Amount:</strong> ${amount}`;

    const imgWrap = document.getElementById('bt-verify-screenshot');
    const img     = document.getElementById('bt-verify-img');
    if (screenshotPath) {
        img.src = BT_UPLOADS_BASE + screenshotPath;
        imgWrap.style.display = 'block';
    } else {
        imgWrap.style.display = 'none';
    }

    document.getElementById('bt-verify-modal').style.display = 'flex';

    const btn = document.getElementById('bt-verify-confirm-btn');
    btn.onclick = function () {
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass"></i> Processing…';
        const fd = new FormData();
        fd.append('action', 'verify');
        fd.append('submission_id', btActiveId);
        fetch('?page=bank-transfers', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json()).then(data => {
            closeModal('bt-verify-modal');
            btShowToast(data.message, data.success ? 'success' : 'error');
            if (data.success) { loadSubmissions(); window.refreshNotifBadges && window.refreshNotifBadges(); }
        }).catch(() => btShowToast('Verification failed.', 'error'))
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Confirm Verified';
        });
    };
}

function showRejectModal(id) {
    btActiveId = id;
    document.getElementById('bt-reject-reason').value = '';
    document.getElementById('bt-reject-modal').style.display = 'flex';

    const btn = document.getElementById('bt-reject-confirm-btn');
    btn.onclick = function () {
        const reason = document.getElementById('bt-reject-reason').value.trim();
        if (!reason) { btShowToast('Please provide a rejection reason.', 'error'); return; }
        btn.disabled = true;
        const fd = new FormData();
        fd.append('action', 'reject');
        fd.append('submission_id', btActiveId);
        fd.append('reject_reason', reason);
        fetch('?page=bank-transfers', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json()).then(data => {
            closeModal('bt-reject-modal');
            btShowToast(data.message, data.success ? 'success' : 'error');
            if (data.success) { loadSubmissions(); window.refreshNotifBadges && window.refreshNotifBadges(); }
        }).catch(() => btShowToast('Failed to reject.', 'error'))
        .finally(() => { btn.disabled = false; });
    };
}

// ── Mark OR as sent ───────────────────────────────────────────────────────────

function markORSent(id, triggerEl) {
    const fd = new FormData();
    fd.append('action', 'mark_or_sent');
    fd.append('submission_id', id);
    fetch('?page=bank-transfers', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(r => r.json()).then(data => {
        btShowToast(data.message, data.success ? 'success' : 'error');
        if (data.success) loadSubmissions();
    });
}

// ── Print OR ──────────────────────────────────────────────────────────────────

function printOR(id) {
    const fd = new FormData();
    fd.append('action', 'get_or_details');
    fd.append('submission_id', id);
    fetch('?page=bank-transfers', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(r => r.json()).then(data => {
        if (!data.success) { btShowToast(data.message, 'error'); return; }
        document.getElementById('bt-or-print-area').innerHTML = buildORHTML(data.submission, data.payments);
        window.print();
    }).catch(() => btShowToast('Failed to load O.R. details.', 'error'));
}

function buildORHTML(sub, payments) {
    if (!payments || payments.length === 0) {
        return `<div class="bt-or-doc"><p>No payment records found.</p></div>`;
    }
    return payments.map(p => {
        const isAdvance = !p.bill_number || p.bill_number.includes('ST-');
        const amt       = parseFloat(p.payment_amount).toLocaleString('en-PH', { minimumFractionDigits: 2 });
        const isPartial = !isAdvance && parseFloat(p.payment_amount) < parseFloat(sub.transfer_amount);

        return `<div class="bt-or-doc">
            <div class="bt-or-doc-header">
                <img src="assets/images/logos/First-Streamline-Logo.png" alt="Logo">
                <p>Unit BCD, Villa Antonina Commercial</p>
                <p>San Nicolas II, City of Bacoor, Cavite</p>
            </div>

            <div class="bt-or-doc-title-block">
                <div class="bt-or-doc-title">Official Receipt</div>
                <div class="bt-or-doc-meta">
                    O.R. No.: <strong>${escHtml(p.or_number)}</strong><br>
                    Date: <strong>${escHtml(p.payment_date)}</strong>
                </div>
            </div>

            <div class="bt-or-section">
                <div class="bt-or-section-label">Received From</div>
                <div class="bt-or-row"><span class="bt-or-row-label">Customer Name</span><span class="bt-or-row-value">${escHtml(sub.customer_name)}</span></div>
                <div class="bt-or-row"><span class="bt-or-row-label">Account No. (CIC)</span><span class="bt-or-row-value">${escHtml(sub.cic)}</span></div>
                ${sub.village_name ? `<div class="bt-or-row"><span class="bt-or-row-label">Address</span><span class="bt-or-row-value">${escHtml(sub.village_name)}</span></div>` : ''}
            </div>

            <div class="bt-or-section">
                <div class="bt-or-section-label">Payment Details</div>
                <div class="bt-or-row"><span class="bt-or-row-label">For</span><span class="bt-or-row-value">${isAdvance ? 'Advance Payment' : 'Bill No. ' + escHtml(p.bill_number) + (p.billing_period ? ' — Period: ' + escHtml(p.billing_period) : '')}</span></div>
                <div class="bt-or-row"><span class="bt-or-row-label">Payment Method</span><span class="bt-or-row-value">Bank Transfer</span></div>
                <div class="bt-or-row"><span class="bt-or-row-label">Bank</span><span class="bt-or-row-value">${escHtml(sub.bank_name)}</span></div>
                <div class="bt-or-row"><span class="bt-or-row-label">Reference No.</span><span class="bt-or-row-value">${escHtml(sub.reference_number || '—')}</span></div>
                <div class="bt-or-row"><span class="bt-or-row-label">Transfer Date</span><span class="bt-or-row-value">${escHtml(sub.transfer_date)}</span></div>
                <div class="bt-or-amount-line">&#8369; ${amt}</div>
                ${isPartial ? `<div class="bt-or-partial-note">&#9888; Partial payment — remaining balance is still outstanding.</div>` : ''}
            </div>

            <div class="bt-or-doc-footer">
                <div class="bt-or-doc-footer-note">This serves as your Official Receipt.<br>Please keep for your records.</div>
                <div class="bt-or-doc-footer-processor">Processed by: ${escHtml(p.processed_by || 'Accounting')}</div>
            </div>
        </div>`;
    }).join('');
}

// ── Utilities ─────────────────────────────────────────────────────────────────

function closeModal(id) { document.getElementById(id).style.display = 'none'; }

function btFieldError(fieldId, msg) {
    const el = document.getElementById(fieldId);
    if (!el) { btShowToast(msg, 'error'); return; }
    el.classList.add('bt-field-invalid');
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    btShowToast(msg, 'error');
    const clear = () => { el.classList.remove('bt-field-invalid'); el.removeEventListener('change', clear); el.removeEventListener('input', clear); };
    el.addEventListener('change', clear);
    el.addEventListener('input', clear);
}

function escHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

let btToastTimer = null;
function btShowToast(msg, type) {
    const toast = document.getElementById('bt-toast');
    const icon  = toast.querySelector('.notification-icon');
    document.getElementById('bt-toast-msg').textContent = msg;
    toast.className = 'notification-toast ' + (type || 'info');
    icon.className  = 'bi notification-icon ' + (type === 'success' ? 'bi-check-circle' : type === 'error' ? 'bi-exclamation-circle' : 'bi-info-circle');
    toast.style.display = 'flex';
    clearTimeout(btToastTimer);
    btToastTimer = setTimeout(btHideToast, 5000);
}
function btHideToast() { document.getElementById('bt-toast').style.display = 'none'; }

// Bind submit button after DOM ready (defined at global scope for use in addEventListener above)
document.addEventListener('DOMContentLoaded', function () {
    const submitBtn = document.getElementById('bt-submit-btn');
    if (submitBtn) submitBtn.addEventListener('click', submitTransfer);
});
</script>
