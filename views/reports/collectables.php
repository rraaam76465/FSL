<div class="dashboard-welcome">
    <h1 class="dashboard-title">Collectables</h1>
    <p class="dashboard-subtitle">All outstanding unpaid bills — grouped by village</p>
</div>

<!-- Notification modal -->
<div id="col-notif" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="col-notif-title" style="font-size:1rem;"></strong>
            <button id="col-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="col-notif-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="text-align:right;"><button id="col-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button></div>
    </div>
</div>

<!-- Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Report Parameters</h3>
    </div>
    <form id="col-form" class="report-filters">
        <div class="form-group">
            <label for="col-period">Billing Period</label>
            <select id="col-period" name="billing_period" class="form-control">
                <option value="">All Periods</option>
                <?php foreach ($billingPeriods as $p): ?>
                    <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="col-village">Village</label>
            <select id="col-village" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $v): ?>
                    <option value="<?= htmlspecialchars($v['village_code']) ?>"><?= htmlspecialchars($v['village_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="col-status">Bill Status</label>
            <select id="col-status" name="bill_status" class="form-control">
                <option value="">All Outstanding</option>
                <option value="unpaid">Unpaid</option>
                <option value="partial">Partial</option>
                <option value="overdue">Overdue</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Generate</button>
            <button type="button" id="col-print-btn" class="btn btn-secondary" disabled><i class="bi bi-printer"></i> Print</button>
        </div>
    </form>
</div>

<!-- Stats -->
<div id="col-stats" style="display:none;grid-template-columns:repeat(4,1fr);gap:1rem;margin-top:1rem;">
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="col-stat-total" style="font-size:1.6rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Collectables</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="col-stat-count" style="font-size:2rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Bills</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="col-stat-water" style="font-size:2rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Water Bills</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="col-stat-st" style="font-size:2rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Service Charges (ST)</div>
    </div>
</div>

<!-- Results -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-collection"></i> Outstanding Bills</h3>
        <span id="col-count" style="color:var(--muted,#64748b);font-size:.875rem;"></span>
    </div>

    <div id="col-loading" style="display:none;padding:32px;text-align:center;color:var(--muted,#64748b);">
        <i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;display:inline-block;font-size:1.4rem;"></i>
        <span style="margin-left:8px;font-size:.9rem;">Generating report...</span>
    </div>
    <div id="col-empty" class="empty-state" style="display:none;">
        <i class="bi bi-check-circle" style="font-size:2.5rem;color:var(--success,#059669);"></i>
        <p>No outstanding bills found. All accounts are current!</p>
    </div>
    <div id="col-initial" class="empty-state">
        <i class="bi bi-funnel" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>Set the parameters above and click <strong>Generate</strong>.</p>
    </div>

    <div id="col-grid-wrap" style="display:none;">
        <div class="grid-header col-grid">
            <div>#</div>
            <div>Bill Number</div>
            <div>Billing Period</div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Due Date</div>
            <div>Days Overdue</div>
            <div>Status</div>
            <div class="right">Amount</div>
        </div>
        <div id="col-grid-body"></div>
    </div>
</div>

<!-- Village Breakdown -->
<div id="col-breakdown-wrap" class="card" style="display:none;margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-bar-chart-line"></i> Breakdown by Village</h3>
    </div>
    <div class="grid-header col-vgrid">
        <div>Village</div>
        <div class="right">Bills</div>
        <div class="right">Total Amount</div>
        <div class="right">% of Total</div>
    </div>
    <div id="col-breakdown-body"></div>
</div>

<style>
.col-grid {
    grid-template-columns: 40px 150px 110px 108px 1fr 100px 90px 80px 110px;
}
.col-vgrid {
    grid-template-columns: 1fr 80px 140px 100px;
}
@media (max-width: 768px) {
    .col-grid, .col-vgrid { grid-template-columns: 1fr; }
}
</style>

<script>
(function () {
    let lastData = null;
    const form        = document.getElementById('col-form');
    const loading     = document.getElementById('col-loading');
    const empty       = document.getElementById('col-empty');
    const initial     = document.getElementById('col-initial');
    const gridWrap    = document.getElementById('col-grid-wrap');
    const gridBody    = document.getElementById('col-grid-body');
    const countEl     = document.getElementById('col-count');
    const statsEl     = document.getElementById('col-stats');
    const brkWrap     = document.getElementById('col-breakdown-wrap');
    const brkBody     = document.getElementById('col-breakdown-body');
    const notifModal  = document.getElementById('col-notif');
    const printBtn    = document.getElementById('col-print-btn');

    function showNotif(title, msg) {
        document.getElementById('col-notif-title').textContent = title;
        document.getElementById('col-notif-msg').textContent   = msg;
        notifModal.style.display = 'flex';
    }
    document.getElementById('col-notif-close').addEventListener('click', () => notifModal.style.display = 'none');
    document.getElementById('col-notif-ok').addEventListener('click',   () => notifModal.style.display = 'none');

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

    form.addEventListener('submit', e => {
        e.preventDefault();
        const fd = new FormData(form);
        fd.append('action', 'generate_report');

        initial.style.display     = 'none';
        empty.style.display       = 'none';
        gridWrap.style.display    = 'none';
        statsEl.style.display     = 'none';
        brkWrap.style.display     = 'none';
        loading.style.display     = 'block';
        countEl.textContent       = '';

        fetch('?page=collectables', {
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

            // Stats
            document.getElementById('col-stat-total').textContent = fmt(data.grand_total);
            document.getElementById('col-stat-count').textContent = data.bill_count;
            document.getElementById('col-stat-water').textContent = data.water_count;
            document.getElementById('col-stat-st').textContent    = data.st_count;
            statsEl.style.display = 'grid';

            // Grid — grouped by village with group-row separators
            gridBody.innerHTML = '';
            let rowIdx = 0;
            data.by_village.forEach(vg => {
                // Village group header
                const grp = document.createElement('div');
                grp.className = 'group-row';
                grp.innerHTML = `<strong>${esc(vg.village_name)}</strong> <span style="color:var(--muted,#64748b);font-weight:400;margin-left:8px;font-size:.82rem;">${vg.count} bill${vg.count!==1?'s':''} &nbsp;·&nbsp; ${fmt(vg.total)}</span>`;
                gridBody.appendChild(grp);

                vg.bills.forEach(b => {
                    const days = parseInt(b.days_overdue) || 0;
                    const daysColor = days > 30 ? 'var(--danger,#dc3545)' : days > 0 ? 'var(--warning,#f59e0b)' : 'var(--muted,#64748b)';
                    const isST = b.billing_period.startsWith('ST-');
                    rowIdx++;
                    const row = document.createElement('div');
                    row.className = 'grid-row col-grid';
                    row.innerHTML = `
                        <div data-label="#">${rowIdx}</div>
                        <div data-label="Bill Number"><code style="font-size:.78rem;">${esc(b.bill_number)}</code></div>
                        <div data-label="Billing Period" style="font-size:.85rem;">${isST ? `<span style="color:var(--warning,#f59e0b);">SC</span> ` : ''}${esc(b.billing_period)}</div>
                        <div data-label="CIC"><code style="font-size:.82rem;">${esc(b.cic)}</code></div>
                        <div data-label="Customer Name">${esc(b.customer_name)}</div>
                        <div data-label="Due Date" style="font-size:.85rem;">${fmtDate(b.due_date)}</div>
                        <div data-label="Days Overdue" style="font-weight:600;color:${daysColor};">${days > 0 ? days + 'd' : '—'}</div>
                        <div data-label="Status">${statusBadge(b.bill_status)}</div>
                        <div data-label="Amount" class="right" style="font-weight:600;">${fmt(b.total_amount)}</div>
                    `;
                    gridBody.appendChild(row);
                });
            });
            gridWrap.style.display = 'block';

            // Village breakdown
            brkBody.innerHTML = '';
            data.by_village.forEach(vg => {
                const pct = data.grand_total > 0 ? (vg.total / data.grand_total * 100).toFixed(1) : '0.0';
                const row = document.createElement('div');
                row.className = 'grid-row col-vgrid';
                row.innerHTML = `
                    <div data-label="Village"><strong>${esc(vg.village_name)}</strong></div>
                    <div data-label="Bills" class="right">${vg.count}</div>
                    <div data-label="Total" class="right" style="font-weight:600;color:var(--danger,#dc3545);">${fmt(vg.total)}</div>
                    <div data-label="%" class="right">${pct}%</div>
                `;
                brkBody.appendChild(row);
            });
            // Grand total row
            const totRow = document.createElement('div');
            totRow.className = 'grid-row col-vgrid';
            totRow.style.cssText = 'font-weight:700;border-top:2px solid var(--border,#e2e8f0);';
            totRow.innerHTML = `
                <div><strong>GRAND TOTAL</strong></div>
                <div class="right">${data.bill_count}</div>
                <div class="right" style="color:var(--danger,#dc3545);">${fmt(data.grand_total)}</div>
                <div class="right">100%</div>
            `;
            brkBody.appendChild(totRow);
            brkWrap.style.display = 'block';
            printBtn.disabled = false;
            lastData = data;
        })
        .catch(() => { loading.style.display = 'none'; showNotif('Error', 'Network error. Please try again.'); });
    });

    document.getElementById('col-print-btn').addEventListener('click', function() {
        if (!lastData) return;
        buildPrintArea(lastData);
        window.print();
    });

    function buildPrintArea(data) {
        const generated = new Date().toLocaleString('en-US', {month:'short', day:'numeric', year:'numeric', hour:'numeric', minute:'2-digit'});

        let rowIdx = 0;
        const rows = (data.by_village||[]).map(vg => {
            const villageHeader = `<tr style="background:#e8edf2;"><td colspan="7" style="font-weight:700;padding:4pt 7pt;">${vg.village_name} &mdash; ${vg.count} bill${vg.count!==1?'s':''} &nbsp; ₱${parseFloat(vg.total||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td></tr>`;
            const billRows = (vg.bills||[]).map(b => {
                rowIdx++;
                const days = parseInt(b.days_overdue)||0;
                const isST = (b.billing_period||'').startsWith('ST-');
                return `<tr>
                    <td class="center">${rowIdx}</td>
                    <td>${b.bill_number||'-'}</td>
                    <td>${isST?'SC ':''} ${b.billing_period||'-'}</td>
                    <td>${b.cic||'-'}</td>
                    <td>${b.customer_name||'-'}</td>
                    <td>${b.due_date ? new Date(b.due_date+'T00:00:00').toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'}) : '-'}</td>
                    <td class="center">${days > 0 ? days+'d' : '-'}</td>
                    <td>${(b.bill_status||'').charAt(0).toUpperCase()+(b.bill_status||'').slice(1)}</td>
                    <td class="right">₱${parseFloat(b.total_amount||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                </tr>`;
            }).join('');
            return villageHeader + billRows;
        }).join('');

        const villageRows = (data.by_village||[]).map(vg => {
            const pct = data.grand_total > 0 ? (vg.total/data.grand_total*100).toFixed(1) : '0.0';
            return `<tr>
                <td>${vg.village_name}</td>
                <td class="right">${vg.count}</td>
                <td class="right">₱${parseFloat(vg.total||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                <td class="right">${pct}%</td>
            </tr>`;
        }).join('');

        document.getElementById('print-area').innerHTML = `
            <div class="rpt-header">
                <p class="rpt-company">First Streamline Waterworks Inc.</p>
                <p class="rpt-title">Collectables Report</p>
                <p class="rpt-meta">Generated: ${generated}</p>
            </div>

            <div class="rpt-stats">
                <span>Total Collectables: <strong>₱${parseFloat(data.grand_total||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></span>
                <span>Total Bills: <strong>${data.bill_count}</strong></span>
                <span>Water Bills: <strong>${data.water_count}</strong></span>
                <span>Service Charges (ST): <strong>${data.st_count}</strong></span>
            </div>

            <table>
                <thead><tr>
                    <th class="center" style="width:22pt">#</th>
                    <th style="width:90pt">Bill Number</th>
                    <th style="width:80pt">Period</th>
                    <th style="width:70pt">CIC</th>
                    <th>Customer Name</th>
                    <th style="width:70pt">Due Date</th>
                    <th class="center" style="width:45pt">Days</th>
                    <th style="width:55pt">Status</th>
                    <th class="right" style="width:75pt">Amount</th>
                </tr></thead>
                <tbody>${rows||'<tr><td colspan="9" style="text-align:center">No data</td></tr>'}</tbody>
                <tfoot><tr>
                    <td colspan="8"><strong>GRAND TOTAL</strong></td>
                    <td class="right"><strong>₱${parseFloat(data.grand_total||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></td>
                </tr></tfoot>
            </table>

            <p class="rpt-section-title">Breakdown by Village</p>
            <table>
                <thead><tr>
                    <th>Village</th><th class="right">Bills</th>
                    <th class="right">Total Amount</th><th class="right">% of Total</th>
                </tr></thead>
                <tbody>${villageRows}</tbody>
                <tfoot><tr>
                    <td><strong>GRAND TOTAL</strong></td>
                    <td class="right"><strong>${data.bill_count}</strong></td>
                    <td class="right"><strong>₱${parseFloat(data.grand_total||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></td>
                    <td class="right"><strong>100%</strong></td>
                </tr></tfoot>
            </table>

            <div class="rpt-footer">
                <span>Generated: ${generated}</span>
                <span>First Streamline Waterworks Inc. &mdash; Confidential</span>
            </div>
        `;
    }
}());
</script>

<div id="print-area"></div>

<style>
@media print {
    .dashboard-welcome, .card, #col-stats, #col-notif { display: none !important; }
}
@page { size: landscape; margin: 1.5cm 1.5cm 2cm; }
</style>
