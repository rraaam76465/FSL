<div class="dashboard-welcome">
    <h1 class="dashboard-title">Billing</h1>
    <p class="dashboard-subtitle">Generate bills from verified meter readings</p>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-error">
        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<?php if (empty($billingPeriods)): ?>
<div class="card">
    <div class="placeholder-content">
        <i class="bi bi-receipt placeholder-icon"></i>
        <h2 class="placeholder-title">No Verified Readings</h2>
        <p class="placeholder-text">Complete the verification process first before generating bills.</p>
        <div class="placeholder-actions">
            <a href="?page=verification" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Go to Verification
            </a>
        </div>
    </div>
</div>
<?php else: ?>

<!-- Period Selection -->
<div class="card">
    <div class="table-header">
        <h2>Billing Period</h2>
        <a href="?page=payments" class="btn btn-primary">
            <i class="bi bi-cash-stack"></i> Go to Payments
        </a>
    </div>
    <div class="period-selector">
        <select id="period-select" class="form-control">
            <?php foreach ($billingPeriods as $period):
                $periodDate = DateTime::createFromFormat('Y-m', $period['period_code']);
                $periodDisplay = $periodDate ? $periodDate->format('F Y') : $period['period_code'];
                $pendingBilling = $period['verified_count']; // Readings ready for billing
                $alreadyBilled = $period['billed_count']; // Readings already billed
            ?>
                <option value="<?= $period['id'] ?>"
                        <?= $period['id'] == $selectedPeriodId ? 'selected' : '' ?>>
                    <?= htmlspecialchars($periodDisplay) ?>
                    (<?= $pendingBilling ?> to bill, <?= $alreadyBilled ?> done)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<!-- Stats Cards -->
<div class="billing-stats-grid" id="billing-stats">
    <div class="stat-card">
        <div class="stat-number" id="stat-total">-</div>
        <div class="stat-label">Total Readings</div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-number" id="stat-pending">-</div>
        <div class="stat-label">To Bill</div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-number" id="stat-billed">-</div>
        <div class="stat-label">Billed</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" id="stat-amount">-</div>
        <div class="stat-label">Total Amount</div>
    </div>
</div>

<!-- Generate Bills Section -->
<div class="card">
    <div class="table-header">
        <h2>Generate Bills</h2>
        <div class="generate-actions">
            <select id="village-filter" class="form-control">
                <option value="">All Villages</option>
            </select>
            <button class="btn btn-success" id="generate-bills-btn">
                <i class="bi bi-lightning"></i> Generate Bills
            </button>
            <button class="btn btn-primary" id="print-bills-btn">
                <i class="bi bi-printer"></i> Print Bills
            </button>
        </div>
    </div>
    <div class="generate-info">
        <i class="bi bi-info-circle"></i>
        Only verified readings will be billed. Select a village or leave "All Villages" to generate all pending bills.
    </div>
</div>

<!-- Village Progress Grid -->
<div class="card">
    <div class="table-header">
        <h2>Progress by Village</h2>
    </div>
    <div class="panel" id="village-panel">
        <div class="grid-header billing-village-grid">
            <div>Village</div>
            <div class="center">Verified</div>
            <div class="center">Pending</div>
            <div class="center">Billed</div>
            <div class="right">Amount</div>
            <div class="center">Progress</div>
            <div>Actions</div>
        </div>
        <div class="grid-body" id="village-table-body">
            <div class="empty-state"><i class="bi bi-hourglass-split"></i> Loading...</div>
        </div>
    </div>
</div>

<?php endif; ?>

<!-- Notification Modal -->
<div id="notif-modal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width:400px;">
        <div class="modal-header">
            <h3 id="notif-title">Notice</h3>
            <button class="modal-close" id="close-notif">&times;</button>
        </div>
        <div class="modal-body"><p id="notif-message"></p></div>
        <div class="modal-footer"><button class="btn btn-primary" id="notif-ok">OK</button></div>
    </div>
