<div class="dashboard-welcome">
    <h1 class="dashboard-title">On-Hold Bills</h1>
    <p class="dashboard-subtitle">Unpaid bills belonging to accounts currently on hold</p>
</div>

<!-- Notification modal -->
<div id="ohb-notif" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="ohb-notif-title" style="font-size:1rem;"></strong>
            <button id="ohb-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="ohb-notif-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="text-align:right;">
            <button id="ohb-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Filter Bills</h3>
    </div>
    <form id="ohb-filter-form" class="report-filters">
        <div class="form-group">
            <label for="ohb-village">Village</label>
            <select id="ohb-village" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $v): ?>
                    <option value="<?= htmlspecialchars($v['village_code']) ?>"><?= htmlspecialchars($v['village_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="ohb-period">Billing Period</label>
            <select id="ohb-period" name="billing_period" class="form-control">
                <option value="">All Periods</option>
                <?php foreach ($billingPeriods as $p): ?>
                    <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="ohb-search">Search</label>
            <input type="text" id="ohb-search" name="search" class="form-control" placeholder="Bill No., CIC, or name">
        </div>
    </form>
</div>

<!-- Stats -->
<div id="ohb-stats" style="display:none;grid-template-columns:repeat(2,1fr);gap:1rem;margin-top:1rem;">
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="ohb-stat-total" style="font-size:2rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Bills On Hold</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="ohb-stat-amount" style="font-size:1.6rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Amount On Hold</div>
    </div>
</div>

<!-- Results -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-receipt"></i> On-Hold Bills</h3>
        <span id="ohb-count" style="color:var(--muted,#64748b);font-size:.875rem;"></span>
    </div>

    <div id="ohb-loading" style="display:none;padding:32px;text-align:center;color:var(--muted,#64748b);">
        <i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;display:inline-block;font-size:1.4rem;"></i>
        <span style="margin-left:8px;font-size:.9rem;">Loading...</span>
    </div>

    <div id="ohb-empty" class="empty-state" style="display:none;">
        <i class="bi bi-receipt" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>No on-hold bills found.</p>
        <p style="font-size:.85rem;">There are no unpaid bills for accounts currently on hold.</p>
    </div>

    <div id="ohb-initial" class="empty-state">
        <i class="bi bi-funnel" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>Use the filters above and click <strong>Search</strong> to load results.</p>
    </div>

    <div id="ohb-grid-wrap" style="display:none;">
        <div class="grid-header ohb-grid">
            <div>#</div>
            <div>Bill Number</div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div>Billing Period</div>
            <div class="right">Amount</div>
            <div>Due Date</div>
            <div>Days Overdue</div>
            <div>Hold Cause</div>
        </div>
        <div id="ohb-grid-body"></div>
    </div>
</div>

<style>
.ohb-grid {
    grid-template-columns: 40px 140px 108px 1fr 130px 110px 110px 100px 90px 180px;
}
@media (max-width: 768px) {
    .ohb-grid { grid-template-columns: 1fr; }
}
</style>

<script>
(function () {
    const form       = document.getElementById('ohb-filter-form');
    const loading    = document.getElementById('ohb-loading');
    const empty      = document.getElementById('ohb-empty');
    const initial    = document.getElementById('ohb-initial');
    const gridWrap   = document.getElementById('ohb-grid-wrap');
    const gridBody   = document.getElementById('ohb-grid-body');
    const countEl    = document.getElementById('ohb-count');
    const statsEl    = document.getElementById('ohb-stats');
    const statTotal  = document.getElementById('ohb-stat-total');
    const statAmt    = document.getElementById('ohb-stat-amount');
    const notifModal = document.getElementById('ohb-notif');

    function showNotif(title, msg) {
        document.getElementById('ohb-notif-title').textContent = title;
        document.getElementById('ohb-notif-msg').textContent   = msg;
        notifModal.style.display = 'flex';
    }
    document.getElementById('ohb-notif-close').addEventListener('click', () => notifModal.style.display = 'none');
    document.getElementById('ohb-notif-ok').addEventListener('click', () => notifModal.style.display = 'none');

    function fmt(n) {
        return '₱' + parseFloat(n).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
    function fmtDate(d) {
        if (!d) return '—';
        return new Date(d).toLocaleDateString('en-PH', {month: 'short', day: 'numeric', year: 'numeric'});
    }

    function loadBills() {
        const fd = new FormData(form);
        fd.append('action', 'load_bills');

        initial.style.display  = 'none';
        empty.style.display    = 'none';
        gridWrap.style.display = 'none';
        statsEl.style.display  = 'none';
        loading.style.display  = 'block';
        countEl.textContent    = '';

        fetch('?page=on-hold-bills', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data.success) { showNotif('Error', data.message || 'Failed to load bills.'); return; }

            const bills = data.bills;
            countEl.textContent = bills.length + ' bill' + (bills.length !== 1 ? 's' : '');

            if (bills.length === 0) { empty.style.display = 'block'; return; }

            statTotal.textContent = bills.length;
            statAmt.textContent   = fmt(data.total_amount);
            statsEl.style.display = 'grid';

            gridBody.innerHTML = '';
            bills.forEach((b, i) => {
                const days = parseInt(b.days_overdue) || 0;
                const daysColor = days > 60 ? 'var(--danger,#dc3545)' : days > 30 ? 'var(--warning,#f59e0b)' : 'var(--text,#1e293b)';

                const row = document.createElement('div');
                row.className = 'grid-row ohb-grid';
                row.innerHTML = `
                    <div data-label="#">${i + 1}</div>
                    <div data-label="Bill Number"><code style="font-size:.8rem;">${esc(b.bill_number)}</code></div>
                    <div data-label="CIC"><code style="font-size:.82rem;">${esc(b.cic)}</code></div>
                    <div data-label="Customer Name"><strong>${esc(b.customer_name)}</strong></div>
                    <div data-label="Village" style="font-size:.85rem;">${esc(b.village_name)}</div>
                    <div data-label="Billing Period" style="font-size:.85rem;">${esc(b.billing_period)}</div>
                    <div data-label="Amount" class="right" style="font-weight:600;">${fmt(b.total_amount)}</div>
                    <div data-label="Due Date" style="font-size:.85rem;">${fmtDate(b.due_date)}</div>
                    <div data-label="Days Overdue" style="font-weight:600;color:${daysColor};">${days > 0 ? days : '—'}</div>
                    <div data-label="Hold Cause" style="font-size:.83rem;">
                        ${b.hold_cause_code ? `<span class="status-badge" style="background:rgba(245,158,11,.1);color:var(--warning,#f59e0b);border:1px solid rgba(245,158,11,.25);">${esc(b.hold_cause_code)}</span> ` : ''}
                        <span style="color:var(--muted,#64748b);">${esc(b.cause_description)}</span>
                    </div>
                `;
                gridBody.appendChild(row);
            });
            gridWrap.style.display = 'block';
        })
        .catch(() => { loading.style.display = 'none'; showNotif('Error', 'Network error. Please try again.'); });
    }

    function esc(s) {
        if (!s) return '—';
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    let ohbSearchTimeout = null;
    document.getElementById('ohb-village').addEventListener('change', loadBills);
    document.getElementById('ohb-period').addEventListener('change', loadBills);
    document.getElementById('ohb-search').addEventListener('input', function() {
        clearTimeout(ohbSearchTimeout);
        ohbSearchTimeout = setTimeout(loadBills, 300);
    });

    // Auto-load on page open
    loadBills();
}());
</script>
