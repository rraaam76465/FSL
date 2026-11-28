<div class="dashboard-welcome">
    <h1 class="dashboard-title">O.R. Checker</h1>
    <p class="dashboard-subtitle">Verify official receipt sequence integrity — detect gaps and unaccounted receipts</p>
</div>

<!-- Notification modal -->
<div id="orc-notif" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="orc-notif-title" style="font-size:1rem;"></strong>
            <button id="orc-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="orc-notif-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="text-align:right;">
            <button id="orc-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button>
        </div>
    </div>
</div>

<!-- Search Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-search"></i> Search Parameters</h3>
    </div>
    <form id="orc-form" class="report-filters">
        <div class="form-group">
            <label for="orc-date-from">Payment Date From</label>
            <input type="date" id="orc-date-from" name="date_from" class="form-control">
        </div>
        <div class="form-group">
            <label for="orc-date-to">Payment Date To</label>
            <input type="date" id="orc-date-to" name="date_to" class="form-control">
        </div>
        <div class="form-group">
            <label for="orc-or-from">O.R. Number From</label>
            <input type="text" id="orc-or-from" name="or_from" class="form-control" placeholder="e.g. 2026-04-000001">
        </div>
        <div class="form-group">
            <label for="orc-or-to">O.R. Number To</label>
            <input type="text" id="orc-or-to" name="or_to" class="form-control" placeholder="e.g. 2026-04-001000">
        </div>
        <div class="form-group">
            <label for="orc-method">Payment Method</label>
            <select id="orc-method" name="payment_method" class="form-control">
                <option value="">All Methods</option>
                <?php foreach ($payMethods as $m): ?>
                    <option value="<?= htmlspecialchars($m['payment_code']) ?>"><?= htmlspecialchars($m['payment_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2-square"></i> Check</button>
        </div>
    </form>
</div>

<!-- Stats -->
<div id="orc-stats" style="display:none;grid-template-columns:repeat(4,1fr);gap:1rem;margin-top:1rem;">
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="orc-stat-total" style="font-size:2rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total O.R. Issued</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="orc-stat-valid" style="font-size:2rem;font-weight:700;color:var(--success,#059669);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Valid</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="orc-stat-cancelled" style="font-size:2rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Cancelled</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="orc-stat-amt" style="font-size:1.5rem;font-weight:700;color:var(--success,#059669);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Amount Collected</div>
    </div>
</div>

<!-- Gap Alert -->
<div id="orc-gap-panel" style="display:none;margin-top:1rem;padding:14px 18px;background:rgba(220,53,69,.07);border:1px solid rgba(220,53,69,.25);border-radius:6px;">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <i class="bi bi-exclamation-triangle-fill" style="color:var(--danger,#dc3545);font-size:1rem;"></i>
        <strong style="color:var(--danger,#dc3545);font-size:.9rem;">Sequence Gaps Detected</strong>
    </div>
    <p style="font-size:.83rem;color:var(--muted,#64748b);margin-bottom:8px;">The following OR numbers are missing from the database within the result range. This may indicate unrecorded or lost receipts.</p>
    <div id="orc-gap-list" style="display:flex;flex-wrap:wrap;gap:6px;"></div>
</div>

<!-- Results -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-check2-all"></i> O.R. Verification Results</h3>
        <span id="orc-count" style="color:var(--muted,#64748b);font-size:.875rem;"></span>
    </div>

    <div id="orc-loading" style="display:none;padding:32px;text-align:center;color:var(--muted,#64748b);">
        <i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;display:inline-block;font-size:1.4rem;"></i>
        <span style="margin-left:8px;font-size:.9rem;">Checking receipts...</span>
    </div>

    <div id="orc-empty" class="empty-state" style="display:none;">
        <i class="bi bi-receipt" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>No receipts found for the selected criteria.</p>
    </div>

    <div id="orc-initial" class="empty-state">
        <i class="bi bi-check2-square" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>Enter a date range or O.R. number range, then click <strong>Check</strong>.</p>
    </div>

    <div id="orc-grid-wrap" style="display:none;">
        <div class="grid-header orc-grid">
            <div>#</div>
            <div>O.R. Number</div>
            <div>Invoice / Bill No.</div>
            <div>Payment Date</div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Method</div>
            <div class="right">Amount</div>
            <div>Processed By</div>
            <div>Status</div>
        </div>
        <div id="orc-grid-body"></div>
    </div>
</div>

<style>
.orc-grid {
    grid-template-columns: 40px 140px 150px 100px 108px 1fr 88px 110px 130px 90px;
}
@media (max-width: 768px) {
    .orc-grid { grid-template-columns: 1fr; }
}
</style>

<script>
(function () {
    const form       = document.getElementById('orc-form');
    const loading    = document.getElementById('orc-loading');
    const empty      = document.getElementById('orc-empty');
    const initial    = document.getElementById('orc-initial');
    const gridWrap   = document.getElementById('orc-grid-wrap');
    const gridBody   = document.getElementById('orc-grid-body');
    const countEl    = document.getElementById('orc-count');
    const statsEl    = document.getElementById('orc-stats');
    const gapPanel   = document.getElementById('orc-gap-panel');
    const gapList    = document.getElementById('orc-gap-list');
    const notifModal = document.getElementById('orc-notif');

    function showNotif(title, msg) {
        document.getElementById('orc-notif-title').textContent = title;
        document.getElementById('orc-notif-msg').textContent   = msg;
        notifModal.style.display = 'flex';
    }
    document.getElementById('orc-notif-close').addEventListener('click', () => notifModal.style.display = 'none');
    document.getElementById('orc-notif-ok').addEventListener('click', () => notifModal.style.display = 'none');

    function fmt(n) {
        return '₱' + parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
    function fmtDate(d) {
        if (!d) return '—';
        return new Date(d).toLocaleDateString('en-PH', {month: 'short', day: 'numeric', year: 'numeric'});
    }
    function esc(s) {
        if (!s && s !== 0) return '—';
        const d = document.createElement('div');
        d.textContent = String(s);
        return d.innerHTML;
    }

    form.addEventListener('submit', e => {
        e.preventDefault();

        const fd = new FormData(form);
        fd.append('action', 'check_or');

        initial.style.display    = 'none';
        empty.style.display      = 'none';
        gridWrap.style.display   = 'none';
        statsEl.style.display    = 'none';
        gapPanel.style.display   = 'none';
        loading.style.display    = 'block';
        countEl.textContent      = '';

        fetch('?page=or-checker', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data.success) { showNotif('Error', data.message || 'Search failed.'); return; }

            const records = data.records;
            countEl.textContent = records.length + ' record' + (records.length !== 1 ? 's' : '');

            if (records.length === 0) { empty.style.display = 'block'; return; }

            // Stats
            document.getElementById('orc-stat-total').textContent     = data.total;
            document.getElementById('orc-stat-valid').textContent      = data.valid;
            document.getElementById('orc-stat-cancelled').textContent  = data.cancelled;
            document.getElementById('orc-stat-amt').textContent        = fmt(data.total_amt);
            statsEl.style.display = 'grid';

            // Gap panel
            if (data.gaps && data.gaps.length > 0) {
                gapList.innerHTML = '';
                data.gaps.forEach(g => {
                    const sp = document.createElement('span');
                    sp.style.cssText = 'background:rgba(220,53,69,.1);border:1px solid rgba(220,53,69,.3);color:var(--danger,#dc3545);padding:2px 8px;border-radius:3px;font-size:.78rem;font-family:monospace;font-weight:600;';
                    sp.textContent = g;
                    gapList.appendChild(sp);
                });
                // Show up to 50 gaps, note if more
                if (data.gaps.length > 50) {
                    const more = document.createElement('span');
                    more.style.cssText = 'font-size:.78rem;color:var(--muted,#64748b);padding:2px 0;';
                    more.textContent = '+ ' + (data.gaps.length - 50) + ' more...';
                    gapList.appendChild(more);
                }
                gapPanel.style.display = 'block';
            }

            // Grid
            gridBody.innerHTML = '';
            records.forEach((r, i) => {
                const cancelled = r.payment_status === 'cancelled';
                const row = document.createElement('div');
                row.className = 'grid-row orc-grid';
                if (cancelled) row.style.opacity = '0.65';

                const statusBadge = cancelled
                    ? `<span class="status-badge" style="background:rgba(220,53,69,.1);color:var(--danger,#dc3545);border:1px solid rgba(220,53,69,.25);">Cancelled</span>`
                    : `<span class="status-badge" style="background:rgba(5,150,105,.1);color:var(--success,#059669);border:1px solid rgba(5,150,105,.25);">Valid</span>`;

                const orDisplay = cancelled
                    ? `<span style="text-decoration:line-through;color:var(--muted,#64748b);">${esc(r.or_number)}</span>`
                    : `<strong style="font-family:monospace;font-size:.82rem;">${esc(r.or_number)}</strong>`;

                row.innerHTML = `
                    <div data-label="#">${i + 1}</div>
                    <div data-label="O.R. Number">${orDisplay}</div>
                    <div data-label="Bill No."><code style="font-size:.78rem;">${esc(r.bill_number)}</code></div>
                    <div data-label="Payment Date" style="font-size:.85rem;">${fmtDate(r.payment_date)}</div>
                    <div data-label="CIC"><code style="font-size:.82rem;">${esc(r.cic)}</code></div>
                    <div data-label="Customer Name">${esc(r.customer_name)}</div>
                    <div data-label="Method" style="font-size:.83rem;">${esc(r.payment_name || r.payment_method)}</div>
                    <div data-label="Amount" class="right" style="font-weight:600;${cancelled ? 'text-decoration:line-through;color:var(--muted,#64748b);' : ''}">${fmt(r.payment_amount)}</div>
                    <div data-label="Processed By" style="font-size:.83rem;">${esc(r.processed_by)}</div>
                    <div data-label="Status">${statusBadge}</div>
                `;
                gridBody.appendChild(row);
            });
            gridWrap.style.display = 'block';
        })
        .catch(() => { loading.style.display = 'none'; showNotif('Error', 'Network error. Please try again.'); });
    });

    // Pre-fill today's date as the "to" date
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('orc-date-to').value = today;
}());
</script>
