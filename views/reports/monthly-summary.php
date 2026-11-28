<div class="dashboard-welcome">
    <h1 class="dashboard-title">Monthly Summary</h1>
    <p class="dashboard-subtitle">Billed vs collected vs outstanding per billing period</p>
</div>

<div id="ms-notif" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="ms-notif-title" style="font-size:1rem;"></strong>
            <button id="ms-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="ms-notif-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="text-align:right;"><button id="ms-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button></div>
    </div>
</div>

<!-- Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Report Parameters</h3>
    </div>
    <form id="ms-form" class="report-filters">
        <div class="form-group">
            <label for="ms-period">Billing Period <span style="color:var(--danger,#dc3545);">*</span></label>
            <select id="ms-period" name="period_code" class="form-control" required>
                <option value="">— Select Period —</option>
                <?php
                $months = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
                foreach ($billingPeriods as $p):
                ?>
                    <option value="<?= htmlspecialchars($p['period_code']) ?>">
                        <?= $months[(int)$p['billing_month']] . ' ' . $p['billing_year'] ?>
                        <?= $p['status'] === 'open' ? ' (Current)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Generate</button>
            <button type="button" id="ms-print-btn" class="btn btn-secondary" disabled><i class="bi bi-printer"></i> Print</button>
        </div>
    </form>
</div>

