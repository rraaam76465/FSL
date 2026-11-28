<div class="dashboard-welcome">
    <h1 class="dashboard-title">Disconnection List</h1>
    <p class="dashboard-subtitle">Accounts with unpaid bills scheduled for disconnection — not yet actioned in the system</p>
</div>

<!-- Notification modal -->
<div id="dl-notif-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="dl-notif-title" style="font-size:1rem;"></strong>
            <button id="dl-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="dl-notif-message" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="text-align:right;">
            <button id="dl-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button>
        </div>
    </div>
</div>

<!-- Disconnect confirmation modal -->
<div id="dl-disconnect-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:340px;max-width:480px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
            <strong style="font-size:1rem;color:var(--danger,#dc3545);">
                <i class="bi bi-droplet-half"></i> Confirm Disconnection
            </strong>
            <button id="dl-disconnect-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p style="font-size:.82rem;color:var(--muted,#64748b);margin-bottom:16px;">Marking this account as disconnected records the physical disconnection in the system.</p>

        <div style="background:var(--surface,#f8fafc);border:1px solid var(--border,#e2e8f0);border-radius:6px;padding:12px;margin-bottom:16px;">
            <strong id="dl-dc-name" style="display:block;font-size:.9rem;margin-bottom:2px;"></strong>
            <span id="dl-dc-cic" style="font-size:.82rem;color:var(--muted,#64748b);"></span>
        </div>

        <div style="margin-bottom:14px;">
            <label style="font-size:.82rem;font-weight:600;display:block;margin-bottom:6px;">Disconnection Type <span style="color:var(--danger,#dc3545);">*</span></label>
            <div style="display:flex;gap:12px;">
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.87rem;">
                    <input type="radio" name="dc-type" value="permanent" checked> Permanent <span style="color:var(--muted,#64748b);font-size:.78rem;">(non-payment)</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.87rem;">
                    <input type="radio" name="dc-type" value="temporary"> Temporary <span style="color:var(--muted,#64748b);font-size:.78rem;">(voluntary)</span>
                </label>
            </div>
        </div>

        <div style="margin-bottom:18px;">
            <label for="dl-dc-notes" style="font-size:.82rem;font-weight:600;display:block;margin-bottom:6px;">Notes <span style="color:var(--muted,#64748b);font-weight:400;">(optional)</span></label>
            <input type="text" id="dl-dc-notes" class="form-control" placeholder="e.g. meter physically removed, customer notified" style="font-size:.87rem;">
        </div>

        <div class="form-actions" style="justify-content:flex-end;">
            <button id="dl-disconnect-cancel" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</button>
            <button id="dl-disconnect-confirm" class="btn btn-danger"><i class="bi bi-slash-circle"></i> Mark Disconnected</button>
        </div>
    </div>
</div>

<!-- Report Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Filter Parameters</h3>
    </div>
    <form id="filter-form" class="report-filters">
        <div class="form-group">
            <label for="billing-period">Billing Period</label>
            <select id="billing-period" name="billing_period" class="form-control">
                <option value="">All Periods</option>
                <?php foreach ($billingPeriods as $period): ?>
                    <option value="<?= htmlspecialchars($period) ?>"><?= htmlspecialchars($period) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="village-code">Village</label>
            <select id="village-code" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $v): ?>
                    <option value="<?= htmlspecialchars($v['village_code']) ?>"><?= htmlspecialchars($v['village_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="min-months">Min. Months Overdue</label>
            <select id="min-months" name="min_months_overdue" class="form-control">
                <option value="1">1+ months</option>
                <option value="2" selected>2+ months</option>
                <option value="3">3+ months</option>
                <option value="6">6+ months</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary" id="generate-btn">
                <i class="bi bi-search"></i> Generate
            </button>
            <button type="button" class="btn btn-secondary" id="print-btn">
                <i class="bi bi-printer"></i> Print
            </button>
        </div>
    </form>
</div>

<!-- Summary Stats -->
<div class="stats-grid" id="stats-section" style="display: none;">
    <div class="stat-card">
        <div class="stat-number danger" id="stat-accounts">0</div>
        <div class="stat-label">For Disconnection</div>
    </div>
    <div class="stat-card">
        <div class="stat-number warning" id="stat-arrears">₱0.00</div>
        <div class="stat-label">Total Arrears</div>
    </div>
    <div class="stat-card">
        <div class="stat-number primary" id="stat-avg-months">0</div>
        <div class="stat-label">Avg. Months Overdue</div>
    </div>
    <div class="stat-card">
        <div class="stat-number success" id="stat-villages">0</div>
        <div class="stat-label">Villages Affected</div>
    </div>
</div>

<!-- Disconnection List -->
<div class="card" id="results-card" style="display: none; margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-droplet-half"></i> Disconnection Schedule</h3>
        <span class="result-count" id="result-count"></span>
    </div>
    <div class="panel">
        <div class="grid-header disconnection-grid">
            <div>#</div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div>Block/Lot</div>
            <div class="center">Months</div>
            <div class="right">Balance</div>
            <div>Meter Serial</div>
            <div class="center">Action</div>
        </div>
        <div class="grid-body" id="results-body"></div>
    </div>
    <div class="pagination-bar" id="dl-pagination" style="display:none;">
        <button class="page-btn" id="dl-prev" disabled><i class="bi bi-chevron-left"></i> Prev</button>
        <span class="page-info" id="dl-page-info"></span>
        <button class="page-btn" id="dl-next">Next <i class="bi bi-chevron-right"></i></button>
    </div>
</div>

<!-- Village Breakdown -->
<div class="card" id="breakdown-card" style="display: none; margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-bar-chart"></i> Breakdown by Village</h3>
    </div>
    <div class="panel">
        <div class="grid-header breakdown-grid">
            <div>Village</div>
            <div class="center">Accounts</div>
            <div class="right">Total Arrears</div>
            <div class="center">Avg Months</div>
        </div>
        <div class="grid-body" id="breakdown-body"></div>
        <div class="grid-footer" id="breakdown-footer"></div>
    </div>
</div>

<style>
.report-filters {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr auto;
    gap: 1rem;
    padding: 1rem;
    align-items: end;
}
.filter-actions { display: flex; gap: .5rem; }

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin-top: 1rem;
}
.stat-card {
    background: var(--card, #fff);
    border: 1px solid var(--border, #e5e7eb);
    border-radius: 8px;
    padding: 1.25rem;
    text-align: center;
}
.stat-number { font-size: 2rem; font-weight: 700; }
.stat-number.danger  { color: #dc3545; }
.stat-number.warning { color: #f59e0b; }
.stat-number.primary { color: #6366f1; }
.stat-number.success { color: #059669; }
.stat-label { font-size: .8rem; color: var(--muted, #6c757d); margin-top: .25rem; }

.disconnection-grid {
    grid-template-columns: 44px 108px 1fr 200px 88px 72px 110px 150px 52px;
}
.breakdown-grid { grid-template-columns: 1fr 100px 150px 100px; }

.grid-footer {
    display: grid;
    gap: 0 12px;
    padding: 12px 33px 12px 16px;
    background: var(--header-bg, #f8f9fa);
    font-weight: 700;
    border-top: 2px solid var(--border, #e5e7eb);
    font-size: 0.75rem;
}

.months-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-weight: 600;
    font-size: .85rem;
}
.months-badge.severe  { background: #fef2f2; color: #dc3545; }
.months-badge.warning { background: #fef3c7; color: #92400e; }
.months-badge.mild    { background: #dbeafe; color: #1d4ed8; }

.balance-amount { font-weight: 600; color: #dc3545; }
.result-count   { font-size: .85rem; color: var(--muted, #64748b); }

.btn-danger {
    background: #dc3545;
    color: #fff;
    border: 1px solid #dc3545;
    padding: .45rem .9rem;
    border-radius: 6px;
    cursor: pointer;
    font-size: .85rem;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
}
.btn-danger:hover { background: #bb2d3b; border-color: #bb2d3b; }

.dc-action-btn {
    background: none;
    border: 1px solid #dc3545;
    color: #dc3545;
    padding: 4px 8px;
    border-radius: 4px;
    cursor: pointer;
    font-size: .85rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background .15s, color .15s;
}
.dc-action-btn:hover { background: #dc3545; color: #fff; }
.dc-action-btn:disabled { opacity: .45; cursor: not-allowed; }

@media (max-width: 768px) {
    .report-filters { grid-template-columns: 1fr; }
    .stats-grid     { grid-template-columns: repeat(2, 1fr); }
    .disconnection-grid, .breakdown-grid { display: none; }
    .grid-row { grid-template-columns: 1fr; gap: 8px; }
}
@media print {
    .dashboard-welcome, .card, #stats-section, #dl-notif-modal, #dl-disconnect-modal { display: none !important; }
}
@page { size: landscape; margin: 1.5cm 1.5cm 2cm; }
</style>

<div id="print-area"></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let lastData = null;

    // ── Notification modal ──────────────────────────────────────
    function showNotif(msg, title = 'Notice') {
        document.getElementById('dl-notif-title').textContent = title;
        document.getElementById('dl-notif-message').textContent = msg;
        document.getElementById('dl-notif-modal').style.display = 'flex';
    }
    document.getElementById('dl-notif-ok').addEventListener('click',    () => document.getElementById('dl-notif-modal').style.display = 'none');
    document.getElementById('dl-notif-close').addEventListener('click', () => document.getElementById('dl-notif-modal').style.display = 'none');

    // ── Disconnect modal state ──────────────────────────────────
    let pendingCustomer = null; // { id, cic, name }

    function openDisconnectModal(customerId, cic, name) {
        pendingCustomer = { id: customerId, cic, name };
        document.getElementById('dl-dc-name').textContent = name;
        document.getElementById('dl-dc-cic').textContent  = 'CIC: ' + cic;
        document.getElementById('dl-dc-notes').value = '';
        document.querySelector('input[name="dc-type"][value="permanent"]').checked = true;
        document.getElementById('dl-disconnect-modal').style.display = 'flex';
    }
    document.getElementById('dl-disconnect-close').addEventListener('click',  () => document.getElementById('dl-disconnect-modal').style.display = 'none');
    document.getElementById('dl-disconnect-cancel').addEventListener('click', () => document.getElementById('dl-disconnect-modal').style.display = 'none');

    document.getElementById('dl-disconnect-confirm').addEventListener('click', function () {
        if (!pendingCustomer) return;
        const type  = document.querySelector('input[name="dc-type"]:checked').value;
        const notes = document.getElementById('dl-dc-notes').value.trim();

        this.disabled = true;
        this.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';

        const fd = new FormData();
        fd.append('action', 'mark_disconnected');
        fd.append('customer_id', pendingCustomer.id);
        fd.append('disconnection_type', type);
        fd.append('notes', notes);

        fetch('?page=disconnection-list', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(data => {
            document.getElementById('dl-disconnect-modal').style.display = 'none';
            if (data.success) {
                // Remove the row from the list
                const row = document.querySelector('.grid-row[data-customer-id="' + pendingCustomer.id + '"]');
                if (row) {
                    row.style.transition = 'opacity .3s';
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 320);
                }
                // Update count
                const current = parseInt(document.getElementById('result-count').textContent) || 0;
                document.getElementById('result-count').textContent = Math.max(0, current - 1) + ' account(s)';
                document.getElementById('stat-accounts').textContent = Math.max(0, (parseInt(document.getElementById('stat-accounts').textContent) || 0) - 1);

                showNotif(data.message, 'Disconnection Recorded');
            } else {
                showNotif(data.message || 'Failed to record disconnection.', 'Error');
            }
        })
        .catch(() => showNotif('Failed to record disconnection. Please try again.', 'Error'))
        .finally(() => {
            this.disabled = false;
            this.innerHTML = '<i class="bi bi-slash-circle"></i> Mark Disconnected';
            pendingCustomer = null;
        });
    });

    // ── Report generation ───────────────────────────────────────
    const filterForm  = document.getElementById('filter-form');
    const generateBtn = document.getElementById('generate-btn');
    const printBtn    = document.getElementById('print-btn');
    let currentPage   = 1;

    document.getElementById('dl-prev').addEventListener('click', function () {
        if (currentPage > 1) { currentPage--; generateReport(false); }
    });
    document.getElementById('dl-next').addEventListener('click', function () {
        currentPage++; generateReport(false);
    });

    filterForm.addEventListener('submit', function (e) { e.preventDefault(); currentPage = 1; generateReport(); });
    printBtn.addEventListener('click', function() {
        if (!lastData) return;
        buildPrintArea(lastData);
        window.print();
    });

    function buildPrintArea(data) {
        const generated = new Date().toLocaleString('en-US', {month:'short', day:'numeric', year:'numeric', hour:'numeric', minute:'2-digit'});
        const s = data.summary;

        const rows = (data.accounts||[]).map((acc, i) => {
            const name = acc.lastname + ', ' + acc.firstname;
            const blockLot = [acc.block ? 'B-'+acc.block : '', acc.lot ? 'L-'+acc.lot : ''].filter(Boolean).join(' ') || '-';
            return `<tr>
                <td class="center">${i+1}</td>
                <td>${acc.cic||'-'}</td>
                <td>${name}</td>
                <td>${acc.village_name||acc.village_code||'-'}</td>
                <td>${blockLot}</td>
                <td class="center">${acc.months_overdue}</td>
                <td class="right" style="color:#c00;">₱${parseFloat(acc.total_balance||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                <td>${acc.meter_number||'-'}</td>
            </tr>`;
        }).join('');

        const villageRows = (data.by_village||[]).map(v => `<tr>
            <td>${v.village_name||v.village_code}</td>
            <td class="center">${v.account_count}</td>
            <td class="right" style="color:#c00;">₱${parseFloat(v.total_arrears||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
            <td class="center">${v.avg_months}</td>
        </tr>`).join('');

        document.getElementById('print-area').innerHTML = `
            <div class="rpt-header">
                <p class="rpt-company">First Streamline Waterworks Inc.</p>
                <p class="rpt-title">Disconnection Schedule</p>
                <p class="rpt-meta">Generated: ${generated}</p>
            </div>

            <div class="rpt-stats">
                <span>For Disconnection: <strong>${s.total_accounts}</strong></span>
                <span>Total Arrears: <strong>₱${parseFloat(s.total_arrears||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></span>
                <span>Avg. Months Overdue: <strong>${s.avg_months_overdue}</strong></span>
                <span>Villages Affected: <strong>${s.villages_affected}</strong></span>
            </div>

            <table>
                <thead><tr>
                    <th class="center" style="width:22pt">#</th>
                    <th style="width:78pt">CIC</th>
                    <th>Customer Name</th>
                    <th style="width:80pt">Village</th>
                    <th style="width:60pt">Block/Lot</th>
                    <th class="center" style="width:50pt">Months</th>
                    <th class="right" style="width:80pt">Balance</th>
                    <th style="width:90pt">Meter Serial</th>
                </tr></thead>
                <tbody>${rows||'<tr><td colspan="8" style="text-align:center">No accounts found</td></tr>'}</tbody>
                <tfoot><tr>
                    <td colspan="5"><strong>TOTAL</strong></td>
                    <td class="center"><strong>${s.avg_months_overdue} avg</strong></td>
                    <td class="right" style="color:#c00;"><strong>₱${parseFloat(s.total_arrears||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></td>
                    <td></td>
                </tr></tfoot>
            </table>

            ${villageRows ? `
            <p class="rpt-section-title">Breakdown by Village</p>
            <table>
                <thead><tr>
                    <th>Village</th><th class="center">Accounts</th>
                    <th class="right">Total Arrears</th><th class="center">Avg. Months</th>
                </tr></thead>
                <tbody>${villageRows}</tbody>
                <tfoot><tr>
                    <td><strong>TOTAL</strong></td>
                    <td class="center"><strong>${s.total_accounts}</strong></td>
                    <td class="right" style="color:#c00;"><strong>₱${parseFloat(s.total_arrears||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></td>
                    <td class="center"><strong>${s.avg_months_overdue}</strong></td>
                </tr></tfoot>
            </table>` : ''}

            <div class="rpt-footer">
                <span>Generated: ${generated}</span>
                <span>First Streamline Waterworks Inc. &mdash; Confidential</span>
            </div>
        `;
    }

    function generateReport(resetBreakdown = true) {
        const formData = new FormData(filterForm);
        formData.append('action', 'generate_report');
        formData.append('page', currentPage);

        generateBtn.disabled = true;
        generateBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Loading...';

        fetch('?page=disconnection-list', {
            method: 'POST', body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                lastData = data;
                displayResults(data);
            } else {
                showNotif(data.message || 'Failed to generate report.', 'Error');
            }
        })
        .catch(() => showNotif('Failed to generate report. Please try again.', 'Error'))
        .finally(() => {
            generateBtn.disabled = false;
            generateBtn.innerHTML = '<i class="bi bi-search"></i> Generate';
        });
    }

    function displayResults(data) {
        // Stats
        document.getElementById('stat-accounts').textContent   = data.summary.total_accounts;
        document.getElementById('stat-arrears').textContent    = '₱' + parseFloat(data.summary.total_arrears).toLocaleString('en-PH', { minimumFractionDigits: 2 });
        document.getElementById('stat-avg-months').textContent = data.summary.avg_months_overdue;
        document.getElementById('stat-villages').textContent   = data.summary.villages_affected;
        document.getElementById('stats-section').style.display = 'grid';

        const resultsBody = document.getElementById('results-body');
        const resultCount = document.getElementById('result-count');

        const pag = data.pagination;
        if (data.accounts.length === 0) {
            resultsBody.innerHTML = '<div class="empty-state"><i class="bi bi-check-circle"></i><p>No accounts pending disconnection</p></div>';
            resultCount.textContent = '0 accounts';
            document.getElementById('dl-pagination').style.display = 'none';
        } else {
            const start = (pag.current_page - 1) * pag.per_page + 1;
            const end   = Math.min(start + data.accounts.length - 1, pag.total_filtered);
            resultCount.textContent = `${start}–${end} of ${pag.total_filtered} account(s)`;
            currentPage = pag.current_page;

            resultsBody.innerHTML = data.accounts.map((acc, idx) => {
                const badgeClass = acc.months_overdue >= 4 ? 'severe' : (acc.months_overdue >= 2 ? 'warning' : 'mild');
                const blockLot   = [acc.block ? 'B-' + acc.block : '', acc.lot ? 'L-' + acc.lot : ''].filter(Boolean).join(' ');
                const fullName   = acc.lastname + ', ' + acc.firstname;
                const rowNum     = start + idx;
                return `
                    <div class="grid-row disconnection-grid" data-customer-id="${acc.customer_id}">
                        <div data-label="#">${rowNum}</div>
                        <div data-label="CIC"><strong class="mono" style="color:var(--color-primary-500,#3b82f6)">${acc.cic || '-'}</strong></div>
                        <div data-label="Customer"><strong>${fullName}</strong></div>
                        <div data-label="Village">${acc.village_name || acc.village_code || '-'}</div>
                        <div data-label="Block/Lot">${blockLot || '-'}</div>
                        <div data-label="Months" class="center">
                            <span class="months-badge ${badgeClass}">${acc.months_overdue}</span>
                        </div>
                        <div data-label="Balance" class="right balance-amount">₱${parseFloat(acc.total_balance).toLocaleString('en-PH', { minimumFractionDigits: 2 })}</div>
                        <div data-label="Meter" class="mono">${acc.meter_number || '-'}</div>
                        <div data-label="Action" class="center">
                            <button class="dc-action-btn" title="Mark as Disconnected" data-id="${acc.customer_id}" data-cic="${acc.cic}" data-name="${fullName}">
                                <i class="bi bi-slash-circle"></i>
                            </button>
                        </div>
                    </div>`;
            }).join('');

            // Wire up Disconnect buttons
            resultsBody.querySelectorAll('.dc-action-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    openDisconnectModal(this.dataset.id, this.dataset.cic, this.dataset.name);
                });
            });

            // Pagination controls
            const pagEl = document.getElementById('dl-pagination');
            if (pag.total_pages > 1) {
                document.getElementById('dl-page-info').textContent = `Page ${pag.current_page} of ${pag.total_pages}`;
                document.getElementById('dl-prev').disabled = pag.current_page <= 1;
                document.getElementById('dl-next').disabled = pag.current_page >= pag.total_pages;
                pagEl.style.display = 'flex';
            } else {
                pagEl.style.display = 'none';
            }
        }

        document.getElementById('results-card').style.display = 'block';

        // Village breakdown
        const breakdownBody   = document.getElementById('breakdown-body');
        const breakdownFooter = document.getElementById('breakdown-footer');

        if (data.by_village.length > 0) {
            breakdownBody.innerHTML = data.by_village.map(v => `
                <div class="grid-row breakdown-grid">
                    <div data-label="Village"><strong>${v.village_name || v.village_code}</strong></div>
                    <div data-label="Accounts" class="center">${v.account_count}</div>
                    <div data-label="Arrears" class="right balance-amount">₱${parseFloat(v.total_arrears).toLocaleString('en-PH', { minimumFractionDigits: 2 })}</div>
                    <div data-label="Avg Months" class="center">${v.avg_months}</div>
                </div>`).join('');

            breakdownFooter.style.gridTemplateColumns = '1fr 100px 150px 100px';
            breakdownFooter.innerHTML = `
                <div style="font-weight:700;">TOTAL</div>
                <div class="center" style="font-weight:700;">${data.summary.total_accounts}</div>
                <div class="right balance-amount" style="font-weight:700;">₱${parseFloat(data.summary.total_arrears).toLocaleString('en-PH', { minimumFractionDigits: 2 })}</div>
                <div class="center" style="font-weight:700;">${data.summary.avg_months_overdue}</div>`;

            document.getElementById('breakdown-card').style.display = 'block';
        }
    }

    generateReport();
});
</script>
