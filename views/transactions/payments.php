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

<!-- Payment Window -->
<div class="card" id="payment-window-card">
    <div class="table-header">
        <h2 class="table-title">Payment Window</h2>
        <div class="payment-tabs">
            <button class="tab-btn active" id="tab-bill-btn">Bill Payment</button>
            <button class="tab-btn" id="tab-walkin-btn">Other Collections</button>
        </div>
    </div>

    <!-- Tab 1: Search existing bill -->
    <div id="tab-bill">
        <div class="bill-search-form">
            <div class="search-input-group">
                <input type="text"
                       id="bill-search"
                       class="form-control search-input"
                       placeholder="Enter CIC, customer name, or bill number..."
                       autocomplete="off">
            </div>
        </div>
        <div id="bill-results-wrap" style="display:none; border-top:1px solid #e2e8f0;">
            <div id="bill-results-label" class="results-label"></div>
            <div id="search-results" class="search-results-embedded"></div>
        </div>
    </div>

    <!-- Tab 2: Walk-in / Service Charge -->
    <div id="tab-walkin" style="display: none;">
        <div class="bill-search-form">
            <div class="search-input-group">
                <input type="text"
                       id="walkin-search"
                       class="form-control search-input"
                       placeholder="Enter CIC or customer name..."
                       autocomplete="off">
            </div>
        </div>
        <div id="walkin-results-wrap" style="display:none; border-top:1px solid #e2e8f0;">
            <div id="walkin-results-label" class="results-label"></div>
            <div id="walkin-search-results" class="search-results-embedded"></div>
        </div>

        <div id="walkin-selection-area" style="display: none; padding: 0 16px 16px;">
            <div id="walkin-customer-info"></div>
            <div class="form-row" style="margin-top: 16px;">
                <div class="form-group">
                    <label>Service / Particular <span class="required">*</span></label>
                    <select id="walkin-particular" class="form-control">
                        <option value="">Select service...</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount <span class="required">*</span></label>
                    <input type="number" id="walkin-amount" class="form-control" step="0.01" min="0.01" placeholder="0.00">
                    <small class="text-muted">Pre-filled from service rate, can be adjusted.</small>
                </div>
            </div>
            <div class="form-actions" style="justify-content: flex-start;">
                <button type="button" id="walkin-proceed-btn" class="btn btn-primary">
                    <i class="bi bi-arrow-right-circle"></i> Proceed to Payment
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Walk-in Payment Form -->
<div class="card" id="walkin-payment-card" style="display: none;">
    <div class="table-header">
        <h2 class="table-title">Process Other Collection</h2>
        <div class="bill-info-summary"><span id="walkin-payment-summary"></span></div>
    </div>
    <div class="payment-form-container">
        <div class="bill-details-section">
            <h3 class="section-title">Transaction Details</h3>
            <div class="bill-info-grid">
                <div class="info-group"><label>Customer:</label><span id="wi-customer-name"></span></div>
                <div class="info-group"><label>CIC:</label><span id="wi-cic"></span></div>
                <div class="info-group"><label>Service:</label><span id="wi-service"></span></div>
                <div class="info-group"><label>Amount:</label><span id="wi-amount" class="amount-highlight"></span></div>
            </div>
        </div>

        <form id="walkin-payment-form" class="payment-form">
            <input type="hidden" id="wi-customer-id" name="customer_id">
            <input type="hidden" id="wi-particular-id" name="particular_id">
            <input type="hidden" id="wi-amount-hidden" name="amount">

            <div class="form-row">
                <div class="form-group">
                    <label for="wi-payment-date">Payment Date <span class="required">*</span></label>
                    <input type="date" id="wi-payment-date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Collector/Cashier</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['full_name'] ?? 'System Administrator') ?>" readonly>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="wi-payment-method">Payment Method <span class="required">*</span></label>
                    <select id="wi-payment-method" name="payment_method" class="form-control" required>
                        <option value="">Select payment method...</option>
                        <?php if (!empty($paymentMethods)): foreach ($paymentMethods as $pm): ?>
                            <option value="<?= htmlspecialchars($pm['payment_code']) ?>">
                                <?= htmlspecialchars($pm['payment_name']) ?>
                            </option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="wi-payment-reference">Reference Number</label>
                    <input type="text" id="wi-payment-reference" name="payment_reference" class="form-control" placeholder="GCash Ref#, Transaction ID, etc.">
                </div>
            </div>
            <div class="form-row cheque-fields" id="wi-cheque-fields" style="display: none;">
                <div class="form-group">
                    <label>Bank <span class="required">*</span></label>
                    <select id="wi-bank-name" name="bank_name" class="form-control">
                        <option value="">Select bank...</option>
                        <?php if (!empty($banks)): foreach ($banks as $bank): ?>
                            <option value="<?= htmlspecialchars($bank['bank_name']) ?>">
                                <?= htmlspecialchars($bank['bank_name']) ?>
                            </option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Cheque Number <span class="required">*</span></label>
                    <input type="text" id="wi-cheque-number" name="cheque_number" class="form-control" placeholder="Enter cheque number">
                </div>
                <div class="form-group">
                    <label>Cheque Date</label>
                    <input type="date" id="wi-cheque-date" name="cheque_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="form-group full-width">
                <label>Payment Notes</label>
                <textarea id="wi-payment-notes" name="payment_notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-success" id="wi-process-btn">
                    <i class="bi bi-credit-card"></i> Process Payment
                </button>
                <button type="button" class="btn btn-secondary" id="wi-cancel-btn">
                    <i class="bi bi-x-circle"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Payment Form Section -->
<div class="card" id="payment-form-card" style="display: none;">

    <!-- Bill Selection (full width, shown when 2+ unpaid bills) -->
    <div id="bill-selection-wrap" style="display:none;">
        <div class="bill-selection-header">
            <i class="bi bi-list-ul"></i> Select Bill to Pay
        </div>
        <div id="bill-selection-list"></div>
    </div>

    <!-- Customer + Bill info strip -->
    <div id="bill-details-wrap" style="display:none;">
        <div class="pay-info-strip">
            <div class="pay-info-left">
                <div class="pay-cust-name" id="display-customer-name">—</div>
                <div class="pay-meta-row"><span class="pay-meta-item"><em>Address</em> <strong id="display-customer-address">—</strong></span></div>
                <div class="pay-meta-row">
                    <span class="pay-meta-item"><em>CIC</em> <strong id="display-cic">—</strong></span>
                    <span class="pay-meta-dot">·</span>
                    <span class="pay-meta-item"><em>Village</em> <strong id="display-village">—</strong></span>
                    <span class="pay-meta-dot">·</span>
                    <span class="pay-meta-item"><em>Bill#</em> <strong id="display-bill-number">—</strong></span>
                    <span class="pay-meta-dot">·</span>
                    <span class="pay-meta-item"><em>Period</em> <strong id="display-billing-period">—</strong></span>
                    <span class="pay-meta-dot">·</span>
                    <span class="pay-meta-item"><em>Due</em> <strong id="display-due-date">—</strong></span>
                </div>
            </div>
            <div class="pay-due-box">
                <div class="pay-due-label">Amount Due</div>
                <div class="pay-due-amount" id="display-bill-amount-info">₱0.00</div>
                <div class="pay-advance-badge" id="pay-advance-badge" style="display:none;">
                    Advance: <span id="display-advance-header">₱0.00</span>
                </div>
            </div>
        </div>
        <!-- Compact reading strip -->
        <div class="reading-strip" id="reading-strip-wrap" style="display:none;">
            <span class="rs-class" id="display-rate-class">—</span>
            <span class="rs-sep">·</span>
            <span class="rs-readings"><span id="display-prev-reading">—</span> → <span id="display-curr-reading">—</span> m³</span>
            <span class="rs-sep">·</span>
            <span class="rs-consumption"><strong id="display-consumption">—</strong> m³ consumed</span>
        </div>
    </div>

    <!-- hidden compat spans -->
    <span id="display-vatable" style="display:none;"></span>
    <span id="display-vat" style="display:none;"></span>
    <span id="display-bill-amount" style="display:none;"></span>
    <span id="display-penalty" style="display:none;"></span>
    <span id="display-discount" style="display:none;"></span>
    <span id="display-advance-available" style="display:none;"></span>
    <span id="display-total-due" style="display:none;"></span>
    <div id="penalty-row" style="display:none;"></div>
    <div id="discount-row" style="display:none;"></div>
    <div id="advance-row" style="display:none;"></div>
    <span id="discount-type-label" style="display:none;"></span>

    <!-- Payment Form -->
    <form id="payment-form" class="payment-form" style="display:none;">
        <input type="hidden" id="selected-bill-id" name="bill_id">
        <input type="hidden" id="customer-advance-balance" value="0">
        <input type="hidden" id="collector-name" name="collector_name" value="<?= htmlspecialchars($_SESSION['full_name'] ?? 'System Administrator') ?>">

        <!-- Adjustments: Date + Penalty + Discount + Advance -->
        <div class="adjustments-compact">
            <div class="adj-item adj-date">
                <label class="adj-label" style="cursor:default; color:#374151;">Payment Date <span class="required">*</span></label>
                <input type="date" id="payment-date" name="payment_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="adj-item adj-penalty">
                <label class="adj-label">
                    <input type="checkbox" id="with-penalty" name="with_penalty" value="1">
                    <span>With Penalty (2%)</span>
                </label>
                <span class="adj-sub" id="penalty-amount-display" style="display:none;">= <strong id="penalty-value">₱0.00</strong></span>
            </div>
            <div class="adj-item adj-discount">
                <div id="sc-auto-notice" style="display:none;" class="sc-auto-notice">
                    <div id="sc-notice-badge" class="sc-notice-badge">
                        <i class="bi bi-person-check-fill"></i>
                        <span id="sc-notice-text">SC Discount auto-applied</span>
                        <span id="sc-notice-amount" class="sc-notice-amt"></span>
                    </div>
                </div>
                <div id="sc-over-limit-notice" style="display:none;" class="sc-over-notice">
                    <i class="bi bi-person-x"></i> Senior — SC not applicable <small>(over 30 m³)</small>
                </div>
                <div class="adj-discount-row" id="discount-dropdown-row">
                    <label class="adj-static-label">Discount</label>
                    <select id="discount-type" name="discount_type" class="form-control form-control-sm">
                        <option value="">None</option>
                        <option value="PWD">PWD</option>
                        <option value="WTAX">Withholding Tax</option>
                        <option value="OTHER">Other</option>
                    </select>
                    <div id="discount-amount-group" style="display:none;">
                        <input type="number" id="discount-amount" name="discount_amount" class="form-control form-control-sm" step="0.01" min="0" value="0" placeholder="Amount">
                    </div>
                </div>
                <div id="sc-pwd-fields" style="display:none;" class="sc-pwd-compact">
                    <input type="text" id="sc-tin-no" name="sc_tin_no" class="form-control form-control-sm" placeholder="SC/TIN No.">
                    <input type="text" id="osca-pwd-no" name="osca_pwd_no" class="form-control form-control-sm" placeholder="OSCA/PWD ID">
                </div>
            </div>
            <div class="adj-item adj-advance" id="advance-payment-section" style="display:none;">
                <span class="adj-label" style="cursor:default;color:#059669;">
                    <i class="bi bi-check2-circle"></i> <span>Advance</span>
                </span>
                <span class="adj-sub">Balance: <strong id="advance-balance-display">₱0.00</strong></span>
                <span class="adj-sub" style="color:#059669;font-size:0.75rem;">auto-applied</span>
            </div>
        </div>

        <input type="hidden" id="payment-method" name="payment_method" value="CASH">
        <input type="hidden" id="payment-reference" name="payment_reference" value="">

        <!-- Cash Amount + Change -->
        <div class="form-row" id="reference-fields">
            <div class="form-group">
                <label for="payment-amount">Cash Received <span class="required">*</span></label>
                <input type="number" id="payment-amount" name="payment_amount" class="form-control" step="0.01" min="0" placeholder="0.00">
                <small class="text-muted">Amount received from customer.</small>
            </div>
            <div class="form-group">
                <label>Change</label>
                <input type="text" id="change-amount" class="form-control" readonly placeholder="—">
                <small class="text-muted">Cash to return</small>
            </div>
        </div>

        <!-- Payment Summary -->
        <div class="payment-summary" id="payment-summary">
            <div class="summary-row">
                <span>Bill Amount:</span>
                <span id="summary-bill-amount">₱0.00</span>
            </div>
            <div class="summary-row" id="summary-penalty-row" style="display: none;">
                <span>Add: Penalty (2%):</span>
                <span id="summary-penalty" style="color:#dc2626;">+₱0.00</span>
            </div>
            <div class="summary-row" id="summary-discount-row" style="display: none;">
                <span>Less: Discount:</span>
                <span id="summary-discount" style="color:#059669;">-₱0.00</span>
            </div>
            <div class="summary-row" id="summary-advance-row" style="display: none;">
                <span>Less: Advance (auto-applied):</span>
                <span id="summary-advance-applied" style="color:#059669;">-₱0.00</span>
            </div>
            <div class="summary-row total">
                <span><strong>Cash Required:</strong></span>
                <span id="summary-amount-due" class="amount-highlight">₱0.00</span>
            </div>
            <div class="summary-row" id="summary-cash-row">
                <span>Cash Received:</span>
                <span id="summary-cash">₱0.00</span>
            </div>
            <div class="summary-row change" id="summary-change-row" style="display: none;">
                <span>Change:</span>
                <span id="summary-change">₱0.00</span>
            </div>
        </div>

        <!-- Advance full coverage notice -->
        <div id="advance-full-coverage" style="display:none; background:#dcfce7; padding:10px 14px; border-radius:6px; border:1px solid #86efac; margin-bottom:12px; color:#166534; font-size:0.875rem;">
            <i class="bi bi-check-circle-fill"></i> Bill fully covered by advance payment.
            Remaining advance: <strong id="remaining-advance-balance">₱0.00</strong>
        </div>

        <div class="form-row">
            <div class="form-group full-width">
                <label for="payment-notes">Payment Notes</label>
                <textarea id="payment-notes" name="payment_notes" class="form-control" rows="1" placeholder="Optional notes..."></textarea>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-success" id="process-payment-btn">
                <i class="bi bi-credit-card"></i> Process Payment
            </button>
            <button type="button" class="btn btn-secondary" id="cancel-payment-btn">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </form>
