<div class="dashboard-welcome">
    <h1 class="dashboard-title">Collection Report</h1>
    <p class="dashboard-subtitle">Financial collection tracking and analysis</p>
</div>

<!-- Report Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Report Parameters</h3>
    </div>
    <form id="report-form" class="report-filters">
        <div class="form-group">
            <label for="date-from">Date From</label>
            <input type="date" id="date-from" name="date_from" class="form-control" value="<?= date('Y-m-01') ?>">
        </div>
        <div class="form-group">
            <label for="date-to">Date To</label>
            <input type="date" id="date-to" name="date_to" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label for="village">Village</label>
            <select id="village" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $village): ?>
                    <option value="<?= htmlspecialchars($village['village_code']) ?>">
                        <?= htmlspecialchars($village['village_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="report-type">Report Type</label>
            <select id="report-type" name="report_type" class="form-control">
                <option value="detailed">Detailed</option>
                <option value="summary">Summary Only</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary" id="generate-btn">
                <i class="bi bi-search"></i> Generate
            </button>
            <button type="button" class="btn btn-secondary" id="print-btn" disabled>
                <i class="bi bi-printer"></i> Print
            </button>
        </div>
    </form>
</div>

<!-- Summary Stats (initially hidden) -->
<div id="summary-section" style="display: none;">
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-value" id="stat-total">P0.00</div>
            <div class="stat-label">Total Collections</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" id="stat-transactions">0</div>
            <div class="stat-label">Transactions</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" id="stat-penalty">P0.00</div>
            <div class="stat-label">Penalties</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" id="stat-discount">P0.00</div>
            <div class="stat-label">Discounts</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" id="stat-advance">P0.00</div>
            <div class="stat-label">Advance Generated</div>
        </div>
    </div>
</div>

<!-- Report Tabs -->
<div class="card" id="report-section" style="display: none; margin-top: 1rem;">
    <div class="report-tabs">
        <button class="tab-btn active" data-tab="by-village">
            <i class="bi bi-building"></i> By Village
        </button>
        <button class="tab-btn" data-tab="by-method">
            <i class="bi bi-credit-card"></i> By Payment Method
        </button>
        <button class="tab-btn" data-tab="transactions">
            <i class="bi bi-list-ul"></i> Transactions
        </button>
    </div>

    <!-- By Village Tab -->
    <div class="tab-content" id="tab-by-village">
        <div class="table-header">
            <h3 class="table-title">Collection by Village</h3>
            <span class="date-range" id="date-range-1"></span>
        </div>
        <div class="panel">
            <div class="grid-header village-grid">
                <div>Village</div>
                <div class="right">Transactions</div>
                <div class="right">Collections</div>
                <div class="right">Penalties</div>
                <div class="right">Discounts</div>
                <div class="right">Net Total</div>
            </div>
            <div class="grid-body" id="village-body">
                <div class="empty-state">
                    <i class="bi bi-bar-chart"></i>
                    <p>Generate report to see data</p>
                </div>
            </div>
            <div class="grid-footer" id="village-footer" style="display: none;">
                <!-- Totals row -->
            </div>
        </div>
    </div>

    <!-- By Method Tab -->
    <div class="tab-content" id="tab-by-method" style="display: none;">
        <div class="table-header">
            <h3 class="table-title">Collection by Payment Method</h3>
            <span class="date-range" id="date-range-2"></span>
        </div>
        <div class="panel">
            <div class="grid-header method-grid">
                <div>Payment Method</div>
                <div class="right">Transactions</div>
                <div class="right">Total Collected</div>
                <div class="right">Percentage</div>
            </div>
            <div class="grid-body" id="method-body">
                <div class="empty-state">
                    <i class="bi bi-credit-card"></i>
                    <p>Generate report to see data</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Transactions Tab -->
    <div class="tab-content" id="tab-transactions" style="display: none;">
        <div class="table-header">
            <h3 class="table-title">Transaction Details</h3>
            <span class="date-range" id="date-range-3"></span>
        </div>
        <div class="panel">
            <div class="grid-header transaction-grid">
                <div>O.R. Number</div>
                <div>Date</div>
                <div>CIC</div>
                <div>Customer</div>
                <div>Village</div>
                <div class="right">Amount</div>
                <div>Method</div>
            </div>
            <div class="grid-body scrollable" id="transaction-body">
                <div class="empty-state">
                    <i class="bi bi-list-ul"></i>
                    <p>Generate report to see transactions</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="print-area"></div>

<style>
.report-filters {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr 1fr auto;
    gap: 1rem;
    padding: 1rem;
    align-items: end;
}

.filter-actions {
    display: flex;
    gap: 0.5rem;
}

.stats-row {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 1rem;
    margin-top: 1rem;
}

.stat-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 1rem;
    text-align: center;
}

.stat-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #059669;
}

