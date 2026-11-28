<div class="dashboard-welcome">
    <h1 class="dashboard-title">Collectables by Date</h1>
    <p class="dashboard-subtitle">Outstanding bills filtered by due date range, with aging analysis</p>
</div>

<!-- Notification modal -->
<div id="cbd-notif" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="cbd-notif-title" style="font-size:1rem;"></strong>
            <button id="cbd-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="cbd-notif-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="text-align:right;"><button id="cbd-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button></div>
    </div>
</div>

<!-- Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Report Parameters</h3>
    </div>
    <form id="cbd-form" class="report-filters">
        <div class="form-group">
            <label for="cbd-from">Due Date From</label>
            <input type="date" id="cbd-from" name="date_from" class="form-control">
        </div>
        <div class="form-group">
            <label for="cbd-to">Due Date To</label>
            <input type="date" id="cbd-to" name="date_to" class="form-control">
        </div>
        <div class="form-group">
            <label for="cbd-village">Village</label>
            <select id="cbd-village" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $v): ?>
                    <option value="<?= htmlspecialchars($v['village_code']) ?>"><?= htmlspecialchars($v['village_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="cbd-status">Bill Status</label>
            <select id="cbd-status" name="bill_status" class="form-control">
                <option value="">All Outstanding</option>
                <option value="unpaid">Unpaid</option>
                <option value="partial">Partial</option>
                <option value="overdue">Overdue</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Generate</button>
            <button type="button" id="cbd-print-btn" class="btn btn-secondary" disabled><i class="bi bi-printer"></i> Print</button>
        </div>
    </form>
</div>

<!-- Stats -->
<div id="cbd-stats" style="display:none;grid-template-columns:repeat(4,1fr);gap:1rem;margin-top:1rem;">
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="cbd-stat-total" style="font-size:1.6rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Collectables</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="cbd-stat-count" style="font-size:2rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Bills</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="cbd-stat-overdue" style="font-size:2rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Overdue Bills</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="cbd-stat-avg" style="font-size:1.6rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Avg. per Bill</div>
    </div>
</div>

<!-- Aging Summary -->
<div id="cbd-aging-wrap" class="card" style="display:none;margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-clock-history"></i> Aging Summary</h3>
    </div>
    <div class="grid-header cbd-aging-grid">
        <div>Age Bracket</div>
        <div class="right">Bills</div>
        <div class="right">Amount</div>
        <div class="right">% of Total</div>
    </div>
    <div id="cbd-aging-body"></div>
</div>

<!-- Results -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-calendar-date"></i> Bills by Due Date</h3>
        <span id="cbd-count" style="color:var(--muted,#64748b);font-size:.875rem;"></span>
    </div>

    <div id="cbd-loading" style="display:none;padding:32px;text-align:center;color:var(--muted,#64748b);">
        <i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;display:inline-block;font-size:1.4rem;"></i>
        <span style="margin-left:8px;font-size:.9rem;">Generating report...</span>
    </div>
    <div id="cbd-empty" class="empty-state" style="display:none;">
        <i class="bi bi-check-circle" style="font-size:2.5rem;color:var(--success,#059669);"></i>
        <p>No outstanding bills found for the selected date range.</p>
    </div>
    <div id="cbd-initial" class="empty-state">
        <i class="bi bi-funnel" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>Enter a due date range and click <strong>Generate</strong>.</p>
    </div>

    <div id="cbd-grid-wrap" style="display:none;">
        <div class="grid-header cbd-grid">
            <div>#</div>
            <div>Bill Number</div>
            <div>Billing Period</div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div>Due Date</div>
            <div>Days Overdue</div>
            <div>Status</div>
            <div class="right">Amount</div>
        </div>
        <div id="cbd-grid-body"></div>
    </div>
</div>

<style>
.cbd-grid {
    grid-template-columns: 40px 150px 110px 108px 1fr 130px 100px 90px 80px 110px;
}
.cbd-aging-grid {
    grid-template-columns: 1fr 80px 140px 100px;
}
@media (max-width: 768px) {
    .cbd-grid, .cbd-aging-grid { grid-template-columns: 1fr; }
}
</style>

<script>
(function () {
    let lastData = null;
    const form       = document.getElementById('cbd-form');
    const loading    = document.getElementById('cbd-loading');
    const empty      = document.getElementById('cbd-empty');
    const initial    = document.getElementById('cbd-initial');
    const gridWrap   = document.getElementById('cbd-grid-wrap');
    const gridBody   = document.getElementById('cbd-grid-body');
    const countEl    = document.getElementById('cbd-count');
    const statsEl    = document.getElementById('cbd-stats');
    const agingWrap  = document.getElementById('cbd-aging-wrap');
    const agingBody  = document.getElementById('cbd-aging-body');
    const notifModal = document.getElementById('cbd-notif');
    const printBtn   = document.getElementById('cbd-print-btn');

    function showNotif(title, msg) {
        document.getElementById('cbd-notif-title').textContent = title;
        document.getElementById('cbd-notif-msg').textContent   = msg;
        notifModal.style.display = 'flex';
    }
    document.getElementById('cbd-notif-close').addEventListener('click', () => notifModal.style.display = 'none');
    document.getElementById('cbd-notif-ok').addEventListener('click',   () => notifModal.style.display = 'none');

    function fmt(n) {
        return '₱' + parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2});
    }
    function fmtDate(d) {
        if (!d) return '—';
        return new Date(d).toLocaleDateString('en-PH', {month:'short', day:'numeric', year:'numeric'});
    }
    function esc(s) {
        if (!s && s !== 0) return '—';
        const d = document.createElement('div'); d.textContent = String(s); return d.innerHTML;
    }

    const statusColors = {
        unpaid:  {bg:'rgba(245,158,11,.1)',  color:'var(--warning,#f59e0b)',  border:'rgba(245,158,11,.25)'},
        partial: {bg:'rgba(59,130,246,.1)',   color:'var(--primary,#3b82f6)', border:'rgba(59,130,246,.25)'},
        overdue: {bg:'rgba(220,53,69,.1)',    color:'var(--danger,#dc3545)',  border:'rgba(220,53,69,.25)'},
    };
    function statusBadge(s) {
        const c = statusColors[s] || statusColors.unpaid;
        return `<span class="status-badge" style="background:${c.bg};color:${c.color};border:1px solid ${c.border};">${s.charAt(0).toUpperCase()+s.slice(1)}</span>`;
    }

    const agingColors = ['var(--success,#059669)', 'var(--warning,#f59e0b)', 'var(--warning,#f59e0b)', 'var(--danger,#dc3545)', 'var(--danger,#dc3545)'];

    form.addEventListener('submit', e => {
        e.preventDefault();
        const fd = new FormData(form);
        fd.append('action', 'generate_report');

        initial.style.display     = 'none';
        empty.style.display       = 'none';
        gridWrap.style.display    = 'none';
        statsEl.style.display     = 'none';
        agingWrap.style.display   = 'none';
        loading.style.display     = 'block';
        countEl.textContent       = '';

        fetch('?page=collectables-by-date', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data.success) { showNotif('Error', data.message || 'Failed to generate report.'); return; }

            countEl.textContent = data.bill_count + ' bill' + (data.bill_count !== 1 ? 's' : '');

            if (data.bill_count === 0) { empty.style.display = 'block'; return; }

            const avg = data.bill_count > 0 ? (data.grand_total / data.bill_count) : 0;
            document.getElementById('cbd-stat-total').textContent   = fmt(data.grand_total);
            document.getElementById('cbd-stat-count').textContent   = data.bill_count;
            document.getElementById('cbd-stat-overdue').textContent = data.overdue_count;
            document.getElementById('cbd-stat-avg').textContent     = fmt(avg);
            statsEl.style.display = 'grid';

            // Aging summary
            agingBody.innerHTML = '';
            data.aging.forEach((bucket, i) => {
                const pct = data.grand_total > 0 ? (bucket.total / data.grand_total * 100).toFixed(1) : '0.0';
                const row = document.createElement('div');
                row.className = 'grid-row cbd-aging-grid';
                row.innerHTML = `
                    <div data-label="Age Bracket" style="font-weight:600;color:${agingColors[i]};">${esc(bucket.label)}</div>
                    <div data-label="Bills" class="right">${bucket.count}</div>
                    <div data-label="Amount" class="right" style="font-weight:600;">${fmt(bucket.total)}</div>
                    <div data-label="%" class="right">${pct}%</div>
                `;
                agingBody.appendChild(row);
            });
            // Total row
            const totRow = document.createElement('div');
            totRow.className = 'grid-row cbd-aging-grid';
            totRow.style.cssText = 'font-weight:700;border-top:2px solid var(--border,#e2e8f0);';
            totRow.innerHTML = `
                <div><strong>TOTAL</strong></div>
                <div class="right">${data.bill_count}</div>
                <div class="right" style="color:var(--danger,#dc3545);">${fmt(data.grand_total)}</div>
                <div class="right">100%</div>
            `;
            agingBody.appendChild(totRow);
            agingWrap.style.display = 'block';

            // Grid
            gridBody.innerHTML = '';
            data.bills.forEach((b, i) => {
                const days = parseInt(b.days_overdue) || 0;
                const daysDisplay = days > 0
                    ? `<span style="font-weight:600;color:${days>30?'var(--danger,#dc3545)':'var(--warning,#f59e0b)'};">${days}d</span>`
                    : `<span style="color:var(--success,#059669);font-size:.82rem;">Not yet due</span>`;

                const row = document.createElement('div');
                row.className = 'grid-row cbd-grid';
                row.innerHTML = `
                    <div data-label="#">${i + 1}</div>
                    <div data-label="Bill Number"><code style="font-size:.78rem;">${esc(b.bill_number)}</code></div>
                    <div data-label="Billing Period" style="font-size:.85rem;">${esc(b.billing_period)}</div>
                    <div data-label="CIC"><code style="font-size:.82rem;">${esc(b.cic)}</code></div>
                    <div data-label="Customer Name">${esc(b.customer_name)}</div>
                    <div data-label="Village" style="font-size:.85rem;">${esc(b.village_name)}</div>
                    <div data-label="Due Date" style="font-size:.85rem;">${fmtDate(b.due_date)}</div>
                    <div data-label="Days Overdue">${daysDisplay}</div>
                    <div data-label="Status">${statusBadge(b.bill_status)}</div>
                    <div data-label="Amount" class="right" style="font-weight:600;">${fmt(b.total_amount)}</div>
                `;
                gridBody.appendChild(row);
            });
            gridWrap.style.display = 'block';
            lastData = data;
            printBtn.disabled = false;
        })
        .catch(() => { loading.style.display = 'none'; showNotif('Error', 'Network error. Please try again.'); });
    });

    document.getElementById('cbd-print-btn').addEventListener('click', function() {
        if (!lastData) return;
        buildPrintArea(lastData);
        window.print();
    });

    function buildPrintArea(data) {
        const fromEl = document.getElementById('cbd-from');
        const toEl   = document.getElementById('cbd-to');
        const from   = fromEl.value ? new Date(fromEl.value+'T00:00:00').toLocaleDateString('en-US',{month:'long',day:'numeric',year:'numeric'}) : '-';
        const to     = toEl.value   ? new Date(toEl.value  +'T00:00:00').toLocaleDateString('en-US',{month:'long',day:'numeric',year:'numeric'}) : '-';
        const generated = new Date().toLocaleString('en-US',{month:'short',day:'numeric',year:'numeric',hour:'numeric',minute:'2-digit'});
        const avg = data.bill_count > 0 ? (data.grand_total/data.bill_count) : 0;

        const agingRows = (data.aging||[]).map(b => {
            const pct = data.grand_total > 0 ? (b.total/data.grand_total*100).toFixed(1) : '0.0';
            return `<tr>
                <td>${b.label}</td>
                <td class="right">${b.count}</td>
                <td class="right">₱${parseFloat(b.total||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                <td class="right">${pct}%</td>
            </tr>`;
        }).join('');

        const billRows = (data.bills||[]).map((b,i) => {
            const days = parseInt(b.days_overdue)||0;
            return `<tr>
                <td class="center">${i+1}</td>
                <td>${b.bill_number||'-'}</td>
                <td>${b.billing_period||'-'}</td>
                <td>${b.cic||'-'}</td>
                <td>${b.customer_name||'-'}</td>
                <td>${b.village_name||'-'}</td>
                <td>${b.due_date ? new Date(b.due_date+'T00:00:00').toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'}) : '-'}</td>
                <td class="center">${days > 0 ? days+'d' : 'Not due'}</td>
                <td>${(b.bill_status||'').charAt(0).toUpperCase()+(b.bill_status||'').slice(1)}</td>
                <td class="right">₱${parseFloat(b.total_amount||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
            </tr>`;
        }).join('');

        document.getElementById('print-area').innerHTML = `
            <div class="rpt-header">
                <p class="rpt-company">First Streamline Waterworks Inc.</p>
                <p class="rpt-title">Collectables by Due Date</p>
                <p class="rpt-meta">Due Date Range: ${from} &ndash; ${to}</p>
            </div>

            <div class="rpt-stats">
                <span>Total Collectables: <strong>₱${parseFloat(data.grand_total||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></span>
                <span>Total Bills: <strong>${data.bill_count}</strong></span>
                <span>Overdue Bills: <strong>${data.overdue_count}</strong></span>
                <span>Avg. per Bill: <strong>₱${avg.toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></span>
            </div>

            <p class="rpt-section-title">Aging Summary</p>
            <table>
                <thead><tr>
                    <th>Age Bracket</th><th class="right">Bills</th>
                    <th class="right">Amount</th><th class="right">% of Total</th>
                </tr></thead>
                <tbody>${agingRows}</tbody>
                <tfoot><tr>
                    <td><strong>TOTAL</strong></td>
                    <td class="right"><strong>${data.bill_count}</strong></td>
                    <td class="right"><strong>₱${parseFloat(data.grand_total||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></td>
                    <td class="right"><strong>100%</strong></td>
                </tr></tfoot>
            </table>

            <p class="rpt-section-title">Bills by Due Date</p>
            <table>
                <thead><tr>
                    <th class="center" style="width:22pt">#</th>
                    <th style="width:85pt">Bill Number</th>
                    <th style="width:75pt">Period</th>
                    <th style="width:65pt">CIC</th>
                    <th>Customer Name</th>
                    <th style="width:75pt">Village</th>
                    <th style="width:65pt">Due Date</th>
                    <th class="center" style="width:50pt">Days</th>
                    <th style="width:55pt">Status</th>
                    <th class="right" style="width:70pt">Amount</th>
                </tr></thead>
                <tbody>${billRows||'<tr><td colspan="10" style="text-align:center">No data</td></tr>'}</tbody>
                <tfoot><tr>
                    <td colspan="9"><strong>GRAND TOTAL</strong></td>
                    <td class="right"><strong>₱${parseFloat(data.grand_total||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></td>
                </tr></tfoot>
            </table>

            <div class="rpt-footer">
                <span>Generated: ${generated}</span>
                <span>First Streamline Waterworks Inc. &mdash; Confidential</span>
            </div>
        `;
    }

    // Pre-fill current month range
    const now   = new Date();
    const y     = now.getFullYear();
    const m     = String(now.getMonth() + 1).padStart(2, '0');
    const days  = new Date(y, now.getMonth() + 1, 0).getDate();
    document.getElementById('cbd-from').value = `${y}-${m}-01`;
    document.getElementById('cbd-to').value   = `${y}-${m}-${days}`;
}());
</script>

<div id="print-area"></div>

<style>
@media print {
    .dashboard-welcome, .card, #cbd-stats, #cbd-aging-wrap, #cbd-notif { display: none !important; }
}
@page { size: landscape; margin: 1.5cm 1.5cm 2cm; }
</style>
