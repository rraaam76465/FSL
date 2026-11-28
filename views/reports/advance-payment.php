<div class="dashboard-welcome">
    <h1 class="dashboard-title">Advance Payment Report</h1>
    <p class="dashboard-subtitle">Track advance payments and their applications</p>
</div>

<!-- Filter Section -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Report Parameters</h3>
    </div>
    <form id="filter-form" class="report-filters">
        <div class="form-group">
            <label for="as-of-date">As of Date</label>
            <input type="date" id="as-of-date" name="as_of_date" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label for="or-number">O.R. Number</label>
            <input type="text" id="or-number" name="or_number" class="form-control" placeholder="Optional">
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
        <div class="stat-number success" id="stat-generated">₱0.00</div>
        <div class="stat-label">Total Advance Payments</div>
    </div>
    <div class="stat-card">
        <div class="stat-number primary" id="stat-applied">₱0.00</div>
        <div class="stat-label">Applied to Bills</div>
    </div>
    <div class="stat-card">
        <div class="stat-number warning" id="stat-remaining">₱0.00</div>
        <div class="stat-label">Remaining Balance</div>
    </div>
    <div class="stat-card">
        <div class="stat-number info" id="stat-accounts">0</div>
        <div class="stat-label">Accounts with Advance</div>
    </div>
</div>

<!-- Advance Payments Table -->
<div class="card" id="results-card" style="display: none; margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-cash-stack"></i> Advance Payment Details</h3>
        <span class="result-count" id="result-count"></span>
    </div>
    <div class="panel">
        <div class="grid-header advance-grid">
            <div>#</div>
            <div>Last O.R.</div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div class="right">Total Generated</div>
            <div class="right">Total Applied</div>
            <div class="right">Balance</div>
            <div class="center">Status</div>
        </div>
        <div class="grid-body" id="results-body">
            <!-- Populated by JavaScript -->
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
    grid-template-columns: repeat(4, 1fr);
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

