<!-- Include controller for data processing -->
<?php include_once __DIR__ . '/../../controllers/libraries/payment-particulars.php'; ?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Payment Particulars Management</h1>
    <p class="dashboard-subtitle">Manage payment method particulars</p>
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

<!-- Payment Particular Form -->
<div class="card" id="payment-particular-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New Payment Particular</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-payment-particular" type="submit" form="payment-particular-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="payment-particular-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="payment_particular_id" id="payment-particular-id">
        
        <div class="form-row">
            <div class="form-col">
                <label for="payment_code">Payment Code *</label>
                <input type="text" id="payment_code" name="payment_code" class="form-control" required maxlength="3" pattern="[A-Za-z]{3}" style="text-transform: uppercase;">
                <small>3-letter code (e.g., CSH, GCS, BNK)</small>
            </div>
            <div class="form-col">
                <label for="payment_name">Payment Name *</label>
                <input type="text" id="payment_name" name="payment_name" class="form-control" required maxlength="100">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="3" maxlength="500"></textarea>
                <small>Optional description of this payment method</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="is_active">Status</label>
                <div class="libraries-checkbox">
                    <input type="checkbox" id="is_active" name="is_active" checked>
                    <label for="is_active">Active Payment Method</label>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Payment Particulars List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Payment Particulars List</h2>
        <button class="btn btn-primary" id="add-payment-particular">
            <i class="bi bi-plus"></i> Add Payment Particular
        </button>
    </div>
    
    <?php if (empty($paymentParticulars)): ?>
        <div class="empty-state">
            <i class="bi bi-credit-card"></i>
            <p>No payment particulars found</p>
            <p class="empty-state-help">Add your first payment particular to get started</p>
        </div>
    <?php else: ?>
        <div class="panel" id="payment-particulars-panel">
            <div class="grid-header payment-particulars-grid">
                <div>Code</div>
                <div>Name</div>
                <div>Description</div>
                <div class="center">Status</div>
                <div>Actions</div>
            </div>
            <div class="grid-body" id="payment-particulars-table">
                <?php foreach ($paymentParticulars as $paymentParticular): ?>
                    <div class="grid-row payment-particulars-grid" data-id="<?= $paymentParticular['payment_particular_id'] ?>">
                        <div data-label="Code"><strong><?= htmlspecialchars($paymentParticular['payment_code']) ?></strong></div>
                        <div data-label="Name"><?= htmlspecialchars($paymentParticular['payment_name']) ?></div>
                        <div data-label="Description"><?= htmlspecialchars($paymentParticular['description']) ?></div>
                        <div data-label="Status" class="center">
                            <span class="status-badge status-<?= $paymentParticular['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $paymentParticular['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn edit-payment-particular"
                                        data-id="<?= $paymentParticular['payment_particular_id'] ?>"
                                        data-code="<?= htmlspecialchars($paymentParticular['payment_code']) ?>"
                                        data-name="<?= htmlspecialchars($paymentParticular['payment_name']) ?>"
                                        data-description="<?= htmlspecialchars($paymentParticular['description']) ?>"
                                        data-is-active="<?= $paymentParticular['is_active'] ?>"
                                        title="Edit payment particular">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn delete-payment-particular"
                                        data-id="<?= $paymentParticular['payment_particular_id'] ?>"
                                        data-name="<?= htmlspecialchars($paymentParticular['payment_name']) ?>"
                                        title="Delete payment particular">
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
    const formCard = document.getElementById('payment-particular-form-card');
    const form = document.getElementById('payment-particular-form');
    const formTitle = document.getElementById('form-title');
    const formAction = document.getElementById('form-action');
    const paymentParticularId = document.getElementById('payment-particular-id');
    const addBtn = document.getElementById('add-payment-particular');
    const cancelBtn = document.getElementById('cancel-form');
    
    const code = document.getElementById('payment_code');
    const name = document.getElementById('payment_name');
    const description = document.getElementById('description');
    const isActive = document.getElementById('is_active');
    
    addBtn.addEventListener('click', function() {
        showForm('Add New Payment Particular', 'create');
        form.reset();
        isActive.checked = true;
    });
    
    cancelBtn.addEventListener('click', function() {
        hideForm();
    });
    
    document.addEventListener('click', function(e) {
        if (e.target.closest('.edit-payment-particular')) {
            const btn = e.target.closest('.edit-payment-particular');
            const data = {
                id: btn.dataset.id,
                code: btn.dataset.code,
                name: btn.dataset.name,
                description: btn.dataset.description,
                isActive: btn.dataset.isActive == '1'
            };
            
            showInlineEditForm(btn.closest('.grid-row'), data);
        }
    });
    
    document.addEventListener('click', function(e) {
        if (e.target.closest('.delete-payment-particular')) {
            const btn = e.target.closest('.delete-payment-particular');
            const id = btn.dataset.id;
            const name = btn.dataset.name;
            
            if (confirm(`Are you sure you want to delete "${name}"?`)) {
                deletePaymentParticular(id);
            }
        }
    });
    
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
        document.querySelectorAll('.inline-edit-form').forEach(row => row.remove());
    }
    
    window.hideForm = hideForm;
    
    function showInlineEditForm(row, data) {
        document.querySelectorAll('.inline-edit-form').forEach(existingRow => existingRow.remove());
        
        const editRow = document.createElement('div');
        editRow.className = 'inline-edit-form';
        editRow.innerHTML = `
            <div class="card" style="margin: 0; border-radius: 0; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);">
                <form class="inline-form" data-id="${data.id}">
                    <div class="form-row">
                        <div class="form-col">
                            <label>Code</label>
                            <input type="text" name="payment_code" class="form-control" value="${data.code}" required maxlength="3" pattern="[A-Za-z]{3}" style="text-transform: uppercase;">
                        </div>
                        <div class="form-col">
                            <label>Name</label>
                            <input type="text" name="payment_name" class="form-control" value="${data.name}" required maxlength="100">
                        </div>
                        <div class="form-col">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="2" maxlength="500">${data.description}</textarea>
                        </div>
                        <div class="form-col">
                            <label>Status</label>
                            <div class="libraries-checkbox">
                                <input type="checkbox" name="is_active" ${data.isActive ? 'checked' : ''}>
                                <label>Active Payment Method</label>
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
        
        editRow.querySelector('.inline-form').addEventListener('submit', function(e) {
            e.preventDefault();
            submitInlineForm(this);
        });
    }
    
    function submitForm() {
        const formData = new FormData(form);
        
        fetch('?page=payment-particulars', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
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
        formData.append('payment_particular_id', form.dataset.id);
        
        fetch('?page=payment-particulars', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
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
    
    function deletePaymentParticular(id) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('payment_particular_id', id);
        
        fetch('?page=payment-particulars', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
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