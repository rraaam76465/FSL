<!-- Include controller for data processing -->
<?php include_once __DIR__ . '/../../controllers/libraries/water-tanks.php'; ?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Water Tanks Management</h1>
    <p class="dashboard-subtitle">Manage water tank infrastructure and monitoring</p>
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

<!-- Water Tank Form -->
<div class="card" id="water-tank-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New Water Tank</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-water-tank" type="submit" form="water-tank-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="water-tank-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="tank_id_pk" id="tank-pk">
        
        <div class="form-row">
            <div class="form-col">
                <label for="tank_id">Tank ID *</label>
                <input type="number" id="tank_id" name="tank_id" class="form-control" required min="1" max="99">
                <small>Numeric ID (e.g., 1, 2, 3)</small>
            </div>
            <div class="form-col">
                <label for="tank_name">Tank Name *</label>
                <input type="text" id="tank_name" name="tank_name" class="form-control" required maxlength="100">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" class="form-control" maxlength="200">
                <small>Physical location or zone description</small>
            </div>
            <div class="form-col">
                <label for="capacity_liters">Capacity (Liters)</label>
                <input type="number" id="capacity_liters" name="capacity_liters" class="form-control" min="0" step="1000">
                <small>Tank capacity in liters</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="maintenance">Under Maintenance</option>
                </select>
            </div>
            <div class="form-col">
                <label for="installation_date">Installation Date</label>
                <input type="date" id="installation_date" name="installation_date" class="form-control">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-col">
                <label for="last_maintenance">Last Maintenance</label>
                <input type="date" id="last_maintenance" name="last_maintenance" class="form-control">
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
        
        <div class="form-row">
            <div class="form-col-full">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" class="form-control" rows="3" placeholder="Additional notes about this water tank..."></textarea>
            </div>
        </div>
    </form>
</div>

