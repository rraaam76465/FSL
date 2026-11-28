<div class="dashboard-welcome">
    <h1 class="dashboard-title">User Access Management</h1>
    <p class="dashboard-subtitle">Manage user accounts, roles, and permissions</p>
</div>

<!-- Summary Stats -->
<div class="stats-grid" id="stats-section">
    <div class="stat-card">
        <div class="stat-number primary" id="stat-total">0</div>
        <div class="stat-label">Total Users</div>
    </div>
    <div class="stat-card">
        <div class="stat-number success" id="stat-active">0</div>
        <div class="stat-label">Active</div>
    </div>
    <div class="stat-card">
        <div class="stat-number warning" id="stat-inactive">0</div>
        <div class="stat-label">Inactive</div>
    </div>
    <div class="stat-card">
        <div class="stat-number info" id="stat-admins">0</div>
        <div class="stat-label">Administrators</div>
    </div>
</div>

<!-- Add User Form -->
<div class="card" id="user-form-card" style="display: none; margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title" id="form-title"><i class="bi bi-person-plus"></i> Add New User</h3>
    </div>
    <form id="user-form" class="user-form-grid">
        <input type="hidden" id="user-id" name="user_id" value="">
        <div class="form-group">
            <label for="username">Username <span class="required">*</span></label>
            <input type="text" id="username" name="username" class="form-control" required minlength="3">
        </div>
        <div class="form-group">
            <label for="full-name">Full Name <span class="required">*</span></label>
            <input type="text" id="full-name" name="full_name" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="password" id="password-label">Password <span class="required">*</span></label>
            <div class="password-wrapper">
                <input type="password" id="password" name="password" class="form-control" minlength="6">
                <button type="button" class="password-toggle" data-target="password" tabindex="-1" aria-label="Toggle password visibility">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <small class="form-hint" id="password-hint">Minimum 6 characters</small>
        </div>
        <div class="form-group">
            <label for="role">Role <span class="required">*</span></label>
            <select id="role" name="role" class="form-control" required>
                <option value="cashier">Cashier / Teller</option>
                <option value="encoder">Encoder</option>
                <option value="technician">Field Technician</option>
                <option value="billing">Billing Staff</option>
                <option value="accounting">Accounting Staff</option>
                <option value="manager">Office Manager</option>
                <option value="admin">System Administrator</option>
            </select>
        </div>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" id="is-active" name="is_active" value="1" checked>
                Active Account
            </label>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-success" id="save-btn">
                <i class="bi bi-check-circle"></i> Save User
            </button>
            <button type="button" class="btn btn-secondary" id="cancel-btn">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </form>
</div>

<!-- Users List -->
<div class="card" style="margin-top: 1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-people"></i> User Accounts</h3>
        <button class="btn btn-primary" id="add-user-btn">
            <i class="bi bi-plus-circle"></i> Add User
        </button>
    </div>
    <div class="panel">
        <div class="grid-header users-grid">
            <div>Username</div>
            <div>Full Name</div>
            <div>Role</div>
            <div class="center">Status</div>
            <div class="center">Last Login</div>
            <div>Created</div>
            <div>Actions</div>
        </div>
        <div class="grid-body" id="users-body">
            <!-- Populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Notification Toast -->
<div id="notification-toast" class="notification-toast" style="display: none;">
    <i class="bi notification-icon"></i>
    <span id="notification-message"></span>
    <button class="notification-close" onclick="hideNotification()">&times;</button>
</div>

<!-- Confirm Modal -->
<div class="modal-overlay" id="confirm-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="bi bi-question-circle"></i> Confirm Action</h3>
        </div>
        <div style="padding: 1rem;">
            <p id="confirm-message"></p>
        </div>
        <div style="padding: 0 1rem 1rem; display:flex; gap:0.5rem; justify-content:flex-end;">
            <button class="btn btn-primary" id="confirm-yes">Yes, proceed</button>
            <button class="btn btn-secondary" id="confirm-no">Cancel</button>
        </div>
    </div>
</div>