</div>
<!-- Confirm Modal -->
<div id="confirm-modal" class="modal" style="display:none;">
    <div class="modal-content" style="max-width:400px;">
        <div class="modal-header"><h3 id="confirm-title">Confirm</h3></div>
        <div class="modal-body"><p id="confirm-message"></p></div>
        <div class="modal-footer">
            <button class="btn btn-success" id="confirm-yes">Yes, Proceed</button>
            <button class="btn btn-secondary" id="confirm-no">Cancel</button>
        </div>
    </div>
</div>

<!-- Print Bills Modal -->
<div id="print-modal" class="modal" style="display: none;">
    <div class="modal-content modal-xl">
        <div class="modal-header">
            <h3><i class="bi bi-printer"></i> Print Bills Preview</h3>
            <button class="modal-close" onclick="closePrintModal()">&times;</button>
        </div>
        <div class="modal-body" id="print-content"></div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="doPrint()"><i class="bi bi-printer"></i> Print</button>
            <button class="btn btn-secondary" onclick="closePrintModal()">Close</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let selectedPeriodId = document.getElementById('period-select')?.value || '';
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

    // Initial load
    if (selectedPeriodId) {
        loadStats();
    }

    // Period change
    document.getElementById('period-select')?.addEventListener('change', function() {
        selectedPeriodId = this.value;
        loadStats();
    });

    function loadStats() {
        const gridBody = document.getElementById('village-table-body');
        gridBody.innerHTML = '<div class="empty-state"><i class="bi bi-hourglass-split"></i> Loading...</div>';

        const formData = new FormData();
        formData.append('action', 'get_billing_stats');
        formData.append('period_id', selectedPeriodId);

        fetch('?page=billing', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Update stats
                const totalReadings = (parseInt(data.stats.pending_billing) || 0) + (parseInt(data.stats.billed) || 0);
                document.getElementById('stat-total').textContent = totalReadings;
                document.getElementById('stat-pending').textContent = data.stats.pending_billing || 0;
                document.getElementById('stat-billed').textContent = data.stats.billed || 0;
                document.getElementById('stat-amount').textContent = '₱' + parseFloat(data.stats.total_amount).toLocaleString(undefined, {minimumFractionDigits: 2});

                // Update village filter
                const filter = document.getElementById('village-filter');
                filter.innerHTML = '<option value="">All Villages</option>';
                data.villages.forEach(v => {
                    if (v.pending_count > 0) {
                        filter.innerHTML += `<option value="${v.village_code}">${v.village_code} - ${v.village_name} (${v.pending_count} pending)</option>`;
                    }
                });

                // Update grid
                if (data.villages.length === 0) {
                    gridBody.innerHTML = '<div class="empty-state">No verified readings</div>';
                    return;
                }

                gridBody.innerHTML = data.villages.map(v => {
                    const total = v.verified_count || 0;
                    const billed = v.billed_count || 0;
                    const progress = total > 0 ? Math.round((billed / total) * 100) : 0;

                    return `
                        <div class="grid-row billing-village-grid">
                            <div data-label="Village">
                                <strong>${v.village_code}</strong><br>
                                <small class="text-muted">${v.village_name}</small>
                            </div>
                            <div data-label="Verified" class="center">${total}</div>
                            <div data-label="Pending" class="center">${v.pending_count || 0}</div>
                            <div data-label="Billed" class="center">${billed}</div>
                            <div data-label="Amount" class="right mono">₱${parseFloat(v.village_amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}</div>
                            <div data-label="Progress" style="display:flex;flex-direction:column;align-items:center;">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: ${progress}%"></div>
                                </div>
                                <div class="progress-text">${progress}%</div>
                            </div>
                            <div data-label="Actions">
                                ${v.pending_count > 0 ? `
                                    <button class="btn btn-success btn-sm generate-village-btn" data-village="${v.village_code}">
                                        <i class="bi bi-lightning"></i> Bill ${v.pending_count}
                                    </button>
                                ` : '<span class="text-muted">Complete</span>'}
                            </div>
                        </div>
                    `;
                }).join('');

                // Village generate buttons
                document.querySelectorAll('.generate-village-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        generateBills(this.dataset.village);
                    });
                });
            }
        })
        .catch(err => {
            console.error(err);
            gridBody.innerHTML = '<div class="empty-state">Error loading data</div>';
        });
    }

    // Generate bills button
    document.getElementById('generate-bills-btn')?.addEventListener('click', function() {
        const village = document.getElementById('village-filter').value;
        generateBills(village);
    });

    function generateBills(villageCode = '') {
        const confirmMsg = villageCode
            ? `Generate bills for village ${villageCode}?`
            : 'Generate bills for ALL villages with verified readings?';

        showConfirm(confirmMsg, () => _doGenerateBills(villageCode), 'Generate Bills');
    }

    function _doGenerateBills(villageCode = '') {
        const btn = document.getElementById('generate-bills-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Generating...';

        const formData = new FormData();
        formData.append('action', 'generate_bills');
        formData.append('period_id', selectedPeriodId);
        formData.append('village_code', villageCode);

        fetch('?page=billing', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            showNotif(data.message, data.success ? 'Success' : 'Error');
            if (data.success) {
                loadStats(); // Refresh
            }
        })
        .catch(err => {
            console.error(err);
            showNotif('Failed to generate bills. Please try again.', 'Error');
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-lightning"></i> Generate Bills';
        });
    }

    // Print Bills
    document.getElementById('print-bills-btn')?.addEventListener('click', function() {
        const village = document.getElementById('village-filter').value;
        loadBillsForPrint(village);
    });

    function loadBillsForPrint(villageCode = '') {
        const btn = document.getElementById('print-bills-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Loading...';

        const formData = new FormData();
        formData.append('action', 'get_bills_for_print');
        formData.append('period_id', selectedPeriodId);
        formData.append('village_code', villageCode);

        fetch('?page=billing', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.bills.length > 0) {
                renderBillsForPrint(data.bills, data.period);
                document.getElementById('print-modal').style.display = 'flex';
            } else {
                showNotif(data.message || 'No bills to print', 'Notice');
            }
        })
        .catch(err => {
            console.error(err);
            showNotif('Failed to load bills. Please try again.', 'Error');
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-printer"></i> Print Bills';
        });
    }

    function renderBillsForPrint(bills, period) {
        // Format billing period - show actual reading dates (Feb 1-15, 2026)
        let periodDisplay = '';
        if (period.reading_start_date && period.reading_end_date) {
            const startDate = new Date(period.reading_start_date);
            const endDate = new Date(period.reading_end_date);
            const startStr = startDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            const endStr = endDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            periodDisplay = `${startStr} - ${endStr}`;
        } else if (period.period_code) {
            const parts = period.period_code.split('-');
            if (parts.length === 2) {
                const periodDate = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1);
                periodDisplay = periodDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
            } else {
                periodDisplay = period.period_code;
            }
        }

        // Format due date
        let dueDate = '';
        if (period.due_date) {
            dueDate = new Date(period.due_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }

        // Current date for the bill
        const currentDate = new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

        let html = '';
        bills.forEach((bill, index) => {
            const consumption = bill.consumption || 0;
            const totalAmount = parseFloat(bill.total_amount) || 0;
            const overdue = parseFloat(bill.arrears) || 0;
            const grandTotal = totalAmount + overdue;

            // Format address - parse from CIC if address is empty
            // CIC format: A1-0101-001 = VillageCode-BlockLot-Ordinal
            let address = bill.address || '';
            if (!address && bill.cic) {
                const cicParts = bill.cic.split('-');
                if (cicParts.length >= 2) {
                    const blockLot = cicParts[1]; // e.g., "0101"
                    if (blockLot.length === 4) {
                        const block = parseInt(blockLot.substring(0, 2), 10);
                        const lot = parseInt(blockLot.substring(2, 4), 10);
                        address = `Blk ${block}, Lot ${lot}`;
                    }
                }
                if (bill.village_name) {
                    address += (address ? ', ' : '') + bill.village_name;
                }
            }
            if (!address) address = bill.village_name || '';

            // SOA number - use CIC
            let soaNumber = bill.cic || bill.bill_number || '';

            html += `
            <div class="bill-page ${index < bills.length - 1 ? 'page-break' : ''}">
                <div class="bill-container">
                    <!-- STATEMENT OF ACCOUNT Section -->
                    <div class="soa-section">
                        <div class="soa-header">
                            <div class="soa-logo">
                                <img src="assets/images/logos/First-Streamline-Logo.png" alt="Logo" onerror="this.style.display='none'">
                                <div class="company-address">Unit BCD, Villa Antonina Commercial San Nicolas II, City of Bacoor, Cavite</div>
                            </div>
                            <div class="soa-title">STATEMENT OF ACCOUNT</div>
                        </div>

                        <div class="soa-info">
                            <div class="info-row">
                                <div class="info-field"><label>METER NO.</label><span>${bill.meter_number || ''}</span></div>
                                <div class="info-field"><label>DATE</label><span>${currentDate}</span></div>
                                <div class="info-field"><label>SOA#</label><span>${soaNumber}</span></div>
                            </div>
                            <div class="info-row">
                                <div class="info-field full"><label>NAME</label><span>${bill.lastname || ''}, ${bill.firstname || ''}</span></div>
                            </div>
                            <div class="info-row">
                                <div class="info-field full"><label>ADDRESS</label><span>${address}</span></div>
                            </div>
                            <div class="info-row">
                                <div class="info-field full"><label>RATE CLASS</label><span>${bill.rate_class || 'RES'}</span></div>
                            </div>
                            <div class="info-row">
                                <div class="info-field"><label>PERIOD</label><span>${periodDisplay}</span></div>
                                <div class="info-field"><label>PAYMENT DUE DATE</label><span>${dueDate}</span></div>
                            </div>
                        </div>

                        <div class="soa-readings">
                            <div class="section-label">READINGS</div>
                            <div class="readings-row">
                                <div class="reading-item"><label>PREVIOUS</label><span>${parseFloat(bill.previous_reading || 0).toFixed(0)}</span></div>
                                <div class="reading-item"><label>CURRENT</label><span>${parseFloat(bill.current_reading || 0).toFixed(0)}</span></div>
                                <div class="reading-item highlight"><label>CU. M. USED</label><span>${consumption}</span></div>
                            </div>
                        </div>

                        <div class="soa-charges">
                            <div class="section-label">USAGE CHARGES</div>
                            <div class="charge-item">
                                <span>CURRENT AMOUNT</span>
                                <span class="amount">₱${totalAmount.toFixed(2)}</span>
                            </div>
                            <div class="charge-item ${overdue > 0 ? 'has-overdue' : ''}">
                                <span>OVER DUE AMOUNT</span>
                                <span class="amount">${overdue > 0 ? '₱' + overdue.toFixed(2) : '-'}</span>
                            </div>
                            <div class="charge-total">
                                <span>TOTAL AMOUNT DUE</span>
                                <span class="amount">₱${grandTotal.toFixed(2)}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tear Line -->
                    <div class="tear-line">
                        <span class="scissors">✂</span>
                    </div>

                    <!-- ACKNOWLEDGEMENT RECEIPT Section -->
                    <div class="ack-section">
                        <div class="ack-header">
                            <div class="ack-logo">
                                <img src="assets/images/logos/First-Streamline-Logo.png" alt="Logo" onerror="this.style.display='none'">
                                <div class="company-address">Unit BCD, Villa Antonina Commercial San Nicolas II, City of Bacoor, Cavite</div>
                            </div>
                            <div class="ack-title">ACKNOWLEDGEMENT RECEIPT</div>
                        </div>

                        <div class="ack-info">
                            <div class="ack-row">
                                <div class="ack-field full"><label>METER NO.</label><span>${bill.meter_number || ''}</span></div>
                            </div>
                            <div class="ack-row">
                                <div class="ack-field full"><label>NAME</label><span>${bill.lastname || ''}, ${bill.firstname || ''}</span></div>
                            </div>
                            <div class="ack-row">
                                <div class="ack-field full"><label>ADDRESS</label><span>${address}</span></div>
                            </div>
                            <div class="ack-row">
                                <div class="ack-field full"><label>RATE CLASS</label><span>${bill.rate_class || 'RES'}</span></div>
                            </div>
                            <div class="ack-row">
                                <div class="ack-field"><label>PERIOD</label><span>${periodDisplay}</span></div>
                                <div class="ack-field"><label>DUE DATE</label><span>${dueDate}</span></div>
                            </div>
                            <div class="ack-row">
                                <div class="ack-field">
                                    <label>PAYMENT TYPE</label>
                                    <span class="checkboxes">
                                        <span class="checkbox-item">☐ CASH</span>
                                        <span class="checkbox-item">☐ CHECK</span>
                                    </span>
                                </div>
                            </div>
                            <div class="ack-row bank-row">
                                <div class="ack-field full"><label>BANK</label><span class="input-line wide"></span></div>
                            </div>
                            <div class="ack-row bank-row">
                                <div class="ack-field full"><label>CHECK NO.</label><span class="input-line wide"></span></div>
                            </div>
                        </div>

                        <div class="ack-signature">
                            <div class="signature-row">
                                <span class="sig-label">Received by:</span>
                                <span class="sig-line"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            `;
        });

        document.getElementById('print-content').innerHTML = html;
    }
});

