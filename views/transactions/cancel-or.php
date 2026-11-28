<!-- Cancel O.R Module - Payment Cancellation System -->

<!-- Notification Modal -->
<div id="notif-modal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width:420px;">
        <div class="modal-header">
            <h3 id="notif-title">Notice</h3>
            <button class="modal-close" id="close-notif">&times;</button>
        </div>
        <div class="modal-body"><p id="notif-message" style="white-space:pre-line;"></p></div>
        <div class="modal-footer"><button class="btn btn-primary" id="notif-ok">OK</button></div>
    </div>
</div>
<!-- Confirm Modal -->
<div id="confirm-modal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width:400px;">
        <div class="modal-header"><h3 id="confirm-title">Confirm</h3></div>
        <div class="modal-body"><p id="confirm-message"></p></div>
        <div class="modal-footer">
            <button class="btn btn-danger" id="confirm-yes">Yes, Proceed</button>
            <button class="btn btn-secondary" id="confirm-no">Cancel</button>
        </div>
    </div>
</div>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Cancel Official Receipt</h1>
    <p class="dashboard-subtitle">Cancel payment transactions with proper audit trail and authorization</p>
</div>

<!-- Success/Error Messages -->
<?php if (!empty($message)): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle"></i> <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-error">
        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Payment Search Section -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Search Payments to Cancel</h2>
        <div class="search-help">
            <small class="text-muted">Search by O.R. Number, Customer Name, or CIC</small>
        </div>
    </div>
    
    <div class="payment-search-form">
        <div class="search-input-group">
            <input type="text"
                   id="payment-search"
                   class="form-control search-input"
                   placeholder="Enter O.R. Number, customer name, or CIC..."
                   autocomplete="off">
        </div>
        
        <div id="search-results" class="search-results" style="display: none;">
            <!-- Search results will be populated here -->
        </div>
    </div>
</div>

<!-- Payment Details and Cancellation Form -->
<div class="card" id="cancellation-form-card" style="display: none;">
    <div class="table-header">
        <h2 class="table-title">Cancel Payment</h2>
        <div class="warning-banner">
            <i class="bi bi-exclamation-triangle"></i>
            <span>Warning: This action cannot be undone. Payment will be cancelled and bill status will revert to unpaid.</span>
        </div>
    </div>
    
    <div class="cancellation-form-container">
        <!-- Payment Information Display -->
        <div class="payment-details-section">
            <h3 class="section-title">Payment Information</h3>
            <div class="payment-info-layout">
                <!-- First line: O.R. Number, Date, Amount, Method -->
                <div class="payment-info-row">
                    <div class="info-group">
                        <label>O.R. Number:</label>
                        <span id="display-or-number"></span>
                    </div>
                    <div class="info-group">
                        <label>Payment Date:</label>
                        <span id="display-payment-date"></span>
                    </div>
                    <div class="info-group">
                        <label>Amount:</label>
                        <span id="display-amount"></span>
                    </div>
                    <div class="info-group">
                        <label>Method:</label>
                        <span id="display-method"></span>
                    </div>
                </div>
                
                <!-- Second line: Customer and Bill Info -->
                <div class="payment-info-row">
                    <div class="info-group customer-group">
                        <label>Customer:</label>
                        <span id="display-customer"></span>
                    </div>
                    <div class="info-group bill-group">
                        <label>Bill:</label>
                        <span id="display-bill"></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Cancellation Form -->
        <form id="cancel-payment-form" class="cancellation-form">
            <input type="hidden" id="selected-payment-id" name="payment_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="cancellation-reason">Cancellation Reason <span class="required">*</span></label>
                    <select id="cancellation-reason" 
                            name="cancellation_reason" 
                            class="form-control" 
                            required>
                        <option value="">Select reason...</option>
                        <option value="user_error">User Entry Error</option>
                        <option value="duplicate_payment">Duplicate Payment</option>
                        <option value="wrong_amount">Wrong Amount</option>
                        <option value="wrong_customer">Wrong Customer</option>
                        <option value="system_error">System Error</option>
                        <option value="fraud">Fraud/Suspicious Activity</option>
                        <option value="customer_request">Customer Request</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="cancelled-by">Cancelled By <span class="required">*</span></label>
                    <input type="text" 
                           id="cancelled-by" 
                           name="cancelled_by" 
                           class="form-control" 
                           value="<?= htmlspecialchars($_SESSION['username'] ?? 'Administrator') ?>"
                           required>
                </div>
            </div>
            
            <div class="form-group full-width">
                <label for="reason-details">Detailed Explanation</label>
                <textarea id="reason-details" 
                          name="reason_details" 
                          class="form-control" 
                          rows="3" 
                          placeholder="Provide additional details about the cancellation..."></textarea>
            </div>
            
            <div class="form-group full-width">
                <label for="cancellation-notes">Additional Notes</label>
                <textarea id="cancellation-notes" 
                          name="notes" 
                          class="form-control" 
                          rows="2" 
                          placeholder="Any additional notes or instructions..."></textarea>
            </div>
            
            <div class="authorization-section">
                <div class="authorization-checkbox">
                    <input type="checkbox" id="confirm-cancellation" required>
                    <label for="confirm-cancellation">
                        I confirm that I have the authority to cancel this payment and understand this action cannot be undone.
                    </label>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" 
                        class="btn btn-danger" 
                        id="cancel-payment-btn">
                    <i class="bi bi-x-circle"></i> Cancel Payment
                </button>
                <button type="button" 
                        class="btn btn-secondary" 
                        id="cancel-operation-btn">
                    <i class="bi bi-arrow-left"></i> Back to Search
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Recent Cancellations Section -->
<div class="card" id="recent-cancellations-card">
    <div class="table-header">
        <h2 class="table-title">Recent Cancellations</h2>
        <div class="table-subtitle">
            <small class="text-muted">Latest payment cancellations for audit review</small>
        </div>
    </div>

    <div class="panel" id="cancellations-panel">
        <div class="grid-header cancellations-grid">
            <div>O.R. Number</div>
            <div>Customer</div>
            <div class="right">Amount</div>
            <div>Cancelled By</div>
            <div>Reason</div>
            <div>Date</div>
            <div class="center">Status</div>
        </div>
        <div class="grid-body" id="cancellations-body">
            <div class="empty-state">Loading...</div>
        </div>
    </div>
