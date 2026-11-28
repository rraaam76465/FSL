<div class="dashboard-welcome">
    <h1 class="dashboard-title">Prepare Billing</h1>
    <p class="dashboard-subtitle">Create billing period and prepare reading sheets for meter readers</p>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-error">
        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Filter Bar -->
<div class="card filter-bar">
    <div class="filter-row">
        <div class="filter-group">
            <label>Billing Period</label>
            <select id="period-select" class="form-control">
                <option value="">-- Select Period --</option>
                <?php foreach ($billingPeriods as $period):
                    $startDate = !empty($period['reading_start_date']) ? date('M j', strtotime($period['reading_start_date'])) : '';
                    $endDate = !empty($period['reading_end_date']) ? date('M j, Y', strtotime($period['reading_end_date'])) : '';
                    $display = $startDate && $endDate ? "{$startDate} - {$endDate}" : $period['period_code'];
                ?>
                    <option value="<?= $period['id'] ?>" data-status="<?= $period['status'] ?>">
                        <?= $display ?> (<?= number_format($period['prepared_count']) ?> customers)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Filter Village</label>
            <select id="village-filter" class="form-control">
                <option value="">All Villages</option>
            </select>
        </div>
        <div class="filter-group filter-actions">
            <button class="btn btn-primary" id="print-btn" disabled>
                <i class="bi bi-printer"></i> Print Sheet
            </button>
            <button class="btn btn-success" id="new-period-btn">
                <i class="bi bi-calendar-plus"></i> Prepare Next Month
            </button>
        </div>
    </div>
</div>

<!-- New Period Form (hidden) -->
<div id="new-period-form" class="card" style="display: none;">
    <div class="form-header">
        <h3><i class="bi bi-calendar-plus"></i> Create New Billing Period</h3>
    </div>
    <form id="period-form" class="period-form-content">
        <input type="hidden" name="action" value="create_period">
        <div class="form-grid-2col">
            <div class="form-group">
                <label>Billing Month</label>
                <select name="billing_month" id="billing-month" class="form-control" required>
                    <?php for ($month = 1; $month <= 12; $month++): ?>
                        <option value="<?= $month ?>" <?= (int)$nextBillingMonth->format('n') === $month ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $month, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Billing Year</label>
                <input type="number" name="billing_year" id="billing-year" class="form-control" min="2000" max="2100" value="<?= $nextBillingMonth->format('Y') ?>" required>
            </div>
            <div class="form-group"><label>Billing Period</label><input type="text" id="generated-period" class="form-control" readonly></div>
            <div class="form-group"><label>Due Date</label><input type="text" id="generated-due-date" class="form-control" readonly></div>
            <div class="form-group"><label>Disconnection Date</label><input type="text" id="generated-disconnection-date" class="form-control" readonly></div>
        </div>
        <div class="form-actions-row">
            <button type="submit" class="btn btn-success"><i class="bi bi-check"></i> Prepare Billing</button>
            <button type="button" class="btn btn-secondary" id="cancel-new-period"><i class="bi bi-x"></i> Cancel</button>
        </div>
    </form>
</div>

<!-- Stats Row -->
<div id="stats-row" class="stats-bar" style="display: none;">
    <div class="stat-item">
        <span class="stat-value" id="stat-total">0</span>
        <span class="stat-label">Total</span>
    </div>
    <div class="stat-item">
        <span class="stat-value text-success" id="stat-active">0</span>
        <span class="stat-label">Active</span>
    </div>
    <div class="stat-item">
        <span class="stat-value text-warning" id="stat-pending">0</span>
        <span class="stat-label">Pending</span>
    </div>
    <div class="stat-item">
        <span class="stat-value text-info" id="stat-encoded">0</span>
        <span class="stat-label">Encoded</span>
    </div>
    <div class="stat-actions">
        <button class="btn btn-success btn-sm" id="save-route-btn">
            <i class="bi bi-check-circle"></i> Save Routes
        </button>
        <a href="?page=encoding" class="btn btn-primary btn-sm">
            <i class="bi bi-arrow-right"></i> Go to Encoding
        </a>
    </div>