function closePrintModal() {
    document.getElementById('print-modal').style.display = 'none';
}

function doPrint() {
    const content = document.getElementById('print-content').innerHTML;
    const win = window.open('', '_blank');
    win.document.write(`
        <html>
        <head>
            <title>Water Bills</title>
            <style>
                * { box-sizing: border-box; margin: 0; padding: 0; }
                body { font-family: Arial, sans-serif; margin: 0; padding: 10px; }

                .bill-page { margin-bottom: 20px; }
                .bill-page.page-break { page-break-after: always; }

                .bill-container {
                    border: 1px solid #333;
                    padding: 15px;
                    font-size: 11px;
                    max-width: 350px;
                    margin: 0 auto;
                    background: #fff;
                }

                /* === STATEMENT OF ACCOUNT === */
                .soa-section { margin-bottom: 10px; }

                .soa-header, .ack-header {
                    display: flex;
                    align-items: flex-start;
                    justify-content: space-between;
                    padding-bottom: 8px;
                    border-bottom: 1px solid #333;
                    margin-bottom: 10px;
                }

                .soa-logo img { width: 170px; height: auto; object-fit: contain; }
                .ack-logo img { width: 170px; height: auto; object-fit: contain; }
                .company-address { font-size: 7px; color: #333; margin-top: 2px; line-height: 1.2; }
                .soa-title, .ack-title { font-size: 10px; font-weight: bold; text-align: right; }

                .soa-info { margin-bottom: 10px; }
                .info-row { display: flex; gap: 10px; margin-bottom: 4px; }
                .info-field { flex: 1; display: flex; gap: 4px; align-items: baseline; }
                .info-field.full { flex: 100%; }
                .info-field label { font-size: 8px; color: #555; white-space: nowrap; }
                .info-field span { font-size: 10px; font-weight: 500; }

                .soa-readings { margin-bottom: 10px; }
                .section-label {
                    font-size: 9px;
                    font-weight: bold;
                    background: #f0f0f0;
                    padding: 3px 6px;
                    margin-bottom: 6px;
                }
                .readings-row { display: flex; gap: 8px; }
                .reading-item {
                    flex: 1;
                    text-align: center;
                    padding: 6px;
                    border: 1px solid #ccc;
                }
                .reading-item.highlight { background: #e0e0e0; border-color: #333; }
                .reading-item label { display: block; font-size: 7px; color: #555; }
                .reading-item span { font-size: 14px; font-weight: bold; }

                .soa-charges { margin-bottom: 8px; }
                .charge-item {
                    display: flex;
                    justify-content: space-between;
                    padding: 4px 8px;
                    border: 1px solid #ccc;
                    border-bottom: none;
                    font-size: 10px;
                }
                .charge-item.has-overdue { color: #c00; }
                .charge-item .amount { font-family: monospace; }
                .charge-total {
                    display: flex;
                    justify-content: space-between;
                    padding: 6px 8px;
                    border: 2px solid #000;
                    font-weight: bold;
                    font-size: 11px;
                }
                .charge-total .amount { font-family: monospace; }

                /* === TEAR LINE === */
                .tear-line {
                    border-top: 1px dashed #666;
                    margin: 12px 0;
                    position: relative;
                }
                .scissors {
                    position: absolute;
                    top: -8px;
                    left: 0;
                    background: #fff;
                    font-size: 12px;
                    color: #666;
                }

                /* === ACKNOWLEDGEMENT RECEIPT === */
                .ack-section { padding-top: 5px; }
                .ack-header { border-bottom-color: #ccc; }
                .ack-logo img { width: 170px; height: auto; object-fit: contain; }

                .ack-info { margin-bottom: 8px; }
                .ack-row { display: flex; gap: 8px; margin-bottom: 4px; }
                .ack-field { flex: 1; display: flex; gap: 4px; align-items: baseline; }
                .ack-field.full { flex: 100%; }
                .ack-field label { font-size: 8px; color: #555; white-space: nowrap; }
                .ack-field span { font-size: 10px; font-weight: 500; }

                .checkboxes { display: flex; gap: 10px; }
                .checkbox-item { font-size: 10px; }

                .bank-row .ack-field { flex-direction: row; align-items: flex-end; gap: 8px; }
                .input-line {
                    display: inline-block;
                    border-bottom: 1px solid #333;
                    min-width: 80px;
                    height: 16px;
                    flex: 1;
                }
                .input-line.wide { min-width: 150px; }

                .ack-signature { margin-top: 12px; }
                .signature-row {
                    display: flex;
                    align-items: flex-end;
                    gap: 8px;
                    font-size: 10px;
                }
                .sig-label { white-space: nowrap; }
                .sig-line {
                    flex: 1;
                    border-bottom: 1px solid #333;
                    min-height: 20px;
                }

                @media print {
                    body { padding: 0; }
                    .bill-page.page-break { page-break-after: always; }
                    .bill-container { border: 1px solid #000; }
                }
            </style>
        </head>
        <body>${content}</body>
        </html>
    `);
    win.document.close();
    win.onload = function() { win.print(); };
}
</script>