.stat-number.success { color: #059669; }
.stat-number.primary { color: #3b82f6; }
.stat-number.warning { color: #f59e0b; }
.stat-number.info { color: #6366f1; }

.stat-label {
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

.advance-grid {
    grid-template-columns: 50px 130px 120px 1fr 130px 110px 110px 110px 100px;
}

.advance-status {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
}

.advance-status.partial { background: #f0fdf4; color: #166534; }
.advance-status.applied { background: #dbeafe; color: #1d4ed8; }
.advance-status.unused { background: #fef3c7; color: #92400e; }

.amount-positive {
    font-weight: 600;
    color: #059669;
}

.amount-zero {
    color: #9ca3af;
}

.result-count {
    font-size: 0.85rem;
    color: #64748b;
}

@media (max-width: 768px) {
    .report-filters {
        grid-template-columns: 1fr;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .advance-grid {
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

<div id="print-area"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filter-form');
    const generateBtn = document.getElementById('generate-btn');
    const printBtn = document.getElementById('print-btn');
    let lastData = null;

    // Generate report
    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        generateReport();
    });

    // Print report
    printBtn.addEventListener('click', function() {
        if (!lastData) return;
        buildPrintArea(lastData);
        window.print();
    });

    function buildPrintArea(data) {
        const asOfDate = document.getElementById('as-of-date').value;
        const asOf = asOfDate ? new Date(asOfDate + 'T00:00:00').toLocaleDateString('en-US', {month:'long', day:'numeric', year:'numeric'}) : '-';
        const generated = new Date().toLocaleString('en-US', {month:'short', day:'numeric', year:'numeric', hour:'numeric', minute:'2-digit'});
        const s = data.summary;

        const rows = (data.accounts || []).map((acc, i) => {
            const balance   = parseFloat(acc.advance_balance  || 0);
            const genAmt    = parseFloat(acc.total_generated  || 0);
            const applied   = parseFloat(acc.total_applied    || 0);
            let statusText  = 'Unused';
            if (balance > 0 && applied > 0)       statusText = 'Partial';
            else if (balance === 0 && applied > 0) statusText = 'Fully Applied';

            return `<tr>
                <td class="center">${i + 1}</td>
                <td>${acc.last_or_number || '-'}</td>
                <td>${acc.cic || '-'}</td>
                <td>${acc.lastname}, ${acc.firstname}</td>
                <td>${acc.village_name || acc.village_code || '-'}</td>
                <td class="right">₱${genAmt.toLocaleString('en-PH', {minimumFractionDigits:2})}</td>
                <td class="right">₱${applied.toLocaleString('en-PH', {minimumFractionDigits:2})}</td>
                <td class="right"><strong>₱${balance.toLocaleString('en-PH', {minimumFractionDigits:2})}</strong></td>
                <td class="center">${statusText}</td>
            </tr>`;
        }).join('');

        const fmt = n => '₱' + parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits:2});

        document.getElementById('print-area').innerHTML = `
            <div class="rpt-header">
                <p class="rpt-company">First Streamline Waterworks Inc.</p>
                <p class="rpt-title">Advance Payment Report</p>
                <p class="rpt-meta">As of: ${asOf}</p>
            </div>

            <div class="rpt-stats">
                <span>Total Advance Payments: <strong>${fmt(s.total_generated)}</strong></span>
                <span>Applied to Bills: <strong>${fmt(s.total_applied)}</strong></span>
                <span>Remaining Balance: <strong>${fmt(s.total_remaining)}</strong></span>
                <span>Accounts with Advance: <strong>${s.accounts_with_advance}</strong></span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:22pt">#</th>
                        <th style="width:90pt">Last O.R.</th>
                        <th style="width:78pt">CIC</th>
                        <th>Customer Name</th>
                        <th style="width:80pt">Village</th>
                        <th class="right" style="width:78pt">Total Generated</th>
                        <th class="right" style="width:78pt">Total Applied</th>
                        <th class="right" style="width:78pt">Balance</th>
                        <th class="center" style="width:72pt">Status</th>
                    </tr>
                </thead>
                <tbody>${rows || '<tr><td colspan="9" style="text-align:center;padding:8pt;">No accounts found.</td></tr>'}</tbody>
                <tfoot>
                    <tr>
                        <td colspan="5"><strong>TOTAL</strong></td>
                        <td class="right"><strong>${fmt(s.total_generated)}</strong></td>
                        <td class="right"><strong>${fmt(s.total_applied)}</strong></td>
                        <td class="right"><strong>${fmt(s.total_remaining)}</strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>

            <div class="rpt-footer">
                <span>Generated: ${generated}</span>
                <span>First Streamline Waterworks Inc. &mdash; Confidential</span>
            </div>
        `;
    }

    function generateReport() {
        const formData = new FormData(filterForm);
        formData.append('action', 'generate_report');

        generateBtn.disabled = true;
        generateBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Loading...';

        fetch('?page=advance-payment', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                lastData = data;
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

    function formatCurrency(amount) {
        return '₱' + parseFloat(amount || 0).toLocaleString('en-PH', {minimumFractionDigits: 2});
    }

    function displayResults(data) {
        // Update stats
        document.getElementById('stat-generated').textContent = formatCurrency(data.summary.total_generated);
        document.getElementById('stat-applied').textContent = formatCurrency(data.summary.total_applied);
        document.getElementById('stat-remaining').textContent = formatCurrency(data.summary.total_remaining);
        document.getElementById('stat-accounts').textContent = data.summary.accounts_with_advance;
        document.getElementById('stats-section').style.display = 'grid';

        // Display accounts
        const resultsBody = document.getElementById('results-body');
        const resultCount = document.getElementById('result-count');

        if (data.accounts.length === 0) {
            resultsBody.innerHTML = '<div class="empty-state"><i class="bi bi-wallet2"></i><p>No accounts with advance payments found</p></div>';
            resultCount.textContent = '0 accounts';
        } else {
            resultCount.textContent = data.accounts.length + ' account(s)';
            resultsBody.innerHTML = data.accounts.map((acc, idx) => {
                const balance = parseFloat(acc.advance_balance || 0);
                const generated = parseFloat(acc.total_generated || 0);
                const applied = parseFloat(acc.total_applied || 0);

                let statusClass = 'unused';
                let statusText = 'Unused';

                if (balance > 0 && applied > 0) {
                    statusClass = 'partial';
                    statusText = 'Partial';
                } else if (balance === 0 && applied > 0) {
                    statusClass = 'applied';
                    statusText = 'Fully Applied';
                }

                return `
                    <div class="grid-row advance-grid">
                        <div data-label="#">${idx + 1}</div>
                        <div data-label="O.R." class="mono">${acc.last_or_number || '-'}</div>
                        <div data-label="CIC" class="mono">${acc.cic || '-'}</div>
                        <div data-label="Customer"><strong>${acc.lastname}, ${acc.firstname}</strong></div>
                        <div data-label="Village">${acc.village_name || acc.village_code || '-'}</div>
                        <div data-label="Generated" class="right" style="font-weight: 600;">${formatCurrency(generated)}</div>
                        <div data-label="Applied" class="right">${formatCurrency(applied)}</div>
                        <div data-label="Balance" class="right ${balance > 0 ? 'amount-positive' : 'amount-zero'}">${formatCurrency(balance)}</div>
                        <div data-label="Status" class="center">
                            <span class="advance-status ${statusClass}">${statusText}</span>
                        </div>
                    </div>
                `;
            }).join('');
        }

        document.getElementById('results-card').style.display = 'block';
    }

    // Auto-generate on page load
    generateReport();
});
</script>
