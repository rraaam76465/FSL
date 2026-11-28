<div class="dashboard-welcome">
    <h1 class="dashboard-title">Log History</h1>
    <p class="dashboard-subtitle">System activity audit trail and activity logs</p>
</div>

<div id="lh-toast" class="notification-toast" style="display:none;">
    <i class="bi notification-icon"></i>
    <span id="lh-toast-msg"></span>
    <button class="notification-close" onclick="document.getElementById('lh-toast').style.display='none'">&times;</button>
</div>

<!-- Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Filter Logs</h3>
    </div>
    <form id="filter-form" class="report-filters">
        <div class="form-group">
            <label for="date-from">Date From</label>
            <input type="date" id="date-from" name="date_from" class="form-control" value="<?= date('Y-m-d', strtotime('-7 days')) ?>">
        </div>
        <div class="form-group">
            <label for="date-to">Date To</label>
            <input type="date" id="date-to" name="date_to" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label for="user-id">User</label>
            <select id="user-id" name="user_id" class="form-control">
                <option value="">All Users</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['full_name']) ?> (<?= htmlspecialchars($u['username']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="entity-type">Entity Type</label>
            <select id="entity-type" name="entity_type" class="form-control">
                <option value="">All Types</option>
                <option value="customer">Customer</option>
                <option value="bill">Bill</option>
                <option value="payment">Payment</option>
                <option value="user">User</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="job_order">Job Order</option>
            </select>
        </div>
        <div class="form-group">
            <label for="action-filter">Action</label>
            <select id="action-filter" name="action_filter" class="form-control">
                <option value="">All Actions</option>
                <optgroup label="Standard">
                    <option value="login">Login</option>
                    <option value="create">Create</option>
                    <option value="created">Created</option>
                    <option value="update">Update</option>
                    <option value="delete">Delete</option>
                    <option value="cancel">Cancel</option>
                    <option value="paid">Payment Processed</option>
                    <option value="billing_generated">Billing Generated</option>
                </optgroup>
                <optgroup label="Account">
                    <option value="disconnected">Disconnected</option>
                    <option value="reconnected">Reconnected</option>
                    <option value="hold">Put On Hold</option>
                    <option value="lift_hold">Lift Hold</option>
                </optgroup>
                <optgroup label="Job Orders">
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                    <option value="closed">Closed</option>
                    <option value="cancelled">Cancelled</option>
                </optgroup>
                <optgroup label="Bank Transfers">
                    <option value="bank_transfer_submitted">BT Submitted</option>
                    <option value="bank_transfer_verified">BT Verified</option>
                    <option value="bank_transfer_rejected">BT Rejected</option>
                </optgroup>
            </select>
        </div>
        <div class="filter-actions">
            <button type="button" class="btn btn-secondary" id="clear-btn">
                <i class="bi bi-x-circle"></i> Clear
            </button>
        </div>
    </form>
</div>

<!-- Stats -->
<div class="stats-grid" id="stats-section">
    <div class="stat-card">
        <div class="stat-number primary" id="stat-total">0</div>
        <div class="stat-label">Total Logs</div>
    </div>
    <div class="stat-card">
        <div class="stat-number success" id="stat-creates">0</div>
        <div class="stat-label">Creates</div>
    </div>
    <div class="stat-card">
        <div class="stat-number warning" id="stat-updates">0</div>
        <div class="stat-label">Updates</div>
    </div>
    <div class="stat-card">
        <div class="stat-number danger" id="stat-cancels">0</div>
        <div class="stat-label">Cancellations</div>
    </div>
</div>

<!-- Log Table -->
<div class="card" style="margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-journal-text"></i> Activity Logs</h3>
        <span class="result-count" id="result-count"></span>
    </div>
    <div class="panel">
        <div class="grid-header logs-grid">
            <div>Timestamp</div>
            <div>User</div>
            <div>Action</div>
            <div>Entity</div>
            <div>Description</div>
            <div>IP Address</div>
        </div>
        <div class="grid-body" id="logs-body">
            <!-- Populated by JavaScript -->
        </div>
    </div>
    <div id="lh-pagination" class="lh-pagination" style="display:none;">
        <button id="lh-prev" class="btn btn-secondary btn-sm" disabled>
            <i class="bi bi-chevron-left"></i> Prev
        </button>
        <span id="lh-page-info"></span>
        <button id="lh-next" class="btn btn-secondary btn-sm" disabled>
            Next <i class="bi bi-chevron-right"></i>
        </button>
    </div>
</div>

<style>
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

.stat-number.primary { color: #3b82f6; }
.stat-number.success { color: #059669; }
.stat-number.warning { color: #f59e0b; }
.stat-number.danger { color: #dc3545; }

.stat-label {
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

.logs-grid {
    grid-template-columns: 180px 160px 130px 90px 1fr 120px;
}

.lh-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    padding: 0.75rem 1rem;
    border-top: 1px solid var(--border);
    font-size: 0.875rem;
    color: var(--muted);
}

.action-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.action-badge.create,
.action-badge.created { background: #dcfce7; color: #166534; }
.action-badge.update { background: #dbeafe; color: #1d4ed8; }
.action-badge.delete { background: #fee2e2; color: #991b1b; }
.action-badge.cancel,
.action-badge.cancelled { background: #fef3c7; color: #92400e; }
.action-badge.login { background: #f3e8ff; color: #7c3aed; }
.action-badge.disconnected { background: #fee2e2; color: #7f1d1d; }
.action-badge.reconnected { background: #dcfce7; color: #14532d; }
.action-badge.hold { background: #fef3c7; color: #78350f; }
.action-badge.lift_hold { background: #d1fae5; color: #065f46; }
.action-badge.in_progress { background: #dbeafe; color: #1e40af; }
.action-badge.completed { background: #d1fae5; color: #064e3b; }
.action-badge.closed { background: #e5e7eb; color: #374151; }
.action-badge.bank_transfer_submitted { background: #ede9fe; color: #5b21b6; }
.action-badge.bank_transfer_verified { background: #d1fae5; color: #065f46; }
.action-badge.bank_transfer_rejected { background: #fee2e2; color: #991b1b; }
.action-badge.paid { background: #dcfce7; color: #14532d; }
.action-badge.billing_generated { background: #dbeafe; color: #1e3a5f; }

.entity-badge {
    display: inline-block;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.75rem;
    background: #f3f4f6;
    color: #374151;
}

.result-count {
    font-size: 0.85rem;
    color: #64748b;
}

.log-description {
    font-size: 0.9rem;
    color: #374151;
}

.ip-address {
    font-family: monospace;
    font-size: 0.85rem;
    color: #6b7280;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .logs-grid {
        display: none;
    }

    .grid-row {
        grid-template-columns: 1fr;
        gap: 8px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filter-form');
    let currentPage = 1;

    loadLogs();

    ['date-from', 'date-to', 'user-id', 'entity-type', 'action-filter'].forEach(id => {
        document.getElementById(id).addEventListener('change', function() {
            currentPage = 1;
            loadLogs();
        });
    });

    document.getElementById('clear-btn').addEventListener('click', function() {
        const today = new Date();
        const sevenDaysAgo = new Date(today);
        sevenDaysAgo.setDate(today.getDate() - 7);
        document.getElementById('date-from').value = sevenDaysAgo.toISOString().slice(0, 10);
        document.getElementById('date-to').value = today.toISOString().slice(0, 10);
        document.getElementById('user-id').value = '';
        document.getElementById('entity-type').value = '';
        document.getElementById('action-filter').value = '';
        currentPage = 1;
        loadLogs();
    });

    document.getElementById('lh-prev').addEventListener('click', function() {
        if (currentPage > 1) { currentPage--; loadLogs(); }
    });
    document.getElementById('lh-next').addEventListener('click', function() {
        currentPage++; loadLogs();
    });

    function loadLogs() {
        const formData = new FormData(filterForm);
        formData.append('action', 'get_logs');
        formData.append('page', currentPage);

        fetch('?page=log-history', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayLogs(data.logs, data.stats, data.pagination);
            } else {
                showLhNotif(data.message || 'Failed to load logs', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showLhNotif('Failed to load logs', 'error');
        });
    }

    function displayLogs(logs, stats, pagination) {
        // Update stats
        document.getElementById('stat-total').textContent = stats.total_logs;
        document.getElementById('stat-creates').textContent = stats.action_breakdown['create'] || 0;
        document.getElementById('stat-updates').textContent = stats.action_breakdown['update'] || 0;
        document.getElementById('stat-cancels').textContent = (stats.action_breakdown['cancel'] || 0) + (stats.action_breakdown['delete'] || 0);

        // Update result count
        const start = pagination ? (pagination.current_page - 1) * pagination.per_page + 1 : 1;
        const end = pagination ? Math.min(start + logs.length - 1, pagination.total_filtered) : logs.length;
        const total = pagination ? pagination.total_filtered : logs.length;
        document.getElementById('result-count').textContent = total > 0
            ? `${start}–${end} of ${total} entries`
            : '0 entries';

        // Display logs
        const body = document.getElementById('logs-body');

        if (logs.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-journal-x"></i><p>No activity logs found</p></div>';
            return;
        }

        const actionLabels = {
            login: 'Login', create: 'Create', created: 'Created', update: 'Update',
            delete: 'Delete', cancel: 'Cancel', cancelled: 'Cancelled',
            paid: 'Paid', billing_generated: 'Billing',
            disconnected: 'Disconnected', reconnected: 'Reconnected',
            hold: 'On Hold', lift_hold: 'Hold Lifted',
            in_progress: 'In Progress', completed: 'Completed', closed: 'Closed',
            bank_transfer_submitted: 'BT Submitted',
            bank_transfer_verified: 'BT Verified',
            bank_transfer_rejected: 'BT Rejected'
        };

        body.innerHTML = logs.map(log => {
            const timestamp = new Date(log.created_at).toLocaleString();
            const username = log.full_name || log.username || 'System';
            const actionClass = log.action || 'other';
            const actionLabel = actionLabels[log.action] || log.action;

            return `
                <div class="grid-row logs-grid">
                    <div data-label="Timestamp">${timestamp}</div>
                    <div data-label="User">${username}</div>
                    <div data-label="Action"><span class="action-badge ${actionClass}">${actionLabel}</span></div>
                    <div data-label="Entity"><span class="entity-badge">${log.entity_type}</span></div>
                    <div data-label="Description" class="log-description">${log.description}</div>
                    <div data-label="IP" class="ip-address">${log.ip_address || '-'}</div>
                </div>
            `;
        }).join('');

        // Pagination controls
        const pag = document.getElementById('lh-pagination');
        if (pagination && pagination.total_pages > 1) {
            currentPage = pagination.current_page;
            document.getElementById('lh-page-info').textContent =
                `Page ${pagination.current_page} of ${pagination.total_pages}`;
            document.getElementById('lh-prev').disabled = pagination.current_page <= 1;
            document.getElementById('lh-next').disabled = pagination.current_page >= pagination.total_pages;
            pag.style.display = 'flex';
        } else {
            pag.style.display = 'none';
        }
    }

    function showLhNotif(msg, type) {
        const toast = document.getElementById('lh-toast');
        const icon  = toast.querySelector('.notification-icon');
        toast.className = 'notification-toast ' + (type || 'info');
        icon.className  = 'bi notification-icon ' + (type === 'error' ? 'bi-exclamation-circle' : 'bi-info-circle');
        document.getElementById('lh-toast-msg').textContent = msg;
        toast.style.display = 'flex';
        setTimeout(() => { toast.style.display = 'none'; }, 4000);
    }
});
</script>
