<!-- Include controller for data processing -->
<?php include_once __DIR__ . '/../../controllers/libraries/particulars.php'; ?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Particulars Management</h1>
    <p class="dashboard-subtitle">Manage billing particulars and charges</p>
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

<!-- Particular Form -->
<div class="card" id="particular-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New Particular</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-particular" type="submit" form="particular-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="particular-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="particular_id" id="particular-id">
        
        <div class="form-row">
            <div class="form-col">
                <label for="particular_code">Particular Code *</label>
                <input type="text" id="particular_code" name="particular_code" class="form-control" required maxlength="3" pattern="[A-Za-z]{3}" style="text-transform: uppercase;">
                <small>3-letter code (e.g., WCS, DCF, MTI)</small>
            </div>
            <div class="form-col">
                <label for="particular_name">Particular Name *</label>
                <input type="text" id="particular_name" name="particular_name" class="form-control" required maxlength="100">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="category">Category *</label>
                <select id="category" name="category" class="form-control" required>
                    <option value="">Select Category</option>
                    <option value="billing">Billing</option>
                    <option value="service">Service</option>
                    <option value="penalty">Penalty</option>
                    <option value="deposit">Deposit</option>
                    <option value="misc">Miscellaneous</option>
                </select>
            </div>
            <div class="form-col">
                <label for="amount">Amount (₱)</label>
                <input type="number" id="amount" name="amount" class="form-control" step="0.01" min="0" value="0.00">
                <small>Default amount (0.00 for variable amounts)</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="3" maxlength="500"></textarea>
                <small>Optional description of this particular</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="is_active">Status</label>
                <div class="libraries-checkbox">
                    <input type="checkbox" id="is_active" name="is_active" checked>
                    <label for="is_active">Active Particular</label>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Particulars List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Particulars List</h2>
        <button class="btn btn-primary" id="add-particular">
            <i class="bi bi-plus"></i> Add Particular
        </button>
    </div>
    
    <?php if (empty($particulars)): ?>
        <div class="empty-state">
            <i class="bi bi-clipboard"></i>
            <p>No particulars found</p>
            <p class="empty-state-help">Add your first particular to get started</p>
        </div>
    <?php else: ?>
        <div class="panel" id="particulars-panel">
            <div class="grid-header particulars-grid">
                <div>Code</div>
                <div>Name</div>
                <div>Category</div>
                <div class="right">Amount</div>
                <div class="center">Status</div>
                <div>Actions</div>
            </div>
            <div class="grid-body" id="particulars-table">
                <?php foreach ($particulars as $particular): ?>
                    <div class="grid-row particulars-grid" data-id="<?= $particular['particular_id'] ?>">
                        <div data-label="Code"><strong><?= htmlspecialchars($particular['particular_code']) ?></strong></div>
                        <div data-label="Name"><?= htmlspecialchars($particular['particular_name']) ?></div>
                        <div data-label="Category">
                            <span class="status-badge status-<?= strtolower($particular['category']) ?>">
                                <?= ucfirst($particular['category']) ?>
                            </span>
                        </div>
                        <div data-label="Amount" class="right mono">₱<?= number_format($particular['amount'], 2) ?></div>
                        <div data-label="Status" class="center">
                            <span class="status-badge status-<?= $particular['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $particular['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn edit-particular"
                                        data-id="<?= $particular['particular_id'] ?>"
                                        data-code="<?= htmlspecialchars($particular['particular_code']) ?>"
                                        data-name="<?= htmlspecialchars($particular['particular_name']) ?>"
                                        data-description="<?= htmlspecialchars($particular['description']) ?>"
                                        data-amount="<?= $particular['amount'] ?>"
                                        data-category="<?= $particular['category'] ?>"
                                        data-is-active="<?= $particular['is_active'] ?>"
                                        title="Edit particular">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn delete-particular"
                                        data-id="<?= $particular['particular_id'] ?>"
                                        data-name="<?= htmlspecialchars($particular['particular_name']) ?>"
                                        title="Delete particular">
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
    const formCard = document.getElementById('particular-form-card');
    const form = document.getElementById('particular-form');
    const formTitle = document.getElementById('form-title');
    const formAction = document.getElementById('form-action');
    const particularId = document.getElementById('particular-id');
    const addBtn = document.getElementById('add-particular');
    const cancelBtn = document.getElementById('cancel-form');
    const saveBtn = document.getElementById('save-particular');
    
    // Form fields
    const code = document.getElementById('particular_code');
    const name = document.getElementById('particular_name');
    const description = document.getElementById('description');
    const amount = document.getElementById('amount');
    const category = document.getElementById('category');
    const isActive = document.getElementById('is_active');
    
    // Add particular
    addBtn.addEventListener('click', function() {
        showForm('Add New Particular', 'create');
        form.reset();
        isActive.checked = true;
    });
    
    // Cancel form
    cancelBtn.addEventListener('click', function() {
        hideForm();
    });
    
    // Edit particular
    document.addEventListener('click', function(e) {
        if (e.target.closest('.edit-particular')) {
            const btn = e.target.closest('.edit-particular');
            const data = {
                id: btn.dataset.id,
                code: btn.dataset.code,
                name: btn.dataset.name,
                description: btn.dataset.description,
                amount: btn.dataset.amount,
                category: btn.dataset.category,
                isActive: btn.dataset.isActive == '1'
            };

            showInlineEditForm(btn.closest('.grid-row'), data);
        }
    });
    
    // Delete particular
    document.addEventListener('click', function(e) {
        if (e.target.closest('.delete-particular')) {
            const btn = e.target.closest('.delete-particular');
            const id = btn.dataset.id;
            const name = btn.dataset.name;
            
            if (confirm(`Are you sure you want to delete "${name}"?`)) {
                deleteParticular(id);
            }
        }
    });
    
    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        submitForm();
    });
    
    function showForm(title, action) {
        formTitle.textContent = title;
        formAction.value = action;
        formCard.style.display = 'block';
        code.focus();
    }
    
    function hideForm() {
        formCard.style.display = 'none';
        form.reset();
        // Remove any existing inline forms
        document.querySelectorAll('.inline-edit-form').forEach(row => row.remove());
    }
    
    window.hideForm = hideForm; // Make globally accessible for inline forms
    
    function showInlineEditForm(row, data) {
        // Remove any existing inline forms
        document.querySelectorAll('.inline-edit-form').forEach(existingRow => existingRow.remove());

        const editRow = document.createElement('div');
        editRow.className = 'inline-edit-form';
        editRow.innerHTML = `
            <div class="card" style="margin: 0; border-radius: 0; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);">
                <form class="inline-form" data-id="${data.id}">
                    <div class="form-row">
                        <div class="form-col">
                            <label>Code</label>
                            <input type="text" name="particular_code" class="form-control" value="${data.code}" required maxlength="3" pattern="[A-Za-z]{3}" style="text-transform: uppercase;">
                        </div>
                        <div class="form-col">
                            <label>Name</label>
                            <input type="text" name="particular_name" class="form-control" value="${data.name}" required maxlength="100">
                        </div>
                        <div class="form-col">
                            <label>Category</label>
                            <select name="category" class="form-control" required>
                                <option value="billing" ${data.category === 'billing' ? 'selected' : ''}>Billing</option>
                                <option value="service" ${data.category === 'service' ? 'selected' : ''}>Service</option>
                                <option value="penalty" ${data.category === 'penalty' ? 'selected' : ''}>Penalty</option>
                                <option value="deposit" ${data.category === 'deposit' ? 'selected' : ''}>Deposit</option>
                                <option value="misc" ${data.category === 'misc' ? 'selected' : ''}>Miscellaneous</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-col">
                            <label>Amount (₱)</label>
                            <input type="number" name="amount" class="form-control" value="${data.amount}" step="0.01" min="0">
                        </div>
                        <div class="form-col">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="2" maxlength="500">${data.description}</textarea>
                        </div>
                        <div class="form-col">
                            <label>Status</label>
                            <div class="libraries-checkbox">
                                <input type="checkbox" name="is_active" ${data.isActive ? 'checked' : ''}>
                                <label>Active Particular</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Update
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="hideForm()">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        `;

        row.insertAdjacentElement('afterend', editRow);

        // Handle inline form submission
        editRow.querySelector('.inline-form').addEventListener('submit', function(e) {
            e.preventDefault();
            submitInlineForm(this);
        });
    }
    
    function submitForm() {
        const formData = new FormData(form);
        
        fetch('?page=particulars', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'An error occurred');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while saving');
        });
    }
    
    function submitInlineForm(form) {
        const formData = new FormData(form);
        formData.append('action', 'update');
        formData.append('particular_id', form.dataset.id);
        
        fetch('?page=particulars', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'An error occurred');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while updating');
        });
    }
    
    function deleteParticular(id) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('particular_id', id);
        
        fetch('?page=particulars', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'An error occurred');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting');
        });
    }
});
</script>

