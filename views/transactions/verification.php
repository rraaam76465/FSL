<div class="dashboard-welcome">
    <h1 class="dashboard-title">Verification</h1>
    <p class="dashboard-subtitle">Review and approve meter readings before bill generation</p>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-error">
        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<?php if (empty($billingPeriods)): ?>
<div class="card">
    <div class="placeholder-content">
        <i class="bi bi-clipboard-x placeholder-icon"></i>
        <h2 class="placeholder-title">No Readings to Verify</h2>
        <p class="placeholder-text">Enter meter readings first before verification.</p>
        <div class="placeholder-actions">
            <a href="?page=encoding" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Go to Encoding
            </a>
        </div>
    </div>
</div>
<?php else: ?>

<!-- Period Selection & Stats -->
<div class="card">
    <div class="table-header">
        <h2>Billing Period</h2>
        <div class="header-actions">
            <select id="period-select" class="form-control">
                <?php foreach ($billingPeriods as $period):
                    $periodDate = DateTime::createFromFormat('Y-m', $period['period_code']);
                    $periodDisplay = $periodDate ? $periodDate->format('F Y') : $period['period_code'];
                ?>
                    <option value="<?= $period['id'] ?>"
                            <?= $period['id'] == $selectedPeriodId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($periodDisplay) ?>
                        (<?= $period['pending_count'] ?> pending / <?= $period['verified_count'] ?> verified)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="billing-stats-grid" id="verification-stats">
    <div class="stat-card">
        <div class="stat-number" id="stat-total">-</div>
        <div class="stat-label">Total Readings</div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-number" id="stat-pending">-</div>
        <div class="stat-label">Pending Review</div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-number" id="stat-verified">-</div>
        <div class="stat-label">Verified</div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-number" id="stat-unusual">-</div>
        <div class="stat-label">Unusual (Needs Review)</div>
    </div>
</div>

<!-- Filters & Actions -->
<div class="card">
    <div class="table-header">
        <h2>Readings for Review</h2>
        <div class="header-actions">
            <select id="village-filter" class="form-control">
                <option value="">All Villages</option>
            </select>
            <select id="status-filter" class="form-control">
                <option value="pending">Pending Review</option>
                <option value="unusual">Unusual Only</option>
                <option value="verified">Verified</option>
                <option value="on_hold">On Hold</option>
                <option value="all">All Readings</option>
            </select>
        </div>
    </div>

    <div class="verification-actions">
        <button class="btn btn-success" id="bulk-approve-normal">
            <i class="bi bi-check-all"></i> Approve All Normal
        </button>
        <button class="btn btn-warning" id="bulk-unapprove">
            <i class="bi bi-arrow-counterclockwise"></i> Unapprove All
        </button>
        <button class="btn btn-primary" id="approve-selected" disabled>
            <i class="bi bi-check-circle"></i> Approve Selected (<span id="selected-count">0</span>)
        </button>
        <button class="btn btn-primary" id="finalize-btn">
            <i class="bi bi-arrow-right-circle"></i> Finalize & Proceed to Billing
        </button>
    </div>

    <div class="panel" id="readings-panel">
        <div class="grid-header verification-grid">
            <div><input type="checkbox" id="select-all"></div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div class="right">Previous</div>
            <div class="right">Current</div>
            <div class="right">Cu. M. Used</div>
            <div class="right">Avg</div>
            <div class="center">Status</div>
            <div>Actions</div>
        </div>
        <div class="grid-body" id="readings-body">
            <div class="empty-state"><i class="bi bi-hourglass-split"></i> Loading...</div>
        </div>
    </div>
</div>

<!-- Village Progress -->
<div class="card">
    <div class="table-header">
        <h2>Progress by Village</h2>
    </div>
    <div class="panel" id="village-progress-panel">
        <div class="grid-header village-progress-grid">
            <div>Village</div>
            <div>Total</div>
            <div>Pending</div>
            <div>Unusual</div>
            <div>Verified</div>
            <div>Progress</div>
        </div>
        <div class="grid-body" id="village-progress-body">
            <div class="empty-state"><i class="bi bi-hourglass-split"></i> Loading...</div>
        </div>
    </div>
</div>