<!-- Password Reset Modal -->
<div class="modal-overlay" id="password-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="bi bi-key"></i> Reset Password</h3>
            <button class="modal-close" id="close-password-modal">&times;</button>
        </div>
        <form id="password-reset-form">
            <input type="hidden" id="reset-user-id" name="user_id" value="">
            <div class="form-group">
                <label>Resetting password for: <strong id="reset-username"></strong></label>
            </div>
            <div class="form-group">
                <label for="new-password">New Password <span class="required">*</span></label>
                <div class="password-wrapper">
                    <input type="password" id="new-password" name="new_password" class="form-control" required minlength="6">
                    <button type="button" class="password-toggle" data-target="new-password" tabindex="-1" aria-label="Toggle password visibility">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <small class="form-hint">Minimum 6 characters</small>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check"></i> Reset Password
                </button>
                <button type="button" class="btn btn-secondary" id="cancel-reset">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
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
.stat-number.info { color: #6366f1; }

.stat-label {
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

.user-form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    padding: 1rem;
}

.user-form-grid .form-actions {
    grid-column: 1 / -1;
    display: flex;
    gap: 0.5rem;
    justify-content: flex-start;
    margin-top: 0.5rem;
}

.users-grid {
    grid-template-columns: 120px 1fr 150px 80px 170px 100px 155px;
}

.danger-btn { color: #dc2626 !important; }
.danger-btn:hover { background: #fef2f2 !important; }

.role-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
}

.role-badge.admin,
.role-badge.system_admin     { background: #fef3c7; color: #92400e; }
.role-badge.manager,
.role-badge.office_manager   { background: #fdf2f8; color: #9d174d; }
.role-badge.billing          { background: #ecfdf5; color: #065f46; }
.role-badge.encoder          { background: #f0fdf4; color: #166534; }
.role-badge.technician       { background: #fff7ed; color: #9a3412; }
.role-badge.accounting       { background: #f0f9ff; color: #0369a1; }
.role-badge.cashier          { background: #dbeafe; color: #1d4ed8; }
.role-badge.customer_service,
.role-badge.reader,
.role-badge.meter_reader     { background: #f5f5f5; color: #6b7280; }

.status-active { background: #dcfce7; color: #166534; }
.status-inactive { background: #fee2e2; color: #991b1b; }

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
    margin-top: 1.5rem;
}

.form-hint {
    font-size: 0.75rem;
    color: #6b7280;
    margin-top: 0.25rem;
}

.required {
    color: #dc3545;
}

/* Modal styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    border-radius: 8px;
    width: 100%;
    max-width: 400px;
    box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    border-bottom: 1px solid #e5e7eb;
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
    color: #6b7280;
}

.modal-content form {
    padding: 1rem;
}

.modal-content .form-actions {
    display: flex;
    gap: 0.5rem;
    margin-top: 1rem;
}

/* Notification toast */
.notification-toast {
    position: fixed;
    top: 1.25rem;
    right: 1.25rem;
    z-index: 2000;
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.75rem 1rem;
    border-radius: 8px;
    font-size: 0.875rem;
    font-weight: 500;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    min-width: 260px;
    max-width: 400px;
    animation: toast-in 0.2s ease;
}

@keyframes toast-in {
    from { opacity: 0; transform: translateX(20px); }
    to   { opacity: 1; transform: translateX(0); }
}

.notification-toast.success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.notification-toast.error   { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
.notification-toast.info    { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }

.notification-close {
    margin-left: auto;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1.1rem;
    opacity: 0.6;
    line-height: 1;
    padding: 0;
    color: inherit;
}

.notification-close:hover { opacity: 1; }

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .user-form-grid {
        grid-template-columns: 1fr;
    }

    .users-grid {
        display: none;
    }

    .grid-row {
        grid-template-columns: 1fr;
        gap: 8px;
    }
}
</style>

<script>
const UA_IS_ADMIN = <?= json_encode(in_array($_SESSION['role'] ?? '', ['admin', 'system_admin'])) ?>;
const UA_CURRENT_USER_ID = <?= (int)($_SESSION['user_id'] ?? 0) ?>;

document.addEventListener('DOMContentLoaded', function() {
    const addUserBtn = document.getElementById('add-user-btn');
    const userFormCard = document.getElementById('user-form-card');
    const userForm = document.getElementById('user-form');
    const cancelBtn = document.getElementById('cancel-btn');
    const formTitle = document.getElementById('form-title');
    const passwordLabel = document.getElementById('password-label');
    const passwordInput = document.getElementById('password');
    const passwordHint = document.getElementById('password-hint');

    // Password modal
    const passwordModal = document.getElementById('password-modal');
    const closePasswordModal = document.getElementById('close-password-modal');
    const cancelReset = document.getElementById('cancel-reset');
    const passwordResetForm = document.getElementById('password-reset-form');

    let editMode = false;

    // Load users on page load
    loadUsers();

    // Add user button
    addUserBtn.addEventListener('click', function() {
        editMode = false;
        formTitle.innerHTML = '<i class="bi bi-person-plus"></i> Add New User';
        userForm.reset();
        document.getElementById('user-id').value = '';
        document.getElementById('is-active').checked = true;
        passwordInput.required = true;
        passwordLabel.innerHTML = 'Password <span class="required">*</span>';
        passwordHint.textContent = 'Minimum 6 characters';
        userFormCard.style.display = 'block';
    });

    // Cancel button
    cancelBtn.addEventListener('click', function() {
        userFormCard.style.display = 'none';
        userForm.reset();
    });

    // Form submission
    userForm.addEventListener('submit', function(e) {
        e.preventDefault();
        saveUser();
    });

    function loadUsers() {
        const formData = new FormData();
        formData.append('action', 'list_users');

        fetch('?page=user-access', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUsers(data.users, data.stats);
            }
        })
        .catch(error => console.error('Error:', error));
    }

    function displayUsers(users, stats) {
        // Update stats
        document.getElementById('stat-total').textContent = stats.total;
        document.getElementById('stat-active').textContent = stats.active;
        document.getElementById('stat-inactive').textContent = stats.inactive;
        document.getElementById('stat-admins').textContent = stats.admins;

        // Display users
        const body = document.getElementById('users-body');

        if (users.length === 0) {
            body.innerHTML = '<div class="empty-state"><i class="bi bi-people"></i><p>No users found</p></div>';
            return;
        }

        body.innerHTML = users.map(u => {
            const lastLogin = u.last_login ? new Date(u.last_login).toLocaleString() : 'Never';
            const created = new Date(u.created_at).toLocaleDateString();
            const isActive = u.is_active == 1;

            return `
                <div class="grid-row users-grid">
                    <div data-label="Username"><strong class="mono">${u.username}</strong></div>
                    <div data-label="Full Name">${u.full_name}</div>
                    <div data-label="Role"><span class="role-badge ${u.role}">${formatRole(u.role)}</span></div>
                    <div data-label="Status" class="center">
                        <span class="status-badge ${isActive ? 'status-active' : 'status-inactive'}">${isActive ? 'Active' : 'Inactive'}</span>
                    </div>
                    <div data-label="Last Login" class="center">${lastLogin}</div>
                    <div data-label="Created">${created}</div>
                    <div data-label="Actions">
                        <div class="action-buttons">
                            <button class="action-btn edit-btn" title="Edit" data-id="${u.id}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="action-btn ${isActive ? 'delete-btn' : 'view-btn'}" title="${isActive ? 'Deactivate' : 'Activate'}" data-id="${u.id}" data-action="toggle">
                                <i class="bi bi-${isActive ? 'person-dash' : 'person-check'}"></i>
                            </button>
                            <button class="action-btn" title="Reset Password" data-id="${u.id}" data-username="${u.username}" data-action="reset">
                                <i class="bi bi-key"></i>
                            </button>
                            ${UA_IS_ADMIN && u.id != UA_CURRENT_USER_ID ? `<button class="action-btn danger-btn" title="Delete User" data-id="${u.id}" data-username="${u.username}" data-action="delete">
                                <i class="bi bi-trash"></i>
                            </button>` : ''}
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        // Add event handlers
        body.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', () => editUser(btn.dataset.id));
        });

        body.querySelectorAll('[data-action="toggle"]').forEach(btn => {
            btn.addEventListener('click', () => toggleStatus(btn.dataset.id));
        });

        body.querySelectorAll('[data-action="reset"]').forEach(btn => {
            btn.addEventListener('click', () => showPasswordReset(btn.dataset.id, btn.dataset.username));
        });

        body.querySelectorAll('[data-action="delete"]').forEach(btn => {
            btn.addEventListener('click', () => deleteUser(btn.dataset.id, btn.dataset.username));
        });
    }

    function formatRole(role) {
        const names = {
            'admin':            'Administrator',
            'system_admin':     'System Admin',
            'manager':          'Office Manager',
            'office_manager':   'Office Manager',
            'billing':          'Billing Staff',
            'encoder':          'Encoder',
            'technician':       'Field Technician',
            'accounting':       'Accounting',
            'cashier':          'Cashier',
            'reader':           'Encoder (legacy)',
            'meter_reader':     'Encoder (legacy)',
            'customer_service': 'CSR (legacy)',
        };
        if (!role) return '(no role)';
        return names[role] || role.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    }

    function editUser(userId) {
        const formData = new FormData();
        formData.append('action', 'get_user');
        formData.append('user_id', userId);

        fetch('?page=user-access', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                editMode = true;
                formTitle.innerHTML = '<i class="bi bi-pencil"></i> Edit User';
                document.getElementById('user-id').value = data.user.id;
                document.getElementById('username').value = data.user.username;
                document.getElementById('full-name').value = data.user.full_name;
                document.getElementById('role').value = data.user.role || 'cashier';
                document.getElementById('is-active').checked = data.user.is_active == 1;
                document.getElementById('password').value = '';
                passwordInput.required = false;
                passwordLabel.innerHTML = 'New Password <small>(leave blank to keep current)</small>';
                passwordHint.textContent = 'Leave blank to keep current password';
                userFormCard.style.display = 'block';
            }
        })
        .catch(error => console.error('Error:', error));
    }

    function saveUser() {
        const formData = new FormData(userForm);
        formData.append('action', editMode ? 'update_user' : 'create_user');

        // Handle password for edit mode
        if (editMode) {
            const password = document.getElementById('password').value;
            if (password) {
                formData.set('new_password', password);
            }
            formData.delete('password');
        }

        // Handle checkbox
        formData.set('is_active', document.getElementById('is-active').checked ? '1' : '0');

        const saveBtn = document.getElementById('save-btn');
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="bi bi-hourglass"></i> Saving...';

        fetch('?page=user-access', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                userFormCard.style.display = 'none';
                userForm.reset();
                showNotification(data.message, 'success');
                loadUsers();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Failed to save user. Please try again.', 'error');
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Save User';
        });
    }

    function toggleStatus(userId) {
        showConfirm('Are you sure you want to change this user\'s status?', function() {
            const formData = new FormData();
            formData.append('action', 'toggle_status');
            formData.append('user_id', userId);

            fetch('?page=user-access', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    loadUsers();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to update status', 'error');
            });
        });
    }

    function deleteUser(userId, username) {
        showConfirm(`Permanently delete user "${username}"? This cannot be undone.`, function() {
            const formData = new FormData();
            formData.append('action', 'delete_user');
            formData.append('user_id', userId);

            fetch('?page=user-access', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    loadUsers();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(() => showNotification('Failed to delete user', 'error'));
        });
    }

    // Password reset modal
    function showPasswordReset(userId, username) {
        document.getElementById('reset-user-id').value = userId;
        document.getElementById('reset-username').textContent = username;
        document.getElementById('new-password').value = '';
        passwordModal.style.display = 'flex';
    }

    closePasswordModal.addEventListener('click', () => passwordModal.style.display = 'none');
    cancelReset.addEventListener('click', () => passwordModal.style.display = 'none');

    passwordResetForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(passwordResetForm);
        formData.append('action', 'reset_password');

        fetch('?page=user-access', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                passwordModal.style.display = 'none';
                showNotification('Password reset successfully', 'success');
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Failed to reset password', 'error');
        });
    });

    // Close modal on overlay click
    passwordModal.addEventListener('click', function(e) {
        if (e.target === passwordModal) {
            passwordModal.style.display = 'none';
        }
    });

    // Password visibility toggles
    document.querySelectorAll('.password-toggle').forEach(function(btn) {

        btn.addEventListener('click', function() {
            const input = document.getElementById(this.dataset.target);
            const icon  = this.querySelector('i');
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });
});

let notificationTimer = null;

function showNotification(message, type) {
    const toast = document.getElementById('notification-toast');
    const icon  = toast.querySelector('.notification-icon');
    const msg   = document.getElementById('notification-message');

    toast.className = 'notification-toast ' + (type || 'info');
    icon.className  = 'bi notification-icon ' + (type === 'success' ? 'bi-check-circle' : type === 'error' ? 'bi-exclamation-circle' : 'bi-info-circle');
    msg.textContent = message;
    toast.style.display = 'flex';

    clearTimeout(notificationTimer);
    notificationTimer = setTimeout(hideNotification, 4000);
}

function hideNotification() {
    document.getElementById('notification-toast').style.display = 'none';
}

function showConfirm(message, onConfirm) {
    const modal = document.getElementById('confirm-modal');
    document.getElementById('confirm-message').textContent = message;
    modal.style.display = 'flex';

    const yesBtn = document.getElementById('confirm-yes');
    const noBtn  = document.getElementById('confirm-no');

    const cleanup = () => { modal.style.display = 'none'; yesBtn.onclick = null; noBtn.onclick = null; };
    yesBtn.onclick = () => { cleanup(); onConfirm(); };
    noBtn.onclick  = () => { cleanup(); };
}
</script>
