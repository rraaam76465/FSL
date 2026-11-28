<!-- Include controller for data processing -->
<?php include_once __DIR__ . '/../../controllers/libraries/on-hold-causes.php'; ?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">On Hold Causes Management</h1>
    <p class="dashboard-subtitle">Manage account hold reasons</p>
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

<!-- On Hold Cause Form -->
<div class="card" id="on-hold-cause-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New On Hold Cause</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-on-hold-cause" type="submit" form="on-hold-cause-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="on-hold-cause-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="id" id="on-hold-cause-id">
        
        <div class="form-row">
            <div class="form-col">
                <label for="code">Cause Code *</label>
                <input type="text" id="code" name="code" class="form-control" required maxlength="4" pattern="[A-Za-z]{3,4}" style="text-transform: uppercase;">
                <small>3-4 letter code (e.g., NPY, LEAK, DOCS)</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col" style="flex: 1;">
                <label for="description">Description *</label>
                <textarea id="description" name="description" class="form-control" rows="3" maxlength="200" required></textarea>
                <small>Description of the on hold cause</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="is_active">Status</label>
                <div class="libraries-checkbox">
                    <input type="checkbox" id="is_active" name="is_active" checked>
                    <label for="is_active">Active Cause</label>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- On Hold Causes List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">On Hold Causes List</h2>
        <button class="btn btn-primary" id="add-on-hold-cause">
            <i class="bi bi-plus"></i> Add On Hold Cause
        </button>
    </div>
    
    <?php if (empty($onHoldCauses)): ?>
        <div class="empty-state">
            <i class="bi bi-pause-circle"></i>
            <p>No on hold causes found</p>
            <p class="empty-state-help">Add your first on hold cause to get started</p>
        </div>
    <?php else: ?>
        <div class="panel" id="on-hold-causes-panel">
            <div class="grid-header on-hold-causes-grid">
                <div>Code</div>
                <div>Description</div>
                <div class="center">Status</div>
                <div>Actions</div>
            </div>
            <div class="grid-body" id="on-hold-causes-table">
                <?php foreach ($onHoldCauses as $cause): ?>
                    <div class="grid-row on-hold-causes-grid" data-id="<?= $cause['id'] ?>">
                        <div data-label="Code"><strong><?= htmlspecialchars($cause['code']) ?></strong></div>
                        <div data-label="Description"><?= htmlspecialchars($cause['description']) ?></div>
                        <div data-label="Status" class="center">
                            <span class="status-badge status-<?= $cause['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $cause['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn edit-on-hold-cause"
                                        data-id="<?= $cause['id'] ?>"
                                        data-code="<?= htmlspecialchars($cause['code']) ?>"
                                        data-description="<?= htmlspecialchars($cause['description']) ?>"
                                        data-is-active="<?= $cause['is_active'] ?>"
                                        title="Edit on hold cause">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn delete-on-hold-cause"
                                        data-id="<?= $cause['id'] ?>"
                                        data-code="<?= htmlspecialchars($cause['code']) ?>"
                                        title="Delete on hold cause">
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
    const formCard = document.getElementById('on-hold-cause-form-card');
    const form = document.getElementById('on-hold-cause-form');
    const formTitle = document.getElementById('form-title');
    const formAction = document.getElementById('form-action');
    const onHoldCauseId = document.getElementById('on-hold-cause-id');
    const addBtn = document.getElementById('add-on-hold-cause');
    const cancelBtn = document.getElementById('cancel-form');
    
    const code = document.getElementById('code');
    const description = document.getElementById('description');
    const isActive = document.getElementById('is_active');
    
    addBtn.addEventListener('click', function() {
        showForm('Add New On Hold Cause', 'create');
        form.reset();
        isActive.checked = true;
    });
    
    cancelBtn.addEventListener('click', function() {
        hideForm();
    });
    
    document.addEventListener('click', function(e) {
        if (e.target.closest('.edit-on-hold-cause')) {
            const btn = e.target.closest('.edit-on-hold-cause');
            const data = {
                id: btn.dataset.id,
                code: btn.dataset.code,
                description: btn.dataset.description,
                isActive: btn.dataset.isActive == '1'
            };
            
            showInlineEditForm(btn.closest('.grid-row'), data);
        }
    });
    
    document.addEventListener('click', function(e) {
        if (e.target.closest('.delete-on-hold-cause')) {
            const btn = e.target.closest('.delete-on-hold-cause');
            const id = btn.dataset.id;
            const code = btn.dataset.code;
            
            if (confirm(`Are you sure you want to delete "${code}"?`)) {
                deleteOnHoldCause(id);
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
                            <input type="text" name="code" class="form-control" value="${data.code}" required maxlength="4" pattern="[A-Za-z]{3,4}" style="text-transform: uppercase;">
                        </div>
                        <div class="form-col">
                            <label>Status</label>
                            <div class="libraries-checkbox">
                                <input type="checkbox" name="is_active" ${data.isActive ? 'checked' : ''}>
                                <label>Active Cause</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-col" style="flex: 1;">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="2" maxlength="200" required>${data.description}</textarea>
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
        
        fetch('?page=on-hold-causes', {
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
        formData.append('id', form.dataset.id);
        
        fetch('?page=on-hold-causes', {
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
    
    function deleteOnHoldCause(id) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('?page=on-hold-causes', {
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