<!-- On Hold Modal -->
<div id="reject-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Place Reading On Hold</h3>
            <button class="modal-close" id="close-reject-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p id="reject-customer-info"></p>
            <div class="form-group">
                <label>Reason for Hold (required):</label>
                <textarea id="reject-reason" class="form-control" rows="3"
                          placeholder="Enter reason for placing on hold..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-warning" id="confirm-reject">
                <i class="bi bi-pause-circle"></i> Place On Hold
            </button>
            <button class="btn btn-secondary" id="cancel-reject">Cancel</button>
        </div>
    </div>
</div>

<!-- Reading Details Modal -->
<div id="details-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Reading Details</h3>
            <button class="modal-close" id="close-details-modal">&times;</button>
        </div>
        <div class="modal-body" id="details-content">
            <!-- Content populated by JS -->
        </div>
        <div class="modal-footer">
            <button class="btn btn-success" id="modal-approve">
                <i class="bi bi-check-circle"></i> Approve
            </button>
            <button class="btn btn-warning" id="modal-reject">
                <i class="bi bi-pause-circle"></i> On Hold
            </button>
            <button class="btn btn-secondary" id="modal-reenter" style="display: none;">
                <i class="bi bi-arrow-counterclockwise"></i> Re-enter Reading
            </button>
            <button class="btn btn-secondary" id="close-details-btn">Close</button>
        </div>
    </div>
</div>

<!-- Notification Modal -->
<div id="notification-modal" class="modal" style="display: none;">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3 id="notification-title">Notification</h3>
            <button class="modal-close" id="close-notification-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p id="notification-message"></p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" id="notification-ok">OK</button>
        </div>
    </div>
</div>

<!-- Confirm Modal -->
<div id="confirm-modal" class="modal" style="display: none;">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3 id="confirm-title">Confirm</h3>
            <button class="modal-close" id="close-confirm-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p id="confirm-message"></p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" id="confirm-yes">Yes</button>
            <button class="btn btn-secondary" id="confirm-no">No</button>
        </div>
    </div>
</div>