</div>

<style>
.payment-search-form {
    padding: 16px;
}

.search-input-group {
    display: flex;
    gap: 8px;
}

.search-input {
    flex: 1;
    font-size: 0.9rem;
}

.search-results {
    border: 1px solid #e2e8f0;
    border-radius: 4px;
    background: white;
    max-height: 300px;
    overflow-y: auto;
    margin-top: 8px;
}

.search-result-item {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background 0.2s;
}

.search-result-item:hover {
    background: #f8fafc;
}

.search-result-item:last-child {
    border-bottom: none;
}

.result-main {
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 4px;
}

.result-details {
    font-size: 0.8rem;
    color: #64748b;
}

.warning-banner {
    background: #fef2f2;
    color: #dc2626;
    padding: 8px 16px;
    border-radius: 4px;
    border: 1px solid #fecaca;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    font-weight: 500;
}

.cancellation-form-container {
    padding: 16px;
}

.payment-details-section {
    background: #f8fafc;
    padding: 16px;
    border-radius: 4px;
    margin-bottom: 24px;
}

.section-title {
    font-size: 1rem;
    font-weight: 600;
    color: #374151;
    margin-bottom: 12px;
}

.payment-info-layout {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.payment-info-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr 1fr;
    gap: 12px;
}

.payment-info-row .customer-group {
    grid-column: 1 / span 2;
}

.payment-info-row .bill-group {
    grid-column: 3 / span 2;
}

