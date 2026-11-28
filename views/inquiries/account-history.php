<div class="dashboard-welcome">
    <h1 class="dashboard-title">Account History</h1>
    <p class="dashboard-subtitle">View complete customer account transaction history</p>
</div>

<!-- Search Section -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-search"></i> Search Account</h3>
    </div>
    <form id="search-form" class="search-filters">
        <div class="form-group">
            <label for="search-village">Village</label>
            <select id="search-village" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $village): ?>
                    <option value="<?= htmlspecialchars($village['village_code']) ?>">
                        <?= htmlspecialchars($village['village_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="search-q">Search</label>
            <input type="text" id="search-q" name="q" class="form-control" placeholder="CIC or customer name...">
        </div>
    </form>
</div>

<!-- Search Results (initially hidden) -->
<div class="card" id="search-results-card" style="display: none; margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-list"></i> Search Results</h3>
        <span class="result-count" id="result-count"></span>
    </div>
    <div class="panel">
        <div class="grid-header search-results-grid">
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div>Rate Class</div>
            <div class="right">Balance</div>
            <div class="center">Status</div>
        </div>
        <div class="grid-body" id="search-results-body">
            <!-- Results populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Hold Account modal (admin only) -->
<?php if ($ahIsAdmin): ?>
<div id="ah-hold-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:340px;max-width:480px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <strong style="font-size:1rem;"><i class="bi bi-pause-circle" style="color:var(--warning,#f59e0b);margin-right:6px;"></i>Place Account On Hold</strong>
            <button id="ah-hold-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="ah-hold-cust-label" style="font-size:.85rem;color:var(--muted,#64748b);margin-bottom:14px;"></p>
        <div class="form-group" style="margin-bottom:14px;">
            <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Hold Cause <span style="color:var(--danger,#dc3545);">*</span></label>
            <select id="ah-hold-cause" class="form-control">
                <option value="">— Select Cause —</option>
                <?php foreach ($holdCauses as $hc): ?>
                <option value="<?= htmlspecialchars($hc['code']) ?>"><?= htmlspecialchars($hc['code']) ?> — <?= htmlspecialchars($hc['description']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:14px;">
            <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Date Held</label>
            <input type="date" id="ah-hold-date" class="form-control">
        </div>
        <div class="form-group" style="margin-bottom:16px;">
            <label style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Notes <span style="color:var(--muted,#64748b);font-weight:400;">(optional)</span></label>
            <textarea id="ah-hold-notes" class="form-control" rows="2" placeholder="Reason for hold, instructions, etc."></textarea>
        </div>
        <div class="form-actions" style="justify-content:flex-end;">
            <button id="ah-hold-cancel" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</button>
            <button id="ah-hold-save" class="btn btn-primary"><i class="bi bi-pause-circle"></i> Place On Hold</button>
        </div>
    </div>
</div>

<!-- Lift Hold confirm modal -->
<div id="ah-lift-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong style="font-size:1rem;"><i class="bi bi-play-circle" style="color:var(--success,#16a34a);margin-right:6px;"></i>Lift Hold</strong>
            <button id="ah-lift-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="ah-lift-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="display:flex;gap:.5rem;justify-content:flex-end;">
            <button id="ah-lift-no" class="btn btn-secondary">Cancel</button>
            <button id="ah-lift-yes" class="btn btn-success"><i class="bi bi-play-circle"></i> Lift Hold</button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Customer Info Card (shown after selecting customer) -->
<div class="card" id="customer-info-card" style="display: none; margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-person-circle"></i> Customer Information</h3>
        <div style="display:flex;align-items:center;gap:.75rem;">
            <span class="status-badge" id="customer-status"></span>
            <div id="ah-status-actions"></div>
        </div>
    </div>
    <div class="customer-info-grid">
        <div>
            <small>CIC</small>
            <div id="info-cic">-</div>
        </div>
        <div>
            <small>Customer Name</small>
            <div id="info-name">-</div>
        </div>
        <div>
            <small>Village</small>
            <div id="info-village">-</div>
        </div>
        <div>
            <small>Rate Class</small>
            <div id="info-rate-class">-</div>
        </div>
        <div class="span-2">
            <small>Address</small>
            <div id="info-address">-</div>
        </div>
        <div>
            <small>Current Balance</small>
            <div id="info-balance" class="balance-amount">-</div>
        </div>
        <div>
            <small>Advance Payment</small>
            <div id="info-advance" class="advance-amount">-</div>
        </div>
    </div>
</div>

<!-- History Tabs (shown after selecting customer) -->
<div class="card" id="history-card" style="display: none; margin-top: 1rem; padding: 0; overflow: hidden;">
    <div class="history-tabs">
        <button class="tab-btn active" data-tab="billing">
            <i class="bi bi-receipt"></i> Billing History
        </button>
        <button class="tab-btn" data-tab="payments">
            <i class="bi bi-credit-card"></i> Payment History
        </button>
        <button class="tab-btn" data-tab="advance">
            <i class="bi bi-wallet2"></i> Advance Payments
        </button>
    </div>

    <!-- Billing History Tab -->
    <div class="tab-content" id="tab-billing">
        <div class="grid-header billing-history-grid">
            <div>Bill No.</div>
            <div>Billing Period</div>
            <div>Due Date</div>
            <div class="right">Prev</div>
            <div class="right">Curr</div>
            <div class="right">Cu.M</div>
            <div class="right">Amount</div>
            <div class="center">Status</div>
        </div>
        <div class="grid-body" id="billing-history-body">
            <div class="empty-state">
                <i class="bi bi-receipt"></i>
                <p>No billing history found</p>
            </div>
        </div>
    </div>

    <!-- Payment History Tab -->
    <div class="tab-content" id="tab-payments" style="display: none;">
        <div class="grid-header payment-history-grid">
            <div>O.R. Number</div>
            <div>Bill Number</div>
            <div>Billing Period</div>
            <div class="right">Amount</div>
            <div>Method</div>
            <div>Date</div>
        </div>
        <div class="grid-body" id="payment-history-body">
            <div class="empty-state">
                <i class="bi bi-credit-card"></i>
                <p>No payment history found</p>
            </div>
        </div>
    </div>

    <!-- Advance Payment Tab -->
    <div class="tab-content" id="tab-advance" style="display: none;">
        <div class="grid-header advance-history-grid">
            <div>Date</div>
            <div>Description</div>
            <div>Type</div>
            <div class="right">Amount</div>
            <div class="right">Bal Before</div>
            <div class="right">Bal After</div>
        </div>
        <div class="grid-body" id="advance-history-body">
            <div class="empty-state">
                <i class="bi bi-wallet2"></i>
                <p>No advance payment history found</p>
            </div>
        </div>
    </div>
</div>

<style>
.search-filters {
    display: grid;
    grid-template-columns: 220px 1fr;
    gap: 1rem;
    padding: 1rem 0 0.5rem;
    align-items: end;
    border: none;
}

.search-filters .form-group {
    margin-bottom: 0;
}

#history-card .history-tabs {
    padding: 0 1.5rem;
}

#history-card .tab-content .grid-header {
    border-radius: 0;
}

#history-card .tab-content .grid-body {
    border-radius: 0;
}

.customer-info-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    padding: 1rem;
    background: #f8fafc;
    border-radius: 4px;
    margin: 1rem;
}

.customer-info-grid > div {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.customer-info-grid small {
    color: #6b7280;
    font-size: 0.65rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.customer-info-grid > div > div {
    font-weight: 600;
    font-size: 0.75rem;
    color: #1e293b;
}

.customer-info-grid .span-2 {
    grid-column: span 2;
}

.balance-amount {
    color: #dc2626 !important;
}

.advance-amount {
    color: #059669 !important;
}

.history-tabs {
    display: flex;
    border-bottom: 2px solid #e2e8f0;
    padding: 0 1rem;
    background: #f8fafc;
}

.history-tabs .tab-btn {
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

.history-tabs .tab-btn:hover {
    color: #3b82f6;
}

.history-tabs .tab-btn.active {
    color: #3b82f6;
    border-bottom-color: #3b82f6;
}

.tab-content {
    padding: 0;
}

.search-results-grid {
    grid-template-columns: 120px 1fr 300px 150px 100px 80px;
}

.search-results-grid.grid-row > div,
.billing-history-grid.grid-row > div,
.payment-history-grid.grid-row > div,
.advance-history-grid.grid-row > div {
    font-size: 0.75rem;
}

.billing-history-grid {
    grid-template-columns: 180px 1fr 100px 100px 100px 100px 130px 100px;
}

.payment-history-grid {
    grid-template-columns: 170px 170px 1fr 150px 130px 130px;
}

.advance-history-grid {
    grid-template-columns: 150px 1fr 120px 120px 120px 120px;
}

.grid-row.clickable {
    cursor: pointer;
}

.grid-row.clickable:hover {
    background: #e0f2fe;
}

.result-count {
    font-size: 0.85rem;
    color: #64748b;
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

.type-credit {
    color: #059669;
    font-weight: 600;
}

.type-debit {
    color: #dc2626;
    font-weight: 600;
}

@media (max-width: 768px) {
    .search-filters {
        grid-template-columns: 1fr;
    }

    .customer-info-grid {
        grid-template-columns: 1fr 1fr;
    }

    .customer-info-grid .span-2 {
        grid-column: span 2;
    }

    .search-results-grid,
    .billing-history-grid,
    .payment-history-grid,
    .advance-history-grid {
        display: none;
    }

    .grid-row {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
const AH_IS_ADMIN = <?= json_encode($ahIsAdmin) ?>;

document.addEventListener('DOMContentLoaded', function() {
    let selectedCustomerId = null;
    let selectedCustomerStatus = null;

    function showNotif(msg) {
        const el = document.createElement('div');
        el.className = 'alert alert-error';
        el.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;padding:12px 16px;border-radius:8px;max-width:360px;';
        el.textContent = msg;
        document.body.appendChild(el);
        setTimeout(() => el.remove(), 4000);
    }

    const searchForm = document.getElementById('search-form');
    const searchResultsCard = document.getElementById('search-results-card');
    const customerInfoCard = document.getElementById('customer-info-card');
    const historyCard = document.getElementById('history-card');

    let ahSearchTimeout = null;

    function performSearch() {
        const formData = new FormData(searchForm);
        formData.append('action', 'search_customer');

        fetch('?page=account-history', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySearchResults(data.customers);
            } else {
                showNotif(data.message);
            }
        })
        .catch(() => showNotif('Search failed. Please try again.'));
    }

    document.getElementById('search-village').addEventListener('change', performSearch);
    document.getElementById('search-q').addEventListener('input', function() {
        clearTimeout(ahSearchTimeout);
        ahSearchTimeout = setTimeout(performSearch, 300);
    });

    function displaySearchResults(customers) {
        const body = document.getElementById('search-results-body');
        const countEl = document.getElementById('result-count');

        if (customers.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-search"></i><p>No customers found</p></div>';
            countEl.textContent = '0 results';
        } else {
            countEl.textContent = customers.length + ' result(s)';
            body.innerHTML = customers.map(c => `
                <div class="grid-row search-results-grid clickable" data-customer-id="${c.id}">
                    <div data-label="CIC"><strong>${c.cic || '-'}</strong></div>
                    <div data-label="Name">${c.lastname}, ${c.firstname}</div>
                    <div data-label="Village">${c.village_name || c.village_code || '-'}</div>
                    <div data-label="Rate Class">${c.rate_class_name || c.rate_class || '-'}</div>
                    <div data-label="Balance" class="right ${c.total_balance > 0 ? 'balance-amount' : ''}">
                        P${parseFloat(c.total_balance || 0).toFixed(2)}
                    </div>
                    <div data-label="Status" class="center">
                        <span class="status-badge status-${c.status === 'active' ? 'success' : 'warning'}">
                            ${c.status || 'Active'}
                        </span>
                    </div>
                </div>
            `).join('');

            // Add click handlers
            body.querySelectorAll('.grid-row.clickable').forEach(row => {
                row.addEventListener('click', function() {
                    selectCustomer(this.dataset.customerId);
                });
            });
        }

        searchResultsCard.style.display = 'block';
        customerInfoCard.style.display = 'none';
        historyCard.style.display = 'none';
    }

    function selectCustomer(customerId) {
        selectedCustomerId = customerId;

        const formData = new FormData();
        formData.append('action', 'get_customer_details');
        formData.append('customer_id', customerId);

        fetch('?page=account-history', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayCustomerInfo(data.customer);
                loadBillingHistory();
            } else {
                showNotif(data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotif('Failed to load customer details.');
        });
    }

    function displayCustomerInfo(customer) {
        document.getElementById('info-cic').textContent = customer.cic || '-';
        document.getElementById('info-name').textContent = `${customer.lastname}, ${customer.firstname}`;
        document.getElementById('info-village').textContent = customer.village_name || customer.village_code || '-';
        document.getElementById('info-rate-class').textContent = customer.rate_class_name || customer.rate_class || '-';

        // Build address
        let address = [];
        if (customer.block) address.push('Block ' + customer.block);
        if (customer.lot) address.push('Lot ' + customer.lot);
        if (customer.street) address.push(customer.street);
        if (customer.village_name) address.push(customer.village_name);
        document.getElementById('info-address').textContent = address.join(', ') || '-';

        document.getElementById('info-balance').textContent = 'P' + parseFloat(customer.total_balance || 0).toFixed(2);
        document.getElementById('info-advance').textContent = 'P' + parseFloat(customer.advance_payment || 0).toFixed(2);

        const currentStatus = customer.connection_status || customer.status || 'active';
        selectedCustomerStatus = currentStatus;

        const statusEl = document.getElementById('customer-status');
        statusEl.textContent = currentStatus.replace('_', ' ');
        statusEl.className = 'status-badge status-' + (currentStatus === 'active' ? 'success' : 'warning');

        const actionsEl = document.getElementById('ah-status-actions');
        if (actionsEl) {
            if (AH_IS_ADMIN) {
                if (currentStatus === 'active') {
                    actionsEl.innerHTML = `<button class="btn btn-secondary" style="font-size:.8rem;padding:.3rem .75rem;" onclick="AH.openHoldModal()"><i class="bi bi-pause-circle"></i> Place On Hold</button>`;
                } else if (currentStatus === 'on_hold') {
                    actionsEl.innerHTML = `<button class="btn btn-success" style="font-size:.8rem;padding:.3rem .75rem;" onclick="AH.openLiftModal()"><i class="bi bi-play-circle"></i> Lift Hold</button>`;
                } else {
                    actionsEl.innerHTML = '';
                }
            } else {
                actionsEl.innerHTML = '';
            }
        }

        customerInfoCard.style.display = 'block';
        historyCard.style.display = 'block';

        // Reset tabs
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelector('.tab-btn[data-tab="billing"]').classList.add('active');
        document.querySelectorAll('.tab-content').forEach(tab => tab.style.display = 'none');
        document.getElementById('tab-billing').style.display = 'block';
    }

    function loadBillingHistory() {
        const formData = new FormData();
        formData.append('action', 'get_billing_history');
        formData.append('customer_id', selectedCustomerId);

        fetch('?page=account-history', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayBillingHistory(data.bills);
            }
        })
        .catch(error => console.error('Error loading billing history:', error));
    }

    function displayBillingHistory(bills) {
        const body = document.getElementById('billing-history-body');
        if (bills.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-receipt"></i><p>No billing history found</p></div>';
            return;
        }

        body.innerHTML = bills.map(b => {
            // Format billing period
            let period = b.billing_period;
            if (b.reading_start_date && b.reading_end_date) {
                const start = new Date(b.reading_start_date);
                const end = new Date(b.reading_end_date);
                period = start.toLocaleDateString('en-US', {month: 'short', day: 'numeric'}) + ' - ' +
                         end.toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'});
            }

            const statusClass = b.status === 'paid' ? 'success' : (b.status === 'partial' ? 'info' : 'warning');

            return `
                <div class="grid-row billing-history-grid">
                    <div data-label="Bill No."><strong>${b.bill_number || '-'}</strong></div>
                    <div data-label="Period">${period}</div>
                    <div data-label="Due Date">${b.due_date ? new Date(b.due_date).toLocaleDateString() : '-'}</div>
                    <div data-label="Prev" class="right">${parseFloat(b.previous_reading || 0).toFixed(0)}</div>
                    <div data-label="Curr" class="right">${parseFloat(b.current_reading || 0).toFixed(0)}</div>
                    <div data-label="Cu.M" class="right">${parseFloat(b.consumption || 0).toFixed(0)}</div>
                    <div data-label="Amount" class="right">P${parseFloat(b.total_amount || 0).toFixed(2)}</div>
                    <div data-label="Status" class="center">
                        <span class="status-badge status-${statusClass}">${b.status}</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    function loadPaymentHistory() {
        const formData = new FormData();
        formData.append('action', 'get_payment_history');
        formData.append('customer_id', selectedCustomerId);

        fetch('?page=account-history', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayPaymentHistory(data.payments);
            }
        })
        .catch(error => console.error('Error loading payment history:', error));
    }

    function displayPaymentHistory(payments) {
        const body = document.getElementById('payment-history-body');
        if (payments.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-credit-card"></i><p>No payment history found</p></div>';
            return;
        }

        body.innerHTML = payments.map(p => `
            <div class="grid-row payment-history-grid">
                <div data-label="O.R. Number"><strong>${p.or_number || '-'}</strong></div>
                <div data-label="Bill Number">${p.bill_number || '-'}</div>
                <div data-label="Period">${p.billing_period || '-'}</div>
                <div data-label="Amount" class="right">P${parseFloat(p.payment_amount || 0).toFixed(2)}</div>
                <div data-label="Method">${p.payment_name || p.payment_method || '-'}</div>
                <div data-label="Date">${p.payment_date ? new Date(p.payment_date).toLocaleDateString() : '-'}</div>
            </div>
        `).join('');
    }

    function loadAdvanceHistory() {
        const formData = new FormData();
        formData.append('action', 'get_advance_history');
        formData.append('customer_id', selectedCustomerId);

        fetch('?page=account-history', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayAdvanceHistory(data.history);
            }
        })
        .catch(error => console.error('Error loading advance history:', error));
    }

    function displayAdvanceHistory(history) {
        const body = document.getElementById('advance-history-body');
        if (history.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-wallet2"></i><p>No advance payment history found</p></div>';
            return;
        }

        body.innerHTML = history.map(h => `
            <div class="grid-row advance-history-grid">
                <div data-label="Date">${h.created_at ? new Date(h.created_at).toLocaleDateString() : '-'}</div>
                <div data-label="Description">${h.description || '-'}</div>
                <div data-label="Type" class="type-${h.transaction_type}">${h.transaction_type.toUpperCase()}</div>
                <div data-label="Amount" class="right">P${parseFloat(h.amount || 0).toFixed(2)}</div>
                <div data-label="Before" class="right">P${parseFloat(h.balance_before || 0).toFixed(2)}</div>
                <div data-label="After" class="right">P${parseFloat(h.balance_after || 0).toFixed(2)}</div>
            </div>
        `).join('');
    }

    // ── Hold / Lift Hold actions (admin only) ──
    function ahAjax(data, cb) {
        const fd = new FormData();
        Object.entries(data).forEach(([k,v]) => fd.append(k, v ?? ''));
        fetch('?page=account-history', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        }).then(r => r.json()).then(cb).catch(() => showNotif('Network error. Please try again.'));
    }

    if (AH_IS_ADMIN) {
        // Hold modal
        document.getElementById('ah-hold-close').onclick =
        document.getElementById('ah-hold-cancel').onclick = () =>
            document.getElementById('ah-hold-modal').style.display = 'none';

        document.getElementById('ah-hold-save').onclick = () => {
            const cause = document.getElementById('ah-hold-cause').value;
            const notes = document.getElementById('ah-hold-notes').value;
            const date  = document.getElementById('ah-hold-date').value;
            if (!cause) { showNotif('Please select a hold cause.'); return; }
            ahAjax({ action: 'hold_account', customer_id: selectedCustomerId, cause_code: cause, hold_notes: notes, held_at: date }, res => {
                document.getElementById('ah-hold-modal').style.display = 'none';
                showNotif(res.message || (res.success ? 'Done.' : 'Error.'));
                if (res.success) selectCustomer(selectedCustomerId);
            });
        };

        // Lift modal
        document.getElementById('ah-lift-close').onclick =
        document.getElementById('ah-lift-no').onclick = () =>
            document.getElementById('ah-lift-modal').style.display = 'none';

        document.getElementById('ah-lift-yes').onclick = () => {
            ahAjax({ action: 'lift_hold', customer_id: selectedCustomerId }, res => {
                document.getElementById('ah-lift-modal').style.display = 'none';
                showNotif(res.message || (res.success ? 'Done.' : 'Error.'));
                if (res.success) selectCustomer(selectedCustomerId);
            });
        };
    }

    window.AH = {
        openHoldModal() {
            document.getElementById('ah-hold-cause').value = '';
            document.getElementById('ah-hold-notes').value = '';
            document.getElementById('ah-hold-date').value = new Date().toISOString().slice(0, 10);
            document.getElementById('ah-hold-cust-label').textContent =
                document.getElementById('info-cic').textContent + ' — ' + document.getElementById('info-name').textContent;
            document.getElementById('ah-hold-modal').style.display = 'flex';
        },
        openLiftModal() {
            document.getElementById('ah-lift-msg').textContent =
                'Remove hold from ' + document.getElementById('info-name').textContent + '? The account will be restored to Active.';
            document.getElementById('ah-lift-modal').style.display = 'flex';
        }
    };

    // Tab switching
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const tab = this.dataset.tab;

            // Update active tab
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            // Show corresponding content
            document.querySelectorAll('.tab-content').forEach(content => content.style.display = 'none');
            document.getElementById('tab-' + tab).style.display = 'block';

            // Load data if needed
            if (tab === 'payments') {
                loadPaymentHistory();
            } else if (tab === 'advance') {
                loadAdvanceHistory();
            }
        });
    });
});
</script>