</div>

<!-- Payment History Section -->
<div class="card" id="payment-history-card" style="display: none;">
    <div class="table-header">
        <h2 class="table-title">Customer Payment History</h2>
    </div>

    <div class="panel" id="payment-history-panel">
        <div class="grid-header payment-history-grid">
            <div>O.R Number</div>
            <div>Bill Number</div>
            <div class="right">Amount</div>
            <div>Method</div>
            <div>Date</div>
            <div class="center">Status</div>
        </div>
        <div class="grid-body" id="payment-history-body">
            <!-- Payment history will be populated here -->
        </div>
    </div>
</div>


<!-- Notification Modal -->
<div id="notif-modal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width:440px;">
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
            <button class="btn btn-success" id="confirm-yes">Yes</button>
            <button class="btn btn-secondary" id="confirm-no">Cancel</button>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal-overlay" id="receipt-modal" style="display: none;">
    <div class="modal-content receipt-modal">
        <div class="modal-header">
            <h3>Official Receipt</h3>
            <button type="button" class="modal-close" onclick="closeReceiptModal()">&times;</button>
        </div>
        <div class="modal-body" id="receipt-content">
            <!-- Receipt content will be injected here -->
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer"></i> Print
            </button>
            <button type="button" class="btn btn-secondary" onclick="closeReceiptModal()">Close</button>
        </div>
    </div>
</div>

<!-- Receipt Print Template (hidden, for printing) -->
<div id="receipt-print-template" style="display: none;">
    <div class="receipt-print">
        <div class="receipt-header">
            <div class="company-logo">
                <img src="assets/images/logos/First-Streamline-Logo.png" alt="Logo" style="height: 50px;">
            </div>
            <div class="company-info">
                <p id="print-company-address">Unit BCD, Villa Antonina Commercial</p>
                <p>San Nicolas II, City of Bacoor, Cavite</p>
            </div>
        </div>

        <div class="receipt-title">
            <h3>OFFICIAL RECEIPT</h3>
            <p>O.R. No: <strong id="print-or-number"></strong></p>
            <p>Date: <strong id="print-date"></strong></p>
        </div>

        <div class="receipt-customer">
            <table>
                <tr><td>Customer:</td><td id="print-customer-name"></td></tr>
                <tr><td>CIC:</td><td id="print-cic"></td></tr>
                <tr><td>Address:</td><td id="print-address"></td></tr>
                <tr><td>Rate Class:</td><td id="print-rate-class"></td></tr>
            </table>
        </div>

        <div class="receipt-billing">
            <table>
                <tr><td>Billing Period:</td><td id="print-billing-period"></td></tr>
                <tr><td>Due Date:</td><td id="print-due-date"></td></tr>
            </table>
        </div>

        <div class="receipt-readings">
            <h4>METER READINGS</h4>
            <table>
                <tr><td>Previous:</td><td id="print-prev-reading"></td></tr>
                <tr><td>Present:</td><td id="print-curr-reading"></td></tr>
                <tr><td>Cu.M. Used:</td><td id="print-consumption"></td></tr>
            </table>
        </div>

        <div class="receipt-charges">
            <h4>CHARGES</h4>
            <table>
                <tr><td>Usage Charge (Vatable):</td><td id="print-vatable"></td></tr>
                <tr><td>VAT (12%):</td><td id="print-vat"></td></tr>
                <tr class="total"><td>Total Bill:</td><td id="print-total-bill"></td></tr>
                <tr id="print-advance-row" style="display: none;"><td>Less: Advance Applied:</td><td id="print-advance-applied"></td></tr>
            </table>
        </div>

        <div class="receipt-payment">
            <h4>PAYMENT</h4>
            <table>
                <tr><td>Amount Paid:</td><td id="print-amount-paid"></td></tr>
                <tr><td>Payment Method:</td><td id="print-payment-method"></td></tr>
                <tr id="print-change-row" style="display: none;"><td>Change/New Advance:</td><td id="print-change"></td></tr>
            </table>
        </div>

        <div class="receipt-footer">
            <div class="signature-line">
                <p>_______________________</p>
                <p>Cashier</p>
            </div>
            <p class="receipt-note">This serves as your Official Receipt. Please keep for your records.</p>
        </div>
    </div>
</div>

<style>
/* Page-scoped card overrides: let internal components own their padding */
.card {
    padding: 0;
}
.table-header {
    padding: 10px 16px;
    margin-bottom: 0;
    border-bottom: 1px solid #f1f5f9;
}