.stat-label {
    font-size: 0.8rem;
    color: #64748b;
    margin-top: 4px;
}

.stat-card:nth-child(2) .stat-value { color: #3b82f6; }
.stat-card:nth-child(3) .stat-value { color: #dc2626; }
.stat-card:nth-child(4) .stat-value { color: #f59e0b; }
.stat-card:nth-child(5) .stat-value { color: #8b5cf6; }

.report-tabs {
    display: flex;
    border-bottom: 2px solid #e2e8f0;
    padding: 0 1rem;
    background: #f8fafc;
}

.report-tabs .tab-btn {
    padding: 1rem 1.5rem;
    border: none;
    background: none;
    color: #64748b;
    cursor: pointer;
    font-weight: 500;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    transition: all 0.2s;
}

.report-tabs .tab-btn:hover {
    color: #3b82f6;
}

.report-tabs .tab-btn.active {
    color: #3b82f6;
    border-bottom-color: #3b82f6;
}

.tab-content {
    padding: 1rem;
}

.date-range {
    font-size: 0.85rem;
    color: #64748b;
}

.village-grid {
    grid-template-columns: 1fr 100px 120px 100px 100px 120px;
}

.method-grid {
    grid-template-columns: 1fr 120px 150px 100px;
}

.transaction-grid {
    grid-template-columns: 130px 100px 110px 1fr 120px 100px 100px;
}

.grid-body.scrollable {
    max-height: 400px;
    overflow-y: auto;
}

.grid-footer {
    background: #f1f5f9;
    font-weight: 600;
    border-top: 2px solid #e2e8f0;
}

.empty-state {
    text-align: center;
    padding: 2rem;
    color: #64748b;
}

.empty-state i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
    display: block;
}

@media print {
    .dashboard-welcome, .card, #summary-section, #report-section { display: none !important; }
}
@page { size: landscape; margin: 1.5cm 1.5cm 2cm; }

@media (max-width: 768px) {
    .report-filters {
        grid-template-columns: 1fr;
    }

    .stats-row {
        grid-template-columns: repeat(2, 1fr);
    }

    .village-grid,
    .method-grid,
    .transaction-grid {
        display: none;
    }

    .grid-row {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const reportForm = document.getElementById('report-form');
    const summarySection = document.getElementById('summary-section');
    const reportSection = document.getElementById('report-section');
    const printBtn = document.getElementById('print-btn');

    let reportData = null;
    let lastData = null;

    // Form submission
    reportForm.addEventListener('submit', function(e) {
        e.preventDefault();
        generateReport();
    });

    function generateReport() {
        const formData = new FormData(reportForm);
        formData.append('action', 'generate_report');

        const generateBtn = document.getElementById('generate-btn');
        generateBtn.disabled = true;
        generateBtn.innerHTML = '<i class="bi bi-spinner-border bi-spin"></i> Generating...';

        fetch('?page=collection', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                reportData = data;
                lastData = data;
                displayReport(data);
                printBtn.disabled = false;
            } else {
                alert(data.message);
            }
        })
        .catch(error => {
            console.error('Report error:', error);
            alert('Failed to generate report');
        })
        .finally(() => {
            generateBtn.disabled = false;
            generateBtn.innerHTML = '<i class="bi bi-search"></i> Generate';
        });
    }

    function buildPrintArea(data) {
        const from = new Date(data.date_from + 'T00:00:00').toLocaleDateString('en-US', {month:'long', day:'numeric', year:'numeric'});
        const to   = new Date(data.date_to   + 'T00:00:00').toLocaleDateString('en-US', {month:'long', day:'numeric', year:'numeric'});
        const generated = new Date().toLocaleString('en-US', {month:'short', day:'numeric', year:'numeric', hour:'numeric', minute:'2-digit'});
        const s = data.summary;
        const totalNet = (parseFloat(s.total_collections||0) + parseFloat(s.total_penalty||0) - parseFloat(s.total_discount||0));

        const villageRows = (data.by_village||[]).map(v => {
            const net = parseFloat(v.total_collected||0) + parseFloat(v.penalty_amount||0) - parseFloat(v.discount_amount||0);
            return `<tr>
                <td>${v.village_name}</td>
                <td class="right">${v.transaction_count}</td>
                <td class="right">₱${parseFloat(v.total_collected||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                <td class="right">₱${parseFloat(v.penalty_amount||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                <td class="right">₱${parseFloat(v.discount_amount||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                <td class="right"><strong>₱${net.toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></td>
            </tr>`;
        }).join('');

        const methodRows = (data.by_method||[]).map(m => {
            const pct = s.total_collections > 0 ? (parseFloat(m.total_collected)/parseFloat(s.total_collections)*100).toFixed(1) : '0.0';
            return `<tr>
                <td>${m.method_name||m.payment_method}</td>
                <td class="right">${m.transaction_count}</td>
                <td class="right">₱${parseFloat(m.total_collected||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                <td class="right">${pct}%</td>
            </tr>`;
        }).join('');

        const txRows = (data.transactions||[]).map((t,i) => {
            const date = t.payment_date ? new Date(t.payment_date+'T00:00:00').toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'}) : '-';
            return `<tr>
                <td class="center">${i+1}</td>
                <td>${t.or_number||'-'}</td>
                <td>${date}</td>
                <td>${t.cic||'-'}</td>
                <td>${t.lastname}, ${t.firstname}</td>
                <td>${t.village_name||'-'}</td>
                <td class="right">₱${parseFloat(t.payment_amount||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                <td>${t.method_name||t.payment_method||'-'}</td>
            </tr>`;
        }).join('');

        document.getElementById('print-area').innerHTML = `
            <div class="rpt-header">
                <p class="rpt-company">First Streamline Waterworks Inc.</p>
                <p class="rpt-title">Collection Report</p>
                <p class="rpt-meta">Period: ${from} &ndash; ${to}</p>
            </div>

            <div class="rpt-stats">
                <span>Total Collections: <strong>₱${parseFloat(s.total_collections||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></span>
                <span>Transactions: <strong>${s.total_transactions||0}</strong></span>
                <span>Penalties: <strong>₱${parseFloat(s.total_penalty||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></span>
                <span>Discounts: <strong>₱${parseFloat(s.total_discount||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></span>
                <span>Net Total: <strong>₱${totalNet.toLocaleString('en-PH',{minimumFractionDigits:2})}</strong></span>
            </div>

            <p class="rpt-section-title">Collection by Village</p>
            <table>
                <thead><tr>
                    <th>Village</th><th class="right">Transactions</th><th class="right">Collections</th>
                    <th class="right">Penalties</th><th class="right">Discounts</th><th class="right">Net Total</th>
                </tr></thead>
                <tbody>${villageRows||'<tr><td colspan="6" style="text-align:center">No data</td></tr>'}</tbody>
                <tfoot><tr>
                    <td><strong>TOTAL</strong></td>
                    <td class="right">${s.total_transactions||0}</td>
                    <td class="right">₱${parseFloat(s.total_collections||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                    <td class="right">₱${parseFloat(s.total_penalty||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                    <td class="right">₱${parseFloat(s.total_discount||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                    <td class="right">₱${totalNet.toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
                </tr></tfoot>
            </table>

            <p class="rpt-section-title">Collection by Payment Method</p>
            <table>
                <thead><tr>
                    <th>Payment Method</th><th class="right">Transactions</th>
                    <th class="right">Total Collected</th><th class="right">% Share</th>
                </tr></thead>
                <tbody>${methodRows||'<tr><td colspan="4" style="text-align:center">No data</td></tr>'}</tbody>
            </table>

            ${txRows ? `
            <p class="rpt-section-title">Transaction Details</p>
            <table>
                <thead><tr>
                    <th class="center" style="width:22pt">#</th>
                    <th style="width:78pt">O.R. Number</th>
                    <th style="width:60pt">Date</th>
                    <th style="width:68pt">CIC</th>
                    <th>Customer Name</th>
                    <th style="width:70pt">Village</th>
                    <th class="right" style="width:68pt">Amount</th>
                    <th style="width:68pt">Method</th>
                </tr></thead>
                <tbody>${txRows}</tbody>
            </table>` : ''}

            <div class="rpt-footer">
                <span>Generated: ${generated}</span>
                <span>First Streamline Waterworks Inc. &mdash; Confidential</span>
            </div>
        `;
    }

    function displayReport(data) {
        // Update date range displays
        const dateRange = formatDateRange(data.date_from, data.date_to);
        document.querySelectorAll('.date-range').forEach(el => el.textContent = dateRange);

        // Update summary stats
        document.getElementById('stat-total').textContent = 'P' + parseFloat(data.summary.total_collections || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('stat-transactions').textContent = data.summary.total_transactions || 0;
        document.getElementById('stat-penalty').textContent = 'P' + parseFloat(data.summary.total_penalty || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('stat-discount').textContent = 'P' + parseFloat(data.summary.total_discount || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('stat-advance').textContent = 'P' + parseFloat(data.summary.total_advance_generated || 0).toLocaleString('en-US', {minimumFractionDigits: 2});

        // Display by village
        displayByVillage(data.by_village, data.summary);

        // Display by method
        displayByMethod(data.by_method, data.summary);

        // Display transactions
        displayTransactions(data.transactions);

        // Show sections
        summarySection.style.display = 'block';
        reportSection.style.display = 'block';
    }

    function displayByVillage(villages, summary) {
        const body = document.getElementById('village-body');
        const footer = document.getElementById('village-footer');

        if (villages.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-building"></i><p>No collections found</p></div>';
            footer.style.display = 'none';
            return;
        }

        body.innerHTML = villages.map(v => {
            const netTotal = parseFloat(v.total_collected) + parseFloat(v.penalty_amount || 0) - parseFloat(v.discount_amount || 0);
            return `
                <div class="grid-row village-grid">
                    <div data-label="Village"><strong>${v.village_name}</strong></div>
                    <div data-label="Transactions" class="right">${v.transaction_count}</div>
                    <div data-label="Collections" class="right">P${parseFloat(v.total_collected).toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                    <div data-label="Penalties" class="right">P${parseFloat(v.penalty_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                    <div data-label="Discounts" class="right">P${parseFloat(v.discount_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                    <div data-label="Net Total" class="right"><strong>P${netTotal.toLocaleString('en-US', {minimumFractionDigits: 2})}</strong></div>
                </div>
            `;
        }).join('');

        // Footer totals
        const totalNet = parseFloat(summary.total_collections) + parseFloat(summary.total_penalty || 0) - parseFloat(summary.total_discount || 0);
        footer.innerHTML = `
            <div class="grid-row village-grid">
                <div><strong>TOTAL</strong></div>
                <div class="right"><strong>${summary.total_transactions}</strong></div>
                <div class="right"><strong>P${parseFloat(summary.total_collections).toLocaleString('en-US', {minimumFractionDigits: 2})}</strong></div>
                <div class="right"><strong>P${parseFloat(summary.total_penalty || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</strong></div>
                <div class="right"><strong>P${parseFloat(summary.total_discount || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</strong></div>
                <div class="right"><strong>P${totalNet.toLocaleString('en-US', {minimumFractionDigits: 2})}</strong></div>
            </div>
        `;
        footer.style.display = 'block';
    }

    function displayByMethod(methods, summary) {
        const body = document.getElementById('method-body');
        const totalCollections = parseFloat(summary.total_collections) || 1;

        if (methods.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-credit-card"></i><p>No collections found</p></div>';
            return;
        }

        body.innerHTML = methods.map(m => {
            const percentage = ((parseFloat(m.total_collected) / totalCollections) * 100).toFixed(1);
            return `
                <div class="grid-row method-grid">
                    <div data-label="Method"><strong>${m.method_name || m.payment_method}</strong></div>
                    <div data-label="Transactions" class="right">${m.transaction_count}</div>
                    <div data-label="Total" class="right">P${parseFloat(m.total_collected).toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                    <div data-label="Percentage" class="right">${percentage}%</div>
                </div>
            `;
        }).join('');
    }

    function displayTransactions(transactions) {
        const body = document.getElementById('transaction-body');

        if (!transactions || transactions.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-list-ul"></i><p>No transactions found (select Detailed report type)</p></div>';
            return;
        }

        body.innerHTML = transactions.map(t => `
            <div class="grid-row transaction-grid">
                <div data-label="O.R. Number"><strong class="mono">${t.or_number || '-'}</strong></div>
                <div data-label="Date">${t.payment_date ? new Date(t.payment_date).toLocaleDateString() : '-'}</div>
                <div data-label="CIC">${t.cic || '-'}</div>
                <div data-label="Customer">${t.lastname}, ${t.firstname}</div>
                <div data-label="Village">${t.village_name || '-'}</div>
                <div data-label="Amount" class="right">P${parseFloat(t.payment_amount).toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                <div data-label="Method">${t.method_name || t.payment_method || '-'}</div>
            </div>
        `).join('');
    }

    function formatDateRange(from, to) {
        const fromDate = new Date(from);
        const toDate = new Date(to);
        return fromDate.toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'}) +
               ' - ' +
               toDate.toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'});
    }

    // Tab switching
    document.querySelectorAll('.report-tabs .tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const tab = this.dataset.tab;

            document.querySelectorAll('.report-tabs .tab-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            document.querySelectorAll('.tab-content').forEach(content => content.style.display = 'none');
            document.getElementById('tab-' + tab).style.display = 'block';
        });
    });

    // Print functionality
    printBtn.addEventListener('click', function() {
        if (!lastData) return;
        buildPrintArea(lastData);
        window.print();
    });
});
</script>
