<!-- Include controller for data processing -->
<?php include_once __DIR__ . '/../../controllers/libraries/meter-sizes.php'; ?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Meter Sizes Management</h1>
    <p class="dashboard-subtitle">Manage water meter sizes for customer assignments</p>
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

<!-- Meter Size Form -->
<div class="card" id="meter-size-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New Meter Size</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-meter-size" type="submit" form="meter-size-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="meter-size-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="size_id_pk" id="size-pk">
        
        <div class="form-row">
            <div class="form-col">
                <label for="size_id">Size ID *</label>
                <input type="number" id="size_id" name="size_id" class="form-control" required min="1" max="99">
                <small>Numeric ID (e.g., 1, 2, 3)</small>
            </div>
            <div class="form-col">
                <label for="size_description">Size Description *</label>
                <input type="text" id="size_description" name="size_description" class="form-control" required maxlength="50">
                <small>User-friendly description (e.g., "1/2 inch", "3/4 inch")</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="diameter_inches">Diameter (Inches)</label>
                <input type="text" id="diameter_inches" name="diameter_inches" class="form-control" maxlength="20">
                <small>Numeric diameter value (e.g., 0.5, 0.75, 1.0)</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="is_active">Status</label>
                <div class="libraries-checkbox">
                    <input type="checkbox" id="is_active" name="is_active" checked>
                    <label for="is_active">Active in System</label>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Meter Sizes List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Meter Sizes List</h2>
        <button class="btn btn-primary" id="add-meter-size-btn">
            <i class="bi bi-plus"></i> Add Meter Size
        </button>
    </div>

    <?php if (empty($meter_sizes)): ?>
        <div class="empty-state">
            <i class="bi bi-rulers"></i>
            <p>No meter sizes found</p>
            <p class="empty-state-help">
                Click "Add Meter Size" to create your first meter size entry.
            </p>
        </div>
    <?php else: ?>
        <div class="panel" id="meter-sizes-panel">
            <div class="grid-header meter-size-grid">
                <div>Size ID</div>
                <div>Description</div>
                <div class="center">Diameter (Inches)</div>
                <div class="center">Status</div>
                <div>Actions</div>
            </div>
            <div class="grid-body">
                <?php foreach ($meter_sizes as $size): ?>
                    <div class="grid-row meter-size-grid" data-size-id="<?= $size['id'] ?>">
                        <div data-label="Size ID"><strong><?= htmlspecialchars($size['size_id']) ?></strong></div>
                        <div data-label="Description"><?= htmlspecialchars($size['size_description']) ?></div>
                        <div data-label="Diameter (Inches)" class="center"><?= htmlspecialchars($size['diameter_inches'] ?? '-') ?></div>
                        <div data-label="Status" class="center">
                            <span class="status-badge status-<?= $size['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $size['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn edit-size" data-size-id="<?= $size['id'] ?>" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn delete-size" data-size-id="<?= $size['id'] ?>" title="Delete">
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
    const formCard = document.getElementById('meter-size-form-card');
    const form = document.getElementById('meter-size-form');
    const formTitle = document.getElementById('form-title');
    const formAction = document.getElementById('form-action');
    const addBtn = document.getElementById('add-meter-size-btn');
    const cancelBtn = document.getElementById('cancel-form');
    const saveBtn = document.getElementById('save-meter-size');
    
    // Global function for inline form compatibility
    window.hideForm = function() {
        formCard.style.display = 'none';
        form.reset();
        formAction.value = 'create';
        formTitle.textContent = 'Add New Meter Size';
        saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Save';
        
        // Remove any inline edit forms
        const inlineForms = document.querySelectorAll('.inline-edit-form');
        inlineForms.forEach(form => form.remove());
    };
    
    // Show add form
    addBtn.addEventListener('click', function() {
        hideForm(); // Reset any existing forms
        formCard.style.display = 'block';
        document.getElementById('size_id').focus();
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
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while saving.');
        });
    });
    
    // Edit size functionality
    document.querySelectorAll('.edit-size').forEach(btn => {
        btn.addEventListener('click', function() {
            const row = this.closest('.grid-row');
            const sizeId = this.dataset.sizeId;

            // Remove existing inline forms
            document.querySelectorAll('.inline-edit-form').forEach(form => form.remove());

            // Get size data from row
            const cells = row.querySelectorAll('[data-label]');
            const sizeData = {
                id: sizeId,
                size_id: cells[0].textContent.trim(),
                size_description: cells[1].textContent.trim(),
                diameter_inches: cells[2].textContent.trim() === '-' ? '' : cells[2].textContent.trim(),
                is_active: cells[3].querySelector('.status-badge').className.includes('active')
            };

            // Create inline edit form
            const editRow = document.createElement('div');
            editRow.className = 'inline-edit-form';
            editRow.innerHTML = `
                <div class="card" style="margin: 0; border-radius: 0; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);">
                    <div class="table-header">
                        <h3>Edit Meter Size</h3>
                        <div class="form-actions">
                            <button class="btn btn-success" type="submit" form="inline-edit-form-${sizeId}">
                                <i class="bi bi-check-circle"></i> Update
                            </button>
                            <button class="btn btn-secondary" onclick="hideForm()">
                                <i class="bi bi-x-circle"></i> Cancel
                            </button>
                        </div>
                    </div>
                    <form id="inline-edit-form-${sizeId}" method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="size_id_pk" value="${sizeData.id}">

                        <div class="form-row">
                            <div class="form-col">
                                <label>Size ID *</label>
                                <input type="number" name="size_id" value="${sizeData.size_id}" class="form-control" required min="1" max="99">
                                <small>Numeric ID</small>
                            </div>
                            <div class="form-col">
                                <label>Size Description *</label>
                                <input type="text" name="size_description" value="${sizeData.size_description}" class="form-control" required maxlength="50">
                                <small>User-friendly description</small>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <label>Diameter (Inches)</label>
                                <input type="text" name="diameter_inches" value="${sizeData.diameter_inches}" class="form-control" maxlength="20">
                                <small>Numeric diameter value</small>
                            </div>
                            <div class="form-col">
                                <label>Status</label>
                                <div class="libraries-checkbox">
                                    <input type="checkbox" name="is_active" ${sizeData.is_active ? 'checked' : ''}>
                                    <label>Active in System</label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            `;

            // Insert the edit form after the current row
            row.insertAdjacentElement('afterend', editRow);
            
            // Handle inline form submission
            const inlineForm = document.getElementById(`inline-edit-form-${sizeId}`);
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
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while updating.');
                });
            });
        });
    });
    
    // Delete size functionality
    document.querySelectorAll('.delete-size').forEach(btn => {
        btn.addEventListener('click', function() {
            const sizeId = this.dataset.sizeId;
            const sizeDescription = this.closest('.grid-row').querySelector('[data-label="Description"]').textContent.trim();
            
            if (confirm(`Are you sure you want to delete "${sizeDescription}"?`)) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('size_id', sizeId);
                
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
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting.');
                });
            }
        });
    });
});
</script>