<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let selectedPeriodId = document.getElementById('period-select')?.value || '';
    let readingsData = [];
    let pendingRejectId = null;
    let currentDetailReading = null;
    let confirmCallback = null;

    // Custom notification modal (replaces alert)
    function showNotification(message, title = 'Notification') {
        document.getElementById('notification-title').textContent = title;
        document.getElementById('notification-message').textContent = message;
        document.getElementById('notification-modal').style.display = 'flex';
    }

    // Custom confirm modal (replaces confirm)
    function showConfirm(message, callback, title = 'Confirm') {
        document.getElementById('confirm-title').textContent = title;
        document.getElementById('confirm-message').textContent = message;
        confirmCallback = callback;
        document.getElementById('confirm-modal').style.display = 'flex';
    }

    // Notification modal handlers
    document.getElementById('notification-ok')?.addEventListener('click', function() {
        document.getElementById('notification-modal').style.display = 'none';
    });
    document.getElementById('close-notification-modal')?.addEventListener('click', function() {
        document.getElementById('notification-modal').style.display = 'none';
    });

    // Confirm modal handlers
    document.getElementById('confirm-yes')?.addEventListener('click', function() {
        document.getElementById('confirm-modal').style.display = 'none';
        if (confirmCallback) confirmCallback();
    });
    document.getElementById('confirm-no')?.addEventListener('click', function() {
        document.getElementById('confirm-modal').style.display = 'none';
    });
    document.getElementById('close-confirm-modal')?.addEventListener('click', function() {
        document.getElementById('confirm-modal').style.display = 'none';
    });

    // Simplify unusual reason messages
    function formatUnusualReason(reason) {
        if (!reason) return 'N/A';
        if (reason.includes('Very high consumption')) return 'Very high consumption';
        if (reason.includes('higher than')) {
            const match = reason.match(/(\d+)% higher/);
            return match ? `${match[1]}% above average` : 'Above average consumption';
        }
        return reason;
    }

    // Initial load
    if (selectedPeriodId) {
        loadStats();
        loadReadings();
    }

    // Period change
    document.getElementById('period-select')?.addEventListener('change', function() {
        selectedPeriodId = this.value;
        loadStats();
        loadReadings();
    });

    // Filter changes
    document.getElementById('village-filter')?.addEventListener('change', loadReadings);
    document.getElementById('status-filter')?.addEventListener('change', loadReadings);

    function loadStats() {
        const formData = new FormData();
        formData.append('action', 'get_verification_stats');
        formData.append('period_id', selectedPeriodId);

        fetch('?page=verification', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('stat-total').textContent = data.stats.total_readings || 0;
                document.getElementById('stat-pending').textContent = data.stats.pending_review || 0;
                document.getElementById('stat-verified').textContent = data.stats.verified || 0;
                document.getElementById('stat-unusual').textContent = data.stats.unusual || 0;

                // Update village filter
                const villageFilter = document.getElementById('village-filter');
                villageFilter.innerHTML = '<option value="">All Villages</option>';
                data.villages.forEach(v => {
                    villageFilter.innerHTML += `
                        <option value="${v.village_code}">
                            ${v.village_code} - ${v.village_name} (${v.pending} pending)
                        </option>
                    `;
                });

                // Update village progress grid
                const progressBody = document.getElementById('village-progress-body');
                progressBody.innerHTML = data.villages.map(v => {
                    const progress = v.total > 0 ? Math.round((v.verified / v.total) * 100) : 0;
                    return `
                        <div class="grid-row village-progress-grid">
                            <div data-label="Village"><strong>${v.village_code}</strong> - ${v.village_name}</div>
                            <div data-label="Total">${v.total}</div>
                            <div data-label="Pending">${v.pending}</div>
                            <div data-label="Unusual">${v.unusual}</div>
                            <div data-label="Verified">${v.verified}</div>
                            <div data-label="Progress">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: ${progress}%"></div>
                                </div>
                                <div class="progress-text">${progress}%</div>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        });
    }

    function loadReadings() {
        const gridBody = document.getElementById('readings-body');
        gridBody.innerHTML = '<div class="empty-state"><i class="bi bi-hourglass-split"></i> Loading...</div>';

        const formData = new FormData();
        formData.append('action', 'get_readings_for_review');
        formData.append('period_id', selectedPeriodId);
        formData.append('filter', document.getElementById('status-filter').value);
        formData.append('village_code', document.getElementById('village-filter').value);

        fetch('?page=verification', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                readingsData = data.readings;

                if (data.readings.length === 0) {
                    gridBody.innerHTML = '<div class="empty-state">No readings found</div>';
                    return;
                }

                gridBody.innerHTML = data.readings.map((r, idx) => {
                    const avgDisplay = r.avg_consumption > 0 ? parseFloat(r.avg_consumption).toFixed(1) : '-';
                    // Treat empty/null status as 'pending'
                    let status = (r.status || '').toLowerCase().trim();
                    if (status === '') status = 'pending';

                    let statusBadge = '';
                    switch(status) {
                        case 'pending':
                            statusBadge = r.is_unusual
                                ? `<span class="status-badge status-error" title="${formatUnusualReason(r.unusual_reason)}">Unusual</span>`
                                : '<span class="status-badge status-warning">Pending</span>';
                            break;
                        case 'verified':
                            statusBadge = '<span class="status-badge status-success">Verified</span>';
                            break;
                        case 'on_hold':
                        case 'rejected':
                            statusBadge = '<span class="status-badge status-warning">On Hold</span>';
                            break;
                    }

                    return `
                        <div class="grid-row verification-grid ${r.is_unusual ? 'unusual-row' : ''}" data-index="${idx}">
                            <div data-label="">
                                ${status === 'pending' ?
                                    `<input type="checkbox" class="reading-checkbox" data-id="${r.id}">` : ''}
                            </div>
                            <div data-label="CIC"><strong>${r.cic}</strong></div>
                            <div data-label="Customer">${r.lastname}, ${r.firstname}</div>
                            <div data-label="Village">${r.village_code}</div>
                            <div data-label="Previous" class="right mono">${Math.round(parseFloat(r.previous_reading))}</div>
                            <div data-label="Current" class="right mono">${Math.round(parseFloat(r.current_reading))}</div>
                            <div data-label="Cu. M. Used" class="right mono"><strong>${Math.round(parseFloat(r.consumption))}</strong></div>
                            <div data-label="Avg" class="right mono">${avgDisplay}</div>
                            <div data-label="Status" class="center">${statusBadge}</div>
                            <div data-label="Actions">
                                <div class="action-buttons">
                                    <button class="action-btn view-btn" data-index="${idx}" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    ${status === 'pending' ? `
                                        <button class="action-btn approve-btn" data-id="${r.id}" title="Approve">
                                            <i class="bi bi-check"></i>
                                        </button>
                                        <button class="action-btn reject-btn" data-id="${r.id}" data-cic="${r.cic}" title="Place On Hold">
                                            <i class="bi bi-pause-circle"></i>
                                        </button>
                                    ` : ''}
                                    ${(status === 'on_hold' || status === 'rejected') ? `
                                        <button class="action-btn approve-btn" data-id="${r.id}" title="Approve">
                                            <i class="bi bi-check"></i>
                                        </button>
                                        <button class="action-btn reenter-btn" data-id="${r.id}" title="Re-enter Reading">
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                        </button>
                                    ` : ''}
                                    ${status === 'verified' ? `
                                        <button class="action-btn unapprove-btn" data-id="${r.id}" title="Unapprove">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');

                // Add event listeners
                gridBody.querySelectorAll('.reading-checkbox').forEach(cb => {
                    cb.addEventListener('change', updateSelectedCount);
                });
                gridBody.querySelectorAll('.approve-btn').forEach(btn => {
                    btn.addEventListener('click', () => approveReading(btn.dataset.id));
                });
                gridBody.querySelectorAll('.reject-btn').forEach(btn => {
                    btn.addEventListener('click', () => showRejectModal(btn.dataset.id, btn.dataset.cic));
                });
                gridBody.querySelectorAll('.view-btn').forEach(btn => {
                    btn.addEventListener('click', () => showDetails(parseInt(btn.dataset.index)));
                });
                gridBody.querySelectorAll('.reenter-btn').forEach(btn => {
                    btn.addEventListener('click', () => reenterReading(btn.dataset.id));
                });
                gridBody.querySelectorAll('.unapprove-btn').forEach(btn => {
                    btn.addEventListener('click', () => unapproveReading(btn.dataset.id));
                });
            }
        });
    }

    // Select all checkbox
    document.getElementById('select-all')?.addEventListener('change', function() {
        document.querySelectorAll('.reading-checkbox').forEach(cb => {
            cb.checked = this.checked;
        });
        updateSelectedCount();
    });

    function updateSelectedCount() {
        const checked = document.querySelectorAll('.reading-checkbox:checked');
        document.getElementById('selected-count').textContent = checked.length;
        document.getElementById('approve-selected').disabled = checked.length === 0;
    }

    // Re-enter on-hold reading
    function reenterReading(readingId) {
        showConfirm('Re-open this reading for re-entry? The reader will need to enter a new reading.', function() {
            const formData = new FormData();
            formData.append('action', 'reenter_reading');
            formData.append('reading_id', readingId);

            fetch('?page=verification', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'Success');
                    loadStats();
                    loadReadings();
                } else {
                    showNotification(data.message, 'Error');
                }
            });
        });
    }

    // Unapprove single reading
    function unapproveReading(readingId) {
        showConfirm('Unapprove this reading? It will go back to pending status.', function() {
            const formData = new FormData();
            formData.append('action', 'unapprove_reading');
            formData.append('reading_id', readingId);

            fetch('?page=verification', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    loadStats();
                    loadReadings();
                } else {
                    showNotification(data.message, 'Error');
                }
            });
        });
    }

    // Approve single reading
    function approveReading(readingId) {
        const formData = new FormData();
        formData.append('action', 'approve_reading');
        formData.append('reading_id', readingId);

        fetch('?page=verification', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                loadStats();
                loadReadings();
            } else {
                showNotification(data.message, 'Error');
            }
        });
    }

    // Approve selected
    document.getElementById('approve-selected')?.addEventListener('click', function() {
        const checked = document.querySelectorAll('.reading-checkbox:checked');
        const ids = Array.from(checked).map(cb => cb.dataset.id);
        const btn = this;

        showConfirm(`Approve ${ids.length} readings?`, function() {
            const formData = new FormData();
            formData.append('action', 'bulk_approve');
            formData.append('reading_ids', JSON.stringify(ids));

            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Approving...';

            fetch('?page=verification', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                showNotification(data.message, data.success ? 'Success' : 'Error');
                if (data.success) {
                    loadStats();
                    loadReadings();
                }
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-circle"></i> Approve Selected (<span id="selected-count">0</span>)';
            });
        });
    });

    // Bulk approve normal readings
    document.getElementById('bulk-approve-normal')?.addEventListener('click', function() {
        const btn = this;

        showConfirm('Approve all normal (non-unusual) pending readings?', function() {
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Approving...';

            const formData = new FormData();
            formData.append('action', 'bulk_approve_normal');
            formData.append('period_id', selectedPeriodId);
            formData.append('village_code', document.getElementById('village-filter').value);

            fetch('?page=verification', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                showNotification(data.message, data.success ? 'Success' : 'Error');
                if (data.success) {
                    loadStats();
                    loadReadings();
                }
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-all"></i> Approve All Normal';
            });
        });
    });

    // Bulk unapprove all verified readings
    document.getElementById('bulk-unapprove')?.addEventListener('click', function() {
        const btn = this;

        showConfirm('Unapprove all verified readings? They will go back to pending status.', function() {
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Unapproving...';

            const formData = new FormData();
            formData.append('action', 'bulk_unapprove');
            formData.append('period_id', selectedPeriodId);
            formData.append('village_code', document.getElementById('village-filter').value);

            fetch('?page=verification', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                showNotification(data.message, data.success ? 'Success' : 'Error');
                if (data.success) {
                    loadStats();
                    loadReadings();
                }
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-arrow-counterclockwise"></i> Unapprove All';
            });
        });
    });

    // On Hold modal
    function showRejectModal(readingId, cic) {
        pendingRejectId = readingId;
        document.getElementById('reject-customer-info').textContent = `Placing on hold reading for: ${cic}`;
        document.getElementById('reject-reason').value = '';
        document.getElementById('reject-modal').style.display = 'flex';
    }

    document.getElementById('confirm-reject')?.addEventListener('click', function() {
        const reason = document.getElementById('reject-reason').value.trim();
        if (!reason) {
            showNotification('Please enter a rejection reason', 'Required');
            return;
        }

        const formData = new FormData();
        formData.append('action', 'onhold_reading');
        formData.append('reading_id', pendingRejectId);
        formData.append('reason', reason);

        fetch('?page=verification', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('reject-modal').style.display = 'none';
                loadStats();
                loadReadings();
            } else {
                showNotification(data.message, 'Error');
            }
        });
    });

    document.getElementById('cancel-reject')?.addEventListener('click', function() {
        document.getElementById('reject-modal').style.display = 'none';
    });
    document.getElementById('close-reject-modal')?.addEventListener('click', function() {
        document.getElementById('reject-modal').style.display = 'none';
    });

    // Details modal
    function showDetails(index) {
        const r = readingsData[index];
        currentDetailReading = r;

        const avgDisplay = r.avg_consumption > 0 ? parseFloat(r.avg_consumption).toFixed(1) + ' m³' : 'N/A';

        document.getElementById('details-content').innerHTML = `
            <div class="detail-grid">
                <div class="detail-row">
                    <span class="detail-label">CIC:</span>
                    <span class="detail-value"><strong>${r.cic}</strong></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Customer:</span>
                    <span class="detail-value">${r.lastname}, ${r.firstname}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Village:</span>
                    <span class="detail-value">${r.village_code} - ${r.village_name || ''}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Meter #:</span>
                    <span class="detail-value">${r.meter_serial_no || 'N/A'}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Previous Reading:</span>
                    <span class="detail-value">${Math.round(parseFloat(r.previous_reading))}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Current Reading:</span>
                    <span class="detail-value">${Math.round(parseFloat(r.current_reading))}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Cu. M. Used:</span>
                    <span class="detail-value"><strong>${Math.round(parseFloat(r.consumption))} m³</strong></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">6-Month Average:</span>
                    <span class="detail-value">${avgDisplay}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Reading Date:</span>
                    <span class="detail-value">${r.reading_date || 'N/A'}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Entered By:</span>
                    <span class="detail-value">${r.entered_by_name || 'N/A'}</span>
                </div>
                ${r.is_unusual ? `
                    <div class="detail-row unusual-info">
                        <span class="detail-label">Unusual Reason:</span>
                        <span class="detail-value">${formatUnusualReason(r.unusual_reason)}</span>
                    </div>
                ` : ''}
                ${r.notes ? `
                    <div class="detail-row">
                        <span class="detail-label">Notes:</span>
                        <span class="detail-value">${r.notes}</span>
                    </div>
                ` : ''}
                ${(r.status === 'on_hold' || r.status === 'rejected') ? `
                    <div class="detail-row rejection-info">
                        <span class="detail-label">⏸ On Hold Reason:</span>
                        <span class="detail-value">${r.rejection_reason || 'N/A'}</span>
                    </div>
                ` : ''}
            </div>
        `;

        // Show/hide action buttons based on status
        const isPending = r.status === 'pending' || !r.status;
        const isOnHold = r.status === 'on_hold' || r.status === 'rejected';
        document.getElementById('modal-approve').style.display = (isPending || isOnHold) ? 'inline-flex' : 'none';
        document.getElementById('modal-reject').style.display = isPending ? 'inline-flex' : 'none';
        document.getElementById('modal-reenter').style.display = isOnHold ? 'inline-flex' : 'none';

        document.getElementById('details-modal').style.display = 'flex';
    }

    document.getElementById('modal-approve')?.addEventListener('click', function() {
        if (currentDetailReading) {
            approveReading(currentDetailReading.id);
            document.getElementById('details-modal').style.display = 'none';
        }
    });

    document.getElementById('modal-reject')?.addEventListener('click', function() {
        if (currentDetailReading) {
            document.getElementById('details-modal').style.display = 'none';
            showRejectModal(currentDetailReading.id, currentDetailReading.cic);
        }
    });

    document.getElementById('modal-reenter')?.addEventListener('click', function() {
        if (currentDetailReading) {
            document.getElementById('details-modal').style.display = 'none';
            reenterReading(currentDetailReading.id);
        }
    });

    document.getElementById('close-details-modal')?.addEventListener('click', function() {
        document.getElementById('details-modal').style.display = 'none';
    });
    document.getElementById('close-details-btn')?.addEventListener('click', function() {
        document.getElementById('details-modal').style.display = 'none';
    });

    // Finalize verification
    document.getElementById('finalize-btn')?.addEventListener('click', function() {
        finalizeVerification(false);
    });

    function finalizeVerification(force = false) {
        const btn = document.getElementById('finalize-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Finalizing...';

        const formData = new FormData();
        formData.append('action', 'finalize_verification');
        formData.append('period_id', selectedPeriodId);
        if (force) {
            formData.append('force', '1');
        }

        fetch('?page=verification', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.needs_confirmation) {
                // There are skipped/rejected - ask for confirmation
                showConfirm(data.message, function() {
                    // Retry with force=true
                    finalizeVerification(true);
                }, 'Warning');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-arrow-right-circle"></i> Finalize & Proceed to Billing';
            } else if (data.success) {
                showNotification(data.message, 'Success');
                setTimeout(() => {
                    window.location.href = '?page=billing&period_id=' + selectedPeriodId;
                }, 1500);
            } else {
                showNotification(data.message || 'Error finalizing verification', 'Error');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-arrow-right-circle"></i> Finalize & Proceed to Billing';
            }
        })
        .catch(err => {
            console.error(err);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-right-circle"></i> Finalize & Proceed to Billing';
        });
    }
});
</script>

<style>
/* Verification Grid */
.verification-grid {
    grid-template-columns: 40px 110px 1fr 80px 70px 70px 70px 60px 90px 100px;
    gap: 8px;
}

#readings-panel .grid-body {
    max-height: 400px;
}

/* Village Progress Grid */
.village-progress-grid {
    grid-template-columns: 1fr 70px 70px 70px 70px 130px;
    gap: 12px;
}

#village-progress-panel .grid-body {
    max-height: 300px;
}

.unusual-row {
    background: #fef2f2 !important;
}

.progress-bar {
    height: 8px;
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
    .verification-grid,
    .village-progress-grid {
        display: none;
    }
    #readings-panel .grid-row,
    #village-progress-panel .grid-row {
        display: grid;
        grid-template-columns: 1fr;
    }
}

/* Small modal for notifications/confirms */
.modal-sm {
    max-width: 400px;
}

.modal-sm .modal-body {
    text-align: center;
    padding: 24px;
}

.modal-sm .modal-body p {
    margin: 0;
    font-size: 15px;
    color: #374151;
}

.modal-sm .modal-footer {
    justify-content: center;
    gap: 12px;
}
</style>
