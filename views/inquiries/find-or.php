<div class="dashboard-welcome">
    <h1 class="dashboard-title">Find Invoice / O.R.</h1>
    <p class="dashboard-subtitle">Search and verify billing invoices and official receipts</p>
</div>

<!-- Search Section -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-search"></i> Search Invoice or O.R.</h3>
    </div>
    <form id="search-form" class="report-filters">
        <div class="form-group">
            <label for="search-q">Search</label>
            <input type="text" id="search-q" name="q" class="form-control" placeholder="Bill/SI No., O.R. No., or CIC...">
        </div>
    </form>
</div>

<!-- Search Results (initially hidden) -->
<div class="card" id="results-card" style="display: none; margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-file-text"></i> Search Results</h3>
        <span class="result-count" id="result-count"></span>
    </div>
    <div class="panel">
        <div class="grid-header find-or-grid">
            <div>Bill / SI No.</div>
            <div>O.R. No.</div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div class="right">Amount</div>
            <div>Payment Date</div>
            <div class="center">Status</div>
            <div>Actions</div>
        </div>
        <div class="grid-body" id="results-body">
            <!-- Results populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Invoice Detail Card (shown when viewing details) -->
<div class="card" id="detail-card" style="display: none; margin-top: 1rem; border: 2px solid #3b82f6;">
    <div class="table-header" style="background: #eff6ff;">
        <h3 class="table-title"><i class="bi bi-receipt-cutoff"></i> <span id="detail-title">Invoice Details</span></h3>
        <button class="btn btn-secondary" id="close-detail-btn" style="padding: 0.25rem 0.75rem;">
            <i class="bi bi-x"></i> Close
        </button>
    </div>
    <div class="detail-content">
        <!-- Left Column - Customer Info -->
        <div class="detail-section">
            <h4><i class="bi bi-person"></i> Customer Information</h4>
            <div class="detail-grid">
                <div class="detail-row">
                    <span class="label">CIC:</span>
                    <span class="value" id="detail-cic">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Name:</span>
                    <span class="value" id="detail-name">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Village:</span>
                    <span class="value" id="detail-village">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Address:</span>
                    <span class="value" id="detail-address">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Rate Class:</span>
                    <span class="value" id="detail-rate-class">-</span>
                </div>
            </div>
        </div>

        <!-- Right Column - Billing Info -->
        <div class="detail-section">
            <h4><i class="bi bi-receipt"></i> Billing Information</h4>
            <div class="detail-grid">
                <div class="detail-row">
                    <span class="label">Bill Number:</span>
                    <span class="value mono" id="detail-bill-number">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Billing Period:</span>
                    <span class="value" id="detail-period">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Due Date:</span>
                    <span class="value" id="detail-due-date">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Readings:</span>
                    <span class="value" id="detail-readings">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Amount:</span>
                    <span class="value amount" id="detail-amount">-</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Info (shown if paid) -->
    <div class="payment-info" id="payment-info" style="display: none;">
        <h4><i class="bi bi-check-circle"></i> Payment Information</h4>
        <div class="payment-grid">
            <div>
                <small>O.R. Number</small>
                <div class="mono" id="detail-or-number">-</div>
            </div>
            <div>
                <small>Payment Date</small>
                <div id="detail-payment-date">-</div>
            </div>
            <div>
                <small>Payment Method</small>
                <div id="detail-payment-method">-</div>
            </div>
            <div>
                <small>Amount Paid</small>
                <div class="amount-paid" id="detail-amount-paid">-</div>
            </div>
        </div>
    </div>

    <!-- Unpaid Notice (shown if unpaid) -->
    <div class="unpaid-info" id="unpaid-info" style="display: none;">
        <h4><i class="bi bi-exclamation-triangle"></i> Unpaid Bill</h4>
        <p>This bill has not been paid yet.</p>
        <a href="?page=payments" class="btn btn-primary">
            <i class="bi bi-credit-card"></i> Go to Payments
        </a>
    </div>
</div>