.info-group {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.info-group label {
    font-size: 0.8rem;
    color: #6b7280;
    font-weight: 500;
}

.info-group span {
    font-weight: 600;
    color: #1e293b;
    font-size: 0.9rem;
}

.cancellation-form {
    background: white;
    padding: 16px;
    border: 1px solid #e2e8f0;
    border-radius: 4px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    font-size: 0.85rem;
    font-weight: 500;
    color: #374151;
}

.required {
    color: #dc2626;
}

.authorization-section {
    background: #fffbeb;
    border: 1px solid #fbbf24;
    border-radius: 4px;
    padding: 16px;
    margin: 16px 0;
}

.authorization-checkbox {
    display: flex;
    align-items: flex-start;
    gap: 8px;
}

.authorization-checkbox input[type="checkbox"] {
    margin-top: 2px;
}

.authorization-checkbox label {
    font-size: 0.9rem;
    color: #92400e;
    font-weight: 500;
    line-height: 1.4;
}

.form-actions {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
    margin-top: 24px;
    padding-top: 16px;
    border-top: 1px solid #e2e8f0;
}

.search-help {
    font-style: italic;
}

.text-muted {
    color: #6b7280;
}

.alert {
    padding: 12px 16px;
    border-radius: 4px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.alert-error {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

.table-subtitle {
    margin-top: 4px;
}

/* Status badges for recent cancellations */
.status-badge {
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: 500;
    text-transform: uppercase;
}

.status-cancelled {
    background: #fecaca;
    color: #dc2626;
}

/* Cancellations Grid */
.cancellations-grid {
    grid-template-columns: 110px 1fr 100px 120px 1fr 100px 90px;
    gap: 12px;
}

#cancellations-panel .grid-body {
    max-height: 400px;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }

    .payment-info-row {
        grid-template-columns: 1fr;
    }

    .payment-info-row .customer-group,
    .payment-info-row .bill-group {
        grid-column: 1;
    }

    .search-input-group {
        flex-direction: column;
    }

    .form-actions {
        justify-content: stretch;
    }

    .form-actions .btn {
        flex: 1;
    }

    .cancellations-grid {
        display: none;
    }

    #cancellations-panel .grid-row {
        display: grid;
        grid-template-columns: 1fr;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let selectedPayment = null;
    let searchTimeout = null;
    let confirmCallback = null;

    function showNotif(message, title = 'Notice') {
        document.getElementById('notif-title').textContent = title;
        document.getElementById('notif-message').textContent = message;
        document.getElementById('notif-modal').style.display = 'flex';
    }
    function showConfirm(message, callback, title = 'Confirm') {
        document.getElementById('confirm-title').textContent = title;
        document.getElementById('confirm-message').textContent = message;
        confirmCallback = callback;
        document.getElementById('confirm-modal').style.display = 'flex';
    }
    document.getElementById('notif-ok').addEventListener('click', () => document.getElementById('notif-modal').style.display = 'none');
    document.getElementById('close-notif').addEventListener('click', () => document.getElementById('notif-modal').style.display = 'none');
    document.getElementById('confirm-yes').addEventListener('click', function() {
        document.getElementById('confirm-modal').style.display = 'none';
        if (confirmCallback) confirmCallback();
    });
    document.getElementById('confirm-no').addEventListener('click', () => document.getElementById('confirm-modal').style.display = 'none');
    
    const searchInput = document.getElementById('payment-search');
    const searchResults = document.getElementById('search-results');
    const cancellationFormCard = document.getElementById('cancellation-form-card');
    const cancellationForm = document.getElementById('cancel-payment-form');
    
    // Load recent cancellations on page load
    loadRecentCancellations();
    
    // Search functionality
    function performSearch() {
        const searchTerm = searchInput.value.trim();
        if (searchTerm.length < 2) {
            searchResults.style.display = 'none';
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'search_payments');
        formData.append('search_term', searchTerm);
        
        fetch('?page=cancel-or', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySearchResults(data.payments);
            } else {
                searchResults.innerHTML = '<div style="padding: 16px; text-align: center; color: #64748b;">' + data.message + '</div>';
                searchResults.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            searchResults.innerHTML = '<div style="padding: 16px; text-align: center; color: #dc2626;">Search failed. Please try again.</div>';
            searchResults.style.display = 'block';
        })
        .finally(() => {});
    }
    
    function displaySearchResults(payments) {
        if (payments.length === 0) {
            searchResults.innerHTML = '<div style="padding: 16px; text-align: center; color: #64748b;">No payments found</div>';
        } else {
            const resultsHtml = payments.map(payment => `
                <div class="search-result-item" data-payment-id="${payment.id}">
                    <div class="result-main">O.R. ${payment.or_number} - ₱${parseFloat(payment.payment_amount).toFixed(2)}</div>
                    <div class="result-details">${payment.customer_name} | ${payment.payment_date} | ${payment.payment_method}</div>
                </div>
            `).join('');
            searchResults.innerHTML = resultsHtml;
            
            // Add click handlers to results
            searchResults.querySelectorAll('.search-result-item').forEach(item => {
                item.addEventListener('click', function() {
                    selectPayment(this.dataset.paymentId);
                });
            });
        }
        searchResults.style.display = 'block';
    }
    
    function selectPayment(paymentId) {
        const formData = new FormData();
        formData.append('action', 'get_payment_details');
        formData.append('payment_id', paymentId);
        
        fetch('?page=cancel-or', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                selectedPayment = data.payment;
                displayPaymentDetails(data.payment);
                searchResults.style.display = 'none';
            } else {
                showNotif(data.message, 'Error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotif('Failed to load payment details. Please try again.', 'Error');
        });
    }
    
    function displayPaymentDetails(payment) {
        // Fill payment information
        document.getElementById('display-or-number').textContent = payment.or_number || '';
        document.getElementById('display-payment-date').textContent = payment.payment_date || '';
        document.getElementById('display-amount').textContent = '₱' + parseFloat(payment.payment_amount || 0).toFixed(2);
        document.getElementById('display-method').textContent = payment.payment_method || '';
        document.getElementById('display-customer').textContent = payment.customer_name || '';
        document.getElementById('display-bill').textContent = payment.bill_number || '';
        
        // Fill form fields
        document.getElementById('selected-payment-id').value = payment.id;
        
        // Show cancellation form
        cancellationFormCard.style.display = 'block';
    }
    
    function loadRecentCancellations() {
        const formData = new FormData();
        formData.append('action', 'get_recent_cancellations');
        
        fetch('?page=cancel-or', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayRecentCancellations(data.cancellations);
            }
        })
        .catch(error => {
            console.error('Error loading recent cancellations:', error);
        });
    }
    
    function displayRecentCancellations(cancellations) {
        const gridBody = document.getElementById('cancellations-body');
        if (cancellations.length === 0) {
            gridBody.innerHTML = '<div class="empty-state">No recent cancellations</div>';
        } else {
            gridBody.innerHTML = cancellations.map(cancellation => `
                <div class="grid-row cancellations-grid">
                    <div data-label="O.R. Number">${cancellation.or_number || ''}</div>
                    <div data-label="Customer">${cancellation.customer_name || ''}</div>
                    <div data-label="Amount" class="right mono">₱${parseFloat(cancellation.original_amount || 0).toFixed(2)}</div>
                    <div data-label="Cancelled By">${cancellation.cancelled_by || ''}</div>
                    <div data-label="Reason">${cancellation.cancellation_reason || ''}</div>
                    <div data-label="Date">${cancellation.cancelled_at ? new Date(cancellation.cancelled_at).toLocaleDateString() : ''}</div>
                    <div data-label="Status" class="center"><span class="status-badge status-cancelled">Cancelled</span></div>
                </div>
            `).join('');
        }
    }
    
    // Event listeners
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(performSearch, 300);
    });
    
    // Form submission
    cancellationForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!selectedPayment) {
            showNotif('Please select a payment first.', 'Required');
            return;
        }

        if (!document.getElementById('confirm-cancellation').checked) {
            showNotif('Please check the confirmation box to confirm your authority to cancel this payment.', 'Confirmation Required');
            return;
        }
        
        const cancelBtn = document.getElementById('cancel-payment-btn');
        cancelBtn.disabled = true;
        cancelBtn.innerHTML = '<i class="bi bi-spinner bi-spin"></i> Cancelling...';
        
        const formData = new FormData(this);
        formData.append('action', 'cancel_payment');
        
        fetch('?page=cancel-or', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('notif-title').textContent = 'Cancelled Successfully';
                document.getElementById('notif-message').textContent = `Payment cancelled.\nO.R. Number: ${data.or_number}\nReason: ${data.reason}`;
                document.getElementById('notif-modal').style.display = 'flex';
                document.getElementById('notif-ok').onclick = () => {
                    document.getElementById('notif-modal').style.display = 'none';
                    document.getElementById('notif-ok').onclick = () => document.getElementById('notif-modal').style.display = 'none';
                };
                // Reset form
                cancellationForm.reset();
                cancellationFormCard.style.display = 'none';
                searchInput.value = '';
                selectedPayment = null;
                loadRecentCancellations();
            } else {
                showNotif(data.message, 'Error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotif('Failed to cancel payment. Please try again.', 'Error');
        })
        .finally(() => {
            cancelBtn.disabled = false;
            cancelBtn.innerHTML = '<i class="bi bi-x-circle"></i> Cancel Payment';
        });
    });
    
    // Back to search button
    document.getElementById('cancel-operation-btn').addEventListener('click', function() {
        showConfirm('Cancel this operation? All entered data will be lost.', () => {
            cancellationForm.reset();
            cancellationFormCard.style.display = 'none';
            searchResults.style.display = 'none';
            searchInput.value = '';
            selectedPayment = null;
        }, 'Cancel Operation');
    });
    
    // Hide search results when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.payment-search-form')) {
            searchResults.style.display = 'none';
        }
    });
});
</script>