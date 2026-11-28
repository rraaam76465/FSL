<!-- Include enhanced controller for data processing -->
<?php include_once __DIR__ . '/../../controllers/libraries/villages-enhanced.php'; ?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Villages Management</h1>
    <p class="dashboard-subtitle">Manage village subdivisions with complete infrastructure details</p>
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

<!-- Village Form -->
<div class="card" id="village-form-card" style="display: none;">
    <div class="table-header">
        <h2 id="form-title">Add New Village</h2>
        <div class="form-actions">
            <button class="btn btn-success" id="save-village" type="submit" form="village-form">
                <i class="bi bi-check-circle"></i> Save
            </button>
            <button class="btn btn-secondary" id="cancel-form">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
        </div>
    </div>
    
    <form id="village-form" method="POST">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="village_id_pk" id="village-pk">
        
        <div class="form-section">
            <h3>Basic Information</h3>
            <div class="form-row">
                <div class="form-col">
                    <label for="village_id">Village ID *</label>
                    <input type="text" id="village_id" name="village_id" class="form-control" required maxlength="20" style="text-transform: uppercase;">
                    <small>Unique village identifier (e.g., ADDAS1, GF1, PTT)</small>
                </div>
                <div class="form-col">
                    <label for="village_name">Village Name *</label>
                    <input type="text" id="village_name" name="village_name" class="form-control" required maxlength="100">
                    <small>Full village or subdivision name</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <label for="short_name">Short Name</label>
                    <input type="text" id="short_name" name="short_name" class="form-control" maxlength="50">
                    <small>Abbreviated name (e.g., A1, GF1)</small>
                </div>
                <div class="form-col">
                    <label for="address">Address</label>
                    <input type="text" id="address" name="address" class="form-control" maxlength="255">
                    <small>Complete village address</small>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h3>Infrastructure Details</h3>
            <div class="form-row">
                <div class="form-col">
                    <label for="water_tank_id">Water Tank</label>
                    <select id="water_tank_id" name="water_tank_id" class="form-control">
                        <option value="">Select Water Tank</option>
                        <?php foreach ($water_tanks as $tank): ?>
                            <option value="<?= $tank['id'] ?>"><?= htmlspecialchars($tank['tank_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small>Primary water tank serving this village</small>
                </div>
                <div class="form-col">
                    <label for="company">Company</label>
                    <input type="text" id="company" name="company" class="form-control" maxlength="100">
                    <small>Managing company or developer</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <label for="minimum_usage">Minimum Usage (Cubic Meters)</label>
                    <input type="number" id="minimum_usage" name="minimum_usage" class="form-control" step="0.001" min="0" value="10.000">
                    <small>Minimum billable usage per customer</small>
                </div>
                <div class="form-col">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <label for="compute_zero_usage">
                        <input type="checkbox" id="compute_zero_usage" name="compute_zero_usage"> Compute Zero Usage
                    </label>
                    <small>Check if billing should compute zero usage for this village</small>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Villages List -->
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Villages List</h2>
        <button class="btn btn-primary" id="add-village-btn">
            <i class="bi bi-plus"></i> Add Village
        </button>
    </div>

    <?php if (empty($villages)): ?>
        <div class="empty-state">
            <i class="bi bi-house"></i>
            <p>No villages found</p>
            <p class="empty-state-help">
                Click "Add Village" to create your first village entry.
            </p>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Village ID</th>
                        <th>Village Name</th>
                        <th>Short Name</th>
                        <th>Address</th>
                        <th>Water Tank</th>
                        <th>Company</th>
                        <th>Min Usage</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($villages as $village): ?>
                        <tr data-village-id="<?= $village['id'] ?>">
                            <td><?= htmlspecialchars($village['village_id']) ?></td>
                            <td><?= htmlspecialchars($village['village_name']) ?></td>
                            <td><?= htmlspecialchars($village['short_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($village['address'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($village['tank_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($village['company'] ?? '-') ?></td>
                            <td><?= number_format($village['minimum_usage'], 3) ?></td>
                            <td>
                                <span class="status-badge status-<?= $village['status'] ?>">
                                    <?= ucfirst($village['status']) ?>
                                </span>
                                <?php if ($village['compute_zero_usage']): ?>
                                    <span class="status-badge status-info" title="Compute Zero Usage">Zero</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn edit-village" data-village-id="<?= $village['id'] ?>" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="action-btn delete-village" data-village-id="<?= $village['id'] ?>" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const formCard = document.getElementById('village-form-card');
    const form = document.getElementById('village-form');
    const formTitle = document.getElementById('form-title');
    const formAction = document.getElementById('form-action');
    const addBtn = document.getElementById('add-village-btn');
    const cancelBtn = document.getElementById('cancel-form');
    const saveBtn = document.getElementById('save-village');
    
    // Global function for inline form compatibility
    window.hideForm = function() {
        formCard.style.display = 'none';
        form.reset();
        formAction.value = 'create';
        formTitle.textContent = 'Add New Village';
        saveBtn.innerHTML = '<i class="bi bi-check-circle"></i> Save';
        
        // Remove any inline edit forms
        const inlineForms = document.querySelectorAll('.inline-edit-form');
        inlineForms.forEach(form => form.remove());
    };
    
    // Show add form
    addBtn.addEventListener('click', function() {
        hideForm(); // Reset any existing forms
        formCard.style.display = 'block';
        document.getElementById('village_id').focus();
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
    
    // Edit village functionality
    document.querySelectorAll('.edit-village').forEach(btn => {
        btn.addEventListener('click', function() {
            const row = this.closest('tr');
            const villageId = this.dataset.villageId;
            
            // Remove existing inline forms
            document.querySelectorAll('.inline-edit-form').forEach(form => form.remove());
            
            // Get village data from row
            const cells = row.children;
            const villageData = {
                id: villageId,
                village_id: cells[0].textContent.trim(),
                village_name: cells[1].textContent.trim(),
                short_name: cells[2].textContent.trim() === '-' ? '' : cells[2].textContent.trim(),
                address: cells[3].textContent.trim() === '-' ? '' : cells[3].textContent.trim(),
                tank_name: cells[4].textContent.trim() === '-' ? '' : cells[4].textContent.trim(),
                company: cells[5].textContent.trim() === '-' ? '' : cells[5].textContent.trim(),
                minimum_usage: cells[6].textContent.replace(/,/g, ''),
                status: cells[7].querySelector('.status-badge').className.includes('active') ? 'active' : 'inactive',
                compute_zero_usage: cells[7].querySelector('.status-info') !== null
            };
            
            // Create water tank options
            const tankOptions = <?= json_encode($water_tanks) ?>;
            let tankOptionsHtml = '<option value="">Select Water Tank</option>';
            tankOptions.forEach(tank => {
                const selected = tank.tank_name === villageData.tank_name ? 'selected' : '';
                tankOptionsHtml += `<option value="${tank.id}" ${selected}>${tank.tank_name}</option>`;
            });
            
            // Create inline edit form
            const editRow = document.createElement('tr');
            editRow.className = 'inline-edit-form';
            editRow.innerHTML = `
                <td colspan="9">
                    <div class="card" style="margin: 0; border-radius: 0; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);">
                        <div class="table-header">
                            <h3>Edit Village</h3>
                            <div class="form-actions">
                                <button class="btn btn-success" type="submit" form="inline-edit-form-${villageId}">
                                    <i class="bi bi-check-circle"></i> Update
                                </button>
                                <button class="btn btn-secondary" onclick="hideForm()">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </button>
                            </div>
                        </div>
                        <form id="inline-edit-form-${villageId}" method="POST">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="village_id_pk" value="${villageData.id}">
                            
                            <div class="form-section">
                                <h4>Basic Information</h4>
                                <div class="form-row">
                                    <div class="form-col">
                                        <label>Village ID *</label>
                                        <input type="text" name="village_id" value="${villageData.village_id}" class="form-control" required maxlength="20" style="text-transform: uppercase;">
                                    </div>
                                    <div class="form-col">
                                        <label>Village Name *</label>
                                        <input type="text" name="village_name" value="${villageData.village_name}" class="form-control" required maxlength="100">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col">
                                        <label>Short Name</label>
                                        <input type="text" name="short_name" value="${villageData.short_name}" class="form-control" maxlength="50">
                                    </div>
                                    <div class="form-col">
                                        <label>Address</label>
                                        <input type="text" name="address" value="${villageData.address}" class="form-control" maxlength="255">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h4>Infrastructure Details</h4>
                                <div class="form-row">
                                    <div class="form-col">
                                        <label>Water Tank</label>
                                        <select name="water_tank_id" class="form-control">
                                            ${tankOptionsHtml}
                                        </select>
                                    </div>
                                    <div class="form-col">
                                        <label>Company</label>
                                        <input type="text" name="company" value="${villageData.company}" class="form-control" maxlength="100">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col">
                                        <label>Minimum Usage</label>
                                        <input type="number" name="minimum_usage" value="${villageData.minimum_usage}" class="form-control" step="0.001" min="0">
                                    </div>
                                    <div class="form-col">
                                        <label>Status</label>
                                        <select name="status" class="form-control">
                                            <option value="active" ${villageData.status === 'active' ? 'selected' : ''}>Active</option>
                                            <option value="inactive" ${villageData.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-col">
                                        <label>
                                            <input type="checkbox" name="compute_zero_usage" ${villageData.compute_zero_usage ? 'checked' : ''}> Compute Zero Usage
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </td>
            `;
            
            // Insert the edit form after the current row
            row.insertAdjacentElement('afterend', editRow);
            
            // Handle inline form submission
            const inlineForm = document.getElementById(`inline-edit-form-${villageId}`);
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
    
    // Delete village functionality
    document.querySelectorAll('.delete-village').forEach(btn => {
        btn.addEventListener('click', function() {
            const villageId = this.dataset.villageId;
            const villageName = this.closest('tr').children[1].textContent.trim();
            
            if (confirm(`Are you sure you want to delete "${villageName}"?`)) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('village_id', villageId);
                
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