<style>
.search-filters {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr auto;
    gap: 1rem;
    padding: 1rem;
    align-items: end;
}

.find-or-grid {
    grid-template-columns: 140px 130px 110px 1fr 120px 90px 100px 80px 70px;
}

.result-count {
    font-size: 0.85rem;
    color: #64748b;
}

.detail-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    padding: 1.5rem;
}

.detail-section h4 {
    margin-bottom: 1rem;
    color: #374151;
    border-bottom: 1px solid #e5e7eb;
    padding-bottom: 0.5rem;
}

.detail-grid {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.detail-row {
    display: flex;
    justify-content: space-between;
}

.detail-row .label {
    color: #6b7280;
}

.detail-row .value {
    font-weight: 600;
}

.detail-row .value.mono {
    font-family: monospace;
}

.detail-row .value.amount {
    color: #059669;
}

.payment-info {
    background: #f0fdf4;
    padding: 1rem 1.5rem;
    border-top: 1px solid #e5e7eb;
}

.payment-info h4 {
    margin-bottom: 0.75rem;
    color: #166534;
}

.payment-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
}

.payment-grid > div small {
    color: #6b7280;
    display: block;
    margin-bottom: 4px;
}

.payment-grid > div > div {
    font-weight: 600;
}

.payment-grid .mono {
    font-family: monospace;
}

.payment-grid .amount-paid {
    color: #059669;
}

.unpaid-info {
    background: #fef3c7;
    padding: 1rem 1.5rem;
    border-top: 1px solid #e5e7eb;
}

.unpaid-info h4 {
    margin-bottom: 0.5rem;
    color: #92400e;
}