</div>

<!-- Customer List -->
<div class="panel" id="customers-panel">
    <div class="grid-header">
        <div></div>
        <div>CIC</div>
        <div>Customer Name</div>
        <div>Meter Serial</div>
        <div class="right">Prev Reading</div>
        <div class="center">Status</div>
        <div class="center">Route</div>
    </div>
    <div class="grid-body" id="customers-body">
        <div class="empty-state">
            <i class="bi bi-arrow-up-circle"></i><br>
            Select a billing period above to view customers
        </div>
    </div>
</div>

<!-- Notification Modal -->
<div id="notify-modal" class="modal" style="display: none;">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3 id="notify-title">Notice</h3>
            <button class="modal-close" id="close-notify-modal">&times;</button>
        </div>
        <div class="modal-body" style="text-align:center;padding:24px;">
            <p id="notify-message" style="margin:0;font-size:15px;color:#374151;"></p>
        </div>
        <div class="modal-footer" style="justify-content:center;">
            <button class="btn btn-primary" id="notify-ok">OK</button>
        </div>
    </div>
</div>

<!-- Print Modal -->
<div id="print-modal" class="modal" style="display: none;">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h3><i class="bi bi-printer"></i> Reading Sheet Preview</h3>
            <button class="modal-close" onclick="closePrintModal()">&times;</button>
        </div>
        <!-- Sheet settings (filled before printing, not part of the printed customer table) -->
        <div style="background:#f8fafc; border-bottom:1px solid #e5e7eb; padding:14px 20px;">
            <div style="font-size:0.75rem;font-weight:700;color:#374151;margin-bottom:10px;text-transform:uppercase;letter-spacing:0.05em;">System Meter Readings</div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:10px;">
                <div>
                    <label style="font-size:0.72rem;color:#6b7280;font-weight:600;display:block;margin-bottom:3px;">Mother Meter — Previous</label>
                    <input type="number" id="mm-prev" class="form-control" placeholder="0" style="font-size:0.85rem;">
                </div>
                <div>
                    <label style="font-size:0.72rem;color:#6b7280;font-weight:600;display:block;margin-bottom:3px;">Mother Meter — Current</label>
                    <input type="number" id="mm-curr" class="form-control" placeholder="0" style="font-size:0.85rem;">
                </div>
                <div>
                    <label style="font-size:0.72rem;color:#6b7280;font-weight:600;display:block;margin-bottom:3px;">Flow Meter — Previous</label>
                    <input type="number" id="fm-prev" class="form-control" placeholder="0" style="font-size:0.85rem;">
                </div>
                <div>
                    <label style="font-size:0.72rem;color:#6b7280;font-weight:600;display:block;margin-bottom:3px;">Flow Meter — Current</label>
                    <input type="number" id="fm-curr" class="form-control" placeholder="0" style="font-size:0.85rem;">
                </div>
            </div>
            <small style="color:#94a3b8;display:block;margin-top:8px;">These appear in the printed sheet header. Set meter reader name per village in the sheet below, or leave blank for manual entry.</small>
        </div>
        <div class="modal-body" id="print-content"></div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="doPrint()"><i class="bi bi-printer"></i> Print</button>
            <button class="btn btn-secondary" onclick="closePrintModal()">Close</button>
        </div>
    </div>
</div>

<style>
/* Fix modal close button alignment */
#print-modal .modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

#print-modal .modal-close {
    position: static;
    top: auto;
    right: auto;
    background: none;
    color: #64748b;
    border: none;
    border-radius: 0;
    width: auto;
    height: auto;
    font-size: 1.5rem;
    padding: 0;
    line-height: 1;
    backdrop-filter: none;
}

