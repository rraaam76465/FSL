<!-- Customer Management - Search + Form Interface -->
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
    <p class="dashboard-subtitle">Search and manage customer accounts, billing information, and service details</p>
</div>

<!-- Search Interface -->
<div class="card search-card">
    <div class="search-input-group">
        <input type="text" 
               id="customer-search" 
               class="search-input" 
               placeholder="Search by CIC, name, or village..."
               autocomplete="off"
               autofocus>
        <button type="button" id="clear-search" class="btn btn-secondary">
            <i class="bi bi-x-circle"></i> Clear
        </button>
        <button type="button" id="new-customer" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> New Customer
        </button>
        
        <!-- Auto-suggestion dropdown -->
        <div id="search-suggestions" class="search-suggestions"></div>
    </div>
</div>

<!-- Debug Panel -->
<div id="debug-panel" class="debug-panel" style="display: none;">
    <div class="debug-header">
        <h4>API Debug Information</h4>
        <button type="button" id="close-debug" class="btn btn-sm btn-secondary">✕</button>
    </div>
    <div class="debug-content">
        <div class="debug-section">
            <strong>Last Request:</strong>
            <div id="debug-request" class="debug-output"></div>
        </div>
        <div class="debug-section">
            <strong>Response Status:</strong>
            <div id="debug-status" class="debug-output"></div>
        </div>
        <div class="debug-section">
            <strong>Response Headers:</strong>
            <div id="debug-headers" class="debug-output"></div>
        </div>
        <div class="debug-section">
            <strong>Raw Response (first 300 chars):</strong>
            <div id="debug-response" class="debug-output"></div>
        </div>
        <div class="debug-section">
            <strong>Parse Result:</strong>
            <div id="debug-result" class="debug-output"></div>
        </div>
    </div>
</div>

