<div class="dashboard-welcome">
    <h1 class="dashboard-title">Cubic Meter Used</h1>
    <p class="dashboard-subtitle">Water consumption analysis by village and rate class per billing period</p>
</div>

<div id="cmu-notif" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="cmu-notif-title" style="font-size:1rem;"></strong>
            <button id="cmu-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="cmu-notif-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="text-align:right;"><button id="cmu-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button></div>
    </div>
</div>

<!-- Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Report Parameters</h3>
    </div>
    <form id="cmu-form" class="report-filters">
        <div class="form-group">
            <label for="cmu-period">Billing Period <span style="color:var(--danger,#dc3545);">*</span></label>
            <select id="cmu-period" name="billing_period" class="form-control" required>
                <option value="">— Select Period —</option>
                <?php
                $months = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
                foreach ($billingPeriods as $p):
                ?>
                    <option value="<?= htmlspecialchars($p['period_code']) ?>">
                        <?= $months[(int)$p['billing_month']] . ' ' . $p['billing_year'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="cmu-village">Village</label>
            <select id="cmu-village" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $v): ?>
                    <option value="<?= htmlspecialchars($v['village_code']) ?>"><?= htmlspecialchars($v['village_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="cmu-rate">Rate Class</label>
            <select id="cmu-rate" name="rate_class" class="form-control">
                <option value="">All Classes</option>
                <?php foreach ($rateClasses as $r): ?>
                    <option value="<?= htmlspecialchars($r['rate_class_id']) ?>"><?= htmlspecialchars($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Generate</button>
            <button type="button" id="cmu-print-btn" class="btn btn-secondary" disabled><i class="bi bi-printer"></i> Print</button>
        </div>
    </form>
</div>

<!-- Stats -->
<div id="cmu-stats" style="display:none;grid-template-columns:repeat(4,1fr);gap:1rem;margin-top:1rem;">
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="cmu-stat-total" style="font-size:2rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Cu.M Used</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="cmu-stat-meters" style="font-size:2rem;font-weight:700;color:var(--success,#059669);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Meters Billed</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="cmu-stat-avg" style="font-size:2rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Avg. Cu.M / Meter</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="cmu-stat-billed" style="font-size:1.6rem;font-weight:700;color:var(--success,#059669);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Billing Amount</div>
    </div>
</div>

<!-- Village Breakdown -->
<div id="cmu-village-wrap" class="card" style="display:none;margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-droplet-fill"></i> Consumption by Village</h3>
        <span id="cmu-period-label" style="color:var(--muted,#64748b);font-size:.875rem;"></span>
    </div>
    <div class="grid-header cmu-vgrid">
        <div>Village</div>
        <div class="right">Meters</div>
        <div class="right">Total Cu.M</div>
        <div class="right">Avg Cu.M</div>
        <div class="right">Min</div>
        <div class="right">Max</div>
        <div class="right">Billed Amount</div>
    </div>
    <div id="cmu-village-body"></div>
</div>

<!-- Rate Class Breakdown -->
<div id="cmu-rate-wrap" class="card" style="display:none;margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-pie-chart"></i> Consumption by Rate Class</h3>
    </div>
    <div class="grid-header cmu-rgrid">
        <div>Rate Class</div>
        <div class="right">Meters</div>
        <div class="right">Total Cu.M</div>
        <div class="right">% of Total</div>
        <div class="right">Billed Amount</div>
    </div>
    <div id="cmu-rate-body"></div>
</div>

<div id="cmu-initial" class="empty-state">
    <i class="bi bi-droplet" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
    <p>Select a billing period and click <strong>Generate</strong>.</p>
</div>
<div id="cmu-loading" style="display:none;padding:32px;text-align:center;color:var(--muted,#64748b);">
    <i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;display:inline-block;font-size:1.4rem;"></i>
    <span style="margin-left:8px;font-size:.9rem;">Generating report...</span>
</div>
<div id="cmu-empty" class="empty-state" style="display:none;">
    <i class="bi bi-droplet" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
    <p>No billing data found for the selected criteria.</p>
</div>

<style>
.cmu-vgrid { grid-template-columns: 1fr 80px 110px 90px 70px 70px 130px; }
.cmu-rgrid { grid-template-columns: 1fr 80px 110px 90px 130px; }
@media (max-width: 768px) {
    .cmu-vgrid, .cmu-rgrid { grid-template-columns: 1fr; }
}
</style>

<script>
(function () {
    const form       = document.getElementById('cmu-form');
    const loading    = document.getElementById('cmu-loading');
    const empty      = document.getElementById('cmu-empty');
    const initial    = document.getElementById('cmu-initial');
    const statsEl    = document.getElementById('cmu-stats');
    const vWrap      = document.getElementById('cmu-village-wrap');
    const vBody      = document.getElementById('cmu-village-body');
    const rWrap      = document.getElementById('cmu-rate-wrap');
    const rBody      = document.getElementById('cmu-rate-body');
    const notifModal = document.getElementById('cmu-notif');
    const printBtn   = document.getElementById('cmu-print-btn');
    let lastData = null;

    function showNotif(title, msg) {
        document.getElementById('cmu-notif-title').textContent = title;
        document.getElementById('cmu-notif-msg').textContent   = msg;
        notifModal.style.display = 'flex';
    }
    document.getElementById('cmu-notif-close').addEventListener('click', () => notifModal.style.display = 'none');
    document.getElementById('cmu-notif-ok').addEventListener('click',   () => notifModal.style.display = 'none');

    function fmt(n) {
        return '₱' + parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2});
    }
    function fmtCu(n) {
        return parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2});
    }
    function esc(s) {
        if (!s && s !== 0) return '—';
        const d = document.createElement('div'); d.textContent = String(s); return d.innerHTML;
    }

    form.addEventListener('submit', e => {
        e.preventDefault();
        const fd = new FormData(form);
        fd.append('action', 'generate_report');

        initial.style.display  = 'none';
        empty.style.display    = 'none';
        statsEl.style.display  = 'none';
        vWrap.style.display    = 'none';
        rWrap.style.display    = 'none';
        loading.style.display  = 'block';

        fetch('?page=cubic-meter-used', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data.success) { showNotif('Error', data.message || 'Failed.'); return; }
            if (data.empty)    { empty.style.display = 'block'; return; }

            document.getElementById('cmu-stat-total').textContent  = fmtCu(data.total_consumption);
            document.getElementById('cmu-stat-meters').textContent = data.meter_count;
            document.getElementById('cmu-stat-avg').textContent    = fmtCu(data.avg_consumption);
            document.getElementById('cmu-stat-billed').textContent = fmt(data.total_billed);
            statsEl.style.display = 'grid';

            const periodLabel = document.getElementById('cmu-period').selectedOptions[0]?.text || data.billing_period;
            document.getElementById('cmu-period-label').textContent = periodLabel;

            // Village breakdown
            vBody.innerHTML = '';
            data.by_village.forEach(vg => {
                const row = document.createElement('div');
                row.className = 'grid-row cmu-vgrid';
                row.innerHTML = `
                    <div data-label="Village"><strong>${esc(vg.village_name)}</strong></div>
                    <div data-label="Meters" class="right">${vg.meter_count}</div>
                    <div data-label="Total Cu.M" class="right" style="font-weight:600;">${fmtCu(vg.total_cu)}</div>
                    <div data-label="Avg Cu.M" class="right">${fmtCu(vg.avg_cu)}</div>
                    <div data-label="Min" class="right" style="color:var(--success,#059669);">${fmtCu(vg.min_cu)}</div>
                    <div data-label="Max" class="right" style="color:var(--danger,#dc3545);">${fmtCu(vg.max_cu)}</div>
                    <div data-label="Billed" class="right" style="font-weight:600;">${fmt(vg.total_billed)}</div>
                `;
                vBody.appendChild(row);
            });
            // Total row
            const vTot = document.createElement('div');
            vTot.className = 'grid-row cmu-vgrid';
            vTot.style.cssText = 'font-weight:700;border-top:2px solid var(--border,#e2e8f0);';
            vTot.innerHTML = `
                <div><strong>TOTAL</strong></div>
                <div class="right">${data.meter_count}</div>
                <div class="right" style="color:var(--primary,#3b82f6);">${fmtCu(data.total_consumption)}</div>
                <div class="right">${fmtCu(data.avg_consumption)}</div>
                <div class="right" style="color:var(--success,#059669);">${fmtCu(data.min_consumption)}</div>
                <div class="right" style="color:var(--danger,#dc3545);">${fmtCu(data.max_consumption)}</div>
                <div class="right" style="color:var(--success,#059669);">${fmt(data.total_billed)}</div>
            `;
            vBody.appendChild(vTot);
            vWrap.style.display = 'block';

            // Rate class breakdown
            rBody.innerHTML = '';
            data.by_rate_class.forEach(rc => {
                const pct = data.total_consumption > 0 ? (rc.total_cu / data.total_consumption * 100).toFixed(1) : '0.0';
                const row = document.createElement('div');
                row.className = 'grid-row cmu-rgrid';
                row.innerHTML = `
                    <div data-label="Rate Class"><strong>${esc(rc.rate_class_name)}</strong></div>
                    <div data-label="Meters" class="right">${rc.meter_count}</div>
                    <div data-label="Total Cu.M" class="right" style="font-weight:600;">${fmtCu(rc.total_cu)}</div>
                    <div data-label="% of Total" class="right">${pct}%</div>
                    <div data-label="Billed" class="right" style="font-weight:600;">${fmt(rc.total_billed)}</div>
                `;
                rBody.appendChild(row);
            });
            rWrap.style.display = 'block';
            lastData = data;
            printBtn.disabled = false;
        })
        .catch(() => { loading.style.display = 'none'; showNotif('Error', 'Network error. Please try again.'); });
    });

    document.getElementById('cmu-print-btn').addEventListener('click', function() {
        if (!lastData) return;
        buildPrintArea(lastData);
        window.print();
    });

    function buildPrintArea(data) {
        const periodLabel = document.getElementById('cmu-period').selectedOptions[0]?.text || data.billing_period || '-';
        const generated = new Date().toLocaleString('en-US',{month:'short',day:'numeric',year:'numeric',hour:'numeric',minute:'2-digit'});

        function fmtCu(n) { return parseFloat(n||0).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2}); }
        function fmtAmt(n) { return '₱'+parseFloat(n||0).toLocaleString('en-PH',{minimumFractionDigits:2}); }

        const villageRows = (data.by_village||[]).map(vg => `<tr>
            <td>${vg.village_name||'-'}</td>
            <td class="right">${vg.meter_count}</td>
            <td class="right">${fmtCu(vg.total_cu)}</td>
            <td class="right">${fmtCu(vg.avg_cu)}</td>
            <td class="right">${fmtCu(vg.min_cu)}</td>
            <td class="right">${fmtCu(vg.max_cu)}</td>
            <td class="right">${fmtAmt(vg.total_billed)}</td>
        </tr>`).join('');

        const rateRows = (data.by_rate_class||[]).map(rc => {
            const pct = data.total_consumption > 0 ? (rc.total_cu/data.total_consumption*100).toFixed(1) : '0.0';
            return `<tr>
                <td>${rc.rate_class_name||'-'}</td>
                <td class="right">${rc.meter_count}</td>
                <td class="right">${fmtCu(rc.total_cu)}</td>
                <td class="right">${pct}%</td>
                <td class="right">${fmtAmt(rc.total_billed)}</td>
            </tr>`;
        }).join('');

        document.getElementById('print-area').innerHTML = `
            <div class="rpt-header">
                <p class="rpt-company">First Streamline Waterworks Inc.</p>
                <p class="rpt-title">Cubic Meter Used Report</p>
                <p class="rpt-meta">Billing Period: ${periodLabel}</p>
            </div>

            <div class="rpt-stats">
                <span>Total Cu.M Used: <strong>${fmtCu(data.total_consumption)}</strong></span>
                <span>Meters Billed: <strong>${data.meter_count}</strong></span>
                <span>Avg. Cu.M/Meter: <strong>${fmtCu(data.avg_consumption)}</strong></span>
                <span>Total Billing Amount: <strong>${fmtAmt(data.total_billed)}</strong></span>
            </div>

            <p class="rpt-section-title">Consumption by Village</p>
            <table>
                <thead><tr>
                    <th>Village</th>
                    <th class="right">Meters</th>
                    <th class="right">Total Cu.M</th>
                    <th class="right">Avg Cu.M</th>
                    <th class="right">Min</th>
                    <th class="right">Max</th>
                    <th class="right">Billed Amount</th>
                </tr></thead>
                <tbody>${villageRows||'<tr><td colspan="7" style="text-align:center">No data</td></tr>'}</tbody>
                <tfoot><tr>
                    <td><strong>TOTAL</strong></td>
                    <td class="right"><strong>${data.meter_count}</strong></td>
                    <td class="right"><strong>${fmtCu(data.total_consumption)}</strong></td>
                    <td class="right"><strong>${fmtCu(data.avg_consumption)}</strong></td>
                    <td class="right"><strong>${fmtCu(data.min_consumption)}</strong></td>
                    <td class="right"><strong>${fmtCu(data.max_consumption)}</strong></td>
                    <td class="right"><strong>${fmtAmt(data.total_billed)}</strong></td>
                </tr></tfoot>
            </table>

            <p class="rpt-section-title">Consumption by Rate Class</p>
            <table>
                <thead><tr>
                    <th>Rate Class</th>
                    <th class="right">Meters</th>
                    <th class="right">Total Cu.M</th>
                    <th class="right">% of Total</th>
                    <th class="right">Billed Amount</th>
                </tr></thead>
                <tbody>${rateRows||'<tr><td colspan="5" style="text-align:center">No data</td></tr>'}</tbody>
            </table>

            <div class="rpt-footer">
                <span>Generated: ${generated}</span>
                <span>First Streamline Waterworks Inc. &mdash; Confidential</span>
            </div>
        `;
    }
}());
</script>

<style>
@media print {
    .dashboard-welcome, .card, #cmu-stats, #cmu-notif, #cmu-initial, #cmu-loading, #cmu-empty { display: none !important; }
}
@page { size: landscape; margin: 1.5cm 1.5cm 2cm; }
</style>

<div id="print-area"></div>
