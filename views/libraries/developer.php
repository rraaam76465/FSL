<!-- Include controller for data processing -->
<?php include_once __DIR__ . '/../../controllers/libraries/developer.php'; ?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Developer Management</h1>
    <p class="dashboard-subtitle">Manage developer master data for village and customer assignments</p>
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

<!-- Developer Form -->
<div class="card" id="developer-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New Developer</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-developer" type="submit" form="developer-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="developer-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="developer_id_pk" id="developer-pk">
        
        <div class="form-row">
            <div class="form-col">
                <label for="developer_id">Developer ID *</label>
                <input type="text" id="developer_id" name="developer_id" class="form-control" required maxlength="3" pattern="[A-Za-z]{3}" style="text-transform: uppercase;">
                <small>3-letter code (e.g., ADC, FSW, CLV)</small>
            </div>
            <div class="form-col">
                <label for="developer_name">Developer Name *</label>
                <input type="text" id="developer_name" name="developer_name" class="form-control" required maxlength="150">
                <small>Full legal developer name</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="developer_initial">Developer Initial</label>
                <input type="text" id="developer_initial" name="developer_initial" class="form-control" maxlength="3" pattern="[A-Za-z]{0,3}" style="text-transform: uppercase;">
                <small>Optional 3-letter initial</small>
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

<!-- Developers List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Developers List</h2>
        <button class="btn btn-primary" id="add-developer-btn">
            <i class="bi bi-plus"></i> Add Developer
        </button>
    </div>

    <?php if (empty($developers)): ?>
        <div class="empty-state">
            <i class="bi bi-building"></i>
            <p>No developers found</p>
            <p class="empty-state-help">
                Click "Add Developer" to create your first developer entry.
            </p>
        </div>
    <?php else: ?>
        <div class="panel" id="developers-panel">
            <div class="grid-header developer-grid">
                <div>Developer ID</div>
                <div>Developer Name</div>
                <div>Initial</div>
                <div class="center">Status</div>
                <div>Actions</div>
            </div>
            <div class="grid-body">
                <?php foreach ($developers as $developer): ?>
                    <div class="grid-row developer-grid" data-developer-id="<?= $developer['id'] ?>">
                        <div data-label="Developer ID"><strong><?= htmlspecialchars($developer['developer_id']) ?></strong></div>
                        <div data-label="Developer Name"><?= htmlspecialchars($developer['developer_name']) ?></div>
                        <div data-label="Initial"><?= htmlspecialchars($developer['developer_initial'] ?? '-') ?></div>
                        <div data-label="Status" class="center">
                            <span class="status-badge status-<?= $developer['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $developer['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn edit-developer" data-developer-id="<?= $developer['id'] ?>" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn delete-developer" data-developer-id="<?= $developer['id'] ?>" title="Delete">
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
    const formCard = document.getElementById('developer-form-card');
    const form = document.getElementById('developer-form');
    const formTitle = document.getElementById('form-title');
    const formAction = document.getElementById('form-action');
    const addBtn = document.getElementById('add-developer-btn');
    const cancelBtn = document.getElementById('cancel-form');
    const saveBtn = document.getElementById('save-developer');
    
    // Global function for inline form compatibility
    window.hideForm = function() {
        formCard.style.display = 'none';
        form.reset();
        formAction.value = 'create';
        formTitle.textContent = 'Add New Developer';
        saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Save';
        
        // Remove any inline edit forms
        const inlineForms = document.querySelectorAll('.inline-edit-form');
        inlineForms.forEach(form => form.remove());
    };
    
    // Show add form
    addBtn.addEventListener('click', function() {
        hideForm(); // Reset any existing forms
        formCard.style.display = 'block';
        document.getElementById('developer_id').focus();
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
    
    // Edit developer functionality
    document.querySelectorAll('.edit-developer').forEach(btn => {
        btn.addEventListener('click', function() {
            const row = this.closest('.grid-row');
            const developerId = this.dataset.developerId;

            // Remove existing inline forms
            document.querySelectorAll('.inline-edit-form').forEach(form => form.remove());

            // Get developer data from row
            const cells = row.querySelectorAll('[data-label]');
            const developerData = {
                id: developerId,
                developer_id: cells[0].textContent.trim(),
                developer_name: cells[1].textContent.trim(),
                developer_initial: cells[2].textContent.trim() === '-' ? '' : cells[2].textContent.trim(),
                is_active: cells[3].querySelector('.status-badge').className.includes('active')
            };

            // Create inline edit form
            const editRow = document.createElement('div');
            editRow.className = 'inline-edit-form';
            editRow.innerHTML = `
                <div class="card" style="margin: 0; border-radius: 0; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);">
                    <div class="table-header">
                        <h3>Edit Developer</h3>
                        <div class="form-actions">
                            <button class="btn btn-success" type="submit" form="inline-edit-form-${developerId}">
                                <i class="bi bi-check-circle"></i> Update
                            </button>
                            <button class="btn btn-secondary" onclick="hideForm()">
                                <i class="bi bi-x-circle"></i> Cancel
                            </button>
                        </div>
                    </div>
                    <form id="inline-edit-form-${developerId}" method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="developer_id_pk" value="${developerData.id}">

                        <div class="form-row">
                            <div class="form-col">
                                <label>Developer ID *</label>
                                <input type="text" name="developer_id" value="${developerData.developer_id}" class="form-control" required maxlength="3" pattern="[A-Za-z]{3}" style="text-transform: uppercase;">
                                <small>3-letter code</small>
                            </div>
                            <div class="form-col">
                                <label>Developer Name *</label>
                                <input type="text" name="developer_name" value="${developerData.developer_name}" class="form-control" required maxlength="150">
                                <small>Full legal developer name</small>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <label>Developer Initial</label>
                                <input type="text" name="developer_initial" value="${developerData.developer_initial}" class="form-control" maxlength="3" pattern="[A-Za-z]{0,3}" style="text-transform: uppercase;">
                                <small>Optional 3-letter initial</small>
                            </div>
                            <div class="form-col">
                                <label>Status</label>
                                <div class="libraries-checkbox">
                                    <input type="checkbox" name="is_active" ${developerData.is_active ? 'checked' : ''}>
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
            const inlineForm = document.getElementById(`inline-edit-form-${developerId}`);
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

    // Delete developer functionality
    document.querySelectorAll('.delete-developer').forEach(btn => {
        btn.addEventListener('click', function() {
            const developerId = this.dataset.developerId;
            const developerName = this.closest('.grid-row').querySelector('[data-label="Developer Name"]').textContent.trim();

            if (confirm(`Are you sure you want to delete "${developerName}"?`)) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('developer_id', developerId);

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