<!-- Water Tanks List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Water Tanks List</h2>
        <button class="btn btn-primary" id="add-water-tank-btn">
            <i class="bi bi-plus"></i> Add Water Tank
        </button>
    </div>

    <?php if (empty($water_tanks)): ?>
        <div class="empty-state">
            <i class="bi bi-droplet"></i>
            <p>No water tanks found</p>
            <p class="empty-state-help">
                Click "Add Water Tank" to create your first tank entry.
            </p>
        </div>
    <?php else: ?>
        <div class="panel" id="water-tanks-panel">
            <div class="grid-header water-tank-grid">
                <div>Tank ID</div>
                <div>Tank Name</div>
                <div>Location</div>
                <div>Capacity</div>
                <div class="center">Status</div>
                <div class="center">Installation Date</div>
                <div>Actions</div>
            </div>
            <div class="grid-body">
                <?php foreach ($water_tanks as $tank): ?>
                    <div class="grid-row water-tank-grid" data-tank-id="<?= $tank['id'] ?>">
                        <div data-label="Tank ID"><strong><?= htmlspecialchars($tank['tank_id']) ?></strong></div>
                        <div data-label="Tank Name"><?= htmlspecialchars($tank['tank_name']) ?></div>
                        <div data-label="Location"><?= htmlspecialchars($tank['location'] ?? '-') ?></div>
                        <div data-label="Capacity" class="mono"><?= number_format($tank['capacity_liters']) ?> L</div>
                        <div data-label="Status" class="center">
                            <span class="status-badge status-<?= $tank['status'] ?>">
                                <?= ucfirst($tank['status']) ?>
                            </span>
                        </div>
                        <div data-label="Installation Date" class="center"><?= $tank['installation_date'] ? date('M j, Y', strtotime($tank['installation_date'])) : '-' ?></div>
                        <div data-label="Actions">
                            <div class="action-buttons">
                                <button class="action-btn edit-tank" data-tank-id="<?= $tank['id'] ?>" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn delete-tank" data-tank-id="<?= $tank['id'] ?>" title="Delete">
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
    const formCard = document.getElementById('water-tank-form-card');
    const form = document.getElementById('water-tank-form');
    const formTitle = document.getElementById('form-title');
    const formAction = document.getElementById('form-action');
    const addBtn = document.getElementById('add-water-tank-btn');
    const cancelBtn = document.getElementById('cancel-form');
    const saveBtn = document.getElementById('save-water-tank');
    
    // Global function for inline form compatibility
    window.hideForm = function() {
        formCard.style.display = 'none';
        form.reset();
        formAction.value = 'create';
        formTitle.textContent = 'Add New Water Tank';
        saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Save';
        
        // Remove any inline edit forms
        const inlineForms = document.querySelectorAll('.inline-edit-form');
        inlineForms.forEach(form => form.remove());
    };
    
    // Show add form
    addBtn.addEventListener('click', function() {
        hideForm(); // Reset any existing forms
        formCard.style.display = 'block';
        document.getElementById('tank_id').focus();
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
    
    // Edit tank functionality
    document.querySelectorAll('.edit-tank').forEach(btn => {
        btn.addEventListener('click', function() {
            const row = this.closest('.grid-row');
            const tankId = this.dataset.tankId;

            // Remove existing inline forms
            document.querySelectorAll('.inline-edit-form').forEach(form => form.remove());

            // Get tank data from row
            const cells = row.querySelectorAll('[data-label]');
            const tankData = {
                id: tankId,
                tank_id: cells[0].textContent.trim(),
                tank_name: cells[1].textContent.trim(),
                location: cells[2].textContent.trim() === '-' ? '' : cells[2].textContent.trim(),
                capacity_liters: cells[3].textContent.replace(/[^\d]/g, ''),
                status: cells[4].querySelector('.status-badge').className.includes('active') ? 'active' :
                       cells[4].querySelector('.status-badge').className.includes('maintenance') ? 'maintenance' : 'inactive',
                installation_date: cells[5].textContent.trim() === '-' ? '' : cells[5].textContent.trim()
            };

            // Create inline edit form
            const editRow = document.createElement('div');
            editRow.className = 'inline-edit-form';
            editRow.innerHTML = `
                <div class="card" style="margin: 0; border-radius: 0; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);">
                    <div class="table-header">
                        <h3>Edit Water Tank</h3>
                        <div class="form-actions">
                            <button class="btn btn-success" type="submit" form="inline-edit-form-${tankId}">
                                <i class="bi bi-check-circle"></i> Update
                            </button>
                            <button class="btn btn-secondary" onclick="hideForm()">
                                <i class="bi bi-x-circle"></i> Cancel
                            </button>
                        </div>
                    </div>
                    <form id="inline-edit-form-${tankId}" method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="tank_id_pk" value="${tankData.id}">

                        <div class="form-row">
                            <div class="form-col">
                                <label>Tank ID *</label>
                                <input type="number" name="tank_id" value="${tankData.tank_id}" class="form-control" required min="1" max="99">
                            </div>
                            <div class="form-col">
                                <label>Tank Name *</label>
                                <input type="text" name="tank_name" value="${tankData.tank_name}" class="form-control" required maxlength="100">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <label>Location</label>
                                <input type="text" name="location" value="${tankData.location}" class="form-control" maxlength="200">
                            </div>
                            <div class="form-col">
                                <label>Capacity (Liters)</label>
                                <input type="number" name="capacity_liters" value="${tankData.capacity_liters}" class="form-control" min="0" step="1000">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="active" ${tankData.status === 'active' ? 'selected' : ''}>Active</option>
                                    <option value="inactive" ${tankData.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                                    <option value="maintenance" ${tankData.status === 'maintenance' ? 'selected' : ''}>Under Maintenance</option>
                                </select>
                            </div>
                            <div class="form-col">
                                <label>Installation Date</label>
                                <input type="date" name="installation_date" class="form-control">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <label>Last Maintenance</label>
                                <input type="date" name="last_maintenance" class="form-control">
                            </div>
                            <div class="form-col">
                                <label>Status</label>
                                <div class="libraries-checkbox">
                                    <input type="checkbox" name="is_active" checked>
                                    <label>Active in System</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col-full">
                                <label>Notes</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
                            </div>
                        </div>
                    </form>
                </div>
            `;

            // Insert the edit form after the current row
            row.insertAdjacentElement('afterend', editRow);
            
            // Handle inline form submission
            const inlineForm = document.getElementById(`inline-edit-form-${tankId}`);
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
    
    // Delete tank functionality
    document.querySelectorAll('.delete-tank').forEach(btn => {
        btn.addEventListener('click', function() {
            const tankId = this.dataset.tankId;
            const tankName = this.closest('.grid-row').querySelector('[data-label="Tank Name"]').textContent.trim();
            
            if (confirm(`Are you sure you want to delete "${tankName}"?`)) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('tank_id', tankId);
                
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

