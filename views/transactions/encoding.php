<div class="dashboard-welcome">
    <h1 class="dashboard-title">Encoding</h1>
    <p class="dashboard-subtitle">Enter meter readings from paper sheets. Unusual readings are automatically flagged.</p>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-error">
        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<?php if (empty($billingPeriods)): ?>
<div class="card">
    <div class="placeholder-content">
        <i class="bi bi-calendar-x placeholder-icon"></i>
        <h2 class="placeholder-title">No Prepared Billing Periods</h2>
        <p class="placeholder-text">Please prepare customers for a billing period first.</p>
        <div class="placeholder-actions">
            <a href="?page=prepare-billing" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Go to Prepare Billing
            </a>
        </div>
    </div>
</div>
<?php else: ?>

<!-- Period & Village Selection -->
<div class="card filter-bar">
    <div class="filter-row">
        <div class="filter-group">
            <label>Billing Period <span id="period-badge" class="dropdown-badge"></span></label>
            <select id="period-select" class="form-control">
                <?php foreach ($billingPeriods as $period):
                    $startDate = !empty($period['reading_start_date']) ? date('M j', strtotime($period['reading_start_date'])) : '';
                    $endDate = !empty($period['reading_end_date']) ? date('M j, Y', strtotime($period['reading_end_date'])) : '';
                    $periodDisplay = $startDate && $endDate ? "{$startDate} - {$endDate}" : $period['period_code'];
                ?>
                    <option value="<?= $period['id'] ?>"
                            data-pending="<?= $period['pending_count'] ?>"
                            data-total="<?= $period['prepared_count'] ?>"
                            <?= $period['id'] == $selectedPeriodId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($periodDisplay) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Village <span id="village-badge" class="dropdown-badge"></span></label>
            <select id="village-select" class="form-control">
                <option value="">-- Select Village --</option>
            </select>
        </div>
        <div class="filter-group search-group">
            <label>Quick Search</label>
            <div class="search-input-wrapper">
                <input type="text" id="customer-search" class="form-control" placeholder="CIC or Name...">
            </div>
            <div id="search-results" class="search-results-dropdown"></div>
        </div>
    </div>
</div>
<input type="hidden" id="reading-date" value="<?= date('Y-m-d') ?>">

<!-- Stats -->
<div class="encoding-stats" id="encoding-stats" style="display: none;">
    <div class="stat-box">
        <span class="stat-num" id="stat-total">0</span>
        <span class="stat-lbl">Total</span>
    </div>
    <div class="stat-box">
        <span class="stat-num text-success" id="stat-entered">0</span>
        <span class="stat-lbl">Entered</span>
    </div>
    <div class="stat-box">
        <span class="stat-num text-warning" id="stat-pending">0</span>
        <span class="stat-lbl">Pending</span>
    </div>
    <div class="stat-box">
        <span class="stat-num text-danger" id="stat-unusual">0</span>
        <span class="stat-lbl">Unusual</span>
    </div>
    <button class="btn btn-danger btn-sm" id="view-all-flagged" style="display: none;">
        <i class="bi bi-flag-fill"></i> View All Flagged
    </button>
</div>

<!-- Reading Entry Grid -->
<div id="entry-card" class="panel" style="display: none;">
    <div class="entry-header">
        <h3 id="village-title">Readings Entry</h3>
        <div class="entry-tabs">
            <button class="tab-btn active" data-filter="pending">Pending</button>
            <button class="tab-btn" data-filter="flagged">Flagged <span id="flagged-count" class="tab-badge">0</span></button>
            <button class="tab-btn" data-filter="entered">Entered</button>
            <button class="tab-btn" data-filter="all">All</button>
        </div>
    </div>

    <div class="grid-header encoding-grid">
        <div>#</div>
        <div>CIC</div>
        <div>Customer</div>
        <div class="right">Previous</div>
        <div class="right">Current</div>
        <div class="right">Cu. M. Used</div>
        <div class="center">Status</div>
    </div>
    <div class="grid-body" id="readings-body">
        <div class="empty-state">Select a village above</div>
    </div>

    <div class="entry-footer">
        <span class="footer-hint"><i class="bi bi-info-circle"></i> Press Enter to move to next field, Tab to save</span>
        <a href="?page=verification" class="btn btn-success" id="proceed-verification-btn" style="display: none;">
            <i class="bi bi-arrow-right-circle"></i> Proceed to Verification
        </a>
    </div>
