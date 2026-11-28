<div class="dashboard-welcome">
    <h1 class="dashboard-title">Cancelled O.R. Report</h1>
    <p class="dashboard-subtitle">Tracking and audit of cancelled official receipts and sales invoices</p>
</div>

<!-- Report Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Report Parameters</h3>
    </div>
    <form id="filter-form" class="report-filters">
        <div class="form-group">
            <label for="date-from">Date From</label>
            <input type="date" id="date-from" name="date_from" class="form-control" value="<?= date('Y-m-01') ?>">
        </div>
        <div class="form-group">
            <label for="date-to">Date To</label>
            <input type="date" id="date-to" name="date_to" class="form-control" value="<?= date('Y-m-d') ?>">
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
        <div class="stat-number danger" id="stat-count">0</div>
        <div class="stat-label">Total Cancelled</div>
    </div>
    <div class="stat-card">
        <div class="stat-number warning" id="stat-amount">₱0.00</div>
        <div class="stat-label">Total Amount Cancelled</div>
    </div>
    <div class="stat-card">
        <div class="stat-number primary" id="stat-villages">0</div>
        <div class="stat-label">Villages Affected</div>
    </div>
</div>

<!-- Cancelled O.R. List -->
<div class="card" id="results-card" style="display: none; margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-x-circle"></i> Cancelled Official Receipts</h3>
        <span class="result-count" id="date-range"></span>
    </div>
    <div class="panel">
        <div class="grid-header cancelled-grid">
            <div>#</div>
            <div>O.R. Number</div>
            <div>Bill Number</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div>Original Date</div>
            <div class="right">Amount</div>
            <div>Cancelled By</div>
            <div>Reason</div>
        </div>
        <div class="grid-body" id="results-body">
            <!-- Populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Breakdown by Reason -->
<div class="card" id="breakdown-card" style="display: none; margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-pie-chart"></i> Breakdown by Cancellation Reason</h3>
    </div>
    <div class="panel">
        <div class="grid-header reason-grid">
            <div>Reason</div>
            <div class="center">Count</div>
            <div class="right">Total Amount</div>
            <div class="center">Percentage</div>
        </div>
        <div class="grid-body" id="reason-body">
            <!-- Populated by JavaScript -->
        </div>
        <div class="grid-footer" id="reason-footer">
            <!-- Totals row populated by JavaScript -->
        </div>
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

.filter-actions {
    display: flex;
    gap: 0.5rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-top: 1rem;
}

.stat-card {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 1.25rem;
    text-align: center;
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
}