<!-- Top Stats -->
<div id="ms-stats" style="display:none;grid-template-columns:repeat(4,1fr);gap:1rem;margin-top:1rem;">
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="ms-stat-billed" style="font-size:1.5rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Billed</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="ms-stat-collected" style="font-size:1.5rem;font-weight:700;color:var(--success,#059669);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Collected</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="ms-stat-outstanding" style="font-size:1.5rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Outstanding</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="ms-stat-rate" style="font-size:2rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Collection Rate</div>
    </div>
</div>

<!-- Village Breakdown -->
<div id="ms-village-wrap" class="card" style="display:none;margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-house-fill"></i> Billing by Village</h3>
        <span id="ms-period-label" style="color:var(--muted,#64748b);font-size:.875rem;"></span>
    </div>
    <div class="grid-header ms-vgrid">
        <div>Village</div>
        <div class="right">Bills</div>
        <div class="right">Billed</div>
        <div class="right">Collected</div>
        <div class="right">Outstanding</div>
        <div class="right">Cu.M Used</div>
        <div class="right">Collection %</div>
    </div>
    <div id="ms-village-body"></div>
</div>

<!-- Payment Methods + Stats row -->
<div id="ms-bottom-wrap" style="display:none;grid-template-columns:1fr 1fr;gap:1rem;margin-top:1rem;">
    <!-- Payment Methods -->
    <div class="card">
        <div class="table-header">
            <h3 class="table-title"><i class="bi bi-credit-card"></i> Payment Methods</h3>
        </div>
        <div class="grid-header ms-pgrid">
            <div>Method</div>
            <div class="right">Transactions</div>
            <div class="right">Amount</div>
        </div>
        <div id="ms-pay-body"></div>
        <div id="ms-pay-total" class="grid-row ms-pgrid" style="font-weight:700;border-top:2px solid var(--border,#e2e8f0);"></div>
    </div>

    <!-- OR Stats + Account Activity -->
    <div style="display:flex;flex-direction:column;gap:1rem;">
        <!-- Receipt Stats -->
        <div class="card" style="padding:1.25rem;">
            <div style="font-size:.85rem;font-weight:600;color:var(--text,#1e293b);margin-bottom:.75rem;"><i class="bi bi-receipt"></i> Receipt Statistics</div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.75rem;text-align:center;">
                <div>
                    <div id="ms-or-issued" style="font-size:1.5rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
                    <div style="font-size:.75rem;color:var(--muted,#64748b);">ORs Issued</div>
                </div>
                <div>
                    <div id="ms-or-cancelled" style="font-size:1.5rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
                    <div style="font-size:.75rem;color:var(--muted,#64748b);">Cancelled</div>
                </div>
                <div>
                    <div id="ms-or-partial" style="font-size:1.5rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
                    <div style="font-size:.75rem;color:var(--muted,#64748b);">Partial Pay</div>
                </div>
            </div>
        </div>

        <!-- Account Activity -->
        <div class="card" style="padding:1.25rem;">
            <div style="font-size:.85rem;font-weight:600;color:var(--text,#1e293b);margin-bottom:.75rem;"><i class="bi bi-activity"></i> Account Activity (Period)</div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.75rem;text-align:center;margin-bottom:.75rem;">
                <div>
                    <div id="ms-act-new" style="font-size:1.5rem;font-weight:700;color:var(--success,#059669);">—</div>
                    <div style="font-size:.75rem;color:var(--muted,#64748b);">New Connections</div>
                </div>
                <div>
                    <div id="ms-act-disc" style="font-size:1.5rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
                    <div style="font-size:.75rem;color:var(--muted,#64748b);">Disconnected</div>
                </div>
                <div>
                    <div id="ms-act-recon" style="font-size:1.5rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
                    <div style="font-size:.75rem;color:var(--muted,#64748b);">Reconnected</div>
                </div>
            </div>
            <div style="border-top:1px solid var(--border,#e2e8f0);padding-top:.75rem;">
                <div style="font-size:.72rem;color:var(--muted,#64748b);font-weight:600;margin-bottom:.5rem;">CURRENT ACCOUNT STATUS</div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.5rem;text-align:center;">
                    <div>
                        <div id="ms-acct-active" style="font-size:1.25rem;font-weight:700;color:var(--success,#059669);">—</div>
                        <div style="font-size:.75rem;color:var(--muted,#64748b);">Active</div>
                    </div>
                    <div>
                        <div id="ms-acct-hold" style="font-size:1.25rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
                        <div style="font-size:.75rem;color:var(--muted,#64748b);">On Hold</div>
                    </div>
                    <div>
                        <div id="ms-acct-disc" style="font-size:1.25rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
                        <div style="font-size:.75rem;color:var(--muted,#64748b);">Disconnected</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="ms-initial" class="empty-state">
    <i class="bi bi-bar-chart" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
    <p>Select a billing period and click <strong>Generate</strong>.</p>
</div>
<div id="ms-loading" style="display:none;padding:32px;text-align:center;color:var(--muted,#64748b);">
    <i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;display:inline-block;font-size:1.4rem;"></i>
    <span style="margin-left:8px;font-size:.9rem;">Generating report...</span>
</div>
<div id="ms-empty" class="empty-state" style="display:none;">
    <i class="bi bi-bar-chart" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
    <p>No billing data found for the selected period.</p>
</div>

<style>
.ms-vgrid { grid-template-columns: 1fr 60px 130px 130px 130px 110px 100px; }
.ms-pgrid { grid-template-columns: 1fr 100px 130px; }
@media (max-width: 900px) {
    #ms-bottom-wrap { grid-template-columns: 1fr !important; }
}
@media (max-width: 768px) {
    .ms-vgrid, .ms-pgrid { grid-template-columns: 1fr; }
}
</style>

<script>
(function () {
    const form       = document.getElementById('ms-form');
    const loading    = document.getElementById('ms-loading');
    const empty      = document.getElementById('ms-empty');
    const initial    = document.getElementById('ms-initial');
    const statsEl    = document.getElementById('ms-stats');
    const vWrap      = document.getElementById('ms-village-wrap');
    const vBody      = document.getElementById('ms-village-body');
    const bottomWrap = document.getElementById('ms-bottom-wrap');
    const payBody    = document.getElementById('ms-pay-body');
    const payTotal   = document.getElementById('ms-pay-total');
    const notifModal = document.getElementById('ms-notif');
    const printBtn   = document.getElementById('ms-print-btn');
    let lastData = null;

    function showNotif(title, msg) {
        document.getElementById('ms-notif-title').textContent = title;
        document.getElementById('ms-notif-msg').textContent   = msg;
        notifModal.style.display = 'flex';
    }
    document.getElementById('ms-notif-close').addEventListener('click', () => notifModal.style.display = 'none');
    document.getElementById('ms-notif-ok').addEventListener('click',   () => notifModal.style.display = 'none');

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
    function rateColor(rate) {
        if (rate >= 90) return 'var(--success,#059669)';
        if (rate >= 70) return 'var(--warning,#f59e0b)';
        return 'var(--danger,#dc3545)';
    }

    function buildPrintArea(data) {
        const periodLabel = document.getElementById('ms-period').selectedOptions[0]?.text || '-';
        const generated = new Date().toLocaleString('en-US',{month:'short',day:'numeric',year:'numeric',hour:'numeric',minute:'2-digit'});

        function fmt(n) { return '₱'+parseFloat(n||0).toLocaleString('en-PH',{minimumFractionDigits:2}); }
        function fmtCu(n) { return parseFloat(n||0).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2}); }
        function rateColor(r) { return r>=90?'#059669':r>=70?'#f59e0b':'#dc3545'; }

        const villageRows = (data.by_village||[]).map(vg => `<tr>
            <td>${vg.village_name||'-'}</td>
            <td class="right">${vg.bill_count}</td>
            <td class="right">${fmt(vg.billed_amount)}</td>
            <td class="right" style="color:#059669;">${fmt(vg.collected_amount)}</td>
            <td class="right" style="color:#dc3545;">${fmt(vg.outstanding)}</td>
            <td class="right">${fmtCu(vg.total_consumption)}</td>
            <td class="right" style="font-weight:600;color:${rateColor(vg.collection_rate)};">${vg.collection_rate}%</td>
        </tr>`).join('');

        let totalTx = 0, totalAmt = 0;
        const methodRows = (data.pay_methods||[]).map(pm => {
            totalTx  += parseInt(pm.tx_count||0);
            totalAmt += parseFloat(pm.total_amount||0);
            return `<tr>
                <td>${pm.method_name||'-'}</td>
                <td class="right">${pm.tx_count}</td>
                <td class="right">${fmt(pm.total_amount)}</td>
            </tr>`;
        }).join('');

        document.getElementById('print-area').innerHTML = `
            <div class="rpt-header">
                <p class="rpt-company">First Streamline Waterworks Inc.</p>
                <p class="rpt-title">Monthly Summary</p>
                <p class="rpt-meta">Billing Period: ${periodLabel}</p>
            </div>

            <div class="rpt-stats">
                <span>Total Billed: <strong>${fmt(data.total_billed)}</strong></span>
                <span>Total Collected: <strong>${fmt(data.total_collected)}</strong></span>
                <span>Outstanding: <strong>${fmt(data.total_outstanding)}</strong></span>
                <span>Collection Rate: <strong style="color:${rateColor(data.collection_rate)};">${data.collection_rate}%</strong></span>
            </div>

            <p class="rpt-section-title">Billing by Village</p>
            <table>
                <thead><tr>
                    <th>Village</th>
                    <th class="right">Bills</th>
                    <th class="right">Billed</th>
                    <th class="right">Collected</th>
                    <th class="right">Outstanding</th>
                    <th class="right">Cu.M Used</th>
                    <th class="right">Collection %</th>
                </tr></thead>
                <tbody>${villageRows||'<tr><td colspan="7" style="text-align:center">No data</td></tr>'}</tbody>
                <tfoot><tr>
                    <td><strong>TOTAL</strong></td>
                    <td class="right"><strong>${data.total_bill_count}</strong></td>
                    <td class="right"><strong>${fmt(data.total_billed)}</strong></td>
                    <td class="right" style="color:#059669;"><strong>${fmt(data.total_collected)}</strong></td>
                    <td class="right" style="color:#dc3545;"><strong>${fmt(data.total_outstanding)}</strong></td>
                    <td class="right"><strong>${fmtCu(data.total_consumption||0)}</strong></td>
                    <td class="right" style="color:${rateColor(data.collection_rate)};"><strong>${data.collection_rate}%</strong></td>
                </tr></tfoot>
            </table>

            <div class="rpt-two-col">
                <div class="rpt-info-box">
                    <h4>Payment Methods</h4>
                    <table>
                        <thead><tr><th>Method</th><th class="right">Transactions</th><th class="right">Amount</th></tr></thead>
                        <tbody>${methodRows||'<tr><td colspan="3" style="text-align:center">No data</td></tr>'}</tbody>
                        <tfoot><tr>
                            <td><strong>TOTAL</strong></td>
                            <td class="right"><strong>${totalTx}</strong></td>
                            <td class="right"><strong>${fmt(totalAmt)}</strong></td>
                        </tr></tfoot>
                    </table>
                </div>
                <div>
                    <div class="rpt-info-box" style="margin-bottom:8pt;">
                        <h4>Receipt Statistics</h4>
                        <div class="rpt-info-row"><span>ORs Issued</span><strong>${data.or_issued||0}</strong></div>
                        <div class="rpt-info-row"><span>Cancelled</span><strong>${data.or_cancelled||0}</strong></div>
                        <div class="rpt-info-row"><span>Partial Payments</span><strong>${data.partial_payments||0}</strong></div>
                    </div>
                    <div class="rpt-info-box">
                        <h4>Account Activity (Period)</h4>
                        <div class="rpt-info-row"><span>New Connections</span><strong>${data.new_connections||0}</strong></div>
                        <div class="rpt-info-row"><span>Disconnected</span><strong>${data.disconnections||0}</strong></div>
                        <div class="rpt-info-row"><span>Reconnected</span><strong>${data.reconnections||0}</strong></div>
                        <div class="rpt-info-row" style="margin-top:4pt;border-top:0.5pt solid #ccc;padding-top:4pt;"><span>Active Accounts</span><strong>${data.active_accounts||0}</strong></div>
                        <div class="rpt-info-row"><span>On Hold</span><strong>${data.on_hold_accounts||0}</strong></div>
                        <div class="rpt-info-row"><span>Disconnected</span><strong>${data.disc_accounts||0}</strong></div>
                    </div>
                </div>
            </div>

            <div class="rpt-footer">
                <span>Generated: ${generated}</span>
                <span>First Streamline Waterworks Inc. &mdash; Confidential</span>
            </div>
        `;
    }

    form.addEventListener('submit', e => {
        e.preventDefault();
        const fd = new FormData(form);
        fd.append('action', 'generate_report');

        initial.style.display    = 'none';
        empty.style.display      = 'none';
        statsEl.style.display    = 'none';
        vWrap.style.display      = 'none';
        bottomWrap.style.display = 'none';
        loading.style.display    = 'block';

        fetch('?page=monthly-summary', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data.success) { showNotif('Error', data.message || 'Failed.'); return; }
            if (!data.total_bill_count) { empty.style.display = 'block'; return; }

            // Top stats
            document.getElementById('ms-stat-billed').textContent     = fmt(data.total_billed);
            document.getElementById('ms-stat-collected').textContent   = fmt(data.total_collected);
            document.getElementById('ms-stat-outstanding').textContent = fmt(data.total_outstanding);
            document.getElementById('ms-stat-rate').textContent        = data.collection_rate + '%';
            document.getElementById('ms-stat-rate').style.color        = rateColor(data.collection_rate);
            statsEl.style.display = 'grid';

            const periodLabel = document.getElementById('ms-period').selectedOptions[0]?.text || '';
            document.getElementById('ms-period-label').textContent = periodLabel;

            // Village breakdown
            vBody.innerHTML = '';
            data.by_village.forEach(vg => {
                const row = document.createElement('div');
                row.className = 'grid-row ms-vgrid';
                const rc = rateColor(vg.collection_rate);
                row.innerHTML = `
                    <div data-label="Village"><strong>${esc(vg.village_name)}</strong></div>
                    <div data-label="Bills" class="right">${vg.bill_count}</div>
                    <div data-label="Billed" class="right">${fmt(vg.billed_amount)}</div>
                    <div data-label="Collected" class="right" style="color:var(--success,#059669);">${fmt(vg.collected_amount)}</div>
                    <div data-label="Outstanding" class="right" style="color:var(--danger,#dc3545);">${fmt(vg.outstanding)}</div>
                    <div data-label="Cu.M Used" class="right">${fmtCu(vg.total_consumption)}</div>
                    <div data-label="Collection %" class="right" style="font-weight:600;color:${rc};">${vg.collection_rate}%</div>
                `;
                vBody.appendChild(row);
            });
            const vTot = document.createElement('div');
            vTot.className = 'grid-row ms-vgrid';
            vTot.style.cssText = 'font-weight:700;border-top:2px solid var(--border,#e2e8f0);';
            const totRc = rateColor(data.collection_rate);
            vTot.innerHTML = `
                <div><strong>TOTAL</strong></div>
                <div class="right">${data.total_bill_count}</div>
                <div class="right">${fmt(data.total_billed)}</div>
                <div class="right" style="color:var(--success,#059669);">${fmt(data.total_collected)}</div>
                <div class="right" style="color:var(--danger,#dc3545);">${fmt(data.total_outstanding)}</div>
                <div class="right">${fmtCu(data.total_consumption)}</div>
                <div class="right" style="color:${totRc};">${data.collection_rate}%</div>
            `;
            vBody.appendChild(vTot);
            vWrap.style.display = 'block';

            // Payment methods
            payBody.innerHTML = '';
            let totalTx = 0, totalAmt = 0;
            data.pay_methods.forEach(pm => {
                const row = document.createElement('div');
                row.className = 'grid-row ms-pgrid';
                row.innerHTML = `
                    <div data-label="Method"><strong>${esc(pm.method_name)}</strong></div>
                    <div data-label="Transactions" class="right">${pm.tx_count}</div>
                    <div data-label="Amount" class="right">${fmt(pm.total_amount)}</div>
                `;
                payBody.appendChild(row);
                totalTx  += parseInt(pm.tx_count  || 0);
                totalAmt += parseFloat(pm.total_amount || 0);
            });
            payTotal.innerHTML = `
                <div><strong>TOTAL</strong></div>
                <div class="right">${totalTx}</div>
                <div class="right">${fmt(totalAmt)}</div>
            `;

            // OR / Receipt stats
            document.getElementById('ms-or-issued').textContent    = data.or_issued;
            document.getElementById('ms-or-cancelled').textContent = data.or_cancelled;
            document.getElementById('ms-or-partial').textContent   = data.partial_payments;

            // Account activity
            document.getElementById('ms-act-new').textContent    = data.new_connections;
            document.getElementById('ms-act-disc').textContent   = data.disconnections;
            document.getElementById('ms-act-recon').textContent  = data.reconnections;
            document.getElementById('ms-acct-active').textContent = data.active_accounts;
            document.getElementById('ms-acct-hold').textContent   = data.on_hold_accounts;
            document.getElementById('ms-acct-disc').textContent   = data.disc_accounts;

            bottomWrap.style.display = 'grid';
            lastData = data;
            printBtn.disabled = false;
        })
        .catch(() => { loading.style.display = 'none'; showNotif('Error', 'Network error. Please try again.'); });
    });

    document.getElementById('ms-print-btn').addEventListener('click', function() {
        if (!lastData) return;
        buildPrintArea(lastData);
        window.print();
    });
}());
</script>

<style>
@media print {
    .dashboard-welcome, .card, #ms-stats, #ms-notif, #ms-initial, #ms-loading, #ms-empty { display: none !important; }
}
@page { size: landscape; margin: 1.5cm 1.5cm 2cm; }
</style>

<div id="print-area"></div>
