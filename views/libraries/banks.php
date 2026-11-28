<!-- Include controller for data processing -->
<?php include_once __DIR__ . '/../../controllers/libraries/banks.php'; ?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Banks Management</h1>
    <p class="dashboard-subtitle">Manage banking partner information for payment processing and collections</p>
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

<!-- Bank Form -->
<div class="card" id="bank-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New Bank</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-bank" type="submit" form="bank-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="bank-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="bank_id_pk" id="bank-pk">
        
        <div class="form-section">
            <h3>Bank Information</h3>
            <div class="form-row">
                <div class="form-col">
                    <label for="bank_code">Bank Code *</label>
                    <input type="text" id="bank_code" name="bank_code" class="form-control" required maxlength="4" pattern="[A-Za-z]{3,4}" style="text-transform: uppercase;">
                    <small>3-4 letter code (e.g., BPI, BDO, UCPB)</small>
                </div>
                <div class="form-col">
                    <label for="bank_name">Bank Name *</label>
                    <input type="text" id="bank_name" name="bank_name" class="form-control" required maxlength="150">
                    <small>Full legal bank name</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <label for="bank_branch">Branch Name</label>
                    <input type="text" id="bank_branch" name="bank_branch" class="form-control" maxlength="100">
                    <small>Specific branch location</small>
                </div>
                <div class="form-col">
                    <label for="contact_number">Contact Number</label>
                    <input type="text" id="contact_number" name="contact_number" class="form-control" maxlength="20">
                    <small>Branch contact number</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <label for="bank_address">Bank Address</label>
                    <textarea id="bank_address" name="bank_address" class="form-control" rows="3" maxlength="255"></textarea>
                    <small>Complete branch address</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <label for="is_active">Status</label>
                    <div class="libraries-checkbox">
                        <input type="checkbox" id="is_active" name="is_active" checked>
                        <label for="is_active">Active for Transactions</label>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Banks List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Banks List</h2>
        <button class="btn btn-primary" id="add-bank-btn">
            <i class="bi bi-plus"></i> Add Bank
        </button>
    </div>

    <?php if (empty($banks)): ?>
        <div class="empty-state">
            <i class="bi bi-bank"></i>
            <p>No banks found</p>
            <p class="empty-state-help">
                Click "Add Bank" to create your first bank entry.
            </p>
        </div>
    <?php else: ?>
        <div class="panel" id="banks-panel">
            <div class="grid-header banks-grid">
                <div>Bank Code</div>
                <div>Bank Name</div>
                <div>Branch</div>
                <div>Contact</div>
                <div class="center">Status</div>
                <div>Actions</div>
            </div>
            <div class="grid-body">
                <?php foreach ($banks as $bank): ?>
                    <div class="grid-row banks-grid" data-bank-id="<?= $bank['id'] ?>">
                        <div data-label="Bank Code"><strong><?= htmlspecialchars($bank['bank_code']) ?></strong></div>
                        <div data-label="Bank Name"><?= htmlspecialchars($bank['bank_name']) ?></div>
                        <div data-label="Branch"><?= htmlspecialchars($bank['bank_branch'] ?? '-') ?></div>
                        <div data-label="Contact"><?= htmlspecialchars($bank['contact_number'] ?? '-') ?></div>
                        <div data-label="Status" class="center">
                            <span class="status-badge status-<?= $bank['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $bank['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn edit-bank" data-bank-id="<?= $bank['id'] ?>" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn delete-bank" data-bank-id="<?= $bank['id'] ?>" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function showNotif(msg, type='error') {
        const e=document.createElement('div');
        e.className='alert alert-'+(type==='success'?'success':'error');
        e.style.cssText='position:fixed;top:20px;right:20px;z-index:9999;padding:12px 16px;border-radius:8px;max-width:360px;';
        e.textContent=msg; document.body.appendChild(e); setTimeout(()=>e.remove(),4000);
    }
    function showConfirm(msg, cb) {
        if (window.confirm(msg)) cb(); // temporary fallback — will be improved globally
    }

    const formCard = document.getElementById('bank-form-card');
    const form = document.getElementById('bank-form');
    const formTitle = document.getElementById('form-title');
    const formAction = document.getElementById('form-action');
    const addBtn = document.getElementById('add-bank-btn');
    const cancelBtn = document.getElementById('cancel-form');
    const saveBtn = document.getElementById('save-bank');
    
    // Global function for inline form compatibility
    window.hideForm = function() {
        formCard.style.display = 'none';
        form.reset();
        formAction.value = 'create';
        formTitle.textContent = 'Add New Bank';
        saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Save';
        
        // Remove any inline edit forms
        const inlineForms = document.querySelectorAll('.inline-edit-form');
        inlineForms.forEach(form => form.remove());
    };
    
    // Show add form
    addBtn.addEventListener('click', function() {
        hideForm(); // Reset any existing forms
        formCard.style.display = 'block';
        document.getElementById('bank_code').focus();
    });
    
    // Hide form
    cancelBtn.addEventListener('click', hideForm);
    
    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(form);
        
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                showNotif('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotif('An error occurred while saving.');
        });
    });
    
    // Edit bank functionality
    document.querySelectorAll('.edit-bank').forEach(btn => {
        btn.addEventListener('click', function() {
            const row = this.closest('.grid-row');
            const bankId = this.dataset.bankId;

            // Remove existing inline forms
            document.querySelectorAll('.inline-edit-form').forEach(form => form.remove());

            // Get bank data from row
            const cells = row.querySelectorAll('[data-label]');
            const bankData = {
                id: bankId,
                bank_code: cells[0].textContent.trim(),
                bank_name: cells[1].textContent.trim(),
                bank_branch: cells[2].textContent.trim() === '-' ? '' : cells[2].textContent.trim(),
                contact_number: cells[3].textContent.trim() === '-' ? '' : cells[3].textContent.trim(),
                is_active: cells[4].querySelector('.status-badge').className.includes('active')
            };

            // Create inline edit form
            const editRow = document.createElement('div');
            editRow.className = 'inline-edit-form';
            editRow.innerHTML = `
                <div class="card" style="margin: 0; border-radius: 0; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);">
                    <div class="table-header">
                        <h3>Edit Bank</h3>
                        <div class="form-actions">
                            <button class="btn btn-success" type="submit" form="inline-edit-form-${bankId}">
                                <i class="bi bi-check-circle"></i> Update
                            </button>
                            <button class="btn btn-secondary" onclick="hideForm()">
                                <i class="bi bi-x-circle"></i> Cancel
                            </button>
                        </div>
                    </div>
                    <form id="inline-edit-form-${bankId}" method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="bank_id_pk" value="${bankData.id}">

                        <div class="form-section">
                            <h4>Bank Information</h4>
                            <div class="form-row">
                                <div class="form-col">
                                    <label>Bank Code *</label>
                                    <input type="text" name="bank_code" value="${bankData.bank_code}" class="form-control" required maxlength="4" pattern="[A-Za-z]{3,4}" style="text-transform: uppercase;">
                                </div>
                                <div class="form-col">
                                    <label>Bank Name *</label>
                                    <input type="text" name="bank_name" value="${bankData.bank_name}" class="form-control" required maxlength="150">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-col">
                                    <label>Branch Name</label>
                                    <input type="text" name="bank_branch" value="${bankData.bank_branch}" class="form-control" maxlength="100">
                                </div>
                                <div class="form-col">
                                    <label>Contact Number</label>
                                    <input type="text" name="contact_number" value="${bankData.contact_number}" class="form-control" maxlength="20">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-col">
                                    <label>Bank Address</label>
                                    <textarea name="bank_address" class="form-control" rows="2" maxlength="255"></textarea>
                                </div>
                                <div class="form-col">
                                    <label>Status</label>
                                    <div class="libraries-checkbox">
                                        <input type="checkbox" name="is_active" ${bankData.is_active ? 'checked' : ''}>
                                        <label>Active for Transactions</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            `;

            // Insert the edit form after the current row
            row.insertAdjacentElement('afterend', editRow);

            // Handle inline form submission
            const inlineForm = document.getElementById(`inline-edit-form-${bankId}`);
            inlineForm.addEventListener('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(inlineForm);

                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        showNotif('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotif('An error occurred while updating.');
                });
            });
        });
    });

    // Delete bank functionality
    document.querySelectorAll('.delete-bank').forEach(btn => {
        btn.addEventListener('click', function() {
            const bankId = this.dataset.bankId;
            const bankName = this.closest('.grid-row').querySelector('[data-label="Bank Name"]').textContent.trim();
            
            showConfirm(`Are you sure you want to delete "${bankName}"?`, () => {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('bank_id', bankId);
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        showNotif('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotif('An error occurred while deleting.');
                });
            });
        });
    });
});
</script>