<style>
/* Billing Village Grid */
.billing-village-grid {
    grid-template-columns: 1fr 70px 70px 70px 130px 200px 140px;
    gap: 12px;
}

.billing-village-grid .center {
    text-align: center;
}

#village-panel .grid-body {
    max-height: 400px;
}

.progress-bar {
    height: 8px;
    width: 120px;
    background: #e5e7eb;
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: #22c55e;
    transition: width 0.3s ease;
}

.progress-text {
    font-size: 0.75rem;
    color: #64748b;
    margin-top: 4px;
    text-align: center;
}

@media (max-width: 768px) {
    .billing-village-grid {
        display: none;
    }
    #village-panel .grid-row {
        display: grid;
        grid-template-columns: 1fr;
    }
}

/* Print Modal */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    border-radius: 8px;
    max-width: 600px;
    width: 95%;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
}

.modal-xl {
    max-width: 500px;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid #e5e7eb;
}

.modal-header h3 {
    margin: 0;
    font-size: 1rem;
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
    overflow-y: auto;
    flex: 1;
}

.modal-footer {
    padding: 16px 20px;
    border-top: 1px solid #e5e7eb;
    display: flex;
    gap: 8px;
    justify-content: flex-end;
}

/* Bill Preview Styles */
.bill-page {
    margin-bottom: 20px;
}