#print-modal .modal-close:hover {
    background: none;
    color: #1e293b;
    transform: none;
}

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

.filter-actions {
    margin-left: auto;
    flex-direction: row;
    gap: 8px;
}

/* New Period Form */
#new-period-form {
    margin-bottom: 16px;
}

.form-header {
    padding: 12px 20px;
    background: #f8fafc;
    border-bottom: 1px solid #e5e7eb;
}

.form-header h3 {
    margin: 0;
    font-size: 0.95rem;
    color: #1e293b;
}

.period-form-content {
    padding: 16px 20px;
}

.form-grid {
    display: flex;
    gap: 16px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.form-grid .form-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.form-grid .form-group label {
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
}

.form-grid .form-actions {
    flex-direction: row;
    gap: 8px;
    margin-left: auto;
}

.form-grid-2col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.form-actions-row {
    display: flex;
    gap: 8px;
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid #e5e7eb;
}

/* Stats Bar */
.stats-bar {
    display: flex;
    align-items: center;
    gap: 32px;
    padding: 12px 20px;
    background: #f8fafc;
    border-radius: 8px;
    margin-bottom: 16px;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.stat-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1e293b;
    line-height: 1;
}

.stat-label {
    font-size: 0.7rem;
    color: #64748b;
    margin-top: 2px;
    text-transform: uppercase;
}

.stat-actions {
    margin-left: auto;
    display: flex;
    gap: 8px;
}

.text-success { color: #16a34a !important; }
.text-warning { color: #d97706 !important; }
.text-info { color: #0891b2 !important; }

/* Page-specific grid columns */
#customers-panel .grid-header,
#customers-panel .grid-row {
    grid-template-columns: 30px 140px 1fr 130px 100px 90px 75px;
    gap: 12px;
}

/* Drag handle */
.drag-handle {
    cursor: grab;
    color: #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    transition: color 0.15s;
    user-select: none;
}
.drag-handle:hover { color: #3b82f6; }

/* Smooth transitions for rows when others are moving */
.grid-row {
    transition: transform 0.15s ease;
}

/* Currently being dragged - lifted and follows cursor */
.grid-row.is-dragging {
    position: fixed;
    z-index: 1000;
    pointer-events: none;
    background: white;
    box-shadow: 0 12px 28px rgba(0,0,0,0.15), 0 4px 8px rgba(0,0,0,0.1);
    border-radius: 6px;
    border: 2px solid #3b82f6;
}

/* Placeholder space where dragged item was */
.drag-placeholder {
    background: #f1f5f9;
    border: 2px dashed #cbd5e1;
    border-radius: 4px;
    transition: height 0.15s ease;
}

/* Items shifting to make room */
.grid-row.shift-down {
    transform: translateY(var(--row-height, 48px));
}
.grid-row.shift-up {
    transform: translateY(calc(var(--row-height, 48px) * -1));
}

/* Inactive row styling - still draggable for route ordering */
.grid-row.row-inactive {
    background: #fafafa;
}

/* Highlight animation when row is repositioned */
@keyframes rowMoved {
    0% { background: #dbeafe; }
    100% { background: transparent; }
}
.grid-row.just-moved {
    animation: rowMoved 0.5s ease-out;
}

/* Prevent text selection while dragging */
.is-sorting {
    user-select: none;
}

/* Route input */
#customers-panel .grid-input {
    width: 55px;
    text-align: center;
}

/* Village customers container - needs to be a real box for drag calculations */
.village-customers {
    display: block;
}

/* Mobile: hide drag handle, adjust grid */
@media (max-width: 768px) {
    .drag-handle { display: none; }
    #customers-panel .grid-header,
    #customers-panel .grid-row {
        grid-template-columns: 60px 1fr;
    }
}

/* Modal */
.modal-lg {
    max-width: 900px;
    max-height: 90vh;
    overflow-y: auto;
}

/* Print Styles */
.print-page { page-break-after: always; margin-bottom: 20px; }
.print-page:last-child { page-break-after: avoid; }
.print-header { text-align: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #000; }
.print-header h2 { margin: 0 0 5px 0; }
.print-table { width: 100%; border-collapse: collapse; font-size: 11px; }
.print-table th, .print-table td { border: 1px solid #000; padding: 4px 6px; }
.print-table th { background: #f0f0f0; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let selectedPeriodId = null;
    let currentPeriodData = null;

    // Custom notification modal (replaces alert)
    function showNotify(message, title = 'Notice') {
        document.getElementById('notify-title').textContent = title;
        document.getElementById('notify-message').textContent = message;
        document.getElementById('notify-modal').style.display = 'flex';
    }
    document.getElementById('notify-ok').addEventListener('click', () => {
        document.getElementById('notify-modal').style.display = 'none';
    });
    document.getElementById('close-notify-modal').addEventListener('click', () => {
        document.getElementById('notify-modal').style.display = 'none';
    });

    const periodSelect = document.getElementById('period-select');
    const villageFilter = document.getElementById('village-filter');
    const printBtn = document.getElementById('print-btn');
    const newPeriodBtn = document.getElementById('new-period-btn');
    const newPeriodForm = document.getElementById('new-period-form');
    const cancelBtn = document.getElementById('cancel-new-period');

    const monthInput = document.getElementById('billing-month');
    const yearInput = document.getElementById('billing-year');
    function updateGeneratedDates() {
        const month = Number(monthInput.value), year = Number(yearInput.value);
        if (!month || !year) return;
        const end = new Date(year, month, 0);
        const fmt = date => date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        document.getElementById('generated-period').value = `${fmt(new Date(year, month - 1, 1))} – ${fmt(end)}`;
        document.getElementById('generated-due-date').value = fmt(new Date(year, month - 1, end.getDate() + 14));
        document.getElementById('generated-disconnection-date').value = fmt(new Date(year, month - 1, end.getDate() + 21));
    }
    monthInput.addEventListener('change', updateGeneratedDates);
    yearInput.addEventListener('input', updateGeneratedDates);
    updateGeneratedDates();

    // New Period form toggle
    newPeriodBtn.onclick = () => newPeriodForm.style.display = 'block';
    cancelBtn.onclick = () => newPeriodForm.style.display = 'none';

    // Create period
    document.getElementById('period-form').onsubmit = function(e) {
        e.preventDefault();
        const btn = this.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Creating...';

        fetch('?page=prepare-billing', {
            method: 'POST',
            body: new FormData(this),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
            else {
                showNotify(data.message, 'Error');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check"></i> Prepare Billing';
            }
        })
        .catch(() => {
            showNotify('Error creating period', 'Error');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check"></i> Prepare Billing';
        });
    };

    // Period select change
    periodSelect.onchange = function() {
        selectedPeriodId = this.value;
        if (selectedPeriodId) {
            loadCustomers();
            printBtn.disabled = false;
        } else {
            document.getElementById('customers-body').innerHTML = '<div class="empty-state"><i class="bi bi-arrow-up-circle"></i><br>Select a billing period above</div>';
            document.getElementById('stats-row').style.display = 'none';
            printBtn.disabled = true;
        }
    };

    // Village filter change
    villageFilter.onchange = function() {
        if (selectedPeriodId) loadCustomers(this.value);
    };

    function loadCustomers(villageCode = '') {
        document.getElementById('customers-body').innerHTML = '<div class="empty-state"><i class="bi bi-hourglass-split"></i> Loading...</div>';

        const formData = new FormData();
        formData.append('action', 'get_prepared_customers');
        formData.append('period_id', selectedPeriodId);
        if (villageCode) formData.append('village_code', villageCode);

        fetch('?page=prepare-billing', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                currentPeriodData = data;

                // Update stats
                document.getElementById('stat-total').textContent = data.stats.total || 0;
                document.getElementById('stat-active').textContent = data.stats.active || 0;
                document.getElementById('stat-pending').textContent = data.stats.pending || 0;
                document.getElementById('stat-encoded').textContent = data.stats.encoded || 0;
                document.getElementById('stats-row').style.display = 'flex';

                // Update village filter
                if (!villageCode) {
                    villageFilter.innerHTML = '<option value="">All Villages</option>';
                    (data.village_list || []).forEach(v => {
                        villageFilter.innerHTML += `<option value="${v.village_code}">${v.village_name} (${v.count})</option>`;
                    });
                }

                renderCustomers(data.villages);
            } else {
                document.getElementById('customers-body').innerHTML = `<div class="empty-state">${data.message}</div>`;
            }
        });
    }

    function renderCustomers(villages) {
        let html = '';
        customerDataMap = {}; // Reset map

        if (villages && villages.length > 0) {
            villages.forEach(village => {
                html += `<div class="group-row" data-village="${village.village_code}"><i class="bi bi-houses"></i> ${village.village_name} (<span class="village-count">${village.customers.length}</span>)</div>`;
                html += `<div class="village-customers" data-village="${village.village_code}">`;

                let seq = 1;
                village.customers.forEach(c => {
                    customerDataMap[c.customer_id] = c; // Store for DOM-based print
                    const isInactive = c.customer_status && c.customer_status !== 'active';
                    const rowClass = isInactive ? 'grid-row row-inactive' : 'grid-row';
                    const statusBadge = isInactive
                        ? '<span class="status-badge status-inactive">Inactive</span>'
                        : '<span class="status-badge status-active">Active</span>';
                    html += `<div class="${rowClass}" data-customer-id="${c.customer_id}" data-village="${village.village_code}">
                        <div class="drag-handle" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></div>
                        <div data-label="CIC"><strong>${c.cic}</strong></div>
                        <div data-label="Customer">${c.lastname}, ${c.firstname}</div>
                        <div data-label="Meter">${c.meter_serial_no || c.meter_serial || '-'}</div>
                        <div data-label="Prev Reading" class="right">${Math.round(parseFloat(c.previous_reading || 0))}</div>
                        <div data-label="Status" class="center">${statusBadge}</div>
                        <div data-label="Route" class="center"><input type="number" class="grid-input route-input" value="${seq}" data-id="${c.customer_id}" data-original="${seq}" min="1"></div>
                    </div>`;
                    seq++;
                });

                html += `</div>`;
            });
        } else {
            html = '<div class="empty-state">No customers found</div>';
        }

        document.getElementById('customers-body').innerHTML = html;
        initDragAndDrop();
        initRouteInputs();
    }

    // Smooth Drag and Drop (mouse-based, not HTML5 drag API)
    let dragState = null;

    function initDragAndDrop() {
        const handles = document.querySelectorAll('.grid-row .drag-handle');

        handles.forEach(handle => {
            handle.addEventListener('mousedown', startDrag);
        });
    }

    function startDrag(e) {
        e.preventDefault();
        const row = this.closest('.grid-row');
        const container = row.closest('.village-customers');
        const rect = row.getBoundingClientRect();

        // Get original index
        const siblings = Array.from(container.querySelectorAll('.grid-row'));
        const originalIndex = siblings.indexOf(row);

        // Create placeholder where row was
        const placeholder = document.createElement('div');
        placeholder.className = 'drag-placeholder';
        placeholder.style.height = rect.height + 'px';
        row.after(placeholder);

        // Style the dragged row - position fixed so it follows cursor
        row.classList.add('is-dragging');
        row.style.width = rect.width + 'px';
        row.style.left = rect.left + 'px';
        row.style.top = rect.top + 'px';
        document.body.classList.add('is-sorting');

        // Store drag state
        dragState = {
            row: row,
            container: container,
            placeholder: placeholder,
            villageCode: row.dataset.village,
            offsetY: e.clientY - rect.top,
            originalIndex: originalIndex
        };

        // Add move and end listeners
        document.addEventListener('mousemove', onDrag);
        document.addEventListener('mouseup', endDrag);
    }

    function onDrag(e) {
        if (!dragState) return;

        const { row, placeholder, container, offsetY } = dragState;

        // Move the dragged row with cursor
        row.style.top = (e.clientY - offsetY) + 'px';

        // Find which row we're hovering over by checking each row's position
        const otherRows = Array.from(container.querySelectorAll('.grid-row:not(.is-dragging):not(.drag-placeholder)'));

        for (let i = 0; i < otherRows.length; i++) {
            const targetRow = otherRows[i];
            const rect = targetRow.getBoundingClientRect();
            const midpoint = rect.top + rect.height / 2;

            // If cursor is above the midpoint of this row, insert placeholder before it
            if (e.clientY < midpoint) {
                if (targetRow.previousElementSibling !== placeholder) {
                    targetRow.before(placeholder);
                }
                return;
            }
        }

        // If we're past all rows, put placeholder at the end
        const lastRow = otherRows[otherRows.length - 1];
        if (lastRow && lastRow.nextElementSibling !== placeholder) {
            lastRow.after(placeholder);
        }
    }

    function endDrag(e) {
        if (!dragState) return;

        const { row, placeholder, villageCode, container } = dragState;

        // Remove event listeners
        document.removeEventListener('mousemove', onDrag);
        document.removeEventListener('mouseup', endDrag);

        // Get current rows order before replacing placeholder
        const rowsBefore = Array.from(container.querySelectorAll('.grid-row:not(.drag-placeholder)'));
        const oldIndex = dragState.originalIndex;

        // Move row to placeholder position
        placeholder.replaceWith(row);

        // Get new index
        const rowsAfter = Array.from(container.querySelectorAll('.grid-row'));
        const newIndex = rowsAfter.indexOf(row);

        // Clear drag styling
        row.classList.remove('is-dragging');
        row.style.width = '';
        row.style.left = '';
        row.style.top = '';
        document.body.classList.remove('is-sorting');

        // Highlight and renumber if moved
        if (newIndex !== oldIndex) {
            row.classList.add('just-moved');
            setTimeout(() => row.classList.remove('just-moved'), 500);
            renumberVillage(villageCode);
        }

        dragState = null;
    }

    // Route input - type number to reposition
    function initRouteInputs() {
        const inputs = document.querySelectorAll('.route-input');

        inputs.forEach(input => {
            input.addEventListener('change', function() {
                const row = this.closest('.grid-row');
                const villageCode = row.dataset.village;
                const container = row.parentElement;
                const allRows = Array.from(container.querySelectorAll('.grid-row'));
                const targetPos = parseInt(this.value) || 1;

                // Clamp to valid range
                const maxPos = allRows.length;
                const newPos = Math.max(1, Math.min(targetPos, maxPos));

                // Find current position
                const currentIndex = allRows.indexOf(row);
                const targetIndex = newPos - 1;

                if (currentIndex !== targetIndex && currentIndex !== -1) {
                    // Get the target row (the row we want to be at that position)
                    const targetRow = allRows[targetIndex];

                    if (targetIndex === 0) {
                        // Moving to first position - insert before first row
                        allRows[0].before(row);
                    } else if (targetIndex >= allRows.length - 1) {
                        // Moving to last position - insert after last row
                        allRows[allRows.length - 1].after(row);
                    } else if (currentIndex < targetIndex) {
                        // Moving down - insert after target
                        targetRow.after(row);
                    } else {
                        // Moving up - insert before target
                        targetRow.before(row);
                    }

                    // Add highlight animation
                    row.classList.add('just-moved');
                    setTimeout(() => row.classList.remove('just-moved'), 600);
                }

                renumberVillage(villageCode);
            });
        });
    }

    // Renumber all routes in a village after reorder
    function renumberVillage(villageCode) {
        const container = document.querySelector(`.village-customers[data-village="${villageCode}"]`);
        if (!container) return;

        const rows = container.querySelectorAll('.grid-row');
        let seq = 1;

        rows.forEach(row => {
            const input = row.querySelector('.route-input');
            if (input) {
                input.value = seq;
            }
            seq++;
        });
    }

    // Save routes
    document.getElementById('save-route-btn').onclick = function() {
        const inputs = document.querySelectorAll('.route-input');
        const sequences = Array.from(inputs)
            .filter(i => i.dataset.id && parseInt(i.value) !== parseInt(i.dataset.original))
            .map(i => ({
                customer_id: i.dataset.id,
                sequence: parseInt(i.value) || 0
            }));

        if (sequences.length === 0) {
            showNotify('No changes to save.', 'Notice');
            return;
        }

        this.disabled = true;
        this.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving...';

        const formData = new FormData();
        formData.append('action', 'update_route_sequence');
        formData.append('period_id', selectedPeriodId);
        formData.append('sequences', JSON.stringify(sequences));

        fetch('?page=prepare-billing', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            showNotify(data.message, data.success ? 'Success' : 'Error');
            if (data.success) {
                // Update data-original so next save compares against new values
                document.querySelectorAll('.route-input').forEach(i => {
                    i.dataset.original = i.value;
                });
            }
        })
        .finally(() => {
            this.disabled = false;
            this.innerHTML = '<i class="bi bi-check-circle"></i> Save Routes';
        });
    };

    // Customer data map for DOM-based print order
    let customerDataMap = {};

    // Extract Block/Lot from CIC (A1-0101-001 → Blk 1 Lot 1)
    function getBlockLot(cic) {
        if (!cic) return '';
        const parts = cic.split('-');
        if (parts.length >= 2) {
            const bl = parts[1];
            if (bl.length === 4) {
                const blk = parseInt(bl.substring(0, 2), 10);
                const lot = parseInt(bl.substring(2, 4), 10);
                return `Blk ${blk} Lot ${lot}`;
            }
        }
        return '';
    }

    // Print - reads current DOM order for accurate route sorting
    printBtn.onclick = function() {
        if (!currentPeriodData) return;

        const period = currentPeriodData.period;
        let periodDisplay = '';
        if (period.reading_start_date && period.reading_end_date) {
            const sd = new Date(period.reading_start_date);
            const ed = new Date(period.reading_end_date);
            const sdStr = sd.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            const edStr = ed.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            periodDisplay = `${sdStr} - ${edStr}`;
        } else {
            const pd = new Date(period.billing_year, period.billing_month - 1);
            periodDisplay = pd.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        }

        // Read system meter settings from modal inputs
        const mmPrev = document.getElementById('mm-prev').value.trim();
        const mmCurr = document.getElementById('mm-curr').value.trim();
        const fmPrev = document.getElementById('fm-prev').value.trim();
        const fmCurr = document.getElementById('fm-curr').value.trim();

        const mmUsed = (mmPrev !== '' && mmCurr !== '') ? (parseFloat(mmCurr) - parseFloat(mmPrev)) : '—';
        const fmUsed = (fmPrev !== '' && fmCurr !== '') ? (parseFloat(fmCurr) - parseFloat(fmPrev)) : '—';

        const systemMeterRow = `<tr style="background:#f0f0f0;font-size:10px;">
            <td colspan="3"><strong>System Meters —</strong>
                Mother: <strong>${mmPrev || '___'}</strong> → <strong>${mmCurr || '___'}</strong> (Used: ${mmUsed} m³) &nbsp;|&nbsp;
                Flow: <strong>${fmPrev || '___'}</strong> → <strong>${fmCurr || '___'}</strong> (Used: ${fmUsed} m³)
            </td>
            <td colspan="6"></td>
        </tr>`;

        let html = '';

        // Read current DOM order per village
        document.querySelectorAll('.group-row').forEach(groupRow => {
            const villageCode = groupRow.dataset.village;
            const villageContainer = document.querySelector(`.village-customers[data-village="${villageCode}"]`);
            if (!villageContainer) return;

            // Find village name from cached data
            const villageData = currentPeriodData.villages.find(v => v.village_code === villageCode);
            const villageName = villageData ? villageData.village_name : villageCode;

            // Get customers in current DOM order
            const rows = villageContainer.querySelectorAll('.grid-row');
            if (rows.length === 0) return;

            html += `<div class="print-page">
                <div class="print-header">
                    <h2>METER READING SHEET</h2>
                    <p><strong>Village:</strong> ${villageName} &nbsp;|&nbsp; <strong>Period:</strong> ${periodDisplay} &nbsp;|&nbsp; <strong>Count:</strong> ${rows.length}</p>
                    <p style="margin-top:4px;"><strong>Meter Reader:</strong> _____________________________ &nbsp;|&nbsp; <strong>Date Read:</strong> _____________</p>
                </div>
                <table class="print-table">
                    <thead>
                        ${systemMeterRow}
                        <tr>
                            <th style="width:110px;">CIC</th>
                            <th style="width:80px;">Block/Lot</th>
                            <th>Customer Name</th>
                            <th style="width:90px;">Meter Serial</th>
                            <th style="width:50px;">Prev</th>
                            <th style="width:55px;">Current</th>
                            <th style="width:60px;">Notes</th>
                            <th style="width:65px;">Reader Sig.</th>
                            <th style="width:30px;">Seq</th>
                        </tr>
                    </thead>
                    <tbody>`;

            rows.forEach((row, i) => {
                const customerId = row.dataset.customerId;
                const c = customerDataMap[customerId];
                if (!c) return;
                const isInactive = c.customer_status && c.customer_status !== 'active';
                const rowStyle = isInactive ? 'background:#f5f5f5;color:#666;' : '';
                const nameNote = isInactive ? ' (INACTIVE)' : '';
                const blockLot = getBlockLot(c.cic);

                html += `<tr style="${rowStyle}">
                    <td>${c.cic}</td>
                    <td>${blockLot}</td>
                    <td>${c.lastname}, ${c.firstname}${nameNote}</td>
                    <td>${c.meter_serial_no || c.meter_serial || ''}</td>
                    <td style="text-align:right;">${Math.round(parseFloat(c.previous_reading || 0))}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td style="text-align:center;">${i + 1}</td>
                </tr>`;
            });

            html += '</tbody></table></div>';
        });

        if (!html) {
            showNotify('No customers to print. Please select a billing period first.', 'Notice');
            return;
        }

        document.getElementById('print-content').innerHTML = html;
        document.getElementById('print-modal').style.display = 'flex';
    };
});

function closePrintModal() {
    document.getElementById('print-modal').style.display = 'none';
}

function doPrint() {
    const content = document.getElementById('print-content').innerHTML;
    const win = window.open('', '_blank');
    win.document.write(`<html><head><title>Reading Sheet</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .print-page { page-break-after: always; }
            .print-page:last-child { page-break-after: avoid; }
            .print-header { text-align: center; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 2px solid #000; }
            .print-header h2 { margin: 0 0 4px 0; font-size: 14px; }
            .print-header p { margin: 2px 0; font-size: 11px; }
            .print-table { width: 100%; border-collapse: collapse; font-size: 11px; }
            .print-table th, .print-table td { border: 1px solid #000; padding: 3px 5px; }
            .print-table th { background: #eee; }
            .print-table td { height: 22px; }
        </style>
    </head><body>${content}</body></html>`);
    win.document.close();
    win.print();
}
</script>
