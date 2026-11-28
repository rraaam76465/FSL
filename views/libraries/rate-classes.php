<!-- Include controller for data processing -->
<?php include_once __DIR__ . '/../../controllers/libraries/rate-classes.php'; ?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Rate Classes Management</h1>
    <p class="dashboard-subtitle">Manage customer rate classes and pricing tiers</p>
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

<!-- Rate Class Form -->
<div class="card" id="rate-class-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New Rate Class</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-rate-class" type="submit" form="rate-class-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="rate-class-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="rate_class_id_pk" id="rate-class-pk">
        
        <div class="form-row">
            <div class="form-col">
                <label for="rate_class_id">Rate Class ID *</label>
                <input type="text" id="rate_class_id" name="rate_class_id" class="form-control" required maxlength="3" pattern="[A-Za-z]{3}" style="text-transform: uppercase;">
                <small>3-letter code (e.g., RES, COM, SEM)</small>
            </div>
            <div class="form-col">
                <label for="name">Rate Class Name *</label>
                <input type="text" id="name" name="name" class="form-control" required maxlength="100">
            </div>
        </div>
        
        
        <div class="form-row">
            <div class="form-col">
                <label for="minimum_charge">Minimum Charge (₱) *</label>
                <input type="number" id="minimum_charge" name="minimum_charge" class="form-control" step="0.01" min="0" required>
                <small>Base charge regardless of usage</small>
            </div>
            <div class="form-col">
                <label for="minimum_volume">Minimum Volume (m³) *</label>
                <input type="number" id="minimum_volume" name="minimum_volume" class="form-control" step="0.001" min="0" required>
                <small>Volume included in minimum charge</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="rate_per_cubic">Rate per Cubic Meter (₱) *</label>
                <input type="number" id="rate_per_cubic" name="rate_per_cubic" class="form-control" step="0.0001" min="0" required>
                <small>Rate charged per cubic meter above minimum</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="is_active">Status</label>
                <div class="libraries-checkbox">
                    <input type="checkbox" id="is_active" name="is_active" checked>
                    <label for="is_active">Active Rate Class</label>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Rate Classes List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Rate Classes List</h2>
        <button class="btn btn-primary" id="add-rate-class-btn">
            <i class="bi bi-plus"></i> Add Rate Class
        </button>
    </div>

    <?php if (empty($rate_classes)): ?>
        <div class="empty-state">
            <i class="bi bi-speedometer"></i>
            <p>No rate classes found</p>
            <button class="btn btn-primary" id="add-first-rate-class">
                <i class="bi bi-plus"></i> Add First Rate Class
            </button>
        </div>
    <?php else: ?>
        <div class="panel" id="rate-classes-panel">
            <div class="grid-header rate-class-grid">
                <div>Class ID</div>
                <div>Name</div>
                <div class="right">Min. Charge</div>
                <div class="right">Min. Volume</div>
                <div class="right">Rate/Cubic</div>
                <div class="center">Status</div>
                <div>Actions</div>
            </div>
            <div class="grid-body" id="rate-classes-body">
                <?php foreach ($rate_classes as $rate_class): ?>
                    <div class="grid-row rate-class-grid" data-id="<?= $rate_class['id'] ?>">
                        <div data-label="Class ID"><strong><?= htmlspecialchars($rate_class['rate_class_id']) ?></strong></div>
                        <div data-label="Name"><?= htmlspecialchars($rate_class['name']) ?></div>
                        <div data-label="Min. Charge" class="right mono">₱<?= number_format($rate_class['minimum_charge'], 2) ?></div>
                        <div data-label="Min. Volume" class="right mono"><?= number_format($rate_class['minimum_volume'], 3) ?> m³</div>
                        <div data-label="Rate/Cubic" class="right mono">₱<?= number_format($rate_class['rate_per_cubic'], 4) ?></div>
                        <div data-label="Status" class="center">
                            <span class="status-badge status-<?= $rate_class['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $rate_class['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn edit-rate-class"
                                        data-id="<?= $rate_class['id'] ?>"
                                        data-rate-class-id="<?= htmlspecialchars($rate_class['rate_class_id']) ?>"
                                        data-name="<?= htmlspecialchars($rate_class['name']) ?>"
                                        data-minimum-charge="<?= $rate_class['minimum_charge'] ?>"
                                        data-minimum-volume="<?= $rate_class['minimum_volume'] ?>"
                                        data-rate-per-cubic="<?= $rate_class['rate_per_cubic'] ?>"
                                        data-is-active="<?= $rate_class['is_active'] ?>"
                                        title="Edit Rate Class">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn delete-rate-class"
                                        data-id="<?= $rate_class['id'] ?>"
                                        data-name="<?= htmlspecialchars($rate_class['name']) ?>"
                                        title="Delete Rate Class">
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

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form elements
    const formCard = document.getElementById('rate-class-form-card');
    const form = document.getElementById('rate-class-form');
    const formTitle = document.getElementById('form-title');
    const formAction = document.getElementById('form-action');
    const saveBtn = document.getElementById('save-rate-class');
    const cancelBtn = document.getElementById('cancel-form');
    
    // Add buttons
    const addBtn = document.getElementById('add-rate-class-btn');
    const addFirstBtn = document.getElementById('add-first-rate-class');
    
    // Form fields
    const rateClassPk = document.getElementById('rate-class-pk');
    const rateClassId = document.getElementById('rate_class_id');
    const name = document.getElementById('name');
    const minimumCharge = document.getElementById('minimum_charge');
    const minimumVolume = document.getElementById('minimum_volume');
    const ratePerCubic = document.getElementById('rate_per_cubic');
    const isActive = document.getElementById('is_active');
    
    // Show form for adding new rate class
    function showAddForm() {
        formTitle.textContent = 'Add New Rate Class';
        formAction.value = 'create';
        form.reset();
        isActive.checked = true;
        saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Save';
        formCard.style.display = 'block';
    }
    
    
    // Hide form
    function hideForm() {
        formCard.style.display = 'none';
        form.reset();
        
        // Also remove any inline forms
        const existingForm = document.querySelector('.inline-edit-form');
        if (existingForm) {
            existingForm.remove();
        }
    }
    
    // Make hideForm globally accessible for inline form cancel buttons
    window.hideForm = hideForm;
    
    // Show inline edit form (like Address Description)
    function showInlineEditForm(data, buttonElement) {
        // Remove any existing inline forms first
        const existingForm = document.querySelector('.inline-edit-form');
        if (existingForm) {
            existingForm.remove();
        }

        // Hide the top form card
        formCard.style.display = 'none';

        // Create a new div row to hold the form
        const formRow = document.createElement('div');
        formRow.className = 'inline-edit-form';

        // Create form content
        formRow.innerHTML = `
            <div class="card" style="margin: 0; border-radius: 0;">
                <div class="table-header">
                    <h2>Edit Rate Class</h2>
                    <div class="form-actions">
                        <button class="btn btn-success" onclick="submitInlineForm()">
                            <i class="bi bi-check-circle"></i> Update
                        </button>
                        <button class="btn btn-secondary" onclick="hideForm()">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                    </div>
                </div>
                
                <form id="inline-rate-class-form">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="rate_class_id_pk" value="${data.id}">
                    
                    <div class="form-row">
                        <div class="form-col">
                            <label for="inline_rate_class_id">Rate Class ID *</label>
                            <input type="text" id="inline_rate_class_id" name="rate_class_id" class="form-control" required maxlength="3" pattern="[A-Za-z]{3}" style="text-transform: uppercase;" value="${data.rateClassId}">
                        </div>
                        <div class="form-col">
                            <label for="inline_name">Rate Class Name *</label>
                            <input type="text" id="inline_name" name="name" class="form-control" required maxlength="100" value="${data.name}">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <label for="inline_minimum_charge">Minimum Charge (₱) *</label>
                            <input type="number" id="inline_minimum_charge" name="minimum_charge" class="form-control" step="0.01" min="0" required value="${data.minimumCharge}">
                        </div>
                        <div class="form-col">
                            <label for="inline_minimum_volume">Minimum Volume (m³) *</label>
                            <input type="number" id="inline_minimum_volume" name="minimum_volume" class="form-control" step="0.001" min="0" required value="${data.minimumVolume}">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <label for="inline_rate_per_cubic">Rate per Cubic Meter (₱) *</label>
                            <input type="number" id="inline_rate_per_cubic" name="rate_per_cubic" class="form-control" step="0.0001" min="0" required value="${data.ratePerCubic}">
                        </div>
                        <div class="form-col">
                            <label for="inline_is_active">Status</label>
                            <div class="libraries-checkbox">
                                <input type="checkbox" id="inline_is_active" name="is_active" ${data.isActive == '1' ? 'checked' : ''}>
                                <label for="inline_is_active">Active Rate Class</label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        `;

        // Insert the form row right after the clicked row
        const clickedRow = buttonElement.closest('.grid-row');
        clickedRow.parentNode.insertBefore(formRow, clickedRow.nextSibling);
    }
    
    // Submit inline form
    window.submitInlineForm = function() {
        const inlineForm = document.getElementById('inline-rate-class-form');
        if (!inlineForm) return;
        
        const formData = new FormData(inlineForm);
        
        // Show loading state
        const submitBtn = document.querySelector('.inline-edit-form .btn-success');
        submitBtn.disabled = true;
        submitBtn.classList.add('loading');
        
        fetch('?page=rate-classes', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(result => {
            if (result.success) {
                showSuccess(result.message);
                hideForm();
                setTimeout(() => location.reload(), 1000);
            } else {
                showError(result.message);
            }
        })
        .catch(error => {
            console.error('AJAX Update Error:', error);
            showError('An error occurred while updating the rate class. Check console for details.');
        })
        .finally(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('loading');
            }
        });
    };
    
    // Event listeners
    if (addBtn) addBtn.addEventListener('click', showAddForm);
    if (addFirstBtn) addFirstBtn.addEventListener('click', showAddForm);
    if (cancelBtn) cancelBtn.addEventListener('click', hideForm);
    
    // Edit buttons
    document.querySelectorAll('.edit-rate-class').forEach(btn => {
        btn.addEventListener('click', function() {
            const data = {
                id: this.dataset.id,
                rateClassId: this.dataset.rateClassId,
                name: this.dataset.name,
                minimumCharge: this.dataset.minimumCharge,
                minimumVolume: this.dataset.minimumVolume,
                ratePerCubic: this.dataset.ratePerCubic,
                isActive: this.dataset.isActive
            };
            showInlineEditForm(data, this);
        });
    });
    
    // Delete buttons
    document.querySelectorAll('.delete-rate-class').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name;
            deleteRateClass(id, name);
        });
    });
    
    // Form validation and AJAX submission
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Basic validation
            if (!rateClassId.value.trim()) {
                alert('Rate Class ID is required');
                rateClassId.focus();
                return;
            }
            
            if (!name.value.trim()) {
                alert('Rate Class Name is required');
                name.focus();
                return;
            }
            
            if (!minimumCharge.value || parseFloat(minimumCharge.value) < 0) {
                alert('Valid minimum charge is required');
                minimumCharge.focus();
                return;
            }
            
            if (!minimumVolume.value || parseFloat(minimumVolume.value) < 0) {
                alert('Valid minimum volume is required');
                minimumVolume.focus();
                return;
            }
            
            if (!ratePerCubic.value || parseFloat(ratePerCubic.value) < 0) {
                alert('Valid rate per cubic meter is required');
                ratePerCubic.focus();
                return;
            }
            
            // Submit via AJAX
            submitForm();
        });
    }
    
    // AJAX form submission
    function submitForm() {
        const formData = new FormData(form);
        
        // Show loading state
        saveBtn.disabled = true;
        saveBtn.classList.add('loading');
        
        fetch('?page=rate-classes', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(result => {
            if (result.success) {
                showSuccess(result.message);
                hideForm();
                setTimeout(() => location.reload(), 1000);
            } else {
                showError(result.message);
            }
        })
        .catch(error => {
            console.error('AJAX Error:', error);
            showError('An error occurred while saving the rate class. Check console for details.');
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveBtn.classList.remove('loading');
        });
    }
    
    // AJAX delete
    function deleteRateClass(id, name) {
        if (!confirm(`Are you sure you want to delete rate class "${name}"?`)) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('rate_class_id', id);
        
        fetch('?page=rate-classes', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(result => {
            if (result.success) {
                showSuccess(result.message);
                // Remove row from grid
                const row = document.querySelector(`.grid-row[data-id="${id}"]`);
                if (row) {
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 300);
                }
            } else {
                showError(result.message);
            }
        })
        .catch(error => {
            console.error('AJAX Delete Error:', error);
            showError('An error occurred while deleting the rate class. Check console for details.');
        });
    }
    
    // Success message display
    function showSuccess(message) {
        const existing = document.querySelector('.alert-success');
        if (existing) existing.remove();
        
        const alert = document.createElement('div');
        alert.className = 'alert alert-success';
        alert.innerHTML = `<i class="bi bi-check-circle"></i> ${message}`;
        
        const welcomeSection = document.querySelector('.dashboard-welcome');
        welcomeSection.parentNode.insertBefore(alert, welcomeSection.nextSibling);
        
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 3000);
    }
    
    // Error message display
    function showError(message) {
        const existing = document.querySelector('.alert-error');
        if (existing) existing.remove();
        
        const alert = document.createElement('div');
        alert.className = 'alert alert-error';
        alert.innerHTML = `<i class="bi bi-exclamation-triangle"></i> ${message}`;
        
        const welcomeSection = document.querySelector('.dashboard-welcome');
        welcomeSection.parentNode.insertBefore(alert, welcomeSection.nextSibling);
        
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    }
    
    // Auto-hide success messages
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(() => {
            successAlert.style.opacity = '0';
            setTimeout(() => successAlert.remove(), 300);
        }, 3000);
    }
});
</script>