.bill-page.page-break {
    page-break-after: always;
}

.bill-container {
    border: 1px solid #333;
    padding: 15px;
    font-family: Arial, sans-serif;
    font-size: 11px;
    background: white;
}

/* === STATEMENT OF ACCOUNT === */
.soa-section { margin-bottom: 10px; }

.soa-header, .ack-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    padding-bottom: 8px;
    border-bottom: 1px solid #333;
    margin-bottom: 10px;
}

.soa-logo img { width: 170px; height: auto; object-fit: contain; }
.ack-logo img { width: 170px; height: auto; object-fit: contain; }
.company-address { font-size: 7px; color: #333; margin-top: 2px; line-height: 1.2; }
.soa-title, .ack-title { font-size: 10px; font-weight: bold; text-align: right; }

.soa-info, .ack-info { margin-bottom: 10px; }
.info-row, .ack-row { display: flex; gap: 10px; margin-bottom: 4px; }
.info-field, .ack-field { flex: 1; display: flex; gap: 4px; align-items: baseline; }
.info-field.full, .ack-field.full { flex: 100%; }
.info-field label, .ack-field label { font-size: 8px; color: #555; white-space: nowrap; }
.info-field span, .ack-field span { font-size: 10px; font-weight: 500; }

.soa-readings { margin-bottom: 10px; }
.section-label {
    font-size: 9px;
    font-weight: bold;
    background: #f0f0f0;
    padding: 3px 6px;
    margin-bottom: 6px;
}
.readings-row { display: flex; gap: 8px; }
.reading-item {
    flex: 1;
    text-align: center;
    padding: 6px;
    border: 1px solid #ccc;
    border-radius: 2px;
}
.reading-item.highlight { background: #e8f4fc; border-color: #3b82f6; }
.reading-item label { display: block; font-size: 7px; color: #555; }
.reading-item span { font-size: 14px; font-weight: bold; }

.soa-charges { margin-bottom: 8px; }
.charge-item {
    display: flex;
    justify-content: space-between;
    padding: 4px 8px;
    border: 1px solid #ccc;
    border-bottom: none;
    font-size: 10px;
}
.charge-item.has-overdue { color: #c00; }
.charge-item .amount { font-family: monospace; }
.charge-total {
    display: flex;
    justify-content: space-between;
    padding: 6px 8px;
    border: 2px solid #000;
    font-weight: bold;
    font-size: 11px;
}
.charge-total .amount { font-family: monospace; }

/* === TEAR LINE === */
.tear-line {
    border-top: 1px dashed #666;
    margin: 12px 0;
    position: relative;
}
.scissors {
    position: absolute;
    top: -8px;
    left: 0;
    background: #fff;
    font-size: 12px;
    color: #666;
}

/* === ACKNOWLEDGEMENT RECEIPT === */
.ack-section { padding-top: 5px; }
.ack-header { border-bottom-color: #ccc; }
.ack-logo img { width: 170px; height: auto; object-fit: contain; }

.checkboxes { display: flex; gap: 10px; }
.checkbox-item { font-size: 10px; }

.bank-row .ack-field { flex-direction: row; align-items: flex-end; gap: 8px; }
.input-line {
    display: inline-block;
    border-bottom: 1px solid #333;
    min-width: 80px;
    height: 16px;
    flex: 1;
}
.input-line.wide { min-width: 150px; }

.ack-signature { margin-top: 12px; }
.signature-row {
    display: flex;
    align-items: flex-end;
    gap: 8px;
    font-size: 10px;
}
.sig-label { white-space: nowrap; }
.sig-line {
    flex: 1;
    border-bottom: 1px solid #333;
    min-height: 20px;
}
</style>
