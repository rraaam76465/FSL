<!-- Display messages -->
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

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Customer Management</h1>
    <p class="dashboard-subtitle">Search and manage customer accounts using CIC (Client Identification Code)</p>
</div>

<!-- Customer Search Interface -->
<div class="card">
    <div class="search-header">
        <h2 class="search-title">🔍 Search Customer</h2>
        <p class="search-subtitle">Search by CIC, Name, Village, Contact Number, or Email</p>
    </div>
    
    <form method="POST" action="?page=customers" class="search-form">
        <input type="hidden" name="action" value="search">
        
        <div class="search-input-group">
            <input type="text" 
                   name="search" 
                   id="customer-search" 
                   class="search-input" 
                   placeholder="Search by CIC (A1-0101-001), Customer Name, Village, or Contact..."
                   value="<?= htmlspecialchars($_POST['search'] ?? '') ?>"
                   autocomplete="off"
                   autofocus>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-search"></i> Search
            </button>
            
            <!-- Auto-suggestion dropdown -->
            <div id="search-suggestions" class="search-suggestions" style="display: none;"></div>
        </div>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="status">Status:</label>
                <select name="status" id="status" class="filter-select">
                    <option value="">All Status</option>
                    <option value="active" <?= ($_POST['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($_POST['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    <option value="disconnected" <?= ($_POST['status'] ?? '') === 'disconnected' ? 'selected' : '' ?>>Disconnected</option>
                    <option value="on_hold" <?= ($_POST['status'] ?? '') === 'on_hold' ? 'selected' : '' ?>>On Hold</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="rate_class">Rate Class:</label>
                <select name="rate_class" id="rate_class" class="filter-select">
                    <option value="">All Rates</option>
                    <?php foreach ($rateClasses as $rate): ?>
                        <option value="<?= htmlspecialchars($rate['rate_class_id']) ?>"
                                <?= ($_POST['rate_class'] ?? '') === $rate['rate_class_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($rate['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label>
                    <input type="checkbox" name="senior_citizen" value="1" 
                           <?= isset($_POST['senior_citizen']) ? 'checked' : '' ?>>
                    Senior Citizens Only
                </label>
            </div>
        </div>
    </form>
</div>

<!-- Customer Results -->
<?php if (isset($_POST['action']) && $_POST['action'] === 'search'): ?>
<div class="card">
    <div class="table-header">
        <h2 class="table-title">Search Results</h2>
        <div class="table-actions">
            <?php if ($auth->hasPermission('customers.create')): ?>
                <button class="btn btn-primary" onclick="showAddCustomerForm()">
                    <i class="bi bi-plus"></i> Add New Customer
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($customers)): ?>
        <div class="empty-state">
            <i class="bi bi-search"></i>
            <p>No customers found matching your search criteria.</p>
            <p class="empty-state-help">
                Try different search terms or check the filters above.
            </p>
        </div>
    <?php else: ?>
        <div class="search-results-info">
            <p>Found <strong><?= count($customers) ?></strong> customer(s)</p>
        </div>
        
        <div class="customer-results">
            <?php foreach ($customers as $customer): ?>
                <div class="customer-card" onclick="showCustomerDetails('<?= htmlspecialchars($customer['cic']) ?>')">
                    <div class="customer-card-header">
                        <div class="customer-cic">
                            <span class="cic-label">CIC:</span>
                            <span class="cic-code"><?= htmlspecialchars($customer['cic']) ?></span>
                        </div>
                        <div class="customer-status">
                            <span class="status-badge <?= $customer['connection_status'] ?>">
                                <?= ucfirst($customer['connection_status']) ?>
                            </span>
                            <?php if ($customer['senior_citizen']): ?>
                                <span class="status-badge senior">Senior Citizen</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="customer-card-body">
                        <h3 class="customer-name">
                            <?= htmlspecialchars($customer['lastname'] . ', ' . $customer['firstname']) ?>
                            <?php if (!empty($customer['middlename'])): ?>
                                <?= htmlspecialchars($customer['middlename']) ?>
                            <?php endif; ?>
                        </h3>
                        
                        <div class="customer-details">
                            <div class="detail-row">
                                <span class="detail-label">📍 Location:</span>
                                <span class="detail-value">
                                    <?= htmlspecialchars($customer['village_name'] ?? $customer['village_code']) ?>, 
                                    Block <?= $customer['block'] ?>, Lot <?= $customer['lot'] ?>
                                </span>
                            </div>
                            
                            <?php if (!empty($customer['contact_number'])): ?>
                                <div class="detail-row">
                                    <span class="detail-label">📞 Contact:</span>
                                    <span class="detail-value"><?= htmlspecialchars($customer['contact_number']) ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="detail-row">
                                <span class="detail-label">💰 Rate Class:</span>
                                <span class="detail-value"><?= htmlspecialchars($customer['rate_class_name'] ?? $customer['rate_class']) ?></span>
                            </div>
                            
                            <?php if (!empty($customer['meter_serial'])): ?>
                                <div class="detail-row">
                                    <span class="detail-label">⚡ Meter:</span>
                                    <span class="detail-value">
                                        <?= htmlspecialchars($customer['meter_serial']) ?> 
                                        (<?= htmlspecialchars($customer['meter_size']) ?>)
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="customer-card-actions">
                        <button class="action-btn" title="View Full Details" onclick="showCustomerDetails('<?= htmlspecialchars($customer['cic']) ?>')">
                            <i class="bi bi-eye"></i>
                        </button>
                        <?php if ($auth->hasPermission('customers.update')): ?>
                            <button class="action-btn" title="Edit Customer" onclick="editCustomer('<?= htmlspecialchars($customer['cic']) ?>')">
                                <i class="bi bi-pencil"></i>
                            </button>
                        <?php endif; ?>
                        <button class="action-btn" title="Billing History" onclick="showBillingHistory('<?= htmlspecialchars($customer['cic']) ?>')">
                            <i class="bi bi-receipt"></i>
                        </button>
                        <button class="action-btn" title="Payment History" onclick="showPaymentHistory('<?= htmlspecialchars($customer['cic']) ?>')">
                            <i class="bi bi-credit-card"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Quick Statistics (if no search performed) -->
<?php if (!isset($_POST['action']) && !empty($statistics)): ?>
<div class="card">
    <div class="stats-header">
        <h2 class="stats-title">📊 Customer Statistics</h2>
    </div>
    
    <div class="search-stats-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-info">
                <div class="stat-number"><?= array_sum($statistics['status'] ?? []) ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🏘️</div>
            <div class="stat-info">
                <div class="stat-number"><?= count($statistics['villages'] ?? []) ?></div>
                <div class="stat-label">Villages Served</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">👴</div>
            <div class="stat-info">
                <div class="stat-number"><?= $statistics['senior_citizens'] ?? 0 ?></div>
                <div class="stat-label">Senior Citizens</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-info">
                <div class="stat-number"><?= $statistics['status']['active'] ?? 0 ?></div>
                <div class="stat-label">Active Connections</div>
            </div>
        </div>
    </div>
    
    <div class="quick-search-prompt">
        <p>Use the search box above to find specific customers by CIC, name, or location.</p>
        <p><strong>CIC Format:</strong> VILLAGE-BBLL-OOO (e.g., A1-0101-001)</p>
    </div>
</div>
<?php endif; ?>

<!-- Customer Detail Modal (will be populated by JavaScript) -->
<div id="customerModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Customer Details</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body" id="customerModalBody">
            <!-- Customer details will be loaded here -->
        </div>
    </div>
</div>

<script>
// JavaScript functions for customer interactions
function showCustomerDetails(cic) {
    // Prevent event bubbling from card click
    event.stopPropagation();
    
    // Load customer details via AJAX
    fetch(`?page=customers&action=get_customer&cic=${encodeURIComponent(cic)}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert('Error loading customer details: ' + data.error);
                return;
            }
            
            // Populate modal with customer details
            document.getElementById('customerModalBody').innerHTML = formatCustomerDetails(data);
            document.getElementById('customerModal').style.display = 'block';
        })
        .catch(error => {
            alert('Error loading customer details: ' + error.message);
        });
}

function formatCustomerDetails(customer) {
    return `
        <div class="customer-detail-view">
            <div class="detail-section">
                <h4>📋 Account Information</h4>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>CIC:</label>
                        <span class="cic-display">${customer.cic}</span>
                    </div>
                    <div class="detail-item">
                        <label>Full Name:</label>
                        <span>${customer.lastname}, ${customer.firstname} ${customer.middlename || ''}</span>
                    </div>
                    <div class="detail-item">
                        <label>TIN Number:</label>
                        <span>${customer.tin_number || 'Not provided'}</span>
                    </div>
                    <div class="detail-item">
                        <label>Senior Citizen:</label>
                        <span>${customer.senior_citizen ? 'Yes' : 'No'}</span>
                    </div>
                </div>
            </div>
            
            <div class="detail-section">
                <h4>📍 Location Details</h4>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Village:</label>
                        <span>${customer.village_name || customer.village_code}</span>
                    </div>
                    <div class="detail-item">
                        <label>Block:</label>
                        <span>${customer.block}</span>
                    </div>
                    <div class="detail-item">
                        <label>Lot:</label>
                        <span>${customer.lot}</span>
                    </div>
                    <div class="detail-item">
                        <label>Address Details:</label>
                        <span>${customer.address_details || 'Not specified'}</span>
                    </div>
                </div>
            </div>
            
            <div class="detail-section">
                <h4>📞 Contact Information</h4>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Contact Number:</label>
                        <span>${customer.contact_number || 'Not provided'}</span>
                    </div>
                    <div class="detail-item">
                        <label>Email:</label>
                        <span>${customer.email || 'Not provided'}</span>
                    </div>
                </div>
            </div>
            
            <div class="detail-section">
                <h4>⚡ Service Information</h4>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Rate Class:</label>
                        <span>${customer.rate_class_name || customer.rate_class}</span>
                    </div>
                    <div class="detail-item">
                        <label>Connection Status:</label>
                        <span class="status-badge ${customer.connection_status}">${customer.connection_status}</span>
                    </div>
                    <div class="detail-item">
                        <label>Connection Date:</label>
                        <span>${customer.connection_date || 'Not specified'}</span>
                    </div>
                </div>
            </div>
            
            ${customer.meter_serial ? `
            <div class="detail-section">
                <h4>🔌 Water Meter</h4>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Serial Number:</label>
                        <span>${customer.meter_serial}</span>
                    </div>
                    <div class="detail-item">
                        <label>Brand:</label>
                        <span>${customer.meter_brand || 'Not specified'}</span>
                    </div>
                    <div class="detail-item">
                        <label>Size:</label>
                        <span>${customer.meter_size || 'Not specified'}</span>
                    </div>
                    <div class="detail-item">
                        <label>Location:</label>
                        <span>${customer.meter_location || 'Not specified'}</span>
                    </div>
                    <div class="detail-item">
                        <label>Current Reading:</label>
                        <span>${customer.current_reading || 0} ㎥</span>
                    </div>
                </div>
            </div>
            ` : ''}
        </div>
    `;
}

function editCustomer(cic) {
    event.stopPropagation();
    alert('Edit functionality will be implemented in the next phase');
}

function showBillingHistory(cic) {
    event.stopPropagation();
    alert('Billing history will be implemented when billing module is ready');
}

function showPaymentHistory(cic) {
    event.stopPropagation();
    alert('Payment history will be implemented when payment module is ready');
}

function showAddCustomerForm() {
    alert('Add customer form will be implemented in the next phase');
}

function closeModal() {
    document.getElementById('customerModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('customerModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}
</script>