</div>

<?php endif; ?>

<!-- Alert Modal -->
<div id="alert-modal" class="modal" style="display: none;">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3 id="alert-title">Notice</h3>
            <button class="modal-close" onclick="closeAlertModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p id="alert-message"></p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeAlertModal()">OK</button>
        </div>
    </div>
</div>

<!-- Unusual Reading Modal -->
<div id="unusual-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header modal-header-warning">
            <h3><i class="bi bi-exclamation-triangle"></i> Unusual Reading Detected</h3>
            <button class="modal-close" onclick="cancelUnusualModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="unusual-info">
                <div class="unusual-customer" id="unusual-customer-info"></div>
                <div class="unusual-reason" id="unusual-reason-display"></div>
            </div>
            <div class="form-group">
                <label for="unusual-notes">Notes (required):</label>
                <textarea id="unusual-notes" class="form-control" rows="3"
                          placeholder="Enter explanation for this reading..."></textarea>
                <small class="text-muted">Explain why this reading is valid (e.g., "Pool filled", "Leak fixed", "Verified with customer")</small>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-success" id="confirm-unusual">
                <i class="bi bi-check-circle"></i> Save with Notes
            </button>
            <button class="btn btn-secondary" onclick="cancelUnusualModal()">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
</div>

<style>
/* Filter Bar */
.filter-bar {
    padding: 16px 20px;
    margin-bottom: 16px;
}

.filter-row {
    display: flex;
    gap: 16px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.filter-group label {
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
}

.filter-group .form-control {
    min-width: 200px;
}

/* Search */
.search-group {
    position: relative;
    flex: 1;
    min-width: 300px;
}

.search-input-wrapper {
    display: flex;
    gap: 4px;
}

.search-input-wrapper .form-control {
    flex: 1;
    height: 38px; /* Match select height */
}

.search-input-wrapper .btn {
    height: 38px;
    padding: 0 12px;
    display: flex;
    align-items: center;
}

.search-results-dropdown {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    max-height: 350px;
    overflow-y: auto;
    z-index: 100;
    display: none;
}

.search-results-dropdown.show {
    display: block;
}

.search-result-item {
    padding: 10px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 16px;
}

.search-result-item:hover {
    background: #f8fafc;
}

.search-result-item:last-child {
    border-bottom: none;
}

.search-result-info {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
}

.search-result-cic {
    font-weight: 600;
    color: #1e293b;
    min-width: 120px;
}

.search-result-name {
    flex: 1;
    color: #374151;
}

.search-result-village {
    color: #64748b;
    min-width: 80px;
}

.search-result-status {
    font-size: 0.75rem;
    padding: 3px 10px;
    border-radius: 4px;
    font-weight: 500;
}

.search-result-status.pending {
    background: #fef3c7;
    color: #92400e;
}

.search-result-status.entered {
    background: #dcfce7;
    color: #166534;
}

.search-no-results {
    padding: 16px;
    text-align: center;
    color: #64748b;
}

/* Stats */
.encoding-stats {
    display: flex;
    gap: 24px;
    padding: 16px 20px;
    background: #f8fafc;
    border-radius: 8px;
    margin-bottom: 16px;
    align-items: center;
}

#view-all-flagged {
    margin-left: auto;
}