<!-- Customer Form -->
<div class="card customer-form-card" id="customer-form-card" style="display: <?= $selectedCustomer ? 'block' : 'none' ?>;">

    <form id="customer-form" method="POST" action="?page=customers" enctype="multipart/form-data">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="customer_id" id="customer-id" value="">
        <input type="hidden" name="house_number" id="house_number" value="">
        
        <div class="form-header">
            <h2 class="form-title">
                <span id="form-title-text">Customer Information</span>
                <span id="customer-status-badge" class="status-badge"></span>
                <span id="senior-citizen-badge" class="status-badge senior-citizen-badge" style="display: none;">
                    SENIOR CITIZEN
                </span>
            </h2>
            <div class="form-actions">
                <button type="button" id="edit-mode" class="action-btn" style="display: none;" title="Edit">
                    <i class="bi bi-pencil"></i>
                </button>
                <button type="submit" id="save-customer" class="btn btn-success" style="display: none;">
                    <i class="bi bi-check-circle"></i> Save
                </button>
                <button type="button" id="cancel-edit" class="btn btn-secondary" style="display: none;">
                    <i class="bi bi-x-circle"></i> Cancel
                </button>
                <button type="button" id="delete-customer" class="action-btn action-btn-danger" style="display: none;" title="Delete">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
        
        <!-- Tab Navigation -->
        <div class="form-tabs">
            <button type="button" class="tab-btn active" data-tab="basic-info">
                <i class="bi bi-person"></i> Basic Info
            </button>
            <button type="button" class="tab-btn" data-tab="address">
                <i class="bi bi-geo-alt"></i> Address
            </button>
            <button type="button" class="tab-btn" data-tab="contract">
                <i class="bi bi-file-earmark-text"></i> Contract
            </button>
            <button type="button" class="tab-btn" data-tab="status">
                <i class="bi bi-activity"></i> Status
            </button>
            <button type="button" class="tab-btn" data-tab="meter">
                <i class="bi bi-speedometer2"></i> Meter
            </button>
            <button type="button" class="tab-btn" data-tab="installation">
                <i class="bi bi-tools"></i> Installation
            </button>
            <button type="button" class="tab-btn" data-tab="quality">
                <i class="bi bi-shield-check"></i> Quality Control
            </button>
            <button type="button" class="tab-btn" data-tab="files">
                <i class="bi bi-files"></i> Files
            </button>
        </div>
        
        <!-- Tab Content -->
        <div class="form-tab-content">
            <!-- Basic Info Tab -->
            <div class="tab-pane active" data-tab-content="basic-info">
                <div class="form-grid">
                    <!-- CIC Section -->
                    <div class="form-section">
                        <h3 class="section-title">Customer Identification</h3>
                        <div class="form-group">
                            <label for="cic">CIC <span id="cic-status-text" style="font-weight:400; font-size:0.8rem; color:#64748b;">(fill in address to preview)</span></label>
                            <div style="display:flex; align-items:center; gap:0.5rem;">
                                <input type="text" id="cic" name="cic" class="form-control" readonly
                                       style="font-family:monospace; font-weight:600; letter-spacing:0.05em;">
                                <span id="cic-spinner" style="display:none; color:#64748b;"><i class="bi bi-arrow-clockwise"></i></span>
                            </div>
                            <div id="cic-error" style="display:none; color:#dc2626; font-size:0.8rem; margin-top:0.3rem;"></div>
                        </div>
                    </div>
                    
                    <!-- Client Name -->
                    <div class="form-section">
                        <h3 class="section-title">Personal Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="lastname">Last Name *</label>
                                <input type="text" id="lastname" name="lastname" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label for="firstname">First Name *</label>
                                <input type="text" id="firstname" name="firstname" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label for="middlename">Middle Name</label>
                                <input type="text" id="middlename" name="middlename" class="form-control">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contact & TIN -->
                    <div class="form-section">
                        <h3 class="section-title">Contact Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="contact_number">Phone Number</label>
                                <input type="text" id="contact_number" name="contact_number" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="tin_number">TIN Number</label>
                                <input type="text" id="tin_number" name="tin_number" class="form-control">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="is_senior_citizen">Status</label>
                                <div class="libraries-checkbox">
                                    <input type="checkbox" id="is_senior_citizen" name="is_senior_citizen" value="1">
                                    <label for="is_senior_citizen">Senior Citizen</label>
                                </div>
                                <small>Check if customer qualifies for senior citizen discount</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Address Tab -->
            <div class="tab-pane" data-tab-content="address">
                <div class="form-grid">
            
                    <!-- Address Details -->
                    <div class="form-section">
                        <h3 class="section-title">Address Details</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="village_code">Village *</label>
                                <select id="village_code" name="village_code" class="form-control" required>
                                    <option value="">Select Village</option>
                                    <?php foreach ($villageCodes as $village): ?>
                                        <option value="<?= htmlspecialchars($village['village_code']) ?>"
                                                data-address-format="<?= htmlspecialchars($village['address_format_id'] ?? 'FMT1') ?>"
                                                data-format-name="<?= htmlspecialchars($village['format_name'] ?? 'Traditional Residential') ?>"
                                                data-block-prefix="<?= htmlspecialchars($village['block_prefix'] ?? 'B-') ?>"
                                                data-lot-prefix="<?= htmlspecialchars($village['lot_prefix'] ?? 'L-') ?>">
                                            <?= htmlspecialchars($village['village_code']) ?> - <?= htmlspecialchars($village['village_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="address_format">Address Format</label>
                                <input type="text" id="address_format" name="address_format" class="form-control" readonly>
                                <small class="form-text text-muted">Auto-selected based on village type</small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="block_number"><span id="block_label">Block</span> *</label>
                                <div class="input-with-prefix">
                                    <span id="block_prefix" class="input-prefix">B-</span>
                                    <input type="number" id="block_number" name="block_number" class="form-control" min="1" max="99" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="lot_number"><span id="lot_label">Lot</span> *</label>
                                <div class="input-with-prefix">
                                    <span id="lot_prefix" class="input-prefix">L-</span>
                                    <input type="text" id="lot_number" name="lot_number" class="form-control"
                                        maxlength="6" placeholder="6 or 6A" required
                                        title="Enter lot number, optionally followed by a letter for apartment units (e.g. 6A, 7B)">
                                </div>
                            </div>
                        </div>

                        <!-- CIC preview notice — shown here so user sees it without switching tabs -->
                        <div id="cic-address-notice" style="display:none; margin-top:0.5rem; padding:0.6rem 0.85rem; border-radius:6px; font-size:0.85rem; display:none;"></div>

                    </div>
                </div>
            </div>

            <!-- Contract Tab -->
            <div class="tab-pane" data-tab-content="contract">
                <div class="form-grid">
            
                    <!-- Contract Information -->
                    <div class="form-section">
                        <h3 class="section-title">Contract Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="contract_status">Contract Status</label>
                                <select id="contract_status" name="contract_status" class="form-control">
                                    <option value="yes">Yes</option>
                                    <option value="no">No</option>
                                    <option value="terminated">Terminated</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="contract_signed_by">Signed By</label>
                                <input type="text" id="contract_signed_by" name="contract_signed_by" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="rate_class">Rate Class</label>
                                <select id="rate_class" name="rate_class" class="form-control">
                                    <option value="RES">Residential</option>
                                    <option value="SEMI">Semi-Commercial</option>
                                    <option value="COM">Commercial</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="contract_date">Date Signed</label>
                                <input type="date" id="contract_date" name="contract_date" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="new_service_connection_date">New Water Service Connection Date</label>
                                <input type="date" id="new_service_connection_date" name="new_service_connection_date" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="move_in_date">Move-In Date</label>
                                <input type="date" id="move_in_date" name="move_in_date" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Status Tab -->
            <div class="tab-pane" data-tab-content="status">
                <div class="form-grid">
            
                    <!-- Status Information (Two-Tier System) -->
                    <div class="form-section">
                        <h3 class="section-title">Status Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="status">Primary Status</label>
                                <select id="status" name="status" class="form-control">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="form-group" id="sub-status-group" style="display: none;">
                                <label for="sub_status">Sub-Status (when Inactive)</label>
                                <select id="sub_status" name="sub_status" class="form-control">
                                    <option value="">Select Sub-Status</option>
                                    <option value="cut">Cut (Service Disconnected)</option>
                                    <option value="on_hold">On Hold (Temporarily Suspended)</option>
                                    <option value="billing">Billing (Special Billing Condition)</option>
                                    <option value="terminated">Terminated (Permanently Ended)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="special_status">Special Status</label>
                                <select id="special_status" name="special_status" class="form-control">
                                    <option value="">None</option>
                                    <option value="vacant_lot">Vacant Lot</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group" id="cut-status-group" style="display: none;">
                                <label for="cut_status">Cut Status</label>
                                <select id="cut_status" name="cut_status" class="form-control">
                                    <option value="">None</option>
                                    <option value="Pull-out">Pull-out</option>
                                    <option value="Installed with Locking Device">Installed with Locking Device</option>
                                    <option value="Padlock">Padlock</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="installation_type">Installation Type</label>
                                <select id="installation_type" name="installation_type" class="form-control">
                                    <option value="">Select Type</option>
                                    <option value="Standard">Standard</option>
                                    <option value="Sub Standard">Sub Standard</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label for="remarks">Administrative Remarks</label>
                                <textarea id="remarks" name="remarks" class="form-control" rows="3" placeholder="Administrative notes, special instructions, maintenance reminders..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Meter Tab -->
            <div class="tab-pane" data-tab-content="meter">
                <div class="form-grid">
                    <!-- Water Meter Details -->
                    <div class="form-section">
                        <h3 class="section-title">Water Meter Details</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="meter_installed_date">Date Installed</label>
                                <input type="date" id="meter_installed_date" name="meter_installed_date" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="meter_brand">Meter Brand</label>
                                <input type="text" id="meter_brand" name="meter_brand" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="meter_serial_no">Meter Serial No.</label>
                                <input type="text" id="meter_serial_no" name="meter_serial_no" class="form-control">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="initial_reading">Initial Reading</label>
                                <input type="number" id="initial_reading" name="initial_reading" class="form-control" step="0.001">
                            </div>
                            <div class="form-group">
                                <label for="current_reading">Current Reading</label>
                                <input type="number" id="current_reading" name="current_reading" class="form-control" step="0.001">
                            </div>
                            <div class="form-group">
                                <label for="reading_date">Last Reading Date</label>
                                <input type="date" id="reading_date" name="reading_date" class="form-control">
                            </div>
                        </div>
                        <div id="current-reading-notice" class="new-customer-notice" style="display:none; padding:0.5rem 0.75rem; border-radius:6px; background:#fef3c7; border:1px solid #fde68a; color:#92400e; font-size:0.82rem; margin-top:0.25rem; margin-bottom:0.75rem;">
                            Current Reading and Last Reading Date will be recorded after the first billing cycle.
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="meter_testing_report">Report of Meter Testing</label>
                                <input type="text" id="meter_testing_report" name="meter_testing_report" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="meter_location">Location: Inside/Outside</label>
                                <select id="meter_location" name="meter_location" class="form-control">
                                    <option value="Inside">Inside</option>
                                    <option value="Outside">Outside</option>
                                    <option value="Extra">Extra</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="meter_size">Meter Size</label>
                                <select id="meter_size" name="meter_size" class="form-control">
                                    <option value="">Select Size</option>
                                    <?php foreach ($meterSizes as $size): ?>
                                        <option value="<?= htmlspecialchars($size['size_id']) ?>"><?= htmlspecialchars($size['size_description']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Installation Tab -->
            <div class="tab-pane" data-tab-content="installation">
                <div class="form-grid">
            
                    <!-- Water Meter Installation Type Details -->
                    <div class="form-section">
                        <h3 class="section-title">Installation Components</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="gi_nipple_size">GI Nipple Size</label>
                                <div class="installation-component">
                                    <input type="text" id="gi_nipple_size" name="gi_nipple_size" class="form-control" placeholder="Size specification">
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="gi_nipple_installed" name="gi_nipple_installed" value="1">
                                        Installed
                                    </label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="brass_ball_valve">Brass Ball Valve with Lockwing 1/2</label>
                                <div class="installation-component">
                                    <input type="text" id="brass_ball_valve" name="brass_ball_valve" class="form-control" placeholder="Valve specification">
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="brass_ball_valve_installed" name="brass_ball_valve_installed" value="1">
                                        Installed
                                    </label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="gi_st_elbow">GI St.Elbow 1/2</label>
                                <div class="installation-component">
                                    <input type="text" id="gi_st_elbow" name="gi_st_elbow" class="form-control" placeholder="Elbow specification">
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="gi_st_elbow_installed" name="gi_st_elbow_installed" value="1">
                                        Installed
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="gi_cap">GI Cap 1/2</label>
                                <div class="installation-component">
                                    <input type="text" id="gi_cap" name="gi_cap" class="form-control" placeholder="Cap specification">
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="gi_cap_installed" name="gi_cap_installed" value="1">
                                        Installed
                                    </label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="tail_piece">Tail Piece (Before Meter)</label>
                                <div class="installation-component">
                                    <input type="text" id="tail_piece" name="tail_piece" class="form-control" placeholder="Tail piece specification">
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="tail_piece_installed" name="tail_piece_installed" value="1">
                                        Installed
                                    </label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="water_meter_type">Water Meter 1/2</label>
                                <div class="installation-component">
                                    <input type="text" id="water_meter_type" name="water_meter_type" class="form-control" placeholder="Meter type specification">
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="water_meter_installed" name="water_meter_installed" value="1">
                                        Installed
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="gi_elbow_reducer">GI Elbow Reducer 1/2 x 3/4</label>
                                <div class="installation-component">
                                    <input type="text" id="gi_elbow_reducer" name="gi_elbow_reducer" class="form-control" placeholder="Reducer specification">
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="gi_elbow_reducer_installed" name="gi_elbow_reducer_installed" value="1">
                                        Installed
                                    </label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="gate_valve_type">Gate Valve Type</label>
                                <select id="gate_valve_type" name="gate_valve_type" class="form-control">
                                    <option value="">Select Type</option>
                                    <option value="Ball Valve with Lockwing">Ball Valve with Lockwing</option>
                                    <option value="Flower">Flower</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="has_siphoning">Special Systems</label>
                                <label class="checkbox-label">
                                    <input type="checkbox" id="has_siphoning" name="has_siphoning" value="1">
                                    Siphoning System
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quality Control Tab -->
            <div class="tab-pane" data-tab-content="quality">
                <div id="quality-notice" class="new-customer-notice" style="display:none; padding:0.6rem 0.85rem; border-radius:6px; background:#fef3c7; border:1px solid #fde68a; color:#92400e; font-size:0.85rem; margin:0 0 0.75rem;">
                    Quality Control records are filled in after installation is inspected and verified. These fields will be unlocked once the account is saved and the meter is confirmed installed.
                </div>
                <div class="form-grid">
                    <div class="form-section">
                        <h3 class="section-title">Quality Control & Testing</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="last_meter_test_date">Last Meter Test Date</label>
                                <input type="date" id="last_meter_test_date" name="last_meter_test_date" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="next_meter_test_date">Next Meter Test Due</label>
                                <input type="date" id="next_meter_test_date" name="next_meter_test_date" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="calibration_status">Calibration Status</label>
                                <select id="calibration_status" name="calibration_status" class="form-control">
                                    <option value="">Not Tested</option>
                                    <option value="passed">Passed</option>
                                    <option value="failed">Failed</option>
                                    <option value="needs_adjustment">Needs Adjustment</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="test_technician">Test Technician</label>
                                <input type="text" id="test_technician" name="test_technician" class="form-control" placeholder="Technician name">
                            </div>
                            <div class="form-group">
                                <label for="test_certificate_no">Test Certificate Number</label>
                                <input type="text" id="test_certificate_no" name="test_certificate_no" class="form-control" placeholder="Certificate reference">
                            </div>
                            <div class="form-group">
                                <label for="accuracy_percentage">Meter Accuracy (%)</label>
                                <input type="number" id="accuracy_percentage" name="accuracy_percentage" class="form-control" step="0.1" min="0" max="100" placeholder="95.5">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label for="quality_notes">Quality Control Notes</label>
                                <textarea id="quality_notes" name="quality_notes" class="form-control" rows="3" placeholder="Test results, maintenance notes, quality observations..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Files Tab -->
            <div class="tab-pane" data-tab-content="files">
                <div class="form-section">
                    <h3 class="section-title">Files & Documents</h3>
                    
                    <div class="form-row file-cols">
                        <div class="form-col">
                            <label class="form-label">Contract Scan</label>
                            <div class="file-upload-area" id="contract_scan_area">
                                <div class="upload-text">Drag and drop files here<br>or click to upload</div>
                                <button type="button" class="upload-browse-btn" onclick="document.getElementById('contract_scan').click()">Choose File</button>
                            </div>
                            <input type="file" id="contract_scan" name="contract_scan" style="display: none;" accept="image/*,.pdf">
                        </div>

                        <div class="form-col">
                            <label class="form-label">Water Meter Photo</label>
                            <div class="file-upload-area" id="water_meter_photo_area">
                                <div class="upload-text">Drag and drop files here<br>or click to upload</div>
                                <button type="button" class="upload-browse-btn" onclick="document.getElementById('water_meter_photo').click()">Choose File</button>
                            </div>
                            <input type="file" id="water_meter_photo" name="water_meter_photo" style="display: none;" accept="image/*">
                        </div>

                        <div class="form-col">
                            <label class="form-label">Installation Photo</label>
                            <div class="file-upload-area" id="installation_photo_area">
                                <div class="upload-text">Drag and drop files here<br>or click to upload</div>
                                <button type="button" class="upload-browse-btn" onclick="document.getElementById('installation_photo').click()">Choose File</button>
                            </div>
                            <input type="file" id="installation_photo" name="installation_photo" style="display: none;" accept="image/*">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Image Modal for Zoom -->
            <div id="imageModal" class="image-modal" style="display: none;">
                <div class="modal-overlay" onclick="closeModal()">
                    <div class="modal-content" onclick="event.stopPropagation()">
                        <button type="button" class="modal-close" onclick="closeModal()">
                            <i class="bi bi-x-lg"></i>
                        </button>
                        <div class="modal-image-container">
                            <img id="modalImage" src="" alt="Zoomed Image" class="modal-image">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- JavaScript for search functionality -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('customer-search');
    const suggestionsDiv = document.getElementById('search-suggestions');
    const customerForm = document.getElementById('customer-form-card');
    const clearBtn = document.getElementById('clear-search');
    const newBtn = document.getElementById('new-customer');
    
    let searchTimeout;
    let isFormMode = false;
    let originalFormData = {};
    
    // Form is hidden by default - only show when "New Customer" is clicked
    
    // Tab switching functionality
    initializeTabSwitching();
    
    // CIC live preview
    let cicDebounce = null;

    function parseLotField() {
        const raw = document.getElementById('lot_number').value.trim().toUpperCase();
        const m   = raw.match(/^(\d+)([A-Z]?)$/);
        return m ? { lot: parseInt(m[1]), lot_suffix: m[2] || '' } : { lot: 0, lot_suffix: '' };
    }

    function triggerCICPreview() {
        const village    = document.getElementById('village_code').value;
        const block      = parseInt(document.getElementById('block_number').value) || 0;
        const { lot, lot_suffix } = parseLotField();

        const cicInput   = document.getElementById('cic');
        const cicError   = document.getElementById('cic-error');
        const cicStatus  = document.getElementById('cic-status-text');
        const cicSpinner = document.getElementById('cic-spinner');
        const addrNotice = document.getElementById('cic-address-notice');

        // Only preview on new customer form (not edit)
        const isNew = document.getElementById('form-action').value === 'create';
        if (!isNew) return;

        if (!village || block < 1 || lot < 1) {
            cicInput.value = '';
            cicInput.style.borderColor = '';
            cicError.style.display = 'none';
            cicStatus.textContent = '(fill in address to preview)';
            cicStatus.style.color = '#64748b';
            addrNotice.style.display = 'none';
            return;
        }

        clearTimeout(cicDebounce);
        cicDebounce = setTimeout(async () => {
            cicSpinner.style.display = '';
            cicStatus.textContent = 'checking…';
            cicStatus.style.color = '#64748b';
            cicInput.value = '';
            cicError.style.display = 'none';
            addrNotice.style.display = 'none';

            try {
                const body = new URLSearchParams({ action: 'preview_cic', village_code: village, block, lot, lot_suffix });
                const resp = await fetch('?page=customers', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                });
                const data = await resp.json();

                if (data.success) {
                    cicInput.value = data.cic;
                    cicInput.style.borderColor = '#16a34a';
                    cicStatus.textContent = '(auto-generated)';
                    cicStatus.style.color = '#16a34a';
                    cicError.style.display = 'none';

                    addrNotice.style.display = '';
                    addrNotice.style.background = '#f0fdf4';
                    addrNotice.style.border = '1px solid #bbf7d0';
                    addrNotice.style.color = '#166534';

                    let html = 'Address is available — CIC will be <strong>' + data.cic + '</strong>';
                    if (data.previous && data.previous.length > 0) {
                        html += '<div style="margin-top:0.35rem; font-size:0.8rem; color:#4b5563;">'
                              + '<i class="bi bi-clock-history"></i> Previous owner(s): '
                              + data.previous.map(p => '<span style="font-family:monospace;">' + p.cic + '</span> — ' + p.name).join(', ')
                              + '</div>';
                    }
                    addrNotice.innerHTML = html;
                } else {
                    cicInput.value = '';
                    cicInput.style.borderColor = '#dc2626';
                    cicStatus.textContent = '(address unavailable)';
                    cicStatus.style.color = '#dc2626';
                    cicError.style.display = 'none';

                    addrNotice.style.display = '';
                    addrNotice.style.background = '#fef2f2';
                    addrNotice.style.border = '1px solid #fecaca';
                    addrNotice.style.color = '#991b1b';

                    const e = data.existing;
                    const statusLabel = e.status === 'on_hold' ? 'On Hold' : 'Active';
                    const statusColor = e.status === 'on_hold' ? '#92400e' : '#991b1b';
                    addrNotice.innerHTML = '<strong>Address already occupied</strong>'
                        + '<div style="margin-top:0.35rem; font-size:0.85rem;">'
                        + '<span style="font-family:monospace; font-weight:600;">' + e.cic + '</span> — ' + e.name
                        + ' <span style="background:#fee2e2; color:' + statusColor + '; padding:1px 7px; border-radius:4px; font-size:0.75rem; margin-left:4px;">' + statusLabel + '</span>'
                        + '</div>'
                        + '<div style="margin-top:0.3rem; font-size:0.8rem; color:#6b7280;">Set this account to <strong>Inactive</strong> before registering a new one at this address.</div>';

                    cicError.textContent = data.message;
                    cicError.style.display = '';
                }
            } catch (e) {
                cicStatus.textContent = '(preview failed)';
            } finally {
                cicSpinner.style.display = 'none';
            }
        }, 400);
    }

    document.getElementById('block_number').addEventListener('input', triggerCICPreview);
    document.getElementById('lot_number').addEventListener('input', function() {
        this.value = this.value.toUpperCase().replace(/[^0-9A-Z]/g, '');
        triggerCICPreview();
    });

    // Village selection handler for address format (using data from database)
    document.getElementById('village_code').addEventListener('change', function() {
        triggerCICPreview();
        const selectedOption = this.options[this.selectedIndex];

        if (selectedOption.value) {
            // Get format data from option attributes (from database)
            const formatName = selectedOption.dataset.formatName || 'Traditional Residential';
            const blockPrefix = selectedOption.dataset.blockPrefix || 'B-';
            const lotPrefix = selectedOption.dataset.lotPrefix || 'L-';
            
            // Update address format display
            document.getElementById('address_format').value = formatName;
            
            // Update block/lot prefixes
            document.getElementById('block_prefix').textContent = blockPrefix;
            document.getElementById('lot_prefix').textContent = lotPrefix;
            
            // Update labels and visibility based on prefixes
            if (blockPrefix === 'STALL-') {
                document.getElementById('block_label').textContent = 'Stall';
                // Hide entire lot form group for stalls
                document.getElementById('lot_number').parentElement.parentElement.style.display = 'none';
            } else if (blockPrefix === 'KIOSK-') {
                document.getElementById('block_label').textContent = 'Kiosk';
                // Hide entire lot form group for kiosks
                document.getElementById('lot_number').parentElement.parentElement.style.display = 'none';
            } else if (blockPrefix === 'BLDG-') {
                document.getElementById('block_label').textContent = 'Building';
                document.getElementById('lot_label').textContent = lotPrefix.includes('UNIT') ? 'Unit' : 'Lot';
                // Show lot form group for buildings
                document.getElementById('lot_number').parentElement.parentElement.style.display = 'block';
            } else {
                // Default (B- prefix)
                document.getElementById('block_label').textContent = 'Block';
                if (lotPrefix.includes('UNIT')) {
                    document.getElementById('lot_label').textContent = 'Unit';
                } else if (lotPrefix.includes('STALL')) {
                    document.getElementById('lot_label').textContent = 'Stall';
                } else {
                    document.getElementById('lot_label').textContent = 'Lot';
                }
                // Show lot form group for default cases
                document.getElementById('lot_number').parentElement.parentElement.style.display = 'block';
            }
        } else {
            // Reset to defaults when no village selected
            document.getElementById('address_format').value = '';
            document.getElementById('block_prefix').textContent = 'B-';
            document.getElementById('lot_prefix').textContent = 'L-';
            document.getElementById('block_label').textContent = 'Block';
            document.getElementById('lot_label').textContent = 'Lot';
            // Show lot form group when no village selected
            document.getElementById('lot_number').parentElement.parentElement.style.display = 'block';
        }
    });
    
    // Two-tier status system handler
    document.getElementById('status').addEventListener('change', function() {
        const subStatusGroup = document.getElementById('sub-status-group');
        const subStatusSelect = document.getElementById('sub_status');
        const cutStatusGroup = document.getElementById('cut-status-group');

        if (this.value === 'inactive') {
            subStatusGroup.style.display = 'block';
            subStatusSelect.required = true;
        } else {
            subStatusGroup.style.display = 'none';
            subStatusSelect.required = false;
            subStatusSelect.value = '';
            // Hide cut status when not inactive
            if (cutStatusGroup) {
                cutStatusGroup.style.display = 'none';
                document.getElementById('cut_status').value = '';
            }
        }

        // Update status badge in real-time
        updateSeniorCitizenBadge();
    });
    
    // Sub-status change handler for cut status visibility
    document.getElementById('sub_status').addEventListener('change', function() {
        const cutStatusGroup = document.getElementById('cut-status-group');
        
        if (cutStatusGroup) {
            if (this.value === 'cut') {
                cutStatusGroup.style.display = 'block';
            } else {
                cutStatusGroup.style.display = 'none';
                document.getElementById('cut_status').value = '';
            }
        }
    });
    
    
    // Search with auto-suggestions
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            suggestionsDiv.style.display = 'none';
            return;
        }
        
        searchTimeout = setTimeout(() => {
            searchCustomers(query);
        }, 150);
    });
    
    // Clear search
    clearBtn.addEventListener('click', function() {
        searchInput.value = '';
        suggestionsDiv.style.display = 'none';
        
        // Clear all uploaded files when clearing search
        clearAllUploadedFiles();
        
        // Hide form when clearing search - return to search-only state
        document.getElementById('customer-form-card').style.display = 'none';
        isFormMode = false;
    });
    
    // New customer
    newBtn.addEventListener('click', function() {
        showNewCustomerForm();
    });
    
    // Debug functions
    function updateDebugPanel(request, response, rawText, result) {
        document.getElementById('debug-request').textContent = request;
        document.getElementById('debug-status').textContent = `${response.status} ${response.statusText}`;
        document.getElementById('debug-headers').textContent = JSON.stringify(Object.fromEntries(response.headers.entries()), null, 2);
        
        const responseDiv = document.getElementById('debug-response');
        responseDiv.textContent = rawText.substring(0, 300) + (rawText.length > 300 ? '...' : '');
        responseDiv.className = 'debug-output ' + (rawText.startsWith('<!DOCTYPE') ? 'error' : 'success');
        
        const resultDiv = document.getElementById('debug-result');
        resultDiv.textContent = result;
        resultDiv.className = 'debug-output ' + (result.startsWith('ERROR:') ? 'error' : 'success');
    }

    // Search customers via AJAX using dedicated API endpoint
    function searchCustomers(query) {
        const apiInfo = `POST api.php?page=customers&action=search_api\nBody: search=${encodeURIComponent(query)}`;
        
        fetch('?page=customers', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'action=search_api&search=' + encodeURIComponent(query)
        })
        .then(response => {
            return response.text().then(rawText => ({response, rawText}));
        })
        .then(({response, rawText}) => {
            try {
                const data = JSON.parse(rawText);
                updateDebugPanel(apiInfo, response, rawText, `SUCCESS: Found ${data.customers?.length || 0} customers`);
                showSuggestions(data.customers || []);
            } catch (parseError) {
                updateDebugPanel(apiInfo, response, rawText, `PARSE ERROR: ${parseError.message}`);
                suggestionsDiv.innerHTML = '<div class="suggestion-item no-results">Search failed - check Debug panel</div>';
                suggestionsDiv.style.display = 'block';
            }
        })
        .catch(error => {
            updateDebugPanel(apiInfo, {status: 'NETWORK_ERROR', statusText: error.message, headers: new Map()}, error.toString(), `NETWORK ERROR: ${error.message}`);
            suggestionsDiv.innerHTML = '<div class="suggestion-item no-results">Connection failed - check Debug panel</div>';
            suggestionsDiv.style.display = 'block';
        });
    }
    
    // Show search suggestions
    function showSuggestions(customers) {
        if (customers.length === 0) {
            suggestionsDiv.innerHTML = '<div class="suggestion-item no-results">No customers found</div>';
        } else {
            suggestionsDiv.innerHTML = customers.map(customer => 
                `<div class="suggestion-item" data-customer-id="${customer.id}">
                    <span class="suggestion-cic">${customer.cic}</span>
                    <span class="suggestion-name">${customer.lastname}, ${customer.firstname}</span>
                    <span class="suggestion-address">${customer.village_name || customer.village_code}</span>
                </div>`
            ).join('');
        }
        
        // Set suggestions width to match search input
        const searchInputRect = searchInput.getBoundingClientRect();
        suggestionsDiv.style.width = searchInputRect.width + 'px';
        suggestionsDiv.style.display = 'block';
        
        // Add click handlers for suggestions
        document.querySelectorAll('.suggestion-item[data-customer-id]').forEach(item => {
            item.addEventListener('click', function() {
                const customerId = this.dataset.customerId;
                loadCustomer(customerId);
                suggestionsDiv.style.display = 'none';
            });
        });
    }
    
    // Load customer into form
    function loadCustomer(customerId) {
        const requestInfo = `POST api.php?page=customers&action=get_customer\nBody: customer_id=${customerId}`;
        
        fetch('?page=customers', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'action=get_customer&customer_id=' + customerId
        })
        .then(response => {
            return response.text().then(rawText => ({response, rawText}));
        })
        .then(({response, rawText}) => {
            try {
                const data = JSON.parse(rawText);
                updateDebugPanel(requestInfo, response, rawText, `SUCCESS: Customer loaded - ${data.customer?.lastname || 'Unknown'}`);
                
                if (data.customer) {
                    document.getElementById('form-action').value = 'update';
                    populateForm(data.customer);
                    showForm('view');
                } else {
                    updateDebugPanel(requestInfo, response, rawText, `ERROR: No customer data in response`);
                }
            } catch (parseError) {
                updateDebugPanel(requestInfo, response, rawText, `PARSE ERROR: ${parseError.message}`);
            }
        })
        .catch(error => {
            updateDebugPanel(requestInfo, {status: 'NETWORK_ERROR', statusText: error.message, headers: new Map()}, error.toString(), `NETWORK ERROR: ${error.message}`);
        });
    }
    
    // Populate form with customer data
    function populateForm(customer) {
        // Store original form data for cancel functionality
        storeOriginalFormData();
        
        // Core fields that exist
        document.getElementById('customer-id').value = customer.id;
        document.getElementById('cic').value = customer.cic || '';
        document.getElementById('lastname').value = customer.lastname || '';
        document.getElementById('firstname').value = customer.firstname || '';
        document.getElementById('middlename').value = customer.middlename || '';
        
        // Contact and TIN fields
        document.getElementById('tin_number').value = customer.tin_number || '';
        document.getElementById('is_senior_citizen').checked = customer.is_senior_citizen == 1;
        
        // Update senior citizen badge after setting checkbox
        updateSeniorCitizenBadge();
        document.getElementById('contact_number').value = customer.contact_number || '';
        document.getElementById('email').value = customer.email || '';
        document.getElementById('village_code').value = customer.village_code || '';
        
        // Block/Lot/Ordinal - use actual field names from database
        document.getElementById('block_number').value = customer.block || '';
        document.getElementById('lot_number').value = (customer.lot || '') + (customer.lot_suffix || '');
        document.getElementById('house_number').value = customer.ordinal || '';
        
        // Status fields (Two-tier system)
        document.getElementById('status').value = customer.status || 'active';
        document.getElementById('sub_status').value = customer.sub_status || '';
        document.getElementById('special_status').value = customer.special_status || '';
        document.getElementById('contract_status').value = customer.contract_status || 'no';
        document.getElementById('rate_class').value = customer.rate_class || 'RES';
        
        // Contract Information
        document.getElementById('contract_date').value = customer.contract_date || '';
        document.getElementById('contract_signed_by').value = customer.contract_signed_by || '';
        document.getElementById('new_service_connection_date').value = customer.new_service_connection_date || '';
        document.getElementById('move_in_date').value = customer.move_in_date || '';
        
        // Water Meter Information
        document.getElementById('meter_brand').value = customer.meter_brand || '';
        document.getElementById('meter_serial_no').value = customer.meter_serial_no || customer.meter_serial || '';
        document.getElementById('initial_reading').value = customer.initial_reading || '';
        document.getElementById('meter_location').value = customer.meter_location || 'Outside';
        document.getElementById('meter_installed_date').value = customer.meter_installed_date || '';
        document.getElementById('meter_testing_report').value = customer.meter_testing_report || '';
        
        // Installation Details
        document.getElementById('gi_nipple_size').value = customer.gi_nipple_size || '';
        document.getElementById('brass_ball_valve').value = customer.brass_ball_valve || '';
        document.getElementById('gi_st_elbow').value = customer.gi_st_elbow || '';
        document.getElementById('gi_cap').value = customer.gi_cap || '';
        document.getElementById('tail_piece').value = customer.tail_piece || '';
        document.getElementById('water_meter_type').value = customer.water_meter_type || '';
        document.getElementById('gi_elbow_reducer').value = customer.gi_elbow_reducer || '';
        
        // Administrative Fields
        document.getElementById('has_siphoning').checked = customer.has_siphoning == 1;
        
        // New Status Fields
        document.getElementById('cut_status').value = customer.cut_status || '';
        document.getElementById('installation_type').value = customer.installation_type || '';
        document.getElementById('remarks').value = customer.remarks || '';
        
        // Enhanced Meter Fields
        document.getElementById('current_reading').value = customer.current_reading || '';
        document.getElementById('reading_date').value = customer.reading_date || '';
        document.getElementById('meter_size').value = customer.meter_size || '';
        
        // Installation Component States
        document.getElementById('gi_nipple_installed').checked = customer.gi_nipple_installed == 1;
        document.getElementById('brass_ball_valve_installed').checked = customer.brass_ball_valve_installed == 1;
        document.getElementById('gi_st_elbow_installed').checked = customer.gi_st_elbow_installed == 1;
        document.getElementById('gi_cap_installed').checked = customer.gi_cap_installed == 1;
        document.getElementById('tail_piece_installed').checked = customer.tail_piece_installed == 1;
        document.getElementById('water_meter_installed').checked = customer.water_meter_installed == 1;
        document.getElementById('gi_elbow_reducer_installed').checked = customer.gi_elbow_reducer_installed == 1;
        document.getElementById('gate_valve_type').value = customer.gate_valve_type || '';
        
        // Quality Control Fields
        document.getElementById('last_meter_test_date').value = customer.last_meter_test_date || '';
        document.getElementById('next_meter_test_date').value = customer.next_meter_test_date || '';
        document.getElementById('calibration_status').value = customer.calibration_status || '';
        document.getElementById('test_technician').value = customer.test_technician || '';
        document.getElementById('test_certificate_no').value = customer.test_certificate_no || '';
        document.getElementById('accuracy_percentage').value = customer.accuracy_percentage || '';
        document.getElementById('quality_notes').value = customer.quality_notes || '';
        
        // Trigger status change handler to show/hide sub-status
        const statusField = document.getElementById('status');
        statusField.dispatchEvent(new Event('change'));
        
        // Trigger village change handler to set address format
        const villageField = document.getElementById('village_code');
        villageField.dispatchEvent(new Event('change'));
        
        // Update status badge for existing customers
        const statusBadge = document.getElementById('customer-status-badge');
        const customerStatus = customer.connection_status || customer.status || 'active';
        statusBadge.textContent = customerStatus.toUpperCase();
        statusBadge.className = `status-badge status-${customerStatus}`;
        statusBadge.style.display = 'inline-block'; // Show the badge for existing customers
        
        // Update form title
        document.getElementById('form-title-text').textContent = 
            `${customer.lastname}, ${customer.firstname} (${customer.cic})`;
        
        // Populate file display sections using new professional UI
        const files = {
            'contract_scan': customer.contract_scan_path,
            'water_meter_photo': customer.meter_photo_path,
            'installation_photo': customer.installation_photo_path
        };
        populateFileDisplay(files);
    }
    
    // Update file display for new form structure
    function populateFileDisplay(files) {
        const fileMapping = {
            'contract_scan': 'contract_scan',
            'water_meter_photo': 'water_meter_photo', 
            'installation_photo': 'installation_photo'
        };

        Object.keys(fileMapping).forEach(fileType => {
            const inputId = fileMapping[fileType];
            const fileInput = document.getElementById(inputId);
            
            if (!fileInput) return;
            
            const uploadArea = fileInput.parentElement.querySelector('.file-upload-area, .file-info-area');
            
            if (files[fileType]) {
                const fileNameValue = files[fileType];
                const filePath = `uploads/customers/${fileNameValue}`;
                const isImage = fileNameValue.toLowerCase().match(/\.(jpg|jpeg|png|gif|webp)$/);
                const inViewMode = uploadArea.classList.contains('disabled');
                // Always render delete button; view mode hides it via style.display
                const deleteBtn = `<button type="button" class="action-btn btn-danger"
                    style="${inViewMode ? 'display:none' : ''}"
                    onclick="clearFileFromCustomer('${inputId}')" title="Remove file">
                    <i class="bi bi-trash"></i></button>`;

                uploadArea.className = 'file-info-area' + (inViewMode ? ' disabled' : '');
                uploadArea.onclick = null;

                if (isImage) {
                    uploadArea.innerHTML = `
                        <div class="file-thumb-wrap">
                            <img src="${filePath}" class="file-thumb" alt="Photo"
                                onclick="previewImage('${filePath}')" title="Click to view"
                                onerror="this.parentElement.innerHTML='<span class=\\'thumb-missing\\'>Image not yet uploaded</span>'">
                        </div>
                        <div class="file-info-row">
                            <div class="file-name">${fileNameValue.split('/').pop()}</div>
                            <div class="file-actions">${deleteBtn}</div>
                        </div>`;
                } else {
                    const ext = fileNameValue.split('.').pop().toUpperCase();
                    const openBtn = `<button type="button" class="action-btn"
                        onclick="window.open('${filePath}', '_blank')" title="Open file">
                        <i class="bi bi-box-arrow-up-right"></i></button>`;
                    uploadArea.innerHTML = `
                        <div class="file-thumb-wrap">
                            <span class="file-ext-large">${ext}</span>
                        </div>
                        <div class="file-info-row">
                            <div class="file-name">${fileNameValue.split('/').pop()}</div>
                            <div class="file-actions">${openBtn}${deleteBtn}</div>
                        </div>`;
                }
            } else {
                // Reset to empty upload area
                resetUploadArea(inputId);
            }
        });

        // Sync contract status based on whether a contract file exists
        syncContractStatus(!!files['contract_scan']);
    }

    // Clear file from customer — updates DB and deletes file from disk
    window.clearFileFromCustomer = function(inputId) {
        const customerId = document.getElementById('customer-id').value;
        showFileConfirm('Delete this file? This cannot be undone.', () => {
            fetch('?page=customers', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: `action=delete_customer_file&customer_id=${customerId}&file_type=${inputId}`
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    resetUploadArea(inputId);
                    if (inputId === 'contract_scan') syncContractStatus(false);
                } else {
                    showToast(data.message || 'Could not delete file.', 'error');
                }
            })
            .catch(() => showToast('Network error deleting file.', 'error'));
        });
    };

    // Simple inline confirm for file operations
    function showFileConfirm(message, callback) {
        let modal = document.getElementById('file-confirm-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'file-confirm-modal';
            modal.className = 'modal';
            modal.innerHTML = `
                <div class="modal-content" style="max-width:380px;">
                    <div class="modal-header"><h3>Confirm</h3></div>
                    <div class="modal-body"><p id="file-confirm-msg"></p></div>
                    <div class="modal-footer">
                        <button class="btn btn-danger" id="file-confirm-yes">Delete</button>
                        <button class="btn btn-secondary" id="file-confirm-no">Cancel</button>
                    </div>
                </div>`;
            document.body.appendChild(modal);
            document.getElementById('file-confirm-no').addEventListener('click', () => { modal.style.display = 'none'; });
        }
        document.getElementById('file-confirm-msg').textContent = message;
        modal.style.display = 'flex';
        const yesBtn = document.getElementById('file-confirm-yes');
        const newYesBtn = yesBtn.cloneNode(true);
        yesBtn.parentNode.replaceChild(newYesBtn, yesBtn);
        newYesBtn.addEventListener('click', () => { modal.style.display = 'none'; callback(); });
    }

    // Image modal functionality with proper controls
    function openImageModal(imageSrc, fileName) {
        const modal = document.getElementById('imageModal');
        const modalImage = document.getElementById('modalImage');
        
        modalImage.src = imageSrc;
        modal.style.display = 'block';
        currentZoom = 1;
        modalImage.style.transform = `scale(${currentZoom})`;
        
        // Prevent body scroll
        document.body.style.overflow = 'hidden';
    }

    function closeImageModal() {
        const modal = document.getElementById('imageModal');
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        currentZoom = 1;
    }

    // Add file change event listeners for uploads
    document.addEventListener('DOMContentLoaded', function() {
        // File input change handlers
        ['contract_scan', 'water_meter_photo', 'installation_photo'].forEach(fileType => {
            const fileInput = document.getElementById(fileType);
            const fileLabel = document.getElementById(`${fileType}_label`);
            
            if (fileInput && fileLabel) {
                // Ensure label click triggers file input
                fileLabel.addEventListener('click', function(e) {
                    e.preventDefault();
                    fileInput.click();
                });
                
                // Handle file selection
                fileInput.addEventListener('change', function(e) {
                    if (e.target.files.length > 0) {
                        const file = e.target.files[0];
                        const displayContainer = document.getElementById(`${fileType}_display`);
                        const uploadLabel = document.getElementById(`${fileType}_label`);
                        const previewImg = document.getElementById(`${fileType}_img`);
                        const fileName = document.getElementById(`${fileType}_name`);
                        
                        // Create preview URL
                        const previewURL = URL.createObjectURL(file);
                        
                        // Show preview
                        if (previewImg) previewImg.src = previewURL;
                        if (fileName) fileName.textContent = file.name;
                        if (displayContainer) displayContainer.style.display = 'flex';
                        if (uploadLabel) uploadLabel.style.display = 'none';
                        
                        // Set up action buttons for preview
                        setupPreviewActions(fileType, previewURL, file.name);
                    }
                });
            }
        });
    });

    function setupPreviewActions(fileType, previewURL, fileName) {
        // Delete button for preview
        const deleteBtn = document.getElementById(`${fileType}_delete`);
        if (deleteBtn) {
            deleteBtn.onclick = () => {
                showFileConfirm('Remove this file?', () => {
                    document.getElementById(`${fileType}_display`).style.display = 'none';
                    document.getElementById(`${fileType}_label`).style.display = 'flex';
                    document.getElementById(fileType).value = '';
                    URL.revokeObjectURL(previewURL);
                });
            };
        }

        // View/Zoom button for preview
        const zoomBtn = document.getElementById(`${fileType}_zoom`);
        if (zoomBtn) {
            zoomBtn.onclick = () => openImageModal(previewURL, fileName);
        }

        // Make thumbnail clickable for zoom
        const thumbnailImg = document.getElementById(`${fileType}_img`);
        if (thumbnailImg) {
            thumbnailImg.onclick = () => openImageModal(previewURL, fileName);
        }
    }

    // Image modal functionality
    function openImageModal(imageSrc, fileName) {
        const modal = document.createElement('div');
        modal.className = 'image-modal';
        modal.innerHTML = `
            <div class="modal-overlay" onclick="closeImageModal(this)">
                <div class="modal-content" onclick="event.stopPropagation()">
                    <button class="modal-close" onclick="closeImageModal(this)" title="Close (ESC)">
                        <i class="bi bi-x"></i>
                    </button>
                    <div class="modal-image-container">
                        <img src="${imageSrc}" alt="${fileName}" class="modal-image" id="modalImage">
                    </div>
                    <div class="modal-controls">
                        <button class="modal-btn" onclick="zoomIn()">
                            <i class="bi bi-zoom-in"></i> Zoom In
                        </button>
                        <button class="modal-btn" onclick="zoomOut()">
                            <i class="bi bi-zoom-out"></i> Zoom Out
                        </button>
                        <button class="modal-btn" onclick="resetZoom()">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </button>
                        <button class="modal-btn" onclick="downloadFromModal('${imageSrc}', '${fileName}')">
                            <i class="bi bi-download"></i> Download
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        document.body.style.overflow = 'hidden';
        
        // ESC key to close
        document.addEventListener('keydown', handleModalKeydown);
    }

    // Modal control functions
    let currentZoom = 1;
    
    function closeImageModal(element) {
        const modal = element.closest('.image-modal');
        document.body.removeChild(modal);
        document.body.style.overflow = 'auto';
        document.removeEventListener('keydown', handleModalKeydown);
        currentZoom = 1;
    }
    
    function handleModalKeydown(e) {
        if (e.key === 'Escape') {
            const modal = document.querySelector('.image-modal');
            if (modal) closeImageModal(modal);
        }
    }
    
    function zoomIn() {
        currentZoom *= 1.2;
        document.getElementById('modalImage').style.transform = `scale(${currentZoom})`;
    }
    
    function zoomOut() {
        currentZoom /= 1.2;
        document.getElementById('modalImage').style.transform = `scale(${currentZoom})`;
    }
    
    function resetZoom() {
        currentZoom = 1;
        document.getElementById('modalImage').style.transform = 'scale(1)';
    }
    
    function downloadFromModal(src, fileName) {
        const link = document.createElement('a');
        link.href = src;
        link.download = fileName;
        link.click();
    }
    
    function openImageModal(imagePath) {
        const modal = document.getElementById('imageModal');
        const modalImage = document.getElementById('modalImage');
        
        modalImage.src = imagePath;
        modal.style.display = 'block';
        currentZoom = 1;
        modalImage.style.transform = `scale(${currentZoom})`;
        
        // Prevent body scroll
        document.body.style.overflow = 'hidden';
    }
    
    function closeImageModal() {
        const modal = document.getElementById('imageModal');
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    function deleteCustomerFile(fileType, fileName) {
        // Here you would make an AJAX call to delete the file
        // For now, just hide the display
        const displayDiv = document.getElementById(fileType + '_display');
        displayDiv.style.display = 'none';
        displayDiv.parentElement.classList.remove('file-display-visible');
        
        // TODO: Implement actual file deletion via AJAX
        console.log('Delete file:', fileType, fileName);
    }
    
    // Modal event listeners
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('imageModal');
        const closeBtn = document.getElementById('closeModal');
        const zoomInBtn = document.getElementById('zoomIn');
        const zoomOutBtn = document.getElementById('zoomOut');
        const resetBtn = document.getElementById('resetZoom');
        const modalImage = document.getElementById('modalImage');
        
        // Close modal events
        closeBtn.addEventListener('click', closeImageModal);
        modal.addEventListener('click', function(e) {
            if (e.target === modal || e.target.classList.contains('modal-overlay')) {
                closeImageModal();
            }
        });
        
        // Keyboard events
        document.addEventListener('keydown', function(e) {
            if (modal.style.display === 'block') {
                if (e.key === 'Escape') {
                    closeImageModal();
                } else if (e.key === '+' || e.key === '=') {
                    zoomIn();
                } else if (e.key === '-') {
                    zoomOut();
                } else if (e.key === '0') {
                    resetZoom();
                }
            }
        });
        
        // Zoom controls
        zoomInBtn.addEventListener('click', zoomIn);
        zoomOutBtn.addEventListener('click', zoomOut);
        resetBtn.addEventListener('click', resetZoom);
        
        function zoomIn() {
            currentZoom = Math.min(currentZoom * 1.2, 3);
            modalImage.style.transform = `scale(${currentZoom})`;
        }
        
        function zoomOut() {
            currentZoom = Math.max(currentZoom / 1.2, 0.5);
            modalImage.style.transform = `scale(${currentZoom})`;
        }
        
        function resetZoom() {
            currentZoom = 1;
            modalImage.style.transform = `scale(${currentZoom})`;
        }
    });
    
    // Show form in different modes
    // Store original form data for cancel functionality
    function storeOriginalFormData() {
        const form = document.getElementById('customer-form');
        const formData = new FormData(form);
        originalFormData = {};
        
        // Store all form field values
        for (let [key, value] of formData.entries()) {
            originalFormData[key] = value;
        }
        
        // Store checkbox states separately
        const checkboxes = form.querySelectorAll('input[type="checkbox"]');
        checkboxes.forEach(checkbox => {
            originalFormData[checkbox.name + '_checked'] = checkbox.checked;
        });
        
        // Store select values
        const selects = form.querySelectorAll('select');
        selects.forEach(select => {
            originalFormData[select.name] = select.value;
        });
        
        console.log('Original form data stored:', originalFormData);
    }
    
    // Restore original form data when canceling
    function restoreOriginalFormData() {
        if (Object.keys(originalFormData).length === 0) {
            console.log('No original form data to restore');
            return;
        }
        
        const form = document.getElementById('customer-form');
        
        // Restore text inputs and textareas
        const inputs = form.querySelectorAll('input[type="text"], input[type="email"], input[type="tel"], input[type="number"], input[type="date"], textarea');
        inputs.forEach(input => {
            if (originalFormData.hasOwnProperty(input.name)) {
                input.value = originalFormData[input.name] || '';
            }
        });
        
        // Restore checkboxes
        const checkboxes = form.querySelectorAll('input[type="checkbox"]');
        checkboxes.forEach(checkbox => {
            const checkedKey = checkbox.name + '_checked';
            if (originalFormData.hasOwnProperty(checkedKey)) {
                checkbox.checked = originalFormData[checkedKey];
                
                // Trigger change event for senior citizen badge
                if (checkbox.id === 'is_senior_citizen') {
                    checkbox.dispatchEvent(new Event('change'));
                }
            }
        });
        
        // Restore selects
        const selects = form.querySelectorAll('select');
        selects.forEach(select => {
            if (originalFormData.hasOwnProperty(select.name)) {
                select.value = originalFormData[select.name] || '';
            }
        });
        
        console.log('Original form data restored');
    }

    function showForm(mode) {
        document.getElementById('customer-form-card').style.display = 'block';
        isFormMode = true;
        
        const editBtn = document.getElementById('edit-mode');
        const saveBtn = document.getElementById('save-customer');
        const cancelBtn = document.getElementById('cancel-edit');
        const deleteBtn = document.getElementById('delete-customer');
        const formInputs = customerForm.querySelectorAll('input, select, textarea');
        const fileUploadAreas = customerForm.querySelectorAll('.file-upload-area, .file-info-area');

        if (mode === 'view') {
            // View mode - form disabled
            formInputs.forEach(input => input.disabled = true);

            // Disable file upload areas
            fileUploadAreas.forEach(area => {
                area.classList.add('disabled');
                area.onclick = null;
                // Hide delete buttons inside file-info-area
                area.querySelectorAll('.btn-danger').forEach(btn => btn.style.display = 'none');
            });
            
            // Add disabled styling classes to special containers
            document.querySelectorAll('.input-with-prefix').forEach(container => {
                if (container.querySelector('input:disabled')) {
                    container.classList.add('input-disabled');
                }
            });
            
            document.querySelectorAll('.installation-component').forEach(container => {
                container.classList.add('component-disabled');
            });
            
            document.querySelectorAll('.checkbox-label').forEach(label => {
                if (label.querySelector('input:disabled')) {
                    label.classList.add('checkbox-disabled');
                }
            });
            
            editBtn.style.display = 'inline-block';
            saveBtn.style.display = 'none';
            cancelBtn.style.display = 'none';
            deleteBtn.style.display = 'inline-block';
            document.getElementById('form-action').value = 'update';

            // Hide new-customer notices for existing customers
            document.querySelectorAll('.new-customer-notice').forEach(function(el) { el.style.display = 'none'; });
        } else if (mode === 'edit') {
            // Store original data when entering edit mode
            storeOriginalFormData();
            
            // Edit mode - form enabled
            formInputs.forEach(input => {
                if (input.id !== 'cic') input.disabled = false;
            });
            
            // Enable file upload areas
            fileUploadAreas.forEach(area => {
                area.classList.remove('disabled');
                area.onclick = null; // container never triggers upload — only the Choose File button does
                const fileInput = area.parentElement.querySelector('input[type="file"]');
                const chooseBtn = area.querySelector('.upload-browse-btn');
                if (chooseBtn) {
                    chooseBtn.disabled = false;
                    // Restore onclick — may have been stripped when rendered in view mode
                    if (fileInput && !chooseBtn.onclick) {
                        chooseBtn.onclick = function() { fileInput.click(); };
                    }
                }
                area.querySelectorAll('.btn-danger').forEach(btn => btn.style.display = '');
            });
            
            // Remove disabled styling classes
            document.querySelectorAll('.input-with-prefix').forEach(container => {
                container.classList.remove('input-disabled');
            });
            
            document.querySelectorAll('.installation-component').forEach(container => {
                container.classList.remove('component-disabled');
            });
            
            document.querySelectorAll('.checkbox-label').forEach(label => {
                label.classList.remove('checkbox-disabled');
            });
            
            editBtn.style.display = 'none';
            saveBtn.style.display = 'inline-block';
            cancelBtn.style.display = 'inline-block';
            deleteBtn.style.display = 'none';

            // Hide new-customer notices when editing existing customer
            document.querySelectorAll('.new-customer-notice').forEach(function(el) { el.style.display = 'none'; });
        } else if (mode === 'new') {
            // New mode - form enabled and empty
            formInputs.forEach(input => input.disabled = false);

            // Block fields not applicable during initial registration
            ['current_reading', 'reading_date',
             'last_meter_test_date', 'next_meter_test_date', 'calibration_status',
             'test_technician', 'test_certificate_no', 'accuracy_percentage', 'quality_notes'
            ].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.disabled = true;
            });
            
            // Enable file upload areas
            fileUploadAreas.forEach(area => {
                area.classList.remove('disabled');
                area.onclick = null; // container never triggers upload — only the Choose File button does
                const fileInput = area.parentElement.querySelector('input[type="file"]');
                const chooseBtn = area.querySelector('.upload-browse-btn');
                if (chooseBtn) {
                    chooseBtn.disabled = false;
                    // Restore onclick — may have been stripped when rendered in view mode
                    if (fileInput && !chooseBtn.onclick) {
                        chooseBtn.onclick = function() { fileInput.click(); };
                    }
                }
                area.querySelectorAll('.btn-danger').forEach(btn => btn.style.display = '');
            });
            
            // Remove disabled styling classes
            document.querySelectorAll('.input-with-prefix').forEach(container => {
                container.classList.remove('input-disabled');
            });
            
            document.querySelectorAll('.installation-component').forEach(container => {
                container.classList.remove('component-disabled');
            });
            
            document.querySelectorAll('.checkbox-label').forEach(label => {
                label.classList.remove('checkbox-disabled');
            });
            
            editBtn.style.display = 'none';
            saveBtn.style.display = 'inline-block';
            cancelBtn.style.display = 'inline-block';
            deleteBtn.style.display = 'none';
            document.getElementById('form-action').value = 'create';

            // Show new-customer informational notices
            document.querySelectorAll('.new-customer-notice').forEach(function(el) { el.style.display = ''; });
        }
    }
    
    // Show new customer form
    function showNewCustomerForm() {
        // Clear form
        document.getElementById('customer-form').reset();
        document.getElementById('customer-id').value = '';
        document.getElementById('form-title-text').textContent = 'New Customer';

        // Reset CIC preview state
        const cicInput  = document.getElementById('cic');
        const cicError  = document.getElementById('cic-error');
        const cicStatus = document.getElementById('cic-status-text');
        cicInput.value = '';
        cicInput.style.borderColor = '';
        cicError.style.display = 'none';
        cicStatus.textContent = '(fill in address to preview)';
        cicStatus.style.color = '#64748b';
        document.getElementById('cic-address-notice').style.display = 'none';
        
        // Clear all uploaded files
        clearAllUploadedFiles();
        syncContractStatus(false);
        
        // Hide status badge for new customers (they don't have a status yet)
        const statusBadge = document.getElementById('customer-status-badge');
        statusBadge.textContent = '';
        statusBadge.className = 'status-badge'; // Remove any status-specific classes
        statusBadge.style.display = 'none'; // Hide the badge completely
        
        showForm('new');
    }
    
    // Edit mode
    document.getElementById('edit-mode').addEventListener('click', function() {
        showForm('edit');
    });
    
    // Cancel edit
    document.getElementById('cancel-edit').addEventListener('click', function() {
        if (document.getElementById('customer-id').value) {
            // If editing existing customer, restore original data and go back to view mode
            restoreOriginalFormData();
            showForm('view');
        } else {
            // If new customer, hide the form completely
            document.getElementById('customer-form-card').style.display = 'none';
            isFormMode = false;
            // Clear form
            document.getElementById('customer-form').reset();
            document.getElementById('customer-id').value = '';
            clearAllUploadedFiles();
            originalFormData = {}; // Clear stored data
        }
    });
    
    // Real-time senior citizen badge display
    document.getElementById('is_senior_citizen').addEventListener('change', function() {
        updateSeniorCitizenBadge();
    });
    
    function updateSeniorCitizenBadge() {
        const isChecked = document.getElementById('is_senior_citizen').checked;
        const statusBadge = document.getElementById('customer-status-badge');
        const seniorBadge = document.getElementById('senior-citizen-badge');
        
        // Always update the main status badge independently
        const currentStatus = getCurrentCustomerStatus();
        if (statusBadge && currentStatus) {
            statusBadge.innerHTML = currentStatus.text;
            statusBadge.className = 'status-badge ' + currentStatus.class;
            statusBadge.style.display = 'inline-block';
        } else if (statusBadge) {
            statusBadge.style.display = 'none';
        }
        
        // Show/hide senior citizen badge independently
        if (seniorBadge) {
            seniorBadge.style.display = isChecked ? 'inline-block' : 'none';
        }
    }
    
    function getCurrentCustomerStatus() {
        // Get current customer status from form or stored data
        const statusField = document.querySelector('select[name="status"]');
        if (statusField && statusField.value) {
            return {
                text: statusField.value.charAt(0).toUpperCase() + statusField.value.slice(1),
                class: 'status-' + statusField.value
            };
        }
        return null;
    }

    // Delete customer
    document.getElementById('delete-customer').addEventListener('click', function() {
        const customerId = document.getElementById('customer-id').value;
        const customerName = document.getElementById('form-title-text').textContent;
        
        if (!customerId) {
            showFileConfirm('No customer selected.', () => {});
            return;
        }

        showFileConfirm(
            `Delete customer: ${customerName}?\n\nThis cannot be undone and will also delete all uploaded documents.`,
            () => {
                const deleteForm = document.createElement('form');
                deleteForm.method = 'POST';
                deleteForm.action = '?page=customers';
                deleteForm.style.display = 'none';
                const f1 = document.createElement('input'); f1.type='hidden'; f1.name='action'; f1.value='delete';
                const f2 = document.createElement('input'); f2.type='hidden'; f2.name='customer_id'; f2.value=customerId;
                deleteForm.appendChild(f1); deleteForm.appendChild(f2);
                document.body.appendChild(deleteForm);
                deleteForm.submit();
            }
        );
    });
    
    // Hide suggestions when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !suggestionsDiv.contains(e.target)) {
            suggestionsDiv.style.display = 'none';
        }
    });
    
    // Form validation and submission
    document.getElementById('customer-form').addEventListener('submit', function(e) {
        e.preventDefault(); // Always prevent default form submission
        
        if (!validateForm()) {
            return false;
        }
        
        // Show loading state
        const submitBtn = document.getElementById('save-customer');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="bi bi-spinner bi-spin"></i> Saving...';
        submitBtn.disabled = true;
        
        // Submit form via AJAX
        submitFormAjax(this)
            .then(result => {
                if (result.success) {
                    showSuccessMessage(result.message);
                    
                    // If it was a create operation, update the form to show the new customer
                    if (result.customer_id && document.getElementById('form-action').value === 'create') {
                        // Load the newly created customer
                        loadCustomer(result.customer_id);
                    }
                } else {
                    showFormError(result.message || 'An error occurred while saving the customer');
                }
            })
            .catch(error => {
                console.error('Form submission error:', error);
                showFormError('Network error: ' + error.message);
            })
            .finally(() => {
                // Restore button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
    });
    
    // Real-time validation
    setupRealTimeValidation();
    
    /**
     * Submit form via AJAX
     */
    async function submitFormAjax(form) {
        const formData = new FormData(form);
        
        try {
            const response = await fetch('?page=customers', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });
            
            // Check if the response is JSON
            const contentType = response.headers.get('content-type');
            if (contentType && contentType.includes('application/json')) {
                return await response.json();
            } else {
                // If it's HTML (redirect or error page), try to parse for success/error
                const text = await response.text();
                
                if (response.status >= 200 && response.status < 300) {
                    // Successful submission - likely redirected to success page
                    return {
                        success: true,
                        message: 'Customer saved successfully'
                    };
                } else {
                    // Check for error messages in HTML
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(text, 'text/html');
                    const errorDiv = doc.querySelector('.alert-error');
                    const errorMessage = errorDiv ? errorDiv.textContent.trim() : 'An error occurred';
                    
                    return {
                        success: false,
                        message: errorMessage
                    };
                }
            }
        } catch (error) {
            throw new Error('Failed to submit form: ' + error.message);
        }
    }
    
    /**
     * Show success message
     */
    function showSuccessMessage(message) {
        // Remove any existing messages
        clearFormError();
        
        let successDiv = document.getElementById('form-success');
        if (!successDiv) {
            successDiv = document.createElement('div');
            successDiv.id = 'form-success';
            successDiv.className = 'alert alert-success';
            document.getElementById('customer-form-card').insertBefore(successDiv, document.getElementById('customer-form'));
        }
        successDiv.innerHTML = '<i class="bi bi-check-circle"></i> ' + message;
        successDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            if (successDiv.parentNode) {
                successDiv.remove();
            }
        }, 5000);
    }
    
    /**
     * Validate the entire form
     */
    function validateForm() {
        const errors = [];
        
        // Required fields validation
        const requiredFields = [
            { id: 'lastname', name: 'Last Name' },
            { id: 'firstname', name: 'First Name' }
        ];
        
        // For new customers, village and address are required
        if (document.getElementById('form-action').value === 'create') {
            requiredFields.push(
                { id: 'village_code', name: 'Village' },
                { id: 'block_number', name: 'Block Number' },
                { id: 'lot_number', name: 'Lot Number' }
            );
        }
        
        requiredFields.forEach(field => {
            const element = document.getElementById(field.id);
            if (!element) {
                console.warn(`Element with ID '${field.id}' not found`);
                return;
            }
            
            if (!element.value.trim()) {
                errors.push(`${field.name} is required`);
                element.classList.add('error');
            } else {
                element.classList.remove('error');
            }
        });
        
        // Lot format validation (digits optionally followed by one letter, e.g. 6 or 6A)
        const lotEl = document.getElementById('lot_number');
        if (lotEl && lotEl.value.trim() && !/^\d+[A-Za-z]?$/.test(lotEl.value.trim())) {
            errors.push('Lot must be a number optionally followed by a letter (e.g. 6 or 6A)');
            lotEl.classList.add('error');
        }

        // Email validation
        const email = document.getElementById('email');
        if (email && email.value.trim() && !isValidEmail(email.value)) {
            errors.push('Please enter a valid email address');
            email.classList.add('error');
        } else if (email) {
            email.classList.remove('error');
        }
        
        // Numeric field validation
        const numericFields = [
            { id: 'block_number', name: 'Block Number', min: 1, max: 99 },
            { id: 'initial_reading', name: 'Initial Reading', min: 0 }
        ];
        
        numericFields.forEach(field => {
            const element = document.getElementById(field.id);
            if (element && element.value.trim()) {
                const value = parseFloat(element.value);
                if (isNaN(value) || value < field.min || (field.max && value > field.max)) {
                    errors.push(`${field.name} must be a number between ${field.min} and ${field.max || 'unlimited'}`);
                    element.classList.add('error');
                } else {
                    element.classList.remove('error');
                }
            }
        });
        
        // Date validation with enhanced business rules
        const dateFields = ['contract_date', 'new_service_connection_date', 'move_in_date', 'meter_installed_date', 'reading_date', 'last_meter_test_date', 'next_meter_test_date'];
        dateFields.forEach(fieldId => {
            const element = document.getElementById(fieldId);
            if (element && element.value.trim()) {
                if (!isValidDate(element.value)) {
                    errors.push(`${fieldId.replace(/_/g, ' ')} must be a valid date`);
                    element.classList.add('error');
                } else {
                    // Date range validation
                    const date = new Date(element.value);
                    const today = new Date();
                    const oneYearAgo = new Date(today.getFullYear() - 1, today.getMonth(), today.getDate());
                    const oneYearFromNow = new Date(today.getFullYear() + 1, today.getMonth(), today.getDate());
                    
                    // Future dates should be reasonable (within 1 year for most fields)
                    if (fieldId === 'next_meter_test_date' && date > oneYearFromNow) {
                        errors.push('Next meter test date should be within one year');
                        element.classList.add('error');
                    }
                    // Past dates should be reasonable (not more than 10 years ago)
                    else if (date < new Date(today.getFullYear() - 10, today.getMonth(), today.getDate())) {
                        errors.push(`${fieldId.replace(/_/g, ' ')} seems too far in the past`);
                        element.classList.add('error');
                    } else {
                        element.classList.remove('error');
                    }
                }
            } else if (element) {
                element.classList.remove('error');
            }
        });
        
        // Enhanced business rule validation
        const contractDate = document.getElementById('contract_date');
        const moveInDate = document.getElementById('move_in_date');
        const connectionDate = document.getElementById('new_service_connection_date');
        
        // Contract date should not be after move-in date
        if (contractDate && moveInDate && contractDate.value && moveInDate.value) {
            if (new Date(contractDate.value) > new Date(moveInDate.value)) {
                errors.push('Contract date should not be after move-in date');
                contractDate.classList.add('error');
                moveInDate.classList.add('error');
            }
        }
        
        // New service connection should be around the same time as move-in
        if (connectionDate && moveInDate && connectionDate.value && moveInDate.value) {
            const timeDiff = Math.abs(new Date(connectionDate.value) - new Date(moveInDate.value));
            const daysDiff = timeDiff / (1000 * 60 * 60 * 24);
            if (daysDiff > 30) {
                errors.push('Service connection date should be within 30 days of move-in date');
                connectionDate.classList.add('error');
            }
        }
        
        // Meter accuracy percentage validation
        const accuracyField = document.getElementById('accuracy_percentage');
        if (accuracyField && accuracyField.value.trim()) {
            const accuracy = parseFloat(accuracyField.value);
            if (isNaN(accuracy) || accuracy < 0 || accuracy > 100) {
                errors.push('Meter accuracy must be a percentage between 0 and 100');
                accuracyField.classList.add('error');
            } else {
                accuracyField.classList.remove('error');
            }
        }
        
        // Meter reading validation
        const initialReading = document.getElementById('initial_reading');
        const currentReading = document.getElementById('current_reading');
        
        if (initialReading && currentReading && initialReading.value && currentReading.value) {
            const initial = parseFloat(initialReading.value);
            const current = parseFloat(currentReading.value);
            
            if (!isNaN(initial) && !isNaN(current)) {
                // Current reading should be greater than or equal to initial reading
                if (current < initial) {
                    errors.push('Current reading cannot be less than initial reading');
                    currentReading.classList.add('error');
                }
                // Reasonable consumption check (not more than 1000 cubic meters difference)
                else if (current - initial > 1000) {
                    errors.push('Meter reading difference seems unusually high (>1000 cubic meters)');
                    currentReading.classList.add('error');
                } else {
                    currentReading.classList.remove('error');
                }
            }
        }
        
        // Phone number validation
        const contactNumber = document.getElementById('contact_number');
        if (contactNumber && contactNumber.value.trim()) {
            const phonePattern = /^(09|\+639)\d{9}$/;
            if (!phonePattern.test(contactNumber.value.replace(/\s+/g, ''))) {
                errors.push('Phone number should be a valid Philippine mobile number (09XXXXXXXXX or +639XXXXXXXXX)');
                contactNumber.classList.add('error');
            } else {
                contactNumber.classList.remove('error');
            }
        }
        
        // TIN validation
        const tinNumber = document.getElementById('tin_number');
        if (tinNumber && tinNumber.value.trim()) {
            const tinPattern = /^\d{3}-\d{3}-\d{3}-\d{3}$/;
            const tinValue = tinNumber.value.replace(/\s+/g, '');
            if (tinValue.length !== 12 || !/^\d{12}$/.test(tinValue.replace(/-/g, ''))) {
                errors.push('TIN number should be 12 digits (XXX-XXX-XXX-XXX format)');
                tinNumber.classList.add('error');
            } else {
                tinNumber.classList.remove('error');
            }
        }
        
        // Installation component validation - warn if components are marked as installed but no specs provided
        const componentFields = [
            'gi_nipple_size', 'brass_ball_valve', 'gi_st_elbow', 'gi_cap', 
            'tail_piece', 'water_meter_type', 'gi_elbow_reducer'
        ];
        
        componentFields.forEach(fieldName => {
            const specField = document.getElementById(fieldName);
            const installedField = document.getElementById(fieldName + '_installed');
            
            if (specField && installedField && installedField.checked && !specField.value.trim()) {
                errors.push(`${fieldName.replace(/_/g, ' ')} specification required when marked as installed`);
                specField.classList.add('error');
            } else if (specField) {
                specField.classList.remove('error');
            }
        });
        
        // Sub-status validation
        const status = document.getElementById('status');
        const subStatus = document.getElementById('sub_status');
        if (status && subStatus && status.value === 'inactive' && !subStatus.value) {
            errors.push('Sub-status is required when status is inactive');
            subStatus.classList.add('error');
        } else if (subStatus) {
            subStatus.classList.remove('error');
        }
        
        // File size validation
        const fileFields = ['contract_scan', 'meter_photo', 'installation_photo'];
        fileFields.forEach(fieldId => {
            const element = document.getElementById(fieldId);
            if (element && element.files && element.files[0]) {
                const file = element.files[0];
                if (file.size > 5 * 1024 * 1024) { // 5MB
                    errors.push(`${fieldId.replace(/_/g, ' ')} file must be smaller than 5MB`);
                    element.classList.add('error');
                } else {
                    element.classList.remove('error');
                }
            }
        });
        
        // Display errors
        if (errors.length > 0) {
            showFormError('Please fix the following errors:\n• ' + errors.join('\n• '));
            return false;
        }
        
        clearFormError();
        return true;
    }
    
    /**
     * Setup real-time validation for form fields
     */
    function setupRealTimeValidation() {
        // Email validation
        const emailField = document.getElementById('email');
        if (emailField) {
            emailField.addEventListener('blur', function() {
                if (this.value.trim() && !isValidEmail(this.value)) {
                    this.classList.add('error');
                    showFieldError(this, 'Please enter a valid email address');
                } else {
                    this.classList.remove('error');
                    clearFieldError(this);
                }
            });
        }
        
        // Numeric field validation
        const numericFields = ['block_number', 'house_number', 'initial_reading'];
        numericFields.forEach(fieldId => {
            const element = document.getElementById(fieldId);
            if (element) {
                element.addEventListener('blur', function() {
                    if (this.value.trim() && isNaN(parseFloat(this.value))) {
                        this.classList.add('error');
                        showFieldError(this, 'Must be a valid number');
                    } else {
                        this.classList.remove('error');
                        clearFieldError(this);
                    }
                });
            }
        });
        
        // Required field validation
        const requiredFields = ['lastname', 'firstname'];
        requiredFields.forEach(fieldId => {
            const element = document.getElementById(fieldId);
            if (element) {
                element.addEventListener('blur', function() {
                    if (!this.value.trim()) {
                        this.classList.add('error');
                        showFieldError(this, 'This field is required');
                    } else {
                        this.classList.remove('error');
                        clearFieldError(this);
                    }
                });
            }
        });
    }
    
    /**
     * Validate email format
     */
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    /**
     * Validate date format
     */
    function isValidDate(dateString) {
        const date = new Date(dateString);
        return date instanceof Date && !isNaN(date) && dateString.match(/^\d{4}-\d{2}-\d{2}$/);
    }
    
    /**
     * Show form-level error message
     */
    function showFormError(message) {
        let errorDiv = document.getElementById('form-error');
        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.id = 'form-error';
            errorDiv.className = 'alert alert-error';
            document.getElementById('customer-form-card').insertBefore(errorDiv, document.getElementById('customer-form'));
        }
        errorDiv.innerHTML = '<i class="bi bi-exclamation-triangle"></i> ' + message.replace(/\n/g, '<br>');
        errorDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    
    /**
     * Clear form-level error message
     */
    function clearFormError() {
        const errorDiv = document.getElementById('form-error');
        if (errorDiv) {
            errorDiv.remove();
        }
    }
    
    /**
     * Show field-level error message
     */
    function showFieldError(field, message) {
        clearFieldError(field);
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        errorDiv.textContent = message;
        field.parentNode.appendChild(errorDiv);
    }
    
    /**
     * Clear field-level error message
     */
    function clearFieldError(field) {
        const existingError = field.parentNode.querySelector('.field-error');
        if (existingError) {
            existingError.remove();
        }
    }
    
    /**
     * Initialize tab switching functionality
     */
    function initializeTabSwitching() {
        const tabButtons = document.querySelectorAll('.tab-btn');
        const tabPanes = document.querySelectorAll('.tab-pane');
        
        // Add click handlers to tab buttons
        tabButtons.forEach(button => {
            button.addEventListener('click', function() {
                const targetTab = this.dataset.tab;
                
                // Remove active class from all buttons and panes
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabPanes.forEach(pane => pane.classList.remove('active'));
                
                // Add active class to clicked button and corresponding pane
                this.classList.add('active');
                const targetPane = document.querySelector(`[data-tab-content="${targetTab}"]`);
                if (targetPane) {
                    targetPane.classList.add('active');
                }
            });
        });
    }
    
    // File upload handlers with drag & drop
    const fileInputs = ['contract_scan', 'water_meter_photo', 'installation_photo'];
    
    fileInputs.forEach(inputId => {
        const fileInput = document.getElementById(inputId);
        const uploadArea = fileInput.parentElement.querySelector('.file-upload-area');
        
        // File input change handler - handle both file selection AND cancellation
        fileInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                handleFileSelect(this, inputId + '_display');
                if (inputId === 'contract_scan') syncContractStatus(true);
            } else {
                // User cancelled the file picker - clear any existing file display
                resetUploadArea(this.id);
                if (inputId === 'contract_scan') syncContractStatus(false);
            }
        });
        
        // Drag & drop handlers - attach to parent container to persist
        const formCol = uploadArea.parentElement;
        
        formCol.addEventListener('dragover', function(e) {
            e.preventDefault();
            const currentUploadArea = this.querySelector('.file-upload-area, .file-info-area');
            currentUploadArea.classList.add('drag-over');
        });

        formCol.addEventListener('dragleave', function(e) {
            e.preventDefault();
            const currentUploadArea = this.querySelector('.file-upload-area, .file-info-area');
            currentUploadArea.classList.remove('drag-over');
        });

        formCol.addEventListener('drop', function(e) {
            e.preventDefault();
            const currentUploadArea = this.querySelector('.file-upload-area, .file-info-area');
            currentUploadArea.classList.remove('drag-over');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                handleFileSelect(fileInput, inputId + '_display');
                if (inputId === 'contract_scan') syncContractStatus(true);
            }
        });
    });
    
    function handleFileSelect(input, displayId) {
        const uploadArea = input.parentElement.querySelector('.file-upload-area, .file-info-area');

        if (input.files && input.files.length > 0) {
            const file = input.files[0];
            const isImage = file.type.startsWith('image/');
            const objectUrl = isImage ? URL.createObjectURL(file) : null;

            uploadArea.className = 'file-info-area';
            uploadArea.onclick = null;

            if (isImage) {
                uploadArea.innerHTML = `
                    <div class="file-thumb-wrap">
                        <img src="${objectUrl}" class="file-thumb" alt="Photo"
                            onclick="previewImage('${objectUrl}')" title="Click to view">
                    </div>
                    <div class="file-info-row">
                        <div class="file-name">${file.name}</div>
                        <div class="file-actions">
                            <button type="button" class="action-btn btn-danger" onclick="clearFile('${input.id}')" title="Remove"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>`;
            } else {
                const ext = file.name.split('.').pop().toUpperCase();
                uploadArea.innerHTML = `
                    <div class="file-info-row">
                        <span class="file-ext-badge">${ext}</span>
                        <div class="file-name">${file.name}</div>
                        <div class="file-actions">
                            <button type="button" class="action-btn btn-danger" onclick="clearFile('${input.id}')" title="Remove"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>`;
            }
        } else {
            resetUploadArea(input.id);
        }
    }
    
    function resetUploadArea(inputId) {
        const fileInput = document.getElementById(inputId);
        const uploadArea = fileInput.parentElement.querySelector('.file-upload-area, .file-info-area');
        const wasDisabled = uploadArea.classList.contains('disabled');

        uploadArea.className = 'file-upload-area' + (wasDisabled ? ' disabled' : '');
        uploadArea.onclick = null; // div itself never triggers upload
        uploadArea.innerHTML = `
            <div class="upload-text">Drag and drop files here<br>or click to upload</div>
            <button type="button" class="upload-browse-btn"
                ${wasDisabled ? 'disabled' : `onclick="document.getElementById('${inputId}').click()"`}>Choose File</button>
        `;
    }
    
    window.clearFile = function(inputId) {
        const fileInput = document.getElementById(inputId);
        fileInput.value = '';
        resetUploadArea(inputId);
        if (inputId === 'contract_scan') syncContractStatus(false);
    };

    // Sync contract_status dropdown with contract file presence
    function syncContractStatus(hasFile) {
        const select = document.getElementById('contract_status');
        if (!select) return;
        const yesOption = select.querySelector('option[value="yes"]');
        if (!yesOption) return;
        if (hasFile) {
            yesOption.disabled = false;
            if (select.value === 'no') select.value = 'yes';
        } else {
            yesOption.disabled = true;
            if (select.value === 'yes') select.value = 'no';
        }
    }
    
    // Clear all uploaded files in the form
    function clearAllUploadedFiles() {
        const fileInputIds = ['contract_scan', 'water_meter_photo', 'installation_photo'];
        fileInputIds.forEach(inputId => {
            const fileInput = document.getElementById(inputId);
            if (fileInput) {
                fileInput.value = '';
                resetUploadArea(inputId);
            }
        });
    }
    
    window.previewImage = function(src) {
        const modal = document.getElementById('imageModal');
        const modalImage = document.getElementById('modalImage');
        modalImage.src = src;
        modal.style.display = 'block';
    };
    
    window.closeModal = function() {
        const modal = document.getElementById('imageModal');
        modal.style.display = 'none';
    };
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    });
    
    <?php if ($selectedCustomer): ?>
    // Auto-load customer when coming from View Customer button
    // This is placed at the end to ensure all functions are defined
    setTimeout(function() {
        const customerData = <?= json_encode($selectedCustomer) ?>;
        console.log('Auto-loading customer:', customerData);
        
        if (typeof populateForm === 'function') {
            populateForm(customerData);
            showForm('view');
            console.log('Customer data populated successfully');
        } else {
            console.error('populateForm function not found');
        }
    }, 200);
    <?php endif; ?>
});
</script>