/* Customer header band (replaces "Process Payment" card title) */
.pay-customer-header {
    padding: 12px 16px;
    background: var(--header-bg, #f8fafc);
    border-bottom: 1px solid var(--border, #e2e8f0);
}

/* Payment info strip — customer name left, Amount Due right */
.pay-info-strip {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 12px 16px;
    background: #f8fafc;
    border-bottom: 1px solid var(--border, #e2e8f0);
    gap: 16px;
}
.pay-info-left { flex: 1; min-width: 0; }
.pay-cust-name {
    font-size: 1.1rem;
    font-weight: 700;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pay-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 3px 6px;
    margin-top: 4px;
    font-size: 0.78rem;
    color: #64748b;
    align-items: center;
}
.pay-meta-item em { font-style: normal; color: #94a3b8; font-size: 0.72rem; }
.pay-meta-item strong { color: #374151; font-weight: 600; }
.pay-meta-dot { color: #cbd5e1; }
.pay-due-box { text-align: right; flex-shrink: 0; }
.pay-due-label {
    font-size: 0.7rem;
    font-weight: 600;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}
.pay-due-amount {
    font-size: 1.75rem;
    font-weight: 800;
    color: #dc2626;
    line-height: 1.1;
}
.pay-advance-badge {
    font-size: 0.75rem;
    color: #059669;
    font-weight: 600;
    margin-top: 2px;
}

/* Reading strip flush with info strip (no box border inside card) */
#bill-details-wrap .reading-strip {
    margin: 0;
    border-radius: 0;
    border-left: none;
    border-right: none;
    border-top: none;
    padding: 8px 16px;
}

@media (max-width: 700px) {
    .pay-info-strip { flex-direction: column; gap: 8px; }
    .pay-due-box { text-align: left; }
}

/* Payment tabs */
.payment-tabs {
    display: flex;
    gap: 4px;
}
.tab-btn {
    padding: 6px 14px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 4px;
    background: #f8fafc;
    color: #374151;
    font-size: 0.85rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.15s;
}
.tab-btn.active {
    background: var(--primary, #3b82f6);
    color: white;
    border-color: var(--primary, #3b82f6);
}
.tab-btn:hover:not(.active) {
    background: #f1f5f9;
}

.bill-search-form {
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

.search-results-embedded {
    max-height: 320px;
    overflow-y: auto;
    background: white;
}

.results-label {
    padding: 8px 16px 6px;
    font-size: 0.8rem;
    color: #64748b;
    font-style: italic;
    background: #f8fafc;
    border-bottom: 1px solid #f1f5f9;
}

.search-result-item {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background 0.2s;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.search-result-item:hover {
    background: #f8fafc;
}

.search-result-item:last-child {
    border-bottom: none;
}

.result-customer-group {
    border-bottom: 1px solid #f1f5f9;
}
.result-customer-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px 6px;
    background: #f8fafc;
    font-size: 0.85rem;
    flex-wrap: wrap;
    gap: 4px;
}
.search-result-sub {
    padding-left: 28px !important;
    background: #fafafa;
    border-bottom: 1px dashed #f1f5f9 !important;
}
.search-result-sub:last-child {
    border-bottom: none !important;
}
.result-sub-bill {
    font-weight: 600;
    color: #374151;
    font-size: 0.85rem;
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

.result-amount {
    font-weight: 600;
    color: #dc2626;
    font-size: 0.9rem;
}

.payment-form-container {
    padding: 16px;
}

.bill-details-section {
    background: #f8fafc;
    padding: 16px;
    border-radius: 4px;
}

.section-title {
    font-size: 1rem;
    font-weight: 600;
    color: #374151;
    margin-bottom: 12px;
}

.bill-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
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

.amount-highlight {
    color: #dc2626 !important;
    font-size: 1rem !important;
}

.payment-form {
    background: white;
    padding: 14px 16px 10px;
}
.payment-form > .form-group { margin-bottom: 12px; }
.payment-form .form-row { gap: 12px; margin-bottom: 12px; }
.payment-form .form-actions { margin-top: 12px; padding-top: 12px; }
.payment-form .adjustments-compact { margin-bottom: 12px; }


.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}

.payment-form > .form-group {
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

.form-actions {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #e2e8f0;
}

.bill-info-summary {
    background: #e3f2fd;
    padding: 8px 16px;
    border-radius: 4px;
    font-size: 0.9rem;
    font-weight: 500;
    color: #1565c0;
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

.customer-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.customer-name {
    font-weight: 500;
    color: #1e293b;
    font-size: 0.9rem;
}

.customer-cic {
    font-size: 0.8rem;
    color: #64748b;
    font-weight: 400;
}

.payment-method {
    padding: 2px 6px;
    background: #f1f5f9;
    border-radius: 3px;
    font-size: 0.8rem;
    font-weight: 500;
}

.amount {
    font-weight: 600;
    color: #059669;
    font-size: 0.9rem;
}

.font-mono {
    font-size: 0.85rem;
    font-weight: 400;
}

.action-buttons {
    display: flex;
    gap: 4px;
}

/* Payment History Grid */
.payment-history-grid {
    grid-template-columns: 1fr 1fr 100px 90px 100px 80px;
    gap: 12px;
}

#payment-history-panel .grid-body {
    max-height: 250px;
}

/* Recent Payments Grid */
.recent-payments-grid {
    grid-template-columns: 130px 1fr 100px 80px 100px 80px 70px;
    gap: 12px;
}

#recent-payments-panel .grid-body {
    max-height: 400px;
}

/* Payment Breakdown Section */
.payment-breakdown-section {
    background: #f0fdf4;
    padding: 16px;
    border-radius: 4px;
    margin-bottom: 16px;
    border: 1px solid #bbf7d0;
}

.breakdown-table {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.breakdown-row {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
}

.breakdown-label {
    color: #374151;
}

.breakdown-value {
    font-weight: 600;
    color: #1e293b;
}

.total-row {
    border-top: 1px solid #d1d5db;
    padding-top: 8px;
    margin-top: 4px;
}

.advance-row {
    background: #fef3c7;
    margin: 8px -16px;
    padding: 8px 16px;
    border-radius: 4px;
}

.advance-amount {
    color: #059669 !important;
}

.net-row {
    background: #dbeafe;
    margin: 8px -16px -16px;
    padding: 12px 16px;
    border-radius: 0 0 4px 4px;
}

.net-amount {
    color: #1d4ed8 !important;
    font-size: 1.1rem !important;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-weight: 500;
}

/* Payment Summary */
.payment-summary {
    background: #f1f5f9;
    padding: 10px 14px;
    border-radius: 4px;
    margin-bottom: 12px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
    font-size: 0.9rem;
}

.summary-row.total {
    border-top: 1px solid #cbd5e1;
    padding-top: 8px;
    margin-top: 8px;
    font-weight: 600;
    font-size: 1rem;
}

.summary-row.change {
    background: #dcfce7;
    margin: 8px -16px -16px;
    padding: 8px 16px;
    border-radius: 0 0 4px 4px;
    color: #166534;
}

/* Customer header inside payment form card */
.customer-header-section {
    padding: 14px 16px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 4px 4px 0 0;
}

/* Bill selection list */
#bill-selection-wrap {
    border: 1px solid #e2e8f0;
    border-top: none;
    border-radius: 0 0 4px 4px;
    overflow: hidden;
    margin-bottom: 16px;
}
#bill-details-wrap {
    overflow: hidden;
}
.bill-selection-header {
    padding: 10px 16px;
    font-size: 0.85rem;
    font-weight: 600;
    color: #374151;
    background: #fef9ec;
    border-bottom: 1px solid #fde68a;
    display: flex;
    align-items: center;
    gap: 6px;
}
.bill-select-row {
    display: grid;
    grid-template-columns: 1fr 1fr 110px 100px 90px;
    align-items: center;
    padding: 10px 16px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.875rem;
    cursor: pointer;
    transition: background 0.15s;
    gap: 12px;
}
.bill-select-row:hover { background: #f0f9ff; }
.bill-select-row:last-child { border-bottom: none; }
.bill-select-row .bsr-num { font-weight: 600; color: #1e293b; font-size: 0.85rem; }
.bill-select-row .bsr-period { color: #64748b; }
.bill-select-row .bsr-due { color: #64748b; font-size: 0.8rem; }
.bill-select-row .bsr-amount { font-weight: 700; color: #dc2626; text-align: right; }
.bill-select-row .bsr-overdue { color: #dc2626; font-size: 0.75rem; font-weight: 600; }

/* Compact reading strip (replaces 4 metric cards) */
.reading-strip {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
    padding: 8px 12px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 6px;
    font-size: 0.875rem;
    flex-wrap: wrap;
}
.rs-class {
    font-weight: 700;
    color: #1e293b;
    text-transform: uppercase;
    font-size: 0.8rem;
}
.rs-sep { color: #94a3b8; }
.rs-readings { color: #475569; }
.rs-consumption strong {
    color: #1d4ed8;
    font-size: 1rem;
}
@media (max-width: 768px) {
    .bill-select-row { grid-template-columns: 1fr 1fr; }
    .bill-select-row .bsr-due, .bill-select-row .bsr-overdue { display: none; }
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    border-radius: 8px;
    max-width: 600px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}

.receipt-modal {
    max-width: 500px;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid #e2e8f0;
}

.modal-header h3 {
    margin: 0;
    font-size: 1.1rem;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #64748b;
}

.modal-body {
    padding: 20px;
}

.modal-footer {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
    padding: 16px 20px;
    border-top: 1px solid #e2e8f0;
}

/* Receipt Print Styles */
.receipt-print {
    font-family: 'Courier New', monospace;
    font-size: 12px;
    max-width: 300px;
    margin: 0 auto;
}

.receipt-header {
    text-align: center;
    margin-bottom: 16px;
}

.receipt-header h2 {
    font-size: 14px;
    margin: 8px 0 4px;
}

.receipt-header p {
    margin: 2px 0;
    font-size: 11px;
}

.receipt-title {
    text-align: center;
    border-top: 1px dashed #000;
    border-bottom: 1px dashed #000;
    padding: 8px 0;
    margin-bottom: 12px;
}

.receipt-title h3 {
    margin: 0 0 8px;
    font-size: 14px;
}

.receipt-title p {
    margin: 2px 0;
}

.receipt-customer table,
.receipt-billing table,
.receipt-readings table,
.receipt-charges table,
.receipt-payment table {
    width: 100%;
    border-collapse: collapse;
}

.receipt-customer td,
.receipt-billing td,
.receipt-readings td,
.receipt-charges td,
.receipt-payment td {
    padding: 2px 0;
}

.receipt-customer td:first-child,
.receipt-billing td:first-child,
.receipt-readings td:first-child,
.receipt-charges td:first-child,
.receipt-payment td:first-child {
    width: 40%;
}

.receipt-readings,
.receipt-charges,
.receipt-payment {
    margin-top: 12px;
    padding-top: 8px;
    border-top: 1px dashed #ccc;
}

.receipt-readings h4,
.receipt-charges h4,
.receipt-payment h4 {
    margin: 0 0 8px;
    font-size: 12px;
}

.receipt-charges tr.total td {
    font-weight: bold;
    border-top: 1px solid #000;
    padding-top: 4px;
}

.receipt-footer {
    margin-top: 24px;
    text-align: center;
}

.signature-line {
    margin-bottom: 16px;
}

.signature-line p {
    margin: 0;
}

.receipt-note {
    font-size: 10px;
    color: #666;
    font-style: italic;
}

/* Print Styles */
@media print {
    body * {
        visibility: hidden;
    }
    #receipt-print-template,
    #receipt-print-template * {
        visibility: visible;
    }
    #receipt-print-template {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .payment-history-grid,
    .recent-payments-grid {
        display: none;
    }
    #payment-history-panel .grid-row,
    #recent-payments-panel .grid-row {
        display: grid;
        grid-template-columns: 1fr;
    }
    .form-row {
        grid-template-columns: 1fr;
    }

    .bill-info-grid {
        grid-template-columns: 1fr;
    }

    .reading-info-grid {
        grid-template-columns: repeat(2, 1fr);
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

    .search-result-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }

}

/* Compact adjustments: date | penalty | discount | advance */
.adjustments-compact {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    align-items: start;
    margin-bottom: 12px;
    padding: 8px 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
}
.adj-date { padding-right: 10px; border-right: 1px solid #e2e8f0; }

.adj-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.adj-label {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.875rem;
    font-weight: 500;
    cursor: pointer;
    white-space: nowrap;
}

.adj-static-label {
    font-size: 0.8rem;
    font-weight: 500;
    color: #374151;
    white-space: nowrap;
}

.adj-sub {
    font-size: 0.8rem;
    color: #64748b;
}

.adj-penalty { padding-right: 10px; border-right: 1px solid #e2e8f0; }
.adj-penalty .adj-label { color: #991b1b; }
.adj-penalty .adj-sub { color: #dc2626; }

.adj-discount { padding: 0 10px; border-right: 1px solid #e2e8f0; }

.adj-discount-row {
    display: flex;
    align-items: center;
    gap: 8px;
}

.sc-pwd-compact {
    display: flex;
    gap: 8px;
}

.sc-pwd-compact input { min-width: 0; }

.sc-auto-notice {
    margin-bottom: 4px;
}
.sc-notice-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #dcfce7;
    border: 1px solid #86efac;
    color: #166534;
    border-radius: 5px;
    padding: 4px 10px;
    font-size: 0.8rem;
    font-weight: 600;
}
.sc-notice-amt {
    font-weight: 700;
    color: #059669;
    margin-left: 4px;
}
.sc-over-notice {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #fef3c7;
    border: 1px solid #fcd34d;
    color: #92400e;
    border-radius: 5px;
    padding: 4px 10px;
    font-size: 0.78rem;
    font-weight: 500;
    margin-bottom: 4px;
}
.adj-advance { padding-left: 10px; }
.adj-advance .adj-label { color: #92400e; }

.advance-input-row { margin-top: 4px; }
.advance-input-row input { width: 110px; }

.form-control-sm {
    padding: 4px 8px;
    font-size: 0.85rem;
    height: auto;
}

/* Breakdown row styling for penalty/discount */
.penalty-row {
    color: #dc2626;
}

.penalty-row .breakdown-value {
    color: #dc2626 !important;
}

.discount-row {
    color: #059669;
}

.discount-row .breakdown-value {
    color: #059669 !important;
}

.subtotal-row {
    padding-top: 8px;
    margin-top: 4px;
    border-top: 1px dashed #d1d5db;
}

/* Cheque fields grid */
.cheque-fields {
    grid-template-columns: 1fr 1fr 1fr;
    background: #fefce8;
    padding: 16px;
    border-radius: 4px;
    border: 1px solid #fef08a;
    margin-bottom: 16px;
}

@media (max-width: 768px) {
    .adjustments-compact {
        grid-template-columns: 1fr;
    }

    .adj-date { padding-right: 0; border-right: none; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; }
    .adj-penalty { padding-right: 0; border-right: none; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; }
    .adj-discount { padding: 10px 0; border-right: none; border-bottom: 1px solid #e2e8f0; }
    .adj-advance { padding-left: 0; padding-top: 0; }

    .sc-pwd-compact { flex-direction: column; }

    .cheque-fields {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let selectedBill = null;
    let systemSettings = {};
    let searchTimeout = null;
    let confirmCallback = null;
    let autoScApplied = false;  // true when senior citizen + consumption ≤ 30 m³
    let billSearchLabel = null; // custom label for tab-switch context

    // Restore last active tab
    if (localStorage.getItem('paymentTab') === 'walkin') {
        document.getElementById('tab-bill').style.display = 'none';
        document.getElementById('tab-walkin').style.display = 'block';
        document.getElementById('tab-bill-btn').classList.remove('active');
        document.getElementById('tab-walkin-btn').classList.add('active');
    }
    // Note: search state is not restored on page load — user must re-search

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

    const searchInput = document.getElementById('bill-search');
    const searchResults = document.getElementById('search-results');
    const paymentFormCard = document.getElementById('payment-form-card');
    const paymentHistoryCard = document.getElementById('payment-history-card');
    const paymentForm = document.getElementById('payment-form');
    const paymentAmountInput = document.getElementById('payment-amount');
    const changeAmountInput = document.getElementById('change-amount');
    // advance is auto-applied; no checkbox needed

    // New form elements for penalty, discount, cheque
    const withPenaltyCheckbox = document.getElementById('with-penalty');
    const discountTypeSelect = document.getElementById('discount-type');
    const discountAmountInput = document.getElementById('discount-amount');
    const discountAmountGroup = document.getElementById('discount-amount-group');
    const scPwdFields = document.getElementById('sc-pwd-fields');
    const paymentMethodSelect = document.getElementById('payment-method');
    const chequeFields = document.getElementById('cheque-fields');
    const referenceFields = document.getElementById('reference-fields');

    // Search functionality
    function performSearch() {
        const searchTerm = searchInput.value.trim();
        if (searchTerm.length < 2) {
            document.getElementById('bill-results-wrap').style.display = 'none';
            return;
        }

        const formData = new FormData();
        formData.append('action', 'search_bills');
        formData.append('search_term', searchTerm);

        fetch('?page=payments', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySearchResults(data.customers);
            } else {
                document.getElementById('bill-results-label').textContent = 'No results';
                searchResults.innerHTML = '<div style="padding: 16px; text-align: center; color: #64748b;">' + data.message + '</div>';
                document.getElementById('bill-results-wrap').style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            document.getElementById('bill-results-label').textContent = 'Search error';
            searchResults.innerHTML = '<div style="padding: 16px; text-align: center; color: #dc2626;">Search failed.</div>';
            document.getElementById('bill-results-wrap').style.display = 'block';
        })
        .finally(() => {});
    }

    function displaySearchResults(customers) {
        const wrapEl = document.getElementById('bill-results-wrap');
        const labelEl = document.getElementById('bill-results-label');
        labelEl.textContent = billSearchLabel || ('Results for "' + searchInput.value.trim() + '"');
        billSearchLabel = null;

        if (!customers || customers.length === 0) {
            searchResults.innerHTML = '<div style="padding: 16px; text-align: center; color: #64748b;">No unpaid bills found</div>';
            wrapEl.style.display = 'block';
            return;
        }

        let html = '';
        customers.forEach(c => {
            const billCount = parseInt(c.bill_count) || 1;
            const total = parseFloat(c.total_balance || 0);
            const advance = parseFloat(c.advance_payment || 0);
            const billLabel = billCount === 1 ? '1 unpaid bill' : billCount + ' unpaid bills';
            const advBadge = advance > 0
                ? '<span style="color:#059669;"> · Advance: ₱' + advance.toFixed(2) + '</span>' : '';

            html += '<div class="search-result-item" data-customer-id="' + c.customer_id + '">' +
                '<div class="result-info">' +
                    '<div class="result-main">' + c.lastname + ', ' + c.firstname + '</div>' +
                    '<div class="result-details">' + c.cic + ' · ' + (c.village_name || c.village_code || '') +
                        ' · <span style="color:#64748b;">' + billLabel + '</span>' + advBadge + '</div>' +
                '</div>' +
                '<div class="result-amount">₱' + total.toFixed(2) + '</div>' +
            '</div>';
        });

        searchResults.innerHTML = html;
        searchResults.querySelectorAll('.search-result-item').forEach(item => {
            item.addEventListener('click', () => loadCustomerBills(item.dataset.customerId));
        });
        wrapEl.style.display = 'block';
    }

    function loadCustomerBills(customerId) {
        const fd = new FormData();
        fd.append('action', 'get_customer_unpaid_bills');
        fd.append('customer_id', customerId);

        fetch('?page=payments', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { showNotif(data.message, 'Error'); return; }
            document.getElementById('bill-results-wrap').style.display = 'none';
            showCustomerInPaymentForm(data.customer, data.bills);
        })
        .catch(() => showNotif('Failed to load customer data. Please try again.', 'Error'));
    }

    function showCustomerInPaymentForm(customer, bills) {
        // Populate customer header
        document.getElementById('display-customer-name').textContent = customer.lastname + ', ' + customer.firstname;
        document.getElementById('display-cic').textContent = customer.cic || '—';
        document.getElementById('display-village').textContent = customer.village_name || customer.village_code || '—';
        const advance = parseFloat(customer.advance_payment || 0);
        document.getElementById('display-advance-header').textContent = '₱' + advance.toFixed(2);
        document.getElementById('customer-advance-balance').value = advance;
        const advBadge = document.getElementById('pay-advance-badge');
        if (advBadge) advBadge.style.display = advance > 0 ? 'block' : 'none';

        // Reset bill-specific fields (prevent stale values from previous selection)
        document.getElementById('display-bill-number').textContent = '—';
        document.getElementById('display-billing-period').textContent = '—';
        document.getElementById('display-due-date').textContent = '—';
        document.getElementById('display-bill-amount-info').textContent = '—';

        document.getElementById('bill-details-wrap').style.display = 'none';
        document.getElementById('reading-strip-wrap').style.display = 'none';
        document.getElementById('bill-selection-wrap').style.display = 'none';
        document.getElementById('payment-form').style.display = 'none';
        document.getElementById('advance-payment-section').style.display = 'none';
        document.getElementById('advance-full-coverage').style.display = 'none';

        paymentFormCard.style.display = 'block';

        if (bills.length === 0) {
            document.getElementById('bill-selection-wrap').innerHTML = '<div style="padding:16px;color:#64748b;">No unpaid bills found for this customer.</div>';
            document.getElementById('bill-selection-wrap').style.display = 'block';
            return;
        }

        if (bills.length === 1) {
            // Auto-select single bill — displayBillDetails will show bill-details-wrap
            selectBill(bills[0].id);
            return;
        }

        // Multiple bills — show selection list only; info strip shown after bill is picked
        const list = document.getElementById('bill-selection-list');
        list.innerHTML = bills.map(b => {
            const overdue = parseInt(b.is_overdue) === 1;
            const dueDate = b.due_date ? new Date(b.due_date + 'T00:00:00').toLocaleDateString('en-PH', {month:'short', day:'numeric', year:'numeric'}) : '—';
            return '<div class="bill-select-row" data-bill-id="' + b.id + '">' +
                '<span class="bsr-num">' + b.bill_number + '</span>' +
                '<span class="bsr-period">' + b.billing_period + '</span>' +
                '<span class="bsr-due">Due ' + dueDate + '</span>' +
                '<span class="bsr-amount">₱' + parseFloat(b.total_amount).toFixed(2) + '</span>' +
                (overdue ? '<span class="bsr-overdue"><i class="bi bi-exclamation-circle"></i> Overdue</span>' : '<span></span>') +
            '</div>';
        }).join('');
        list.querySelectorAll('.bill-select-row').forEach(row => {
            row.addEventListener('click', () => selectBill(row.dataset.billId));
        });
        document.getElementById('bill-selection-wrap').style.display = 'block';
    }

    function selectBill(billId) {
        const formData = new FormData();
        formData.append('action', 'get_bill_details');
        formData.append('bill_id', billId);

        fetch('?page=payments', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                selectedBill = data.bill;
                systemSettings = data.settings || {};
                displayBillDetails(data.bill, data.payment_history);
                document.getElementById('bill-results-wrap').style.display = 'none';
            } else {
                showNotif(data.message, 'Error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotif('Failed to load bill details. Please try again.', 'Error');
        });
    }

    function displayBillDetails(bill, paymentHistory) {
        // Reset form fields
        autoScApplied = false;
        document.getElementById('sc-auto-notice').style.display = 'none';
        document.getElementById('sc-over-limit-notice').style.display = 'none';
        document.getElementById('discount-dropdown-row').style.display = 'flex';
        if (withPenaltyCheckbox) withPenaltyCheckbox.checked = false;
        if (discountTypeSelect) discountTypeSelect.value = '';
        if (discountAmountInput) discountAmountInput.value = '0';
        if (scPwdFields) scPwdFields.style.display = 'none';
        if (discountAmountGroup) discountAmountGroup.style.display = 'none';
        if (chequeFields) chequeFields.style.display = 'none';
        document.getElementById('sc-tin-no').value = '';
        document.getElementById('osca-pwd-no').value = '';
        document.getElementById('payment-reference').value = '';
        document.getElementById('payment-amount').value = '';
        document.getElementById('penalty-row').style.display = 'none';
        document.getElementById('discount-row').style.display = 'none';
        document.getElementById('penalty-amount-display').style.display = 'none';
        document.getElementById('summary-penalty-row').style.display = 'none';
        document.getElementById('summary-discount-row').style.display = 'none';

        // Bill info
        const totalAmount = parseFloat(bill.total_amount) || 0;
        document.getElementById('display-bill-number').textContent = bill.bill_number || '—';
        const customerAddress = [bill.address, bill.village_name].filter(Boolean).join(', ')
            || [bill.block ? `Blk ${bill.block}` : '', bill.lot ? `Lot ${bill.lot}` : ''].filter(Boolean).join(', ')
            || bill.village_name || '—';
        document.getElementById('display-customer-address').textContent = customerAddress;
        document.getElementById('display-billing-period').textContent = bill.billing_period || '—';
        document.getElementById('display-due-date').textContent = bill.due_date
            ? new Date(bill.due_date + 'T00:00:00').toLocaleDateString('en-PH', {month:'short', day:'numeric', year:'numeric'})
            : '—';
        document.getElementById('display-bill-amount-info').textContent = '₱' + totalAmount.toFixed(2);

        // Meter reading cards
        document.getElementById('display-rate-class').textContent = bill.rate_class_name || bill.rate_class || '—';
        document.getElementById('display-prev-reading').textContent = Math.round(parseFloat(bill.previous_reading || 0));
        document.getElementById('display-curr-reading').textContent = Math.round(parseFloat(bill.current_reading || 0));
        document.getElementById('display-consumption').textContent = Math.round(parseFloat(bill.consumption || 0));

        // Advance payment — use from bill data (most up-to-date), update hidden field
        const advancePayment = parseFloat(bill.advance_payment || 0);
        document.getElementById('customer-advance-balance').value = advancePayment;
        document.getElementById('display-advance-header').textContent = '₱' + advancePayment.toFixed(2);
        const advBadge2 = document.getElementById('pay-advance-badge');
        if (advBadge2) advBadge2.style.display = advancePayment > 0 ? 'block' : 'none';
        const advanceSection = document.getElementById('advance-payment-section');
        if (advancePayment > 0) {
            document.getElementById('display-advance-available').textContent = '₱' + advancePayment.toFixed(2);
            document.getElementById('advance-balance-display').textContent = '₱' + advancePayment.toFixed(2);
            advanceSection.style.display = 'block';
        } else {
            advanceSection.style.display = 'none';
        }

        // SC discount — auto-detect from customer record, only applies for ≤ 30 m³
        const consumption = parseFloat(bill.consumption || 0);
        const isSenior = bill.is_senior_citizen === '1';
        const scNotice = document.getElementById('sc-auto-notice');
        const scOverNotice = document.getElementById('sc-over-limit-notice');
        const scNoticeAmt = document.getElementById('sc-notice-amount');
        const dropdownRow = document.getElementById('discount-dropdown-row');

        autoScApplied = false;
        if (isSenior) {
            if (consumption <= 30) {
                autoScApplied = true;
                const vatableAmt = (parseFloat(bill.total_amount) || 0) / 1.12;
                const scAmt = vatableAmt * 0.05;
                scNoticeAmt.textContent = '−₱' + scAmt.toFixed(2);
                scNotice.style.display = 'block';
                scOverNotice.style.display = 'none';
                if (scPwdFields) scPwdFields.style.display = 'flex';
                if (dropdownRow) dropdownRow.style.display = 'none';
            } else {
                scNotice.style.display = 'none';
                scOverNotice.style.display = 'block';
                if (dropdownRow) dropdownRow.style.display = 'flex';
            }
        } else {
            scNotice.style.display = 'none';
            scOverNotice.style.display = 'none';
            if (dropdownRow) dropdownRow.style.display = 'flex';
        }

        document.getElementById('selected-bill-id').value = bill.id;

        // Show reading strip now that bill is selected
        document.getElementById('reading-strip-wrap').style.display = 'flex';
        document.getElementById('bill-details-wrap').style.display = 'block';
        document.getElementById('payment-form').style.display = 'block';
        // Hide bill selection (user has chosen)
        document.getElementById('bill-selection-wrap').style.display = 'none';
        // Collapse search card — no longer needed once bill is selected
        document.getElementById('payment-window-card').style.display = 'none';

        // Display payment history
        if (paymentHistory && paymentHistory.length > 0) {
            displayPaymentHistory(paymentHistory);
            paymentHistoryCard.style.display = 'block';
        } else {
            paymentHistoryCard.style.display = 'none';
        }

        updatePaymentSummary();
    }

    function displayPaymentHistory(payments) {
        const gridBody = document.getElementById('payment-history-body');
        gridBody.innerHTML = payments.map(payment =>
            '<div class="grid-row payment-history-grid">' +
                '<div data-label="O.R Number" class="mono">' + (payment.or_number || '') + '</div>' +
                '<div data-label="Bill Number" class="mono">' + (payment.bill_number || '') + '</div>' +
                '<div data-label="Amount" class="right amount">P' + parseFloat(payment.amount_paid || payment.payment_amount || 0).toFixed(2) + '</div>' +
                '<div data-label="Method"><span class="payment-method">' + (payment.payment_name || payment.payment_method || '').replace(/\s*payment/i, '').trim().toUpperCase() + '</span></div>' +
                '<div data-label="Date">' + (payment.payment_date ? new Date(payment.payment_date).toLocaleDateString() : '') + '</div>' +
                '<div data-label="Status" class="center"><span class="status-badge status-success">Paid</span></div>' +
            '</div>'
        ).join('');
    }

    function updatePaymentSummary() {
        if (!selectedBill) return;

        const billAmount = parseFloat(selectedBill.total_amount) || 0;
        const cashPayment = parseFloat(paymentAmountInput.value) || 0;
        const currentAdvance = parseFloat(document.getElementById('customer-advance-balance').value) || 0;

        // Calculate penalty (2% of bill amount)
        const withPenalty = withPenaltyCheckbox && withPenaltyCheckbox.checked;
        const penaltyAmount = withPenalty ? (billAmount * 0.02) : 0;

        // Calculate discount — SC auto-applied for seniors ≤ 30m³; dropdown for PWD/WTAX/OTHER
        const discountType = autoScApplied ? 'SC' : (discountTypeSelect ? discountTypeSelect.value : '');
        let discountAmount = 0;
        if (autoScApplied || discountType === 'SC' || discountType === 'PWD') {
            const vatableAmount = billAmount / 1.12;
            discountAmount = vatableAmount * 0.05;
        } else if (discountType === 'WTAX') {
            const vatableAmount = billAmount / 1.12;
            discountAmount = vatableAmount * 0.02;
        } else if (discountType === 'OTHER') {
            discountAmount = parseFloat(discountAmountInput.value) || 0;
        }

        // amountDue must be declared before advanceToApply
        const amountDue = Math.max(0, billAmount + penaltyAmount - discountAmount);
        const advanceToApply = Math.min(currentAdvance, amountDue); // auto-applied
        const netCashDue = Math.max(0, amountDue - advanceToApply);

        // Show/hide advance-full-coverage notice
        const advCoverageDiv = document.getElementById('advance-full-coverage');
        if (netCashDue <= 0 && advanceToApply > 0) {
            const remaining = Math.max(0, currentAdvance - advanceToApply);
            document.getElementById('remaining-advance-balance').textContent = '₱' + remaining.toFixed(2);
            advCoverageDiv.style.display = 'block';
            paymentAmountInput.placeholder = '0.00 (covered by advance)';
            if (!paymentAmountInput.value || parseFloat(paymentAmountInput.value) === 0) {
                paymentAmountInput.value = '0.00';
            }
        } else {
            advCoverageDiv.style.display = 'none';
            paymentAmountInput.placeholder = '';
        }

        // Cash required after advance, change is any excess cash
        const cashRequired = netCashDue;
        const cashChange = Math.max(0, cashPayment - cashRequired);

        // Update summary — Cash Required = what customer must pay in cash
        document.getElementById('summary-bill-amount').textContent = '₱' + billAmount.toFixed(2);
        document.getElementById('summary-amount-due').textContent = '₱' + netCashDue.toFixed(2);
        document.getElementById('summary-cash').textContent = '₱' + cashPayment.toFixed(2);

        // Penalty row
        const penaltyRow = document.getElementById('penalty-row');
        const summaryPenaltyRow = document.getElementById('summary-penalty-row');
        if (penaltyAmount > 0) {
            document.getElementById('display-penalty').textContent = '+P' + penaltyAmount.toFixed(2);
            document.getElementById('summary-penalty').textContent = '+P' + penaltyAmount.toFixed(2);
            document.getElementById('penalty-value').textContent = 'P' + penaltyAmount.toFixed(2);
            document.getElementById('penalty-amount-display').style.display = 'inline';
            penaltyRow.style.display = 'flex';
            summaryPenaltyRow.style.display = 'flex';
        } else {
            document.getElementById('penalty-amount-display').style.display = 'none';
            penaltyRow.style.display = 'none';
            summaryPenaltyRow.style.display = 'none';
        }

        // Discount row
        const discountRow = document.getElementById('discount-row');
        const summaryDiscountRow = document.getElementById('summary-discount-row');
        if (discountAmount > 0) {
            document.getElementById('discount-type-label').textContent = discountType;
            document.getElementById('display-discount').textContent = '-P' + discountAmount.toFixed(2);
            document.getElementById('summary-discount').textContent = '-P' + discountAmount.toFixed(2);
            discountRow.style.display = 'flex';
            summaryDiscountRow.style.display = 'flex';
        } else {
            discountRow.style.display = 'none';
            summaryDiscountRow.style.display = 'none';
        }

        // Advance applied row
        const advanceRow = document.getElementById('summary-advance-row');
        if (advanceToApply > 0) {
            document.getElementById('summary-advance-applied').textContent = '-P' + advanceToApply.toFixed(2);
            advanceRow.style.display = 'flex';
        } else {
            advanceRow.style.display = 'none';
        }

        // Change row — cash to return to customer
        const changeRow = document.getElementById('summary-change-row');
        if (cashChange > 0) {
            document.getElementById('summary-change').textContent = '₱' + cashChange.toFixed(2);
            changeAmountInput.value = '₱' + cashChange.toFixed(2);
            changeRow.style.display = 'flex';
        } else {
            changeAmountInput.value = '';
            changeRow.style.display = 'none';
        }
    }

    // Event listeners
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(performSearch, 300);
    });

    paymentAmountInput.addEventListener('input', updatePaymentSummary);

    function _syncCashInput() {
        if (!selectedBill) return;
        const billAmount = parseFloat(selectedBill.total_amount) || 0;
        const withPenalty = withPenaltyCheckbox && withPenaltyCheckbox.checked;
        const penaltyAmount = withPenalty ? (billAmount * 0.02) : 0;
        const discountType = autoScApplied ? 'SC' : (discountTypeSelect ? discountTypeSelect.value : '');
        let discountAmount = 0;
        if (autoScApplied || discountType === 'SC' || discountType === 'PWD') {
            discountAmount = (billAmount / 1.12) * 0.05;
        } else if (discountType === 'WTAX') {
            discountAmount = (billAmount / 1.12) * 0.02;
        } else if (discountType === 'OTHER') {
            discountAmount = parseFloat(discountAmountInput.value) || 0;
        }
        const amountDue = Math.max(0, billAmount + penaltyAmount - discountAmount);
        const currentAdv = parseFloat(document.getElementById('customer-advance-balance').value) || 0;
        const advToApply = Math.min(currentAdv, amountDue);
        paymentAmountInput.value = Math.max(0, amountDue - advToApply).toFixed(2);
        updatePaymentSummary();
    }

    // Penalty checkbox handler
    if (withPenaltyCheckbox) {
        withPenaltyCheckbox.addEventListener('change', function() {
            updatePaymentSummary();
        });
    }

    // Discount type handler
    if (discountTypeSelect) {
        discountTypeSelect.addEventListener('change', function() {
            const discountType = this.value;

            // Show/hide SC/PWD fields
            if (discountType === 'SC' || discountType === 'PWD') {
                scPwdFields.style.display = 'flex';
                discountAmountGroup.style.display = 'none';
            } else if (discountType === 'OTHER') {
                scPwdFields.style.display = 'none';
                discountAmountGroup.style.display = 'block';
            } else {
                scPwdFields.style.display = 'none';
                discountAmountGroup.style.display = 'none';
            }

            updatePaymentSummary();
        });
    }

    // Discount amount handler (for OTHER discount type)
    if (discountAmountInput) {
        discountAmountInput.addEventListener('input', updatePaymentSummary);
    }

    // Payment method handler - show/hide cheque fields
    if (paymentMethodSelect) {
        paymentMethodSelect.addEventListener('change', function() {
            const method = this.value;

            if (method === 'CHK') {
                chequeFields.style.display = 'grid';
                // Make cheque fields required
                document.getElementById('bank-name').required = true;
                document.getElementById('cheque-number').required = true;
            } else {
                chequeFields.style.display = 'none';
                // Remove required from cheque fields
                document.getElementById('bank-name').required = false;
                document.getElementById('cheque-number').required = false;
                // Clear cheque fields
                document.getElementById('bank-name').value = '';
                document.getElementById('cheque-number').value = '';
            }

            // Show/hide reference field based on payment method
            if (method === 'GCS' || method === 'BNK' || method === 'PMY' || method === 'CRD' || method === 'DBT') {
                document.getElementById('payment-reference').placeholder = method === 'GCS' ? 'GCash Reference #' : 'Transaction/Reference #';
            } else {
                document.getElementById('payment-reference').placeholder = 'Reference Number (optional)';
            }
        });
    }

    // Form submission
    paymentForm.addEventListener('submit', function(e) {
        e.preventDefault();

        if (!selectedBill) {
            showNotif('Please select a bill first.', 'Required');
            return;
        }

        const cashPayment = parseFloat(document.getElementById('payment-amount').value) || 0;
        const currentAdvance = parseFloat(document.getElementById('customer-advance-balance').value) || 0;
        // Recalculate amountDue in submit scope
        const _billAmt = parseFloat(selectedBill.total_amount) || 0;
        const _penalty = (withPenaltyCheckbox && withPenaltyCheckbox.checked) ? _billAmt * 0.02 : 0;
        const _discType = autoScApplied ? 'SC' : (discountTypeSelect ? discountTypeSelect.value : '');
        let _disc = 0;
        if (autoScApplied || _discType === 'SC' || _discType === 'PWD') _disc = (_billAmt / 1.12) * 0.05;
        else if (_discType === 'WTAX') _disc = (_billAmt / 1.12) * 0.02;
        else if (_discType === 'OTHER') _disc = parseFloat(discountAmountInput ? discountAmountInput.value : 0) || 0;
        const _amountDue = Math.max(0, _billAmt + _penalty - _disc);
        const advanceToApply = Math.min(currentAdvance, _amountDue);
        const totalPayment = cashPayment + advanceToApply;

        if (totalPayment <= 0) {
            showNotif('Total payment must be greater than zero.', 'Invalid Amount');
            return;
        }

        showConfirm(`Process payment of PHP ${totalPayment.toFixed(2)} for ${selectedBill.bill_number || 'this bill'}? A receipt will be generated.`, () => {
            const processBtn = document.getElementById('process-payment-btn');
            processBtn.disabled = true;
            processBtn.innerHTML = '<i class="bi bi-spinner bi-spin"></i> Processing...';

            const formData = new FormData(paymentForm);
            formData.append('action', 'process_payment');
            if (autoScApplied) formData.set('discount_type', 'SC');

            fetch('?page=payments', {
                method: 'POST', body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) fetchAndShowReceipt(data.payment_id, true);
                else showNotif('Error: ' + data.message, 'Payment Failed');
            })
            .catch(error => {
                console.error('Error:', error);
                showNotif('Failed to process payment. Please try again.', 'Error');
            })
            .finally(() => {
                processBtn.disabled = false;
                processBtn.innerHTML = '<i class="bi bi-credit-card"></i> Process Payment';
            });
        });
    });

    // Cancel button
    document.getElementById('cancel-payment-btn').addEventListener('click', function() {
        showConfirm('Cancel this payment operation?', () => {
            paymentForm.reset();
            paymentFormCard.style.display = 'none';
            paymentHistoryCard.style.display = 'none';
            document.getElementById('bill-results-wrap').style.display = 'none';
            document.getElementById('advance-full-coverage').style.display = 'none';
            document.getElementById('bill-selection-wrap').style.display = 'none';
            document.getElementById('bill-details-wrap').style.display = 'none';
            document.getElementById('reading-strip-wrap').style.display = 'none';
            document.getElementById('payment-form').style.display = 'none';
            // Restore search card
            document.getElementById('payment-window-card').style.display = 'block';
            searchInput.value = '';
            selectedBill = null;

            document.getElementById('advance-payment-section').style.display = 'none';
            document.getElementById('customer-advance-balance').value = '0';

            // Reset penalty/discount/cheque fields
            autoScApplied = false;
            document.getElementById('sc-auto-notice').style.display = 'none';
            document.getElementById('sc-over-limit-notice').style.display = 'none';
            document.getElementById('discount-dropdown-row').style.display = 'flex';
            if (withPenaltyCheckbox) withPenaltyCheckbox.checked = false;
            if (discountTypeSelect) discountTypeSelect.value = '';
            if (scPwdFields) scPwdFields.style.display = 'none';
            if (discountAmountGroup) discountAmountGroup.style.display = 'none';
            if (chequeFields) chequeFields.style.display = 'none';

            // Hide penalty/discount rows
            document.getElementById('penalty-row').style.display = 'none';
            document.getElementById('discount-row').style.display = 'none';
            document.getElementById('summary-penalty-row').style.display = 'none';
            document.getElementById('summary-discount-row').style.display = 'none';
        }, 'Cancel Payment');
    });


    // ===== Reconnection fee determination ======
    function determineReconnectFee(disconnType, daysSince) {
        const over6m = daysSince !== null && daysSince > 180;
        if (disconnType === 'temporary') {
            if (!over6m) return { type: 'free',       label: 'Free Reinstallation',       bgColor: 'rgba(5,150,105,.08)',  borderColor: 'rgba(5,150,105,.3)',  textColor: '#059669', note: 'Temporary disconnection under 6 months — no fee applies.' };
            else         return { type: 'additional', label: 'Additional Fee Applies',     bgColor: 'rgba(220,53,69,.07)', borderColor: 'rgba(220,53,69,.3)', textColor: '#dc3545', note: 'Temporary disconnection over 6 months — RCN + additional surcharge required.' };
        } else if (disconnType === 'permanent') {
            if (!over6m) return { type: 'regular',    label: 'Regular Reconnection Fee',  bgColor: 'rgba(245,158,11,.08)', borderColor: 'rgba(245,158,11,.3)', textColor: '#b45309', note: 'Permanent disconnection under 6 months — standard RCN rate applies.' };
            else         return { type: 'additional', label: 'Additional Fee Applies',     bgColor: 'rgba(220,53,69,.07)', borderColor: 'rgba(220,53,69,.3)', textColor: '#dc3545', note: 'Permanent disconnection over 6 months — RCN + additional surcharge required.' };
        }
        // Disconnection type not recorded — default to regular
        return { type: 'regular', label: 'Reconnection Fee', bgColor: 'rgba(245,158,11,.08)', borderColor: 'rgba(245,158,11,.3)', textColor: '#b45309', note: 'Disconnection type not on record. Verify before processing.' };
    }

    // ===== Walk-in / Service Charge Flow =====
    let walkinCustomer = null;
    let walkinSearchTimeout = null;

    const walkinSearchInput = document.getElementById('walkin-search');
    const walkinSearchResults = document.getElementById('walkin-search-results');
    const walkinSelectionArea = document.getElementById('walkin-selection-area');
    const walkinPaymentCard = document.getElementById('walkin-payment-card');

    // Tab switching — carries customer context across tabs, persists via localStorage
    document.getElementById('tab-bill-btn').addEventListener('click', function() {
        localStorage.setItem('paymentTab', 'bill');
        document.getElementById('tab-bill').style.display = 'block';
        document.getElementById('tab-walkin').style.display = 'none';
        this.classList.add('active');
        document.getElementById('tab-walkin-btn').classList.remove('active');
        // If a customer was selected in Other Collections, load their bills directly
        if (walkinCustomer) {
            searchInput.value = walkinCustomer.cic;
            loadCustomerBills(walkinCustomer.id);
        } else if (walkinSearchInput.value.trim()) {
            searchInput.value = walkinSearchInput.value.trim();
            performSearch();
        }
    });
    document.getElementById('tab-walkin-btn').addEventListener('click', function() {
        localStorage.setItem('paymentTab', 'walkin');
        document.getElementById('tab-bill').style.display = 'none';
        document.getElementById('tab-walkin').style.display = 'block';
        this.classList.add('active');
        document.getElementById('tab-bill-btn').classList.remove('active');
        // If a customer was loaded in Bill Payment, carry them to Other Collections
        if (selectedBill && selectedBill.customer_id) {
            walkinSearchInput.value = selectedBill.lastname + ', ' + selectedBill.firstname;
            walkinSelectCustomer(selectedBill.customer_id);
        } else if (searchInput.value.trim()) {
            walkinSearchInput.value = searchInput.value.trim();
            walkinSearch();
        }
    });

    // Search bills by term and show results dropdown (user clicks to select)
    function performSearchAndLoad(term) {
        if (!term || term.trim().length < 2) return;
        searchInput.value = term.trim();
        performSearch();
    }

    function walkinSearch() {
        const term = walkinSearchInput.value.trim();
        if (term.length < 2) { document.getElementById('walkin-results-wrap').style.display = 'none'; return; }

        const fd = new FormData();
        fd.append('action', 'search_customers');
        fd.append('search_term', term);

        fetch('?page=payments', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(data => {
            const wrapEl = document.getElementById('walkin-results-wrap');
            const labelEl = document.getElementById('walkin-results-label');
            if (!data.success) {
                labelEl.textContent = 'Error';
                walkinSearchResults.innerHTML = '<div style="padding:12px;color:#dc2626;">' + data.message + '</div>';
                wrapEl.style.display = 'block';
                return;
            }
            labelEl.textContent = data.customers.length === 0
                ? 'No customers found for "' + term + '"'
                : 'Select a customer for "' + term + '"';
            if (data.customers.length === 0) {
                walkinSearchResults.innerHTML = '<div style="padding:12px;text-align:center;color:#64748b;">No customers found</div>';
            } else {
                walkinSearchResults.innerHTML = data.customers.map(c => {
                    const connStatus = c.connection_status || c.status;
                    const statusClass = connStatus === 'disconnected' ? 'status-danger' : (connStatus === 'on_hold' ? 'status-warning' : 'status-success');
                    return '<div class="search-result-item" data-id="' + c.id + '">' +
                        '<div class="result-info">' +
                            '<div class="result-main">' + c.lastname + ', ' + c.firstname + '</div>' +
                            '<div class="result-details">' + c.cic + ' | ' + (c.village_name || c.village_code || '') + '</div>' +
                        '</div>' +
                        '<span class="status-badge ' + statusClass + '">' + connStatus + '</span>' +
                    '</div>';
                }).join('');
                walkinSearchResults.querySelectorAll('.search-result-item').forEach(item => {
                    item.addEventListener('click', () => walkinSelectCustomer(item.dataset.id));
                });
            }
            wrapEl.style.display = 'block';
        })
        .catch(() => {});
    }

    function walkinSelectCustomer(customerId) {
        document.getElementById('walkin-results-wrap').style.display = 'none';
        const fd = new FormData();
        fd.append('action', 'get_customer_particulars');
        fd.append('customer_id', customerId);

        fetch('?page=payments', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { showNotif(data.message, 'Error'); return; }
            walkinCustomer = data.customer;
            const c = data.customer;
            const connStatus = c.connection_status || c.status;
            const statusClass = connStatus === 'disconnected' ? 'status-danger' : (connStatus === 'on_hold' ? 'status-warning' : 'status-success');

            document.getElementById('walkin-customer-info').innerHTML =
                '<div class="bill-details-section">' +
                    '<div class="bill-info-grid">' +
                        '<div class="info-group"><label>Customer</label><span>' + c.lastname + ', ' + c.firstname + '</span></div>' +
                        '<div class="info-group"><label>CIC</label><span>' + c.cic + '</span></div>' +
                        '<div class="info-group"><label>Village</label><span>' + (c.village_name || c.village_code || '—') + '</span></div>' +
                        '<div class="info-group"><label>Status</label><span class="status-badge ' + statusClass + '">' + connStatus + '</span></div>' +
                    '</div>' +
                '</div>';

            // Remove any existing reconnection panel
            const existingPanel = document.getElementById('walkin-reconnect-panel');
            if (existingPanel) existingPanel.remove();
            document.getElementById('walkin-proceed-btn').style.display = '';

            // Reconnection fee logic: only for disconnected accounts
            if (connStatus === 'disconnected') {
                const disconnType    = c.disconnection_type || null;
                const disconnectedAt = c.disconnected_at    || null;
                const daysSince      = disconnectedAt ? Math.floor((Date.now() - new Date(disconnectedAt)) / 86400000) : null;
                const feeInfo        = determineReconnectFee(disconnType, daysSince);

                const dcDateLabel = disconnectedAt
                    ? 'Disconnected ' + new Date(disconnectedAt).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' })
                      + (daysSince !== null ? ' (' + daysSince + ' days ago)' : '')
                    : 'Disconnection date not recorded';

                const typeLabel = disconnType === 'temporary' ? 'Temporary (voluntary)'
                                : disconnType === 'permanent' ? 'Permanent (non-payment)'
                                : 'Type not recorded';

                const panel = document.createElement('div');
                panel.id = 'walkin-reconnect-panel';
                panel.style.cssText = 'margin: 12px 0; border-radius: 6px; overflow: hidden;';
                panel.innerHTML =
                    '<div style="background:' + feeInfo.bgColor + ';border:1px solid ' + feeInfo.borderColor + ';border-radius:6px;padding:12px 16px;">' +
                        '<div style="font-weight:700;font-size:.9rem;color:' + feeInfo.textColor + ';margin-bottom:6px;">' +
                            '<i class="bi bi-plug-fill"></i> Reconnection — ' + feeInfo.label +
                        '</div>' +
                        '<div style="font-size:.82rem;color:var(--muted,#64748b);display:flex;gap:16px;flex-wrap:wrap;">' +
                            '<span><strong>Type:</strong> ' + typeLabel + '</span>' +
                            '<span><strong>Date:</strong> ' + dcDateLabel + '</span>' +
                        '</div>' +
                        (feeInfo.note ? '<div style="font-size:.8rem;margin-top:6px;color:' + feeInfo.textColor + ';">' + feeInfo.note + '</div>' : '') +
                    '</div>' +
                    (feeInfo.type === 'free'
                        ? '<div style="margin-top:10px;">' +
                              '<button type="button" id="walkin-free-reconnect-btn" class="btn btn-success">' +
                                  '<i class="bi bi-plug-fill"></i> Process Free Reinstallation' +
                              '</button>' +
                              '<p style="font-size:.78rem;color:var(--muted,#64748b);margin-top:4px;">No payment required. Account will be restored to active immediately.</p>' +
                          '</div>'
                        : '');

                const selectionArea = document.getElementById('walkin-selection-area');
                selectionArea.insertBefore(panel, selectionArea.querySelector('.form-row'));

                if (feeInfo.type === 'free') {
                    // Hide the payment flow for free reinstallation
                    selectionArea.querySelector('.form-row').style.display = 'none';
                    document.getElementById('walkin-proceed-btn').style.display = 'none';

                    document.getElementById('walkin-free-reconnect-btn').addEventListener('click', function () {
                        this.disabled = true;
                        this.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';

                        const fd = new FormData();
                        fd.append('action', 'free_reconnect');
                        fd.append('customer_id', walkinCustomer.id);

                        fetch('?page=payments', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(r => r.json())
                        .then(d => {
                            if (d.success) {
                                showNotif(d.message, 'Reinstallation Complete');
                                // Reset the walk-in search area
                                walkinCustomer = null;
                                walkinSelectionArea.style.display = 'none';
                                walkinSearchInput.value = '';
                                document.getElementById('walkin-results-wrap').style.display = 'none';
                            } else {
                                showNotif(d.message, 'Error');
                                this.disabled = false;
                                this.innerHTML = '<i class="bi bi-plug-fill"></i> Process Free Reinstallation';
                            }
                        })
                        .catch(() => {
                            showNotif('Failed to process reinstallation. Please try again.', 'Error');
                            this.disabled = false;
                            this.innerHTML = '<i class="bi bi-plug-fill"></i> Process Free Reinstallation';
                        });
                    });
                } else {
                    // Show payment flow but ensure form-row is visible
                    selectionArea.querySelector('.form-row').style.display = '';
                }
            }

            const particularSelect = document.getElementById('walkin-particular');
            particularSelect.innerHTML = '<option value="">Select service...</option>';
            if (data.particulars.length === 0) {
                particularSelect.innerHTML += '<option disabled>No services available for this account status</option>';
            } else {
                data.particulars.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.particular_id;
                    opt.textContent = p.particular_name + (parseFloat(p.amount) > 0 ? ' (₱' + parseFloat(p.amount).toFixed(2) + ')' : '');
                    opt.dataset.amount = p.amount;
                    particularSelect.appendChild(opt);
                });
            }

            document.getElementById('walkin-amount').value = '';
            walkinSelectionArea.style.display = 'block';
            walkinSearchInput.value = c.lastname + ', ' + c.firstname;
        })
        .catch(() => showNotif('Failed to load customer data.', 'Error'));
    }

    document.getElementById('walkin-particular').addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        const amount = parseFloat(selected.dataset.amount || 0);
        if (amount > 0) document.getElementById('walkin-amount').value = amount.toFixed(2);
    });

    walkinSearchInput.addEventListener('input', function() {
        clearTimeout(walkinSearchTimeout);
        walkinSearchTimeout = setTimeout(walkinSearch, 300);
    });
    document.getElementById('walkin-proceed-btn').addEventListener('click', function() {
        if (!walkinCustomer) { showNotif('Please select a customer first.', 'Required'); return; }
        const particularSelect = document.getElementById('walkin-particular');
        const particularId = particularSelect.value;
        const amount = parseFloat(document.getElementById('walkin-amount').value) || 0;
        if (!particularId) { showNotif('Please select a service.', 'Required'); return; }
        if (amount <= 0) { showNotif('Please enter a valid amount.', 'Required'); return; }

        const particularName = particularSelect.options[particularSelect.selectedIndex].textContent.split(' (₱')[0];

        document.getElementById('wi-customer-id').value = walkinCustomer.id;
        document.getElementById('wi-particular-id').value = particularId;
        document.getElementById('wi-amount-hidden').value = amount;
        document.getElementById('wi-customer-name').textContent = walkinCustomer.lastname + ', ' + walkinCustomer.firstname;
        document.getElementById('wi-cic').textContent = walkinCustomer.cic;
        document.getElementById('wi-service').textContent = particularName;
        document.getElementById('wi-amount').textContent = '₱' + amount.toFixed(2);
        document.getElementById('walkin-payment-summary').textContent =
            walkinCustomer.lastname + ', ' + walkinCustomer.firstname + ' — ' + particularName + ' — ₱' + amount.toFixed(2);

        walkinPaymentCard.style.display = 'block';
    });

    document.getElementById('wi-payment-method').addEventListener('change', function() {
        const wiChequeFields = document.getElementById('wi-cheque-fields');
        if (this.value === 'CHK') {
            wiChequeFields.style.display = 'grid';
            document.getElementById('wi-bank-name').required = true;
            document.getElementById('wi-cheque-number').required = true;
        } else {
            wiChequeFields.style.display = 'none';
            document.getElementById('wi-bank-name').required = false;
            document.getElementById('wi-cheque-number').required = false;
        }
    });

    document.getElementById('walkin-payment-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const processBtn = document.getElementById('wi-process-btn');
        processBtn.disabled = true;
        processBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';

        const fd = new FormData(this);
        fd.append('action', 'create_and_pay');

        fetch('?page=payments', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                let msg = 'Payment processed successfully!\n\nO.R. Number: ' + data.or_number +
                    '\nService: ' + data.particular_name +
                    '\nAmount: ₱' + parseFloat(data.amount).toFixed(2);
                if (data.is_advance)      msg += '\n\n✓ Advance balance credited to customer account.';
                if (data.account_restored) msg += '\n\n✓ Account status restored to Active.';

                if (data.prompt_disconnect) {
                    // DCF paid — show receipt, then on close prompt for disconnect
                    const dcfClose = () => {
                        const fd2 = new FormData();
                        fd2.append('action', 'mark_disconnected');
                        fd2.append('customer_id', data.customer_id);
                        fd2.append('disconnection_type', 'temporary');
                        fd2.append('notes', 'DCF paid via walk-in OR# ' + data.or_number);
                        // Make confirm-no reload too
                        document.getElementById('confirm-no').addEventListener('click', () => location.reload(), { once: true });
                        showConfirm('Mark this account as disconnected now?', () => {
                            fetch('?page=payments', { method: 'POST', body: fd2, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(r => r.json())
                            .then(d => showNotif(d.message, d.success ? 'Account Disconnected' : 'Error'))
                            .catch(() => showNotif('Failed to update account status.', 'Error'))
                            .finally(() => setTimeout(() => location.reload(), 1800));
                        }, 'DCF Payment');
                    };
                    fetchAndShowReceipt(data.payment_id, dcfClose);
                } else {
                    fetchAndShowReceipt(data.payment_id, true);
                }
            } else {
                showNotif('Error: ' + data.message, 'Payment Failed');
            }
        })
        .catch(() => showNotif('Failed to process payment. Please try again.', 'Error'))
        .finally(() => { processBtn.disabled = false; processBtn.innerHTML = '<i class="bi bi-credit-card"></i> Process Payment'; });
    });

    document.getElementById('wi-cancel-btn').addEventListener('click', function() {
        walkinPaymentCard.style.display = 'none';
    });

});

let _receiptCloseAction = null;

function fetchAndShowReceipt(paymentId, closeAction, afterShowFn) {
    const fd = new FormData();
    fd.append('action', 'get_receipt');
    fd.append('payment_id', paymentId);
    fetch('?page=payments', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(r => r.json())
    .then(data => {
        if (!data.success) { showNotif(data.message || 'Could not load receipt.', 'Error'); return; }
        fillReceiptModal(data.receipt, data.settings);
        _receiptCloseAction = closeAction === true ? () => location.reload()
                            : typeof closeAction === 'function' ? closeAction
                            : null;
        document.getElementById('receipt-modal').style.display = 'flex';
        if (typeof afterShowFn === 'function') afterShowFn();
    })
    .catch(() => showNotif('Failed to load receipt.', 'Error'));
}

function fillReceiptModal(r, s) {
    const fmt  = n => '₱' + parseFloat(n || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const fmtN = n => Math.round(parseFloat(n || 0)).toString();
    const fmtD = d => d ? new Date(d + 'T00:00:00').toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' }) : '—';
    const isServiceCharge = r.billing_period && r.billing_period.startsWith('ST-');

    const vatRate  = parseFloat((s && s.vat_rate)  || 12) / 100;
    const total    = parseFloat(r.total_amount || 0);
    const penalty  = parseFloat(r.penalty_amount || 0);
    const discount = parseFloat(r.discount_amount || 0);
    const advance  = parseFloat(r.advance_applied || 0);
    const paid     = parseFloat(r.payment_amount || 0);
    const vatAmt   = total / (1 + vatRate) * vatRate;
    const vatable  = total - vatAmt;

    const customerName = [r.lastname, r.firstname, r.middlename].filter(Boolean).join(', ');
    const address      = [r.address, r.village_name].filter(Boolean).join(', ') || '—';
    const payMethod    = r.payment_name || r.payment_method || '—';
    const periodLabel  = isServiceCharge ? 'Service Charge' : (r.billing_period || '—');

    const readingsHTML = isServiceCharge ? '' : `
        <div class="receipt-readings">
            <h4>METER READINGS</h4>
            <table>
                <tr><td>Previous:</td><td>${fmtN(r.previous_reading)} Cu.M.</td></tr>
                <tr><td>Present:</td><td>${fmtN(r.current_reading)} Cu.M.</td></tr>
                <tr><td>Cu.M. Used:</td><td>${fmtN(r.consumption)} Cu.M.</td></tr>
            </table>
        </div>`;

    const chargesHTML = isServiceCharge ? `
        <div class="receipt-charges">
            <h4>CHARGES</h4>
            <table>
                <tr class="total"><td>Amount:</td><td>${fmt(total)}</td></tr>
                ${penalty  > 0 ? `<tr><td>Penalty:</td><td>+${fmt(penalty)}</td></tr>`  : ''}
                ${discount > 0 ? `<tr><td>Discount (${r.discount_type || ''}):</td><td>-${fmt(discount)}</td></tr>` : ''}
                ${advance  > 0 ? `<tr><td>Less: Advance Applied:</td><td>-${fmt(advance)}</td></tr>` : ''}
            </table>
        </div>` : `
        <div class="receipt-charges">
            <h4>CHARGES</h4>
            <table>
                <tr><td>Usage Charge (Vatable):</td><td>${fmt(vatable)}</td></tr>
                <tr><td>VAT (${Math.round(vatRate * 100)}%):</td><td>${fmt(vatAmt)}</td></tr>
                <tr class="total"><td>Total Bill:</td><td>${fmt(total)}</td></tr>
                ${penalty  > 0 ? `<tr><td>Penalty:</td><td>+${fmt(penalty)}</td></tr>`  : ''}
                ${discount > 0 ? `<tr><td>Discount (${r.discount_type || ''}):</td><td>-${fmt(discount)}</td></tr>` : ''}
                ${advance  > 0 ? `<tr><td>Less: Advance Applied:</td><td>-${fmt(advance)}</td></tr>` : ''}
            </table>
        </div>`;

    const html = `
        <div class="receipt-print">
            <div class="receipt-header">
                <div class="company-logo"><img src="assets/images/logos/First-Streamline-Logo.png" alt="Logo" style="height:32px;"></div>
                <div class="company-info">
                    <p>Unit BCD, Villa Antonina Commercial</p>
                    <p>San Nicolas II, City of Bacoor, Cavite</p>
                </div>
            </div>
            <div class="receipt-title">
                <h3>OFFICIAL RECEIPT</h3>
                <p>O.R. No: <strong>${r.or_number || '—'}</strong></p>
                <p>Date: <strong>${fmtD(r.payment_date)}</strong></p>
            </div>
            <div class="receipt-customer">
                <table>
                    <tr><td>Customer:</td><td>${customerName}</td></tr>
                    <tr><td>CIC:</td><td>${r.cic || '—'}</td></tr>
                    <tr><td>Address:</td><td>${address}</td></tr>
                    <tr><td>Rate Class:</td><td>${r.rate_class_name || r.rate_class || '—'}</td></tr>
                    <tr><td>Meter No:</td><td>${r.meter_number || '—'}</td></tr>
                </table>
            </div>
            <div class="receipt-billing">
                <table>
                    <tr><td>Billing Period:</td><td>${periodLabel}</td></tr>
                    <tr><td>Due Date:</td><td>${isServiceCharge ? '—' : fmtD(r.due_date)}</td></tr>
                </table>
            </div>
            ${readingsHTML}
            ${chargesHTML}
            <div class="receipt-payment">
                <h4>PAYMENT</h4>
                <table>
                    <tr><td>Amount Paid:</td><td>${fmt(paid)}</td></tr>
                    <tr><td>Payment Method:</td><td>${payMethod}</td></tr>
                    ${r.payment_reference ? `<tr><td>Reference:</td><td>${r.payment_reference}</td></tr>` : ''}
                </table>
            </div>
            <div class="receipt-footer">
                <div class="signature-line"><p>_______________________</p><p>Cashier</p></div>
                <p class="receipt-note">This serves as your Official Receipt. Please keep for your records.</p>
            </div>
        </div>`;

    document.getElementById('receipt-content').innerHTML = html;
    // Sync print template too so window.print() shows the same content
    document.getElementById('receipt-print-template').innerHTML = html;
}

function viewReceipt(paymentId, printNow) {
    fetchAndShowReceipt(paymentId, null, printNow ? () => window.print() : null);
}

function closeReceiptModal() {
    document.getElementById('receipt-modal').style.display = 'none';
    if (_receiptCloseAction) { _receiptCloseAction(); _receiptCloseAction = null; }
}
</script>
