<div class="dashboard-welcome">
    <h1 class="dashboard-title">Address Formats Management</h1>
    <p class="dashboard-subtitle">Manage address format templates for subdivisions and developments</p>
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

<!-- Address Format Form -->
<div class="card" id="format-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New Address Format</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-format" type="submit" form="format-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="format-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="id" id="format-id">
        
        <div class="form-row">
            <div class="form-col">
                <label for="format_id">Format ID *</label>
                <input type="number" id="format_id" name="format_id" class="form-control" required min="1" max="99" placeholder="1, 2, 3">
                <small>Numeric ID (e.g., 1, 2, 3)</small>
            </div>
            <div class="form-col">
                <label for="format_name">Format Name *</label>
                <input type="text" id="format_name" name="format_name" class="form-control" required maxlength="100" placeholder="Traditional Residential">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="block_prefix">Block Prefix *</label>
                <input type="text" id="block_prefix" name="block_prefix" class="form-control" required maxlength="20" placeholder="B-, BLDG-, STALL-">
                <small>Required prefix for block numbers (e.g., B-, BLDG-, STALL-)</small>
            </div>
            <div class="form-col">
                <label for="lot_prefix">Lot Prefix</label>
                <input type="text" id="lot_prefix" name="lot_prefix" class="form-control" maxlength="20" placeholder="L-, UNIT-, leave empty if not needed">
                <small>Optional prefix for lot/unit numbers (e.g., L-, UNIT-)</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" maxlength="200" rows="3" placeholder="Describe when to use this format..."></textarea>
                <small>Optional description explaining when to use this format</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="is_active">Status</label>
                <div class="libraries-checkbox">
                    <input type="checkbox" id="is_active" name="is_active" checked>
                    <label for="is_active">Active Format</label>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Address Formats List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Address Formats List (<?= count($addressFormats) ?> total)</h2>
        <button class="btn btn-primary" id="add-format-btn">
            <i class="bi bi-plus"></i> Add Format
        </button>
    </div>

    <?php if (empty($addressFormats)): ?>
        <div class="empty-state">
            <i class="bi bi-geo-alt"></i>
            <p>No address formats found</p>
            <p>Click "Add Format" to create your first address format template</p>
        </div>
    <?php else: ?>
        <div class="panel" id="address-formats-panel">
            <div class="grid-header address-format-grid">
                <div>Format ID</div>
                <div>Format Name</div>
                <div>Prefixes</div>
                <div>Description</div>
                <div class="center">Status</div>
                <div>Actions</div>
            </div>
            <div class="grid-body">
                <?php foreach ($addressFormats as $format): ?>
                    <div class="grid-row address-format-grid" data-format-id="<?= $format['id'] ?>">
                        <div data-label="Format ID">
                            <strong><?= htmlspecialchars($format['format_id']) ?></strong>
                        </div>
                        <div data-label="Format Name">
                            <?= htmlspecialchars($format['format_name']) ?>
                        </div>
                        <div data-label="Prefixes" title="Block: <?= htmlspecialchars($format['block_prefix']) ?><?php if (!empty($format['lot_prefix'])): ?>, Lot: <?= htmlspecialchars($format['lot_prefix']) ?><?php endif; ?>">
                            <strong>Block:</strong> <?= htmlspecialchars($format['block_prefix']) ?>
                            <?php if (!empty($format['lot_prefix'])): ?>
                                &nbsp;&nbsp;<strong>Lot:</strong> <?= htmlspecialchars($format['lot_prefix']) ?>
                            <?php endif; ?>
                        </div>
                        <div data-label="Description">
                            <?= !empty($format['description']) ? htmlspecialchars($format['description']) : '<em class="text-muted">No description</em>' ?>
                        </div>
                        <div data-label="Status" class="center">
                            <span class="status-badge <?= $format['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                <?= $format['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn" onclick="editFormat(<?= $format['id'] ?>, this)" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn btn-danger" onclick="deleteFormat(<?= $format['id'] ?>, '<?= htmlspecialchars($format['format_id']) ?>')" title="Delete">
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
    const formCard = document.getElementById('format-form-card');
    const formatForm = document.getElementById('format-form');
    const addBtn = document.getElementById('add-format-btn');
    const cancelBtn = document.getElementById('cancel-form');
    const formTitle = document.getElementById('form-title');
    
    // Show add form
    addBtn.addEventListener('click', function() {
        showForm('add');
    });
    
    // Cancel form
    cancelBtn.addEventListener('click', function() {
        hideForm();
    });
    
    // Form submission
    formatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!validateForm()) {
            return false;
        }
        
        const submitBtn = document.getElementById('save-format');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="bi bi-spinner bi-spin"></i> Saving...';
        submitBtn.disabled = true;
        
        // Submit via AJAX
        const formData = new FormData(this);
        
        fetch('?page=address-description', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                showSuccess(result.message);
                hideForm();
                // Refresh page to show updated data
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showError(result.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('An error occurred while saving the format');
        })
        .finally(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });
    
    function showForm(mode, data = null) {
        // Remove any existing inline forms first
        const existingForm = document.querySelector('.inline-edit-form');
        if (existingForm) {
            existingForm.remove();
        }
        
        // Reset form card styling
        formCard.style.display = 'block';
        formCard.style.margin = '';
        formCard.style.borderRadius = '';
        formCard.style.boxShadow = '';
        
        // Make sure the form is back in its original position (before the table)
        if (formCard.parentNode.tagName === 'TD') {
            // Form is currently inline, move it back to original position
            const tableCard = document.querySelector('.card .data-table').closest('.card');
            tableCard.parentNode.insertBefore(formCard, tableCard);
        }
        
        const action = document.getElementById('form-action');
        const saveBtn = document.getElementById('save-format');
        
        if (mode === 'add') {
            formTitle.textContent = 'Add New Address Format';
            action.value = 'create';
            saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Save';
            formatForm.reset();
            document.getElementById('is_active').checked = true;
        } else if (mode === 'edit' && data) {
            formTitle.textContent = 'Edit Address Format';
            action.value = 'update';
            saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Update';
            
            // Populate form with data
            document.getElementById('format-id').value = data.id;
            document.getElementById('format_id').value = data.format_id;
            document.getElementById('format_name').value = data.format_name;
            document.getElementById('block_prefix').value = data.block_prefix;
            document.getElementById('lot_prefix').value = data.lot_prefix || '';
            document.getElementById('description').value = data.description || '';
            document.getElementById('is_active').checked = data.is_active == 1;
        }
        
    }
    
    function showInlineEditForm(data, buttonElement) {
        // Remove any existing inline forms first
        const existingForm = document.querySelector('.inline-edit-form');
        if (existingForm) {
            existingForm.remove();
        }
        
        // Populate the form with data
        formTitle.textContent = 'Edit Address Format';
        document.getElementById('form-action').value = 'update';
        document.getElementById('save-format').innerHTML = '<i class="bi bi-check-circle"></i> Update';
        
        document.getElementById('format-id').value = data.id;
        document.getElementById('format_id').value = data.format_id;
        document.getElementById('format_name').value = data.format_name;
        document.getElementById('block_prefix').value = data.block_prefix;
        document.getElementById('lot_prefix').value = data.lot_prefix || '';
        document.getElementById('description').value = data.description || '';
        document.getElementById('is_active').checked = data.is_active == 1;
        
        // Move the form to appear right after the clicked row
        const clickedRow = buttonElement.closest('.grid-row');

        // Create a new div to hold the form
        const formRow = document.createElement('div');
        formRow.className = 'inline-edit-form';

        // Move the form card into the form row
        formCard.style.display = 'block';
        formCard.style.margin = '0';
        formCard.style.borderRadius = '0';
        formCard.style.boxShadow = 'inset 0 2px 4px rgba(0,0,0,0.1)';

        formRow.appendChild(formCard);

        // Insert the form row right after the clicked row
        clickedRow.insertAdjacentElement('afterend', formRow);
    }
    
    function hideForm() {
        // Remove any existing inline forms
        const existingForm = document.querySelector('.inline-edit-form');
        if (existingForm) {
            existingForm.remove();
        }
        
        // Reset form card styling and hide it
        formCard.style.display = 'none';
        formCard.style.margin = '';
        formCard.style.borderRadius = '';
        formCard.style.boxShadow = '';
        
        // Make sure the form is back in its original position if it was moved
        if (formCard.parentNode.tagName === 'TD') {
            const tableCard = document.querySelector('.card .data-table').closest('.card');
            tableCard.parentNode.insertBefore(formCard, tableCard);
        }
        
        formatForm.reset();
    }
    
    function validateForm() {
        const formatIdEl = document.getElementById('format_id');
        const formatNameEl = document.getElementById('format_name');
        const blockPrefixEl = document.getElementById('block_prefix');
        
        // Check if elements exist (might be null during inline editing)
        if (!formatIdEl || !formatNameEl || !blockPrefixEl) {
            console.error('Form validation failed: required elements not found');
            return false;
        }
        
        const formatId = formatIdEl.value.trim();
        const formatName = formatNameEl.value.trim();
        const blockPrefix = blockPrefixEl.value.trim();
        
        if (!formatId) {
            showError('Format ID is required');
            document.getElementById('format_id').focus();
            return false;
        }
        
        if (!/^[A-Z0-9]{1,10}$/.test(formatId.toUpperCase())) {
            showError('Format ID must be 1-10 characters, letters and numbers only');
            document.getElementById('format_id').focus();
            return false;
        }
        
        if (!formatName) {
            showError('Format name is required');
            document.getElementById('format_name').focus();
            return false;
        }
        
        if (!blockPrefix) {
            showError('Block prefix is required');
            document.getElementById('block_prefix').focus();
            return false;
        }
        
        return true;
    }
    
    // Global functions for inline editing
    window.editFormat = function(id, buttonElement) {
        const row = buttonElement.closest('.grid-row');
        const cells = row.querySelectorAll('[data-label]');

        // Parse data more carefully from grid cells
        const formatIdText = cells[0].querySelector('strong').textContent.trim();
        const formatNameText = cells[1].textContent.trim();

        // Parse prefixes from the structured content
        const prefixCell = cells[2];
        const blockPrefixMatch = prefixCell.textContent.match(/Block:\s*([^\s]+)/);
        const lotPrefixMatch = prefixCell.textContent.match(/Lot:\s*([^\s]*)/);

        const blockPrefix = blockPrefixMatch ? blockPrefixMatch[1].trim() : '';
        const lotPrefix = lotPrefixMatch ? lotPrefixMatch[1].trim() : '';

        // Parse description
        const descriptionEl = cells[3];
        let description = '';
        if (descriptionEl.querySelector('em')) {
            description = ''; // "No description" case
        } else {
            description = descriptionEl.textContent.trim();
        }

        // Parse active status
        const isActive = cells[4].querySelector('.status-badge').classList.contains('status-active') ? 1 : 0;
        
        const data = {
            id: id,
            format_id: formatIdText,
            format_name: formatNameText,
            block_prefix: blockPrefix,
            lot_prefix: lotPrefix,
            description: description,
            is_active: isActive
        };
        
        showInlineEditForm(data, buttonElement);
    };
    
    window.deleteFormat = function(id, formatId) {
        if (!window.confirm(`Are you sure you want to delete address format "${formatId}"?\n\nThis action cannot be undone and may affect villages using this format.`)) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('?page=address-description', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                showSuccess(result.message);
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showError(result.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('An error occurred while deleting the format');
        });
    };
    
    function showSuccess(message) {
        // Remove existing alerts
        const existingAlerts = document.querySelectorAll('.alert');
        existingAlerts.forEach(alert => alert.remove());
        
        const alert = document.createElement('div');
        alert.className = 'alert alert-success';
        alert.innerHTML = `<i class="bi bi-check-circle"></i> ${message}`;
        
        const dashboard = document.querySelector('.dashboard-welcome');
        dashboard.insertAdjacentElement('afterend', alert);
        
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
    
    function showError(message) {
        // Remove existing alerts
        const existingAlerts = document.querySelectorAll('.alert');
        existingAlerts.forEach(alert => alert.remove());
        
        const alert = document.createElement('div');
        alert.className = 'alert alert-error';
        alert.innerHTML = `<i class="bi bi-exclamation-triangle"></i> ${message}`;
        
        const dashboard = document.querySelector('.dashboard-welcome');
        dashboard.insertAdjacentElement('afterend', alert);
        
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
});
</script>