.stat-box {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.stat-num {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1e293b;
    line-height: 1;
}

.stat-lbl {
    font-size: 0.75rem;
    color: #64748b;
    margin-top: 2px;
}

.text-success { color: #16a34a !important; }
.text-warning { color: #d97706 !important; }
.text-danger { color: #dc2626 !important; }

/* Entry Header */
.entry-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 20px;
    border-bottom: 1px solid #e5e7eb;
    background: #f8fafc;
}

.entry-header h3 {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
    color: #1e293b;
}

/* Entry Tabs */
.entry-tabs {
    display: flex;
    gap: 4px;
}

.tab-btn {
    padding: 6px 14px;
    border: 1px solid #e5e7eb;
    background: white;
    border-radius: 4px;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.15s;
}

.tab-btn:hover {
    background: #f1f5f9;
}

.tab-btn.active {
    background: #3b82f6;
    color: white;
    border-color: #3b82f6;
}

.tab-badge {
    display: inline-block;
    padding: 1px 6px;
    background: #fef2f2;
    color: #dc2626;
    border-radius: 10px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-left: 4px;
}

.tab-btn.active .tab-badge {
    background: rgba(255,255,255,0.2);
    color: white;
}

/* Page-specific grid columns */
.encoding-grid {
    grid-template-columns: 45px 170px 1fr 110px 120px 110px 110px;
    gap: 12px;
}

#entry-card .grid-body {
    max-height: 380px;
}

/* Row states */
.grid-row.saved-row {
    background: #f0fdf4;
}

.grid-row.unusual-row {
    background: #fef2f2;
}

.village-tag {
    font-size: 0.7rem;
    font-weight: 500;
    background: #e0f2fe;
    color: #0369a1;
    padding: 2px 6px;
    border-radius: 4px;
    margin-left: 6px;
}

/* Reading Input */
.reading-input {
    width: 90px;
    padding: 6px 8px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    font-size: 0.9rem;
    font-family: monospace;
    text-align: right;
}

.reading-input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 2px rgba(59,130,246,0.2);
}

.reading-input.has-value {
    background: #f0fdf4;
    border-color: #86efac;
}

.reading-input.unusual {
    background: #fef2f2;
    border-color: #fca5a5;
}

/* Footer */
.entry-footer {
    padding: 12px 20px;
    background: #f8fafc;
    border-top: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.footer-hint {
    font-size: 0.8rem;
    color: #64748b;
}

.footer-hint i {
    margin-right: 4px;
}

#proceed-verification-btn {
    display: none;
}

/* Dropdown badges */
.dropdown-badge {
    display: inline-block;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 10px;
    margin-left: 6px;
}

.dropdown-badge.complete {
    color: #166534;
}

.dropdown-badge.pending {
    color: #92400e;
}

.dropdown-badge.has-pending {
    color: #991b1b;
}

/* Mobile: stacked layout handled by grid-table.css */
@media (max-width: 768px) {
    .encoding-grid {
        display: none;
    }
    .reading-input {
        text-align: left;
    }
}

/* Modal Styles */
.modal {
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
    width: 90%;
    max-width: 450px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    animation: modalSlideIn 0.2s ease-out;
}

.modal-sm {
    max-width: 350px;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

#alert-modal .modal-header,
#unusual-modal .modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid #e2e8f0;
}

#alert-modal .modal-header h3,
#unusual-modal .modal-header h3 {
    margin: 0;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

#alert-modal .modal-close,
#unusual-modal .modal-close {
    position: static;
    top: auto;
    right: auto;
    background: none;
    border: none;
    border-radius: 0;
    width: auto;
    height: auto;
    font-size: 1.5rem;
    cursor: pointer;
    color: #64748b;
    padding: 0;
    line-height: 1;
    backdrop-filter: none;
}

#alert-modal .modal-close:hover,
#unusual-modal .modal-close:hover {
    color: #1e293b;
}

.modal-header-warning {
    background: #fef3c7;
    border-bottom-color: #fcd34d;
}

.modal-header-warning h3 {
    color: #92400e;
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
    background: #f8fafc;
    border-radius: 0 0 8px 8px;
}

/* Unusual Modal Specific */
.unusual-info {
    background: #fef2f2;
    padding: 12px 16px;
    border-radius: 6px;
    margin-bottom: 16px;
    border: 1px solid #fecaca;
}

.unusual-customer {
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 4px;
    white-space: pre-line;
}

.unusual-reason {
    color: #dc2626;
    font-size: 0.9rem;
}

#alert-message {
    margin: 0;
    color: #374151;
    line-height: 1.5;
}
</style>

<script>
// Modal functions
let pendingUnusualCallback = null;
let pendingUnusualInput = null;
let pendingUnusualIdx = null;

function showAlert(message, title = 'Notice') {
    document.getElementById('alert-title').textContent = title;
    document.getElementById('alert-message').textContent = message;
    document.getElementById('alert-modal').style.display = 'flex';
}

function closeAlertModal() {
    document.getElementById('alert-modal').style.display = 'none';
}