.stat-number.danger { color: #dc3545; }
.stat-number.warning { color: #f59e0b; }
.stat-number.primary { color: #6366f1; }

.stat-label {
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

.cancelled-grid {
    grid-template-columns: 50px 140px 150px 1fr 130px 100px 100px 120px 140px;
}

.reason-grid {
    grid-template-columns: 1fr 100px 150px 100px;
}

.grid-footer {
    display: grid;
    padding: 12px 16px;
    background: #f8f9fa;
    font-weight: 700;
    border-top: 2px solid #e5e7eb;
}

.or-cancelled {
    font-family: monospace;
    color: #dc3545;
    text-decoration: line-through;
}

.reason-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    white-space: nowrap;
}

.reason-badge.wrong-amount { background: #fef2f2; color: #dc3545; }
.reason-badge.customer-request { background: #fef3c7; color: #92400e; }
.reason-badge.duplicate { background: #fef2f2; color: #dc3545; }
.reason-badge.system-error { background: #e0e7ff; color: #4338ca; }
.reason-badge.wrong-account { background: #fef2f2; color: #dc3545; }
.reason-badge.other { background: #f3f4f6; color: #374151; }

.result-count {
    font-size: 0.85rem;
    color: #64748b;
}

@media (max-width: 768px) {
    .report-filters {
        grid-template-columns: 1fr;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .cancelled-grid,
    .reason-grid {
        display: none;
    }

    .grid-row {
        grid-template-columns: 1fr;
        gap: 8px;
    }
}

@media print {
    .dashboard-welcome, .card, .stats-grid, #stats-section { display: none !important; }
}

@page { size: landscape; margin: 1.5cm 1.5cm 2cm; }
</style>

<!-- Clean print layout — hidden on screen -->
<div id="print-area"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filter-form');
    const generateBtn = document.getElementById('generate-btn');
    const printBtn = document.getElementById('print-btn');
    let lastReportData = null;

    // Generate report
    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        generateReport();
    });

    // Print report
    printBtn.addEventListener('click', function() {
        if (!lastReportData) return;
        buildPrintArea(lastReportData);
        window.print();
    });

    function generateReport() {
        const formData = new FormData(filterForm);
        formData.append('action', 'generate_report');

        generateBtn.disabled = true;
        generateBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Loading...';

        fetch('?page=cancelled-or', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayResults(data);
            } else {
                alert(data.message || 'Failed to generate report');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to generate report');
        })
        .finally(() => {
            generateBtn.disabled = false;
            generateBtn.innerHTML = '<i class="bi bi-search"></i> Generate';
        });
    }

    function getReasonBadgeClass(reason) {
        const r = (reason || '').toLowerCase();
        if (r.includes('wrong amount')) return 'wrong-amount';
        if (r.includes('customer')) return 'customer-request';
        if (r.includes('duplicate')) return 'duplicate';
        if (r.includes('system') || r.includes('error')) return 'system-error';
        if (r.includes('wrong account')) return 'wrong-account';
        return 'other';
    }

    function buildPrintArea(data) {
        const from = new Date(data.date_from + 'T00:00:00').toLocaleDateString('en-US', {month:'long', day:'numeric', year:'numeric'});
        const to   = new Date(data.date_to   + 'T00:00:00').toLocaleDateString('en-US', {month:'long', day:'numeric', year:'numeric'});
        const generated = new Date().toLocaleString('en-US', {month:'short', day:'numeric', year:'numeric', hour:'numeric', minute:'2-digit'});

        const rows = data.records.map((r, i) => {
            const date = r.payment_date ? new Date(r.payment_date + 'T00:00:00').toLocaleDateString('en-US', {month:'short', day:'numeric', year:'numeric'}) : '-';
            const amt  = parseFloat(r.payment_amount || 0).toLocaleString('en-PH', {minimumFractionDigits:2});
            return `<tr>
                <td class="center">${i + 1}</td>
                <td><span class="or-strike">${r.or_number || '-'}</span></td>
                <td>${r.bill_number || '-'}</td>
                <td>${r.lastname}, ${r.firstname}</td>
                <td>${r.village_name || r.village_code || '-'}</td>
                <td>${date}</td>
                <td class="right">₱${amt}</td>
                <td>${r.cancelled_by_name || r.cancelled_by || '-'}</td>
                <td>${r.cancellation_reason || 'Not Specified'}</td>
            </tr>`;
        }).join('');

        const totalAmt = parseFloat(data.summary.total_amount || 0).toLocaleString('en-PH', {minimumFractionDigits:2});

        const reasonRows = (data.by_reason || []).map(r => {
            const ra = parseFloat(r.total_amount || 0).toLocaleString('en-PH', {minimumFractionDigits:2});
            return `<tr>
                <td>${r.reason || 'Not Specified'}</td>
                <td class="center">${r.count}</td>
                <td class="right">₱${ra}</td>
                <td class="center">${r.percentage}%</td>
            </tr>`;
        }).join('');

        document.getElementById('print-area').innerHTML = `
            <div class="rpt-header">
                <p class="rpt-company">First Streamline Waterworks Inc.</p>
                <p class="rpt-title">Cancelled Official Receipts Report</p>
                <p class="rpt-meta">Period: ${from} &ndash; ${to}</p>
            </div>

            <div class="rpt-stats">
                <span>Total Cancelled: <strong>${data.summary.total_cancelled}</strong></span>
                <span>Total Amount: <strong>₱${totalAmt}</strong></span>
                <span>Villages Affected: <strong>${data.summary.villages_affected}</strong></span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:22pt">#</th>
                        <th style="width:78pt">O.R. Number</th>
                        <th style="width:78pt">Bill Number</th>
                        <th>Customer Name</th>
                        <th style="width:68pt">Village</th>
                        <th style="width:60pt">Date</th>
                        <th class="right" style="width:60pt">Amount</th>
                        <th style="width:90pt">Cancelled By</th>
                        <th style="width:82pt">Reason</th>
                    </tr>
                </thead>
                <tbody>${rows || '<tr><td colspan="9" style="text-align:center;padding:8pt;">No records found.</td></tr>'}</tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" style="text-align:right;">TOTAL</td>
                        <td class="right">₱${totalAmt}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>

            ${reasonRows ? `
            <p class="rpt-section-title">Breakdown by Cancellation Reason</p>
            <table>
                <thead>
                    <tr>
                        <th>Reason</th>
                        <th class="center" style="width:60pt">Count</th>
                        <th class="right" style="width:90pt">Total Amount</th>
                        <th class="center" style="width:60pt">% Share</th>
                    </tr>
                </thead>
                <tbody>${reasonRows}</tbody>
                <tfoot>
                    <tr>
                        <td><strong>TOTAL</strong></td>
                        <td class="center"><strong>${data.summary.total_cancelled}</strong></td>
                        <td class="right"><strong>₱${totalAmt}</strong></td>
                        <td class="center"><strong>100%</strong></td>
                    </tr>
                </tfoot>
            </table>` : ''}

            <div class="rpt-footer">
                <span>Generated: ${generated}</span>
                <span>First Streamline Waterworks Inc. &mdash; Confidential</span>
            </div>
        `;
    }

    function displayResults(data) {
        lastReportData = data;
        // Update stats
        document.getElementById('stat-count').textContent = data.summary.total_cancelled;
        document.getElementById('stat-amount').textContent = '₱' + parseFloat(data.summary.total_amount).toLocaleString('en-PH', {minimumFractionDigits: 2});
        document.getElementById('stat-villages').textContent = data.summary.villages_affected;
        document.getElementById('stats-section').style.display = 'grid';

        // Date range display
        const fromDate = new Date(data.date_from).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        const toDate = new Date(data.date_to).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        document.getElementById('date-range').textContent = fromDate + ' - ' + toDate;

        // Display cancelled records
        const resultsBody = document.getElementById('results-body');

        if (data.records.length === 0) {
            resultsBody.innerHTML = '<div class="empty-state"><i class="bi bi-check-circle"></i><p>No cancelled O.R. found for this period</p></div>';
        } else {
            resultsBody.innerHTML = data.records.map((r, idx) => {
                const paymentDate = r.payment_date ? new Date(r.payment_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '-';
                const reasonClass = getReasonBadgeClass(r.cancellation_reason);

                return `
                    <div class="grid-row cancelled-grid">
                        <div data-label="#">${idx + 1}</div>
                        <div data-label="O.R." class="or-cancelled">${r.or_number || '-'}</div>
                        <div data-label="Bill No." class="mono">${r.bill_number || '-'}</div>
                        <div data-label="Customer">${r.lastname}, ${r.firstname}</div>
                        <div data-label="Village">${r.village_name || r.village_code || '-'}</div>
                        <div data-label="Date">${paymentDate}</div>
                        <div data-label="Amount" class="right" style="font-weight: 600;">₱${parseFloat(r.payment_amount).toLocaleString('en-PH', {minimumFractionDigits: 2})}</div>
                        <div data-label="Cancelled By">${r.cancelled_by_name || r.cancelled_by || '-'}</div>
                        <div data-label="Reason">
                            <span class="reason-badge ${reasonClass}">${r.cancellation_reason || 'Not Specified'}</span>
                        </div>
                    </div>
                `;
            }).join('');
        }

        document.getElementById('results-card').style.display = 'block';

        // Display reason breakdown
        const reasonBody = document.getElementById('reason-body');
        const reasonFooter = document.getElementById('reason-footer');

        if (data.by_reason.length > 0) {
            reasonBody.innerHTML = data.by_reason.map(r => {
                const reasonClass = getReasonBadgeClass(r.reason);
                return `
                    <div class="grid-row reason-grid">
                        <div data-label="Reason"><span class="reason-badge ${reasonClass}">${r.reason}</span></div>
                        <div data-label="Count" class="center">${r.count}</div>
                        <div data-label="Amount" class="right" style="font-weight: 600;">₱${parseFloat(r.total_amount).toLocaleString('en-PH', {minimumFractionDigits: 2})}</div>
                        <div data-label="%" class="center">${r.percentage}%</div>
                    </div>
                `;
            }).join('');

            reasonFooter.innerHTML = `
                <div class="grid-row reason-grid" style="font-weight: 700;">
                    <div>TOTAL</div>
                    <div class="center">${data.summary.total_cancelled}</div>
                    <div class="right" style="color: #dc3545;">₱${parseFloat(data.summary.total_amount).toLocaleString('en-PH', {minimumFractionDigits: 2})}</div>
                    <div class="center">100%</div>
                </div>
            `;

            document.getElementById('breakdown-card').style.display = 'block';
        }
    }

    // Auto-generate on page load
    generateReport();
});
</script>