.unpaid-info p {
    margin-bottom: 1rem;
    color: #78350f;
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

@media (max-width: 768px) {
    .search-filters {
        grid-template-columns: 1fr;
    }

    .find-or-grid {
        display: none;
    }

    .grid-row {
        grid-template-columns: 1fr;
    }

    .detail-content {
        grid-template-columns: 1fr;
    }

    .payment-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchForm = document.getElementById('search-form');
    const resultsCard = document.getElementById('results-card');
    const detailCard = document.getElementById('detail-card');

    function showNotif(msg) {
        const el = document.createElement('div');
        el.className = 'alert alert-error';
        el.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;padding:12px 16px;border-radius:8px;max-width:360px;';
        el.textContent = msg;
        document.body.appendChild(el);
        setTimeout(() => el.remove(), 4000);
    }

    let forSearchTimeout = null;

    function performSearch() {
        const formData = new FormData(searchForm);
        formData.append('action', 'search');

        fetch('?page=find-or', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayResults(data.results);
            } else {
                showNotif(data.message);
            }
        })
        .catch(() => showNotif('Search failed. Please try again.'));
    }

    document.getElementById('search-q').addEventListener('input', function() {
        if (this.value.trim().length < 2) {
            document.getElementById('results-card').style.display = 'none';
            return;
        }
        clearTimeout(forSearchTimeout);
        forSearchTimeout = setTimeout(performSearch, 300);
    });

    function displayResults(results) {
        const body = document.getElementById('results-body');
        const countEl = document.getElementById('result-count');

        if (results.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-search"></i><p>No records found</p></div>';
            countEl.textContent = '0 results';
        } else {
            countEl.textContent = results.length + ' record(s) found';
            body.innerHTML = results.map(r => {
                const billId = r.bill_id || r.id;
                const isPaid = r.or_number && r.or_number !== '';
                const statusClass = isPaid ? 'success' : 'warning';
                const statusText = r.status === 'paid' || isPaid ? 'Paid' : 'Unpaid';

                return `
                    <div class="grid-row find-or-grid">
                        <div data-label="Bill No."><strong class="mono">${r.bill_number || '-'}</strong></div>
                        <div data-label="O.R. No." class="mono">${r.or_number || '—'}</div>
                        <div data-label="CIC">${r.cic || '-'}</div>
                        <div data-label="Customer">${r.lastname}, ${r.firstname}</div>
                        <div data-label="Village">${r.village_name || r.village_code || '-'}</div>
                        <div data-label="Amount" class="right">P${parseFloat(r.total_amount || r.bill_amount || 0).toFixed(2)}</div>
                        <div data-label="Payment Date">${r.payment_date ? new Date(r.payment_date).toLocaleDateString() : '—'}</div>
                        <div data-label="Status" class="center">
                            <span class="status-badge status-${statusClass}">${statusText}</span>
                        </div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn view-btn" title="View Details" data-bill-id="${billId}" data-payment-id="${r.id || ''}">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            // Add click handlers
            body.querySelectorAll('.view-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    viewDetails(this.dataset.billId, this.dataset.paymentId);
                });
            });
        }

        resultsCard.style.display = 'block';
        detailCard.style.display = 'none';
    }

    function viewDetails(billId, paymentId) {
        const formData = new FormData();
        formData.append('action', 'get_details');
        formData.append('bill_id', billId);
        if (paymentId) formData.append('payment_id', paymentId);

        fetch('?page=find-or', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayDetails(data.bill, data.payment);
            } else {
                showNotif(data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotif('Failed to load details.');
        });
    }

    function displayDetails(bill, payment) {
        // Title
        document.getElementById('detail-title').textContent = 'Invoice Details - ' + (bill.bill_number || '');

        // Customer info
        document.getElementById('detail-cic').textContent = bill.cic || '-';
        document.getElementById('detail-name').textContent = `${bill.lastname}, ${bill.firstname}`;
        document.getElementById('detail-village').textContent = bill.village_name || bill.village_code || '-';

        let address = [];
        if (bill.block) address.push('Block ' + bill.block);
        if (bill.lot) address.push('Lot ' + bill.lot);
        if (bill.street) address.push(bill.street);
        document.getElementById('detail-address').textContent = address.join(', ') || '-';

        document.getElementById('detail-rate-class').textContent = bill.rate_class_name || bill.rate_class || '-';

        // Billing info
        document.getElementById('detail-bill-number').textContent = bill.bill_number || '-';

        let period = bill.billing_period;
        if (bill.reading_start_date && bill.reading_end_date) {
            const start = new Date(bill.reading_start_date);
            const end = new Date(bill.reading_end_date);
            period = start.toLocaleDateString('en-US', {month: 'short', day: 'numeric'}) + ' - ' +
                     end.toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'});
        }
        document.getElementById('detail-period').textContent = period || '-';

        document.getElementById('detail-due-date').textContent = bill.due_date ? new Date(bill.due_date).toLocaleDateString() : '-';
        document.getElementById('detail-readings').textContent = `${parseFloat(bill.previous_reading || 0).toFixed(0)} → ${parseFloat(bill.current_reading || 0).toFixed(0)} (${parseFloat(bill.consumption || 0).toFixed(0)} Cu.M)`;
        document.getElementById('detail-amount').textContent = 'P' + parseFloat(bill.total_amount || 0).toFixed(2);

        // Payment info
        const paymentInfo = document.getElementById('payment-info');
        const unpaidInfo = document.getElementById('unpaid-info');

        if (payment) {
            document.getElementById('detail-or-number').textContent = payment.or_number || '-';
            document.getElementById('detail-payment-date').textContent = payment.payment_date ? new Date(payment.payment_date).toLocaleDateString() : '-';
            document.getElementById('detail-payment-method').textContent = payment.payment_name || payment.payment_method || '-';
            document.getElementById('detail-amount-paid').textContent = 'P' + parseFloat(payment.payment_amount || 0).toFixed(2);
            paymentInfo.style.display = 'block';
            unpaidInfo.style.display = 'none';
        } else {
            paymentInfo.style.display = 'none';
            unpaidInfo.style.display = 'block';
        }

        detailCard.style.display = 'block';
        detailCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Close detail button
    document.getElementById('close-detail-btn').addEventListener('click', function() {
        detailCard.style.display = 'none';
    });
});
</script>