function showUnusualModal(customerInfo, reason, input, idx, callback) {
    document.getElementById('unusual-customer-info').textContent = customerInfo;
    document.getElementById('unusual-reason-display').textContent = reason;
    document.getElementById('unusual-notes').value = '';
    document.getElementById('unusual-modal').style.display = 'flex';

    pendingUnusualCallback = callback;
    pendingUnusualInput = input;
    pendingUnusualIdx = idx;

    // Focus the notes textarea
    setTimeout(() => document.getElementById('unusual-notes').focus(), 100);
}

function cancelUnusualModal() {
    document.getElementById('unusual-modal').style.display = 'none';
    if (pendingUnusualInput && pendingUnusualIdx !== null) {
        pendingUnusualInput.value = '';
        document.getElementById('cons-' + pendingUnusualIdx).textContent = '-';
        setTimeout(() => pendingUnusualInput.focus(), 10);
    }
    pendingUnusualCallback = null;
    pendingUnusualInput = null;
    pendingUnusualIdx = null;
}

document.addEventListener('DOMContentLoaded', function() {
    // Unusual modal confirm button
    document.getElementById('confirm-unusual')?.addEventListener('click', function() {
        const notes = document.getElementById('unusual-notes').value.trim();
        if (!notes) {
            document.getElementById('unusual-notes').style.borderColor = '#dc2626';
            document.getElementById('unusual-notes').focus();
            return;
        }
        document.getElementById('unusual-notes').style.borderColor = '';
        document.getElementById('unusual-modal').style.display = 'none';

        if (pendingUnusualCallback) {
            pendingUnusualCallback(notes);
        }
        pendingUnusualCallback = null;
        pendingUnusualInput = null;
        pendingUnusualIdx = null;
    });

    // Close modals on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (document.getElementById('unusual-modal').style.display === 'flex') {
                cancelUnusualModal();
            }
            if (document.getElementById('alert-modal').style.display === 'flex') {
                closeAlertModal();
            }
        }
    });

    let selectedPeriodId = document.getElementById('period-select')?.value || '';
    let selectedVillageCode = '';
    let customersData = [];

    // Load villages when period changes
    const periodSelect = document.getElementById('period-select');
    if (periodSelect) {
        periodSelect.addEventListener('change', function() {
            selectedPeriodId = this.value;
            selectedVillageCode = '';
            customersData = [];
            // Hide table when period changes
            document.getElementById('encoding-stats').style.display = 'none';
            document.getElementById('entry-card').style.display = 'none';
            loadVillages();
        });
        // Initial load
        if (selectedPeriodId) loadVillages();
    }

    function loadVillages() {
        const villageSelect = document.getElementById('village-select');
        villageSelect.innerHTML = '<option value="">Loading...</option>';

        const formData = new FormData();
        formData.append('action', 'get_period_villages');
        formData.append('period_id', selectedPeriodId);

        fetch('?page=encoding', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                villageSelect.innerHTML = '<option value="">-- Select Village --</option>';
                let totalPending = 0;
                let totalCustomers = 0;
                data.villages.forEach(v => {
                    totalPending += parseInt(v.pending);
                    totalCustomers += parseInt(v.total_customers);
                    villageSelect.innerHTML += `<option value="${v.village_code}" data-pending="${v.pending}" data-total="${v.total_customers}">${v.village_name} (${v.pending}/${v.total_customers})</option>`;
                });
                // Update period badge with totals
                updatePeriodBadge(totalPending, totalCustomers);
                // Show/hide "View All Flagged" button based on total flagged
                updateViewAllFlaggedButton();
            }
        });
    }

    function updatePeriodBadge(pending, total) {
        const badge = document.getElementById('period-badge');
        if (badge) {
            if (pending === 0 && total > 0) {
                badge.className = 'dropdown-badge complete';
                badge.textContent = `✓ ${total} done`;
            } else if (pending > 0) {
                badge.className = 'dropdown-badge has-pending';
                badge.textContent = `${pending}/${total} pending`;
            } else {
                badge.textContent = '';
                badge.className = 'dropdown-badge';
            }
        }
    }

    function updateVillageBadge() {
        const villageSelect = document.getElementById('village-select');
        const badge = document.getElementById('village-badge');
        const selected = villageSelect.options[villageSelect.selectedIndex];

        if (badge && selected && selected.value) {
            const pending = parseInt(selected.dataset.pending) || 0;
            const total = parseInt(selected.dataset.total) || 0;

            if (pending === 0 && total > 0) {
                badge.className = 'dropdown-badge complete';
                badge.textContent = `✓ ${total} done`;
            } else if (pending > 0) {
                badge.className = 'dropdown-badge has-pending';
                badge.textContent = `${pending}/${total} pending`;
            } else {
                badge.textContent = '';
                badge.className = 'dropdown-badge';
            }
        } else if (badge) {
            badge.textContent = '';
            badge.className = 'dropdown-badge';
        }
    }

    // View All Flagged button
    document.getElementById('view-all-flagged')?.addEventListener('click', loadAllFlagged);

    function updateViewAllFlaggedButton() {
        const formData = new FormData();
        formData.append('action', 'get_flagged_count');
        formData.append('period_id', selectedPeriodId);

        fetch('?page=encoding', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            const btn = document.getElementById('view-all-flagged');
            if (data.success && data.count > 0) {
                btn.style.display = 'inline-flex';
                btn.innerHTML = `<i class="bi bi-flag-fill"></i> View All Flagged (${data.count})`;
            } else {
                btn.style.display = 'none';
            }
        });
    }

    function loadAllFlagged() {
        const gridBody = document.getElementById('readings-body');
        gridBody.innerHTML = '<div class="empty-state"><i class="bi bi-hourglass-split"></i> Loading flagged readings...</div>';

        // Clear village selection to indicate we're viewing all
        document.getElementById('village-select').value = '';
        selectedVillageCode = '';
        isViewingAllFlagged = true;

        document.getElementById('encoding-stats').style.display = 'flex';
        document.getElementById('entry-card').style.display = 'block';

        const formData = new FormData();
        formData.append('action', 'get_all_flagged');
        formData.append('period_id', selectedPeriodId);

        fetch('?page=encoding', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                customersData = data.customers;
                updateStats(data.stats);
                document.getElementById('village-title').textContent = 'All Flagged Readings';
                // Switch to flagged tab
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelector('.tab-btn[data-filter="flagged"]').classList.add('active');
                currentFilter = 'flagged';
                renderTable();
            } else {
                gridBody.innerHTML = `<div class="empty-state">${data.message || 'No flagged readings found'}</div>`;
            }
        });
    }

    // Village select - auto-load customers
    document.getElementById('village-select')?.addEventListener('change', function() {
        selectedVillageCode = this.value;
        updateVillageBadge();
        if (selectedVillageCode) {
            loadCustomers();
        } else {
            document.getElementById('encoding-stats').style.display = 'none';
            document.getElementById('entry-card').style.display = 'none';
        }
    });

    // Quick Search functionality
    const searchInput = document.getElementById('customer-search');
    const searchResults = document.getElementById('search-results');
    let searchTimeout = null;

    function performSearch() {
        const term = searchInput.value.trim();
        if (term.length < 2) {
            searchResults.classList.remove('show');
            return;
        }

        const formData = new FormData();
        formData.append('action', 'search_customer');
        formData.append('search_term', term);
        formData.append('period_id', selectedPeriodId);

        fetch('?page=encoding', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.customers.length > 0) {
                searchResults.innerHTML = data.customers.map(c => {
                    const hasReading = c.current_reading !== null;
                    const statusClass = hasReading ? 'entered' : 'pending';
                    const statusText = hasReading ? 'Entered' : 'Pending';
                    return `
                        <div class="search-result-item" data-village="${c.village_code}" data-prepared-id="${c.prepared_id}">
                            <div class="search-result-info">
                                <span class="search-result-cic">${c.cic}</span>
                                <span class="search-result-name">${c.lastname}, ${c.firstname}</span>
                                <span class="search-result-village">${c.village_code}</span>
                            </div>
                            <span class="search-result-status ${statusClass}">${statusText}</span>
                        </div>
                    `;
                }).join('');
                searchResults.classList.add('show');

                // Click handler for results
                searchResults.querySelectorAll('.search-result-item').forEach(item => {
                    item.addEventListener('click', function() {
                        const villageCode = this.dataset.village;
                        // Select the village and load customers
                        document.getElementById('village-select').value = villageCode;
                        selectedVillageCode = villageCode;
                        loadCustomers();
                        // Clear search
                        searchInput.value = '';
                        searchResults.classList.remove('show');
                    });
                });
            } else {
                searchResults.innerHTML = '<div class="search-no-results">No customers found</div>';
                searchResults.classList.add('show');
            }
        });
    }

    searchInput?.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(performSearch, 300);
    });

    searchInput?.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            performSearch();
        }
    });

    // Close search results when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-group')) {
            searchResults.classList.remove('show');
        }
    });

    function loadCustomers() {
        const gridBody = document.getElementById('readings-body');
        gridBody.innerHTML = '<div class="empty-state"><i class="bi bi-hourglass-split"></i> Loading...</div>';

        document.getElementById('encoding-stats').style.display = 'flex';
        document.getElementById('entry-card').style.display = 'block';
        isViewingAllFlagged = false;

        const formData = new FormData();
        formData.append('action', 'get_customers_for_entry');
        formData.append('period_id', selectedPeriodId);
        formData.append('village_code', selectedVillageCode);

        fetch('?page=encoding', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                customersData = data.customers;
                updateStats(data.stats);
                document.getElementById('village-title').textContent = selectedVillageCode + ' - Readings Entry';
                renderTable();
            } else {
                gridBody.innerHTML = `<div class="empty-state">${data.message}</div>`;
            }
        });
    }

    function updateStats(stats) {
        document.getElementById('stat-total').textContent = stats.total;
        document.getElementById('stat-entered').textContent = stats.entered;
        document.getElementById('stat-pending').textContent = stats.pending;
        document.getElementById('stat-unusual').textContent = stats.unusual;

        // Show "Proceed to Verification" button when all readings are entered
        const proceedBtn = document.getElementById('proceed-verification-btn');
        if (proceedBtn) {
            if (stats.total > 0 && stats.pending === 0) {
                proceedBtn.style.display = 'inline-flex';
            } else {
                proceedBtn.style.display = 'none';
            }
        }
    }

    let currentFilter = 'pending';
    let isViewingAllFlagged = false;

    // Tab click handlers
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.dataset.filter;
            renderTable();
        });
    });

    function renderTable() {
        const gridBody = document.getElementById('readings-body');

        // Filter based on current tab
        let filtered = customersData;
        if (currentFilter === 'pending') {
            filtered = customersData.filter(c => !c.current_reading);
        } else if (currentFilter === 'flagged') {
            filtered = customersData.filter(c => c.is_unusual);
        } else if (currentFilter === 'entered') {
            filtered = customersData.filter(c => c.current_reading && !c.is_unusual);
        }
        // 'all' shows everything

        // Update flagged count badge
        const flaggedCount = customersData.filter(c => c.is_unusual).length;
        document.getElementById('flagged-count').textContent = flaggedCount;

        if (filtered.length === 0) {
            const messages = {
                'pending': 'All readings entered! Switch to "Entered" or "All" to view.',
                'flagged': 'No flagged readings. Great!',
                'entered': 'No entered readings yet.',
                'all': 'No customers in this village.'
            };
            gridBody.innerHTML = `<div class="empty-state">${messages[currentFilter]}</div>`;
            return;
        }

        gridBody.innerHTML = filtered.map((c, idx) => {
            const hasReading = c.current_reading !== null && c.current_reading !== '';
            const prevReading = parseFloat(c.previous_reading) || 0;
            const currReading = hasReading ? parseFloat(c.current_reading) : null;
            const consumption = hasReading ? Math.round(currReading - prevReading) : '-';

            let statusHtml = '<span class="status-badge status-pending">Pending</span>';
            let rowClass = 'grid-row encoding-grid';
            let inputClass = 'reading-input';

            if (c.is_unusual) {
                statusHtml = '<span class="status-badge status-unusual">Unusual</span>';
                rowClass += ' unusual-row';
                inputClass += ' unusual';
            } else if (hasReading) {
                statusHtml = '<span class="status-badge status-entered">Entered</span>';
                rowClass += ' saved-row';
                inputClass += ' has-value';
            }

            const villageDisplay = isViewingAllFlagged && c.village_code ? `<span class="village-tag">${c.village_code}</span>` : '';

            return `<div class="${rowClass}" data-idx="${idx}">
                <div data-label="#">${idx + 1}</div>
                <div data-label="CIC"><strong>${c.cic}</strong> ${villageDisplay}</div>
                <div data-label="Customer">${c.lastname}, ${c.firstname}</div>
                <div data-label="Previous" class="right mono">${Math.round(prevReading)}</div>
                <div data-label="Current" class="right">
                    <input type="number" class="${inputClass}"
                           data-idx="${idx}"
                           data-prepared-id="${c.prepared_id}"
                           data-customer-id="${c.customer_id}"
                           data-prev="${prevReading}"
                           value="${hasReading ? Math.round(currReading) : ''}"
                           step="1" min="${Math.ceil(prevReading)}"
                           placeholder="Enter...">
                </div>
                <div data-label="Cu. M. Used" class="right mono" id="cons-${idx}">${consumption}</div>
                <div data-label="Status" class="center">${statusHtml}</div>
            </div>`;
        }).join('');

        attachInputListeners();
    }

    function attachInputListeners() {
        const inputs = document.querySelectorAll('.reading-input');

        inputs.forEach((input, index) => {
            // Update consumption on input
            input.addEventListener('input', function() {
                const prev = parseFloat(this.dataset.prev) || 0;
                const curr = parseFloat(this.value) || 0;
                const cons = Math.max(0, Math.round(curr - prev));
                document.getElementById('cons-' + this.dataset.idx).textContent = this.value ? cons : '-';
            });

            // Enter key - move to next input
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const nextInput = inputs[index + 1];
                    if (nextInput) {
                        nextInput.focus();
                        nextInput.select();
                    }
                }
            });

            // Tab or blur - save the reading
            input.addEventListener('blur', function() {
                if (this.value === '' || this.value === null) return;
                const value = Math.round(parseFloat(this.value));
                this.value = value; // Ensure displayed value is also rounded
                const prev = Math.round(parseFloat(this.dataset.prev)) || 0;

                if (isNaN(value)) return;

                if (value < prev) {
                    showAlert('Current reading cannot be less than previous reading.', 'Invalid Reading');
                    this.value = '';
                    document.getElementById('cons-' + this.dataset.idx).textContent = '-';
                    setTimeout(() => this.focus(), 10);
                    return;
                }

                saveReading(this);
            });
        });
    }

    function saveReading(input) {
        const idx = parseInt(input.dataset.idx);
        const preparedId = input.dataset.preparedId;
        const customerId = input.dataset.customerId;
        const currentReading = Math.round(parseFloat(input.value));
        const previousReading = Math.round(parseFloat(input.dataset.prev));

        // Safety check - current reading must be >= previous (meter can't go backwards)
        if (currentReading < previousReading) {
            showAlert('Current reading cannot be less than previous reading.\n\nIf this is a meter replacement, please contact supervisor.', 'Invalid Reading');
            input.value = '';
            document.getElementById('cons-' + idx).textContent = '-';
            setTimeout(() => input.focus(), 10);
            return;
        }

        // Check for unusual - ONLY flag HIGH consumption (potential leaks)
        const consumption = currentReading - previousReading;
        const customer = customersData.find(c => c.prepared_id == preparedId);
        const avg = customer ? parseFloat(customer.avg_consumption) || 0 : 0;

        const HIGH_THRESHOLD = <?= (int)($encodingSettings['unusual_high_threshold'] ?? 100) ?>;
        const VARIANCE_PCT   = <?= (int)($encodingSettings['unusual_variance_percent'] ?? 100) ?>;

        let isUnusual = false;
        let reason = '';

        // Flag very high absolute consumption
        if (consumption > HIGH_THRESHOLD) {
            isUnusual = true;
            reason = `Very high consumption (> ${HIGH_THRESHOLD} m³) - possible leak or misread`;
        }
        // Flag if consumption is VARIANCE_PCT% or more higher than average
        else if (avg > 0 && consumption > avg) {
            const increasePercent = ((consumption - avg) / avg) * 100;
            if (increasePercent >= VARIANCE_PCT) {
                isUnusual = true;
                reason = `${Math.round(increasePercent)}% higher than 6-month average (${avg.toFixed(1)} m³) - please verify`;
            }
        }

        if (isUnusual) {
            // Get customer info for the modal
            const customerName = customer ? `${customer.cic} - ${customer.lastname}, ${customer.firstname}` : 'Unknown';
            const readingInfo = `Reading: ${previousReading} → ${currentReading} (${Math.round(consumption)} m³)`;

            showUnusualModal(
                `${customerName}\n${readingInfo}`,
                reason,
                input,
                idx,
                function(notes) {
                    doSave(preparedId, customerId, currentReading, previousReading, notes, input, idx, true);
                }
            );
        } else {
            doSave(preparedId, customerId, currentReading, previousReading, '', input, idx, false);
        }
    }

    function doSave(preparedId, customerId, current, previous, notes, input, idx, isUnusual) {
        // Check if this is a new entry (was pending before)
        const customer = customersData.find(c => c.prepared_id == preparedId);
        const wasNewEntry = customer && (customer.current_reading === null || customer.current_reading === '');

        const formData = new FormData();
        formData.append('action', 'save_reading');
        formData.append('prepared_id', preparedId);
        formData.append('customer_id', customerId);
        formData.append('period_id', selectedPeriodId);
        formData.append('current_reading', current);
        formData.append('previous_reading', previous);
        formData.append('reading_date', document.getElementById('reading-date').value);
        formData.append('notes', notes);

        fetch('?page=encoding', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Update local data
                if (customer) {
                    customer.current_reading = current;
                    customer.is_unusual = data.is_unusual;
                }

                // Update row visually
                const row = input.closest('.grid-row');
                if (data.is_unusual) {
                    row.className = 'grid-row encoding-grid unusual-row';
                    input.className = 'reading-input unusual';
                    row.querySelector('[data-label="Status"]').innerHTML = '<span class="status-badge status-unusual">Unusual</span>';
                } else {
                    row.className = 'grid-row encoding-grid saved-row';
                    input.className = 'reading-input has-value';
                    row.querySelector('[data-label="Status"]').innerHTML = '<span class="status-badge status-entered">Entered</span>';
                }

                // Update stats
                updateStatsFromData();

                // Update dropdown counts if this was a new entry
                if (wasNewEntry) {
                    updateDropdownCounts();
                }

                // Update View All Flagged button count
                updateViewAllFlaggedButton();
            } else {
                showAlert(data.message, 'Error');
                input.value = '';
                setTimeout(() => input.focus(), 10);
            }
        });
    }

    function updateDropdownCounts() {
        // Update village dropdown
        const villageSelect = document.getElementById('village-select');
        const villageOption = villageSelect.options[villageSelect.selectedIndex];
        if (villageOption && villageOption.value) {
            const match = villageOption.text.match(/^(.+)\s\((\d+)\/(\d+)\)$/);
            if (match) {
                const villageName = match[1];
                const pending = Math.max(0, parseInt(match[2]) - 1);
                const total = parseInt(match[3]);
                villageOption.text = `${villageName} (${pending}/${total})`;
                villageOption.dataset.pending = pending;
                updateVillageBadge();
            }
        }

        // Update billing period badge - recalculate from all villages
        let totalPending = 0;
        let totalCustomers = 0;
        for (let i = 0; i < villageSelect.options.length; i++) {
            const opt = villageSelect.options[i];
            if (opt.value && opt.dataset.pending !== undefined) {
                totalPending += parseInt(opt.dataset.pending) || 0;
                totalCustomers += parseInt(opt.dataset.total) || 0;
            }
        }
        updatePeriodBadge(totalPending, totalCustomers);
    }

    function updateStatsFromData() {
        const total = customersData.length;
        const entered = customersData.filter(c => c.current_reading !== null && c.current_reading !== '').length;
        const pending = total - entered;
        const unusual = customersData.filter(c => c.is_unusual).length;

        document.getElementById('stat-total').textContent = total;
        document.getElementById('stat-entered').textContent = entered;
        document.getElementById('stat-pending').textContent = pending;
        document.getElementById('stat-unusual').textContent = unusual;

        // Show "Proceed to Verification" button when all readings are entered
        const proceedBtn = document.getElementById('proceed-verification-btn');
        if (proceedBtn) {
            if (total > 0 && pending === 0) {
                proceedBtn.style.display = 'inline-flex';
            } else {
                proceedBtn.style.display = 'none';
            }
        }
    }

    // Show entered toggle
    document.getElementById('show-entered')?.addEventListener('change', renderTable);
});
</script>
