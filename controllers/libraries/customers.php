<?php
// Simplified Customer Controller - No model dependencies

// Load core classes if not already loaded
if (!class_exists('Database')) {
    require_once __DIR__ . '/../../core/Database.php';
}
if (!class_exists('Auth')) {
    require_once __DIR__ . '/../../core/Auth.php';
}
if (!class_exists('CICGenerator')) {
    require_once __DIR__ . '/../../core/CICGenerator.php';
}

// Initialize auth if not already done
if (!isset($auth)) {
    try {
        $db = Database::getInstance();
        $auth = new Auth($db);
    } catch (Exception $e) {
        error_log("Auth initialization failed in customer controller: " . $e->getMessage());
        $auth = null;
    }
}

// Handle form submissions
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$message = $_GET['message'] ?? '';
$error = '';

// Handle customer_id parameter for direct customer viewing
$selectedCustomer = null;
$customerId = $_GET['customer_id'] ?? null;
if ($customerId) {
    try {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare("
            SELECT c.*, v.village_name, r.name as rate_class_name
            FROM customers c
            LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
            LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
            WHERE c.id = ?
        ");
        $stmt->execute([$customerId]);
        $selectedCustomer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$selectedCustomer) {
            $error = "Customer not found";
        }
    } catch (Exception $e) {
        $error = "Error loading customer: " . $e->getMessage();
    }
}

// CIC preview — returns what CIC would be generated without writing the counter
if ($action === 'preview_cic' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    try {
        $pdo      = Database::getInstance()->getConnection();
        $village  = trim($_POST['village_code'] ?? '');
        $block    = (int)($_POST['block'] ?? 0);
        $lot_raw  = strtoupper(trim($_POST['lot'] ?? ''));
        preg_match('/^(\d+)([A-Z]?)$/', $lot_raw, $lm);
        $lot        = isset($lm[1]) ? (int)$lm[1] : 0;
        $lot_suffix = $lm[2] ?? '';

        if (!$village || $block < 1 || $lot < 1) {
            echo json_encode(['success' => false, 'message' => 'Village, block, and lot are required.']);
            exit;
        }

        // Check all accounts at this exact address (village + block + lot + suffix)
        $stmt = $pdo->prepare("
            SELECT cic, connection_status, lastname, firstname
            FROM customers
            WHERE village_code = ? AND block = ? AND lot = ? AND lot_suffix = ?
            ORDER BY cic ASC
        ");
        $stmt->execute([$village, $block, $lot, $lot_suffix]);
        $allAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Check for active/on-hold blocker
        $blocker = null;
        foreach ($allAccounts as $acc) {
            if (in_array($acc['connection_status'], ['active', 'on_hold'])) {
                $blocker = $acc;
                break;
            }
        }

        if ($blocker) {
            $status = $blocker['connection_status'] === 'on_hold' ? 'on hold' : 'active';
            $name   = trim($blocker['lastname'] . ', ' . $blocker['firstname']);
            echo json_encode([
                'success'  => false,
                'message'  => "This address already has an {$status} account.",
                'existing' => [
                    'cic'    => $blocker['cic'],
                    'name'   => $name,
                    'status' => $blocker['connection_status'],
                ]
            ]);
            exit;
        }

        // Address is free — peek at next ordinal without incrementing
        $stmt = $pdo->prepare("
            SELECT next_ordinal FROM cic_counters
            WHERE village_code = ? AND block = ? AND lot = ? AND lot_suffix = ?
        ");
        $stmt->execute([$village, $block, $lot, $lot_suffix]);
        $counter     = $stmt->fetch(PDO::FETCH_ASSOC);
        $nextOrdinal = $counter ? (int)$counter['next_ordinal'] : 1;
        $previewCIC  = sprintf('%s-%02d%02d%s-%03d', $village, $block, $lot, $lot_suffix, $nextOrdinal);

        // Previous (inactive) owners at this address
        $previous = array_map(fn($a) => [
            'cic'  => $a['cic'],
            'name' => trim($a['lastname'] . ', ' . $a['firstname']),
        ], $allAccounts);

        echo json_encode(['success' => true, 'cic' => $previewCIC, 'previous' => $previous]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Handle AJAX API calls FIRST, before any other processing
if ($action === 'search_api') {
    // Clear all output buffers and prevent any HTML
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Force JSON headers
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');
    header('Access-Control-Allow-Origin: *');
    
    try {
        // Quick auth check for AJAX - return JSON error instead of redirect
        try {
            $auth->requirePermission('customers.view');
        } catch (Exception $authError) {
            echo json_encode(['error' => 'Access denied', 'status' => 'auth_error']);
            exit;
        }
        
        $search = $_POST['search'] ?? '';
        
        if (strlen($search) >= 2) {
            // Direct PDO connection with error handling
            try {
                $pdo = new PDO("mysql:host=127.0.0.1;dbname=firststreamline_water;charset=utf8mb4", 'root', '');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                $searchTerm = "%{$search}%";
                
                // Simplified search query first
                $sql = "SELECT c.id, c.cic, c.lastname, c.firstname, c.village_code 
                        FROM customers c 
                        WHERE c.cic LIKE ? 
                           OR c.lastname LIKE ? 
                           OR c.firstname LIKE ?
                        ORDER BY c.cic 
                        LIMIT 10";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Add village names in a second step
                foreach ($results as &$customer) {
                    try {
                        $villageStmt = $pdo->prepare("SELECT village_name FROM village_codes WHERE village_code = ?");
                        $villageStmt->execute([$customer['village_code']]);
                        $village = $villageStmt->fetch(PDO::FETCH_ASSOC);
                        $customer['village_name'] = $village['village_name'] ?? $customer['village_code'];
                    } catch (Exception $ve) {
                        $customer['village_name'] = $customer['village_code'];
                    }
                }
                
                echo json_encode(['customers' => $results, 'status' => 'success']);
                
            } catch (PDOException $e) {
                echo json_encode(['error' => 'Database error: ' . $e->getMessage(), 'status' => 'error']);
            }
        } else {
            echo json_encode(['customers' => [], 'status' => 'success']);
        }
    } catch (Exception $e) {
        echo json_encode(['error' => 'System error: ' . $e->getMessage(), 'status' => 'error']);
    }
    
    // Force exit to prevent any HTML output
    exit;
}

try {
    switch ($action) {
        
        case 'create':
            $auth->requirePermission('customers.create');
            try {
                $result = createCustomer($_POST);
                
                // Check if this is an AJAX request
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    // Return JSON for AJAX requests
                    header('Content-Type: application/json');
                    echo json_encode($result);
                    exit;
                } else {
                    // Traditional form submission
                    if ($result['success']) {
                        header("Location: ?page=customers&message=" . urlencode($result['message']));
                        exit;
                    } else {
                        $error = $result['message'];
                    }
                }
            } catch (Exception $e) {
                $error = "Failed to create customer: " . $e->getMessage();
                error_log($error);
                
                // Return JSON error for AJAX requests
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $error]);
                    exit;
                }
            }
            break;
            
        case 'get_customer':
            // AJAX get customer endpoint - force JSON response
            try {
                // Clear all output buffers and prevent any HTML
                while (ob_get_level()) {
                    ob_end_clean();
                }
                
                // Force JSON headers
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-cache, must-revalidate');
                header('Access-Control-Allow-Origin: *');
                
                // Quick auth check for AJAX - return JSON error instead of redirect
                try {
                    $auth->requirePermission('customers.view');
                } catch (Exception $authError) {
                    echo json_encode(['error' => 'Access denied', 'status' => 'auth_error']);
                    die();
                }
                
                $customerId = $_POST['customer_id'] ?? '';
                
                if ($customerId) {
                    try {
                        // Direct PDO connection
                        $pdo = new PDO("mysql:host=127.0.0.1;dbname=firststreamline_water;charset=utf8mb4", 'root', '');
                        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                        
                        $sql = "SELECT c.*, COALESCE(v.village_name, c.village_code) as village_name
                                FROM customers c
                                LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                                WHERE c.id = ?";
                        
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([$customerId]);
                        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($customer) {
                            echo json_encode(['customer' => $customer, 'status' => 'success']);
                        } else {
                            echo json_encode(['error' => 'Customer not found', 'status' => 'error']);
                        }
                        
                    } catch (PDOException $e) {
                        echo json_encode(['error' => 'Database error: ' . $e->getMessage(), 'status' => 'error']);
                    }
                } else {
                    echo json_encode(['error' => 'Invalid customer ID', 'status' => 'error']);
                }
            } catch (Exception $e) {
                echo json_encode(['error' => 'System error: ' . $e->getMessage(), 'status' => 'error']);
            }
            
            // Force exit to prevent any HTML output
            die();
            
        case 'get_address_formats':
            // AJAX get address formats endpoint
            try {
                // Clear all output buffers and prevent any HTML
                while (ob_get_level()) {
                    ob_end_clean();
                }
                
                // Force JSON headers
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-cache, must-revalidate');
                header('Access-Control-Allow-Origin: *');
                
                // Quick auth check for AJAX
                try {
                    $auth->requirePermission('customers.view');
                } catch (Exception $authError) {
                    echo json_encode(['error' => 'Access denied', 'status' => 'auth_error']);
                    die();
                }
                
                // Get address formats
                try {
                    $pdo = new PDO("mysql:host=127.0.0.1;dbname=firststreamline_water;charset=utf8mb4", 'root', '');
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    
                    $sql = "SELECT 
                                af.format_id,
                                af.format_name,
                                af.block_prefix,
                                af.lot_prefix,
                                af.description
                            FROM address_formats af
                            WHERE af.is_active = 1
                            ORDER BY af.format_id";
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute();
                    $formats = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    echo json_encode(['address_formats' => $formats, 'status' => 'success']);
                    
                } catch (PDOException $e) {
                    echo json_encode(['error' => 'Database error: ' . $e->getMessage(), 'status' => 'error']);
                }
            } catch (Exception $e) {
                echo json_encode(['error' => 'System error: ' . $e->getMessage(), 'status' => 'error']);
            }
            
            // Force exit to prevent any HTML output
            die();
            
            
        case 'update':
            $auth->requirePermission('customers.update');
            try {
                $result = updateCustomer($_POST);
                
                // Check if this is an AJAX request
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    // Return JSON for AJAX requests
                    header('Content-Type: application/json');
                    echo json_encode($result);
                    exit;
                } else {
                    // Traditional form submission
                    if ($result['success']) {
                        header("Location: ?page=customers&message=" . urlencode($result['message']));
                        exit;
                    } else {
                        $error = $result['message'];
                    }
                }
            } catch (Exception $e) {
                $error = "Failed to update customer: " . $e->getMessage();
                error_log($error);
                
                // Return JSON error for AJAX requests
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $error]);
                    exit;
                }
            }
            break;
            
        case 'delete':
            $auth->requirePermission('customers.delete');
            try {
                $result = deleteCustomer($_POST);
                if ($result['success']) {
                    header("Location: ?page=customers&message=" . urlencode($result['message']));
                    exit;
                } else {
                    $error = $result['message'];
                }
            } catch (Exception $e) {
                $error = "Failed to delete customer: " . $e->getMessage();
                error_log($error);
            }
            break;

        case 'delete_customer_file':
            header('Content-Type: application/json');
            try {
                $auth->requirePermission('customers.edit');
                $customerId = (int)($_POST['customer_id'] ?? 0);
                $fileType   = $_POST['file_type'] ?? '';

                $colMap = [
                    'contract_scan'      => 'contract_scan_path',
                    'water_meter_photo'  => 'meter_photo_path',
                    'installation_photo' => 'installation_photo_path',
                ];
                if (!$customerId || !isset($colMap[$fileType])) {
                    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
                    exit;
                }

                $col      = $colMap[$fileType];
                $customer = $db->selectOne("SELECT `$col` FROM customers WHERE id = ?", [$customerId]);
                if (!$customer) {
                    echo json_encode(['success' => false, 'message' => 'Customer not found.']);
                    exit;
                }

                // Delete file from disk if it exists
                $path = $customer[$col] ?? '';
                if ($path) {
                    $fullPath = __DIR__ . '/../../uploads/customers/' . $path;
                    if (file_exists($fullPath)) {
                        unlink($fullPath);
                    }
                }

                $db->update('customers', [$col => null], 'id = ?', [$customerId]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;

        default:
            // For regular page load, check basic view permission
            try {
                $auth->requirePermission('customers.view');
            } catch (Exception $e) {
                header("Location: ?page=dashboard&error=access_denied");
                exit;
            }
            break;
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
    error_log("Customer controller error: " . $e->getMessage());
}

// Get village codes with address formats for dropdown
try {
    $db = Database::getInstance();
    $villageCodes = $db->select("
        SELECT 
            v.village_code, 
            v.village_name, 
            v.address_format_id,
            af.format_name,
            af.block_prefix,
            af.lot_prefix
        FROM village_codes v 
        LEFT JOIN address_formats af ON v.address_format_id = af.format_id 
        WHERE v.is_active = 1 
        ORDER BY v.village_code
    ");
} catch (Exception $e) {
    $villageCodes = [];
    if (empty($error)) {
        $error = "Could not load village data: " . $e->getMessage();
    }
}

// We don't need other dropdowns for now since the form isn't fully functional yet
$rateClasses = [];
$onHoldCauses = [];
$statistics = ['total_customers' => 0, 'active_customers' => 0];
$customers = []; // We load customers via AJAX now

/**
 * Create a new customer
 * 
 * @param array $data POST data from form
 * @return array Success/error result
 */
function createCustomer($data) {
    try {
        // Validate required fields
        $validation = validateCustomerData($data);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => 'Validation failed: ' . implode(', ', $validation['errors'])];
        }
        
        $db = Database::getInstance();
        $cicGenerator = new CICGenerator($db->getConnection());
        
        // Parse lot number + optional suffix from combined field (e.g. "6A" → lot=6, suffix='A')
        $lot_raw = strtoupper(trim($data['lot_number'] ?? ''));
        preg_match('/^(\d+)([A-Z]?)$/', $lot_raw, $lm);
        $lot_num    = isset($lm[1]) ? (int)$lm[1] : 0;
        $lot_suffix = $lm[2] ?? '';

        // Generate CIC
        $cic = $cicGenerator->generateCIC(
            $data['village_code'],
            (int)$data['block_number'],
            $lot_num,
            $lot_suffix
        );
        
        // Prepare customer info for better file naming
        $customerInfo = [
            'lastname' => formatTitleCase(trim($data['lastname'])),
            'firstname' => formatTitleCase(trim($data['firstname'])),
            'cic' => $cic
        ];
        
        // Handle file uploads with customer info
        $fileUploadResult = handleFileUploads($data, null, $customerInfo);
        
        // Prepare customer data - ALL database fields supported
        $customerData = [
            // Core Identity Fields
            'cic' => $cic,
            'village_code' => $data['village_code'],
            'block' => (int)$data['block_number'],
            'lot' => $lot_num,
            'lot_suffix' => $lot_suffix,
            'ordinal' => (int)($data['house_number'] ?? 1),
            
            // Personal Information - Apply proper Title Case
            'lastname' => formatTitleCase(trim($data['lastname'])),
            'firstname' => formatTitleCase(trim($data['firstname'])),
            'middlename' => formatTitleCase(trim($data['middlename'] ?? '')),
            'tin_number' => trim($data['tin_number'] ?? ''),
            'is_senior_citizen' => isset($data['is_senior_citizen']) ? 1 : 0,
            
            // Contact Information
            'contact_number' => trim($data['contact_number'] ?? ''),
            'email' => trim($data['email'] ?? ''),
            
            // Service Information  
            'rate_class' => $data['rate_class'] ?? 'RES',
            'status' => $data['status'] ?? 'active',
            'connection_status' => $data['status'] ?? 'active',
            'sub_status' => ($data['status'] === 'inactive' && !empty($data['sub_status'])) ? $data['sub_status'] : null,
            'special_status' => !empty($data['special_status']) ? $data['special_status'] : null,
            
            // Contract Information
            'has_contract' => (($data['contract_status'] ?? 'no') === 'yes') ? 1 : 0,
            'contract_status' => $data['contract_status'] ?? 'no',
            'contract_date' => !empty($data['contract_date']) ? $data['contract_date'] : null,
            'date_signed' => !empty($data['contract_date']) ? $data['contract_date'] : null, // Legacy field
            'contract_signed_by' => trim($data['contract_signed_by'] ?? ''),
            'signed_by' => trim($data['contract_signed_by'] ?? ''), // Legacy field  
            'new_service_connection_date' => !empty($data['new_service_connection_date']) ? $data['new_service_connection_date'] : null,
            'move_in_date' => !empty($data['move_in_date']) ? $data['move_in_date'] : null,
            
            // Water Meter Information
            'meter_serial_no' => trim($data['meter_serial_no'] ?? ''),
            'meter_serial' => trim($data['meter_serial_no'] ?? ''), // Legacy field
            'meter_brand' => trim($data['meter_brand'] ?? ''),
            'meter_location' => $data['meter_location'] ?? 'outside',
            'meter_installed_date' => !empty($data['meter_installed_date']) ? $data['meter_installed_date'] : null,
            'meter_date_installed' => !empty($data['meter_installed_date']) ? $data['meter_installed_date'] : null, // Legacy field
            'initial_reading' => !empty($data['initial_reading']) ? (float)$data['initial_reading'] : 0,
            'current_reading' => !empty($data['current_reading']) ? (float)$data['current_reading'] : 0,
            'reading_date' => !empty($data['reading_date']) ? $data['reading_date'] : null,
            'meter_size' => !empty($data['meter_size']) ? $data['meter_size'] : '1/2',
            'meter_testing_report' => trim($data['meter_testing_report'] ?? ''),
            
            // Installation Details
            'gi_nipple_size' => trim($data['gi_nipple_size'] ?? ''),
            'brass_ball_valve' => trim($data['brass_ball_valve'] ?? ''),
            'gi_st_elbow' => trim($data['gi_st_elbow'] ?? ''),
            'gi_cap' => trim($data['gi_cap'] ?? ''),
            'tail_piece' => trim($data['tail_piece'] ?? ''),
            'water_meter_type' => trim($data['water_meter_type'] ?? ''),
            'gi_elbow_reducer' => trim($data['gi_elbow_reducer'] ?? ''),
            
            // Administrative Fields
            'has_siphoning' => isset($data['has_siphoning']) ? 1 : 0,
            
            // New Status Fields
            'cut_status' => !empty($data['cut_status']) ? $data['cut_status'] : null,
            'installation_type' => !empty($data['installation_type']) ? $data['installation_type'] : null,
            'remarks' => trim($data['remarks'] ?? ''),
            
            // Installation Component States
            'gi_nipple_installed' => isset($data['gi_nipple_installed']) ? 1 : 0,
            'brass_ball_valve_installed' => isset($data['brass_ball_valve_installed']) ? 1 : 0,
            'gi_st_elbow_installed' => isset($data['gi_st_elbow_installed']) ? 1 : 0,
            'gi_cap_installed' => isset($data['gi_cap_installed']) ? 1 : 0,
            'tail_piece_installed' => isset($data['tail_piece_installed']) ? 1 : 0,
            'water_meter_installed' => isset($data['water_meter_installed']) ? 1 : 0,
            'gi_elbow_reducer_installed' => isset($data['gi_elbow_reducer_installed']) ? 1 : 0,
            'gate_valve_type' => !empty($data['gate_valve_type']) ? $data['gate_valve_type'] : null,
            
            // Quality Control Fields
            'last_meter_test_date' => !empty($data['last_meter_test_date']) ? $data['last_meter_test_date'] : null,
            'next_meter_test_date' => !empty($data['next_meter_test_date']) ? $data['next_meter_test_date'] : null,
            'calibration_status' => !empty($data['calibration_status']) ? $data['calibration_status'] : null,
            'test_technician' => trim($data['test_technician'] ?? ''),
            'test_certificate_no' => trim($data['test_certificate_no'] ?? ''),
            'accuracy_percentage' => !empty($data['accuracy_percentage']) ? (float)$data['accuracy_percentage'] : null,
            'quality_notes' => trim($data['quality_notes'] ?? '')
        ];
        
        // Add file upload paths to customer data
        if (!empty($fileUploadResult['contract_scan'])) {
            $customerData['contract_scan_path'] = $fileUploadResult['contract_scan'];
        }
        if (!empty($fileUploadResult['meter_photo'])) {
            $customerData['meter_photo_path'] = $fileUploadResult['meter_photo'];
        }
        if (!empty($fileUploadResult['installation_photo'])) {
            $customerData['installation_photo_path'] = $fileUploadResult['installation_photo'];
        }
        
        // Insert customer
        $customerId = $db->insert('customers', $customerData);
        
        return [
            'success' => true, 
            'message' => "Customer created successfully with CIC: {$cic}",
            'customer_id' => $customerId,
            'cic' => $cic
        ];
        
    } catch (Exception $e) {
        error_log("Customer creation error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Update an existing customer
 * 
 * @param array $data POST data from form
 * @return array Success/error result
 */
function updateCustomer($data) {
    try {
        if (empty($data['customer_id'])) {
            return ['success' => false, 'message' => 'Customer ID is required for update'];
        }
        
        // Validate required fields
        $validation = validateCustomerData($data, 'update');
        if (!$validation['valid']) {
            return ['success' => false, 'message' => 'Validation failed: ' . implode(', ', $validation['errors'])];
        }
        
        $db = Database::getInstance();
        $customerId = (int)$data['customer_id'];
        
        // Get existing customer
        $existingCustomer = $db->selectOne("SELECT * FROM customers WHERE id = ?", [$customerId]);
        if (!$existingCustomer) {
            return ['success' => false, 'message' => 'Customer not found'];
        }
        
        // Prepare customer info for better file naming
        $customerInfo = [
            'lastname' => formatTitleCase(trim($data['lastname'])),
            'firstname' => formatTitleCase(trim($data['firstname'])), 
            'cic' => $existingCustomer['cic']
        ];
        
        // Handle file uploads (pass existing customer for file replacement)
        $fileUploadResult = handleFileUploads($data, $existingCustomer, $customerInfo);
        
        // Prepare update data (exclude CIC and address components which shouldn't change)
        $customerData = [
            // Personal Information
            'lastname' => trim($data['lastname']),
            'firstname' => trim($data['firstname']),
            'middlename' => trim($data['middlename'] ?? ''),
            'tin_number' => trim($data['tin_number'] ?? ''),
            'is_senior_citizen' => isset($data['is_senior_citizen']) ? 1 : 0,
            
            // Contact Information
            'contact_number' => trim($data['contact_number'] ?? ''),
            'email' => trim($data['email'] ?? ''),
            
            // Service Information
            'rate_class' => $data['rate_class'] ?? 'RES',
            'status' => $data['status'] ?? 'active',
            'connection_status' => $data['status'] ?? 'active',
            'sub_status' => ($data['status'] === 'inactive' && !empty($data['sub_status'])) ? $data['sub_status'] : null,
            'special_status' => !empty($data['special_status']) ? $data['special_status'] : null,
            
            // Contract Information
            'has_contract' => (($data['contract_status'] ?? 'no') === 'yes') ? 1 : 0,
            'contract_status' => $data['contract_status'] ?? 'no',
            'contract_date' => !empty($data['contract_date']) ? $data['contract_date'] : null,
            'contract_signed_by' => trim($data['contract_signed_by'] ?? ''),
            'new_service_connection_date' => !empty($data['new_service_connection_date']) ? $data['new_service_connection_date'] : null,
            'move_in_date' => !empty($data['move_in_date']) ? $data['move_in_date'] : null,
            
            // Water Meter Information
            'meter_serial_no' => trim($data['meter_serial_no'] ?? ''),
            'meter_brand' => trim($data['meter_brand'] ?? ''),
            'meter_location' => $data['meter_location'] ?? 'outside',
            'meter_installed_date' => !empty($data['meter_installed_date']) ? $data['meter_installed_date'] : null,
            'initial_reading' => !empty($data['initial_reading']) ? (float)$data['initial_reading'] : 0,
            'meter_testing_report' => trim($data['meter_testing_report'] ?? ''),
            
            // Installation Details
            'gi_nipple_size' => trim($data['gi_nipple_size'] ?? ''),
            'brass_ball_valve' => trim($data['brass_ball_valve'] ?? ''),
            'gi_st_elbow' => trim($data['gi_st_elbow'] ?? ''),
            'gi_cap' => trim($data['gi_cap'] ?? ''),
            'tail_piece' => trim($data['tail_piece'] ?? ''),
            'water_meter_type' => trim($data['water_meter_type'] ?? ''),
            'gi_elbow_reducer' => trim($data['gi_elbow_reducer'] ?? ''),
            
            // Administrative Fields
            'has_siphoning' => isset($data['has_siphoning']) ? 1 : 0,
            
            // New Status Fields
            'cut_status' => !empty($data['cut_status']) ? $data['cut_status'] : null,
            'installation_type' => !empty($data['installation_type']) ? $data['installation_type'] : null,
            'remarks' => trim($data['remarks'] ?? ''),
            
            // Enhanced Meter Fields
            'current_reading' => !empty($data['current_reading']) ? (float)$data['current_reading'] : 0,
            'reading_date' => !empty($data['reading_date']) ? $data['reading_date'] : null,
            'meter_size' => !empty($data['meter_size']) ? $data['meter_size'] : '1/2',
            
            // Installation Component States
            'gi_nipple_installed' => isset($data['gi_nipple_installed']) ? 1 : 0,
            'brass_ball_valve_installed' => isset($data['brass_ball_valve_installed']) ? 1 : 0,
            'gi_st_elbow_installed' => isset($data['gi_st_elbow_installed']) ? 1 : 0,
            'gi_cap_installed' => isset($data['gi_cap_installed']) ? 1 : 0,
            'tail_piece_installed' => isset($data['tail_piece_installed']) ? 1 : 0,
            'water_meter_installed' => isset($data['water_meter_installed']) ? 1 : 0,
            'gi_elbow_reducer_installed' => isset($data['gi_elbow_reducer_installed']) ? 1 : 0,
            'gate_valve_type' => !empty($data['gate_valve_type']) ? $data['gate_valve_type'] : null,
            
            // Quality Control Fields
            'last_meter_test_date' => !empty($data['last_meter_test_date']) ? $data['last_meter_test_date'] : null,
            'next_meter_test_date' => !empty($data['next_meter_test_date']) ? $data['next_meter_test_date'] : null,
            'calibration_status' => !empty($data['calibration_status']) ? $data['calibration_status'] : null,
            'test_technician' => trim($data['test_technician'] ?? ''),
            'test_certificate_no' => trim($data['test_certificate_no'] ?? ''),
            'accuracy_percentage' => !empty($data['accuracy_percentage']) ? (float)$data['accuracy_percentage'] : null,
            'quality_notes' => trim($data['quality_notes'] ?? '')
        ];
        
        // Add file paths only if files were uploaded
        if (!empty($fileUploadResult['contract_scan'])) {
            $customerData['contract_scan_path'] = $fileUploadResult['contract_scan'];
        }
        if (!empty($fileUploadResult['meter_photo'])) {
            $customerData['meter_photo_path'] = $fileUploadResult['meter_photo'];
        }
        if (!empty($fileUploadResult['installation_photo'])) {
            $customerData['installation_photo_path'] = $fileUploadResult['installation_photo'];
        }
        
        // Update customer
        $rowsAffected = $db->update('customers', $customerData, 'id = :customer_id', ['customer_id' => $customerId]);
        
        if ($rowsAffected > 0) {
            return [
                'success' => true, 
                'message' => "Customer updated successfully (CIC: {$existingCustomer['cic']})",
                'customer_id' => $customerId
            ];
        } else {
            return ['success' => false, 'message' => 'No changes were made'];
        }
        
    } catch (Exception $e) {
        error_log("Customer update error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Validate customer form data
 * 
 * @param array $data Form data
 * @param string $operation 'create' or 'update'
 * @return array Validation result
 */
function validateCustomerData($data, $operation = 'create') {
    $errors = [];
    
    // Required fields
    if (empty(trim($data['lastname'] ?? ''))) {
        $errors[] = 'Last name is required';
    }
    if (empty(trim($data['firstname'] ?? ''))) {
        $errors[] = 'First name is required';
    }
    
    if ($operation === 'create') {
        if (empty($data['village_code'])) {
            $errors[] = 'Village is required';
        }
        if (empty($data['block_number']) || !is_numeric($data['block_number']) || $data['block_number'] < 1 || $data['block_number'] > 99) {
            $errors[] = 'Valid block number (1-99) is required';
        }
        if (empty($data['lot_number']) || !is_numeric($data['lot_number']) || $data['lot_number'] < 1 || $data['lot_number'] > 99) {
            $errors[] = 'Valid lot number (1-99) is required';
        }
    }
    
    // Email validation if provided
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    // Date validation
    $dateFields = ['contract_date', 'new_service_connection_date', 'move_in_date', 'meter_installed_date'];
    foreach ($dateFields as $field) {
        if (!empty($data[$field]) && !validateDate($data[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' must be a valid date';
        }
    }
    
    // Numeric validation
    if (!empty($data['initial_reading']) && !is_numeric($data['initial_reading'])) {
        $errors[] = 'Initial reading must be a number';
    }
    
    if (!empty($data['house_number']) && (!is_numeric($data['house_number']) || $data['house_number'] < 1)) {
        $errors[] = 'Owner sequence must be a positive number';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Handle file uploads for customer documents
 * 
 * @param array $data Form data
 * @param array|null $existingCustomer Existing customer data for updates
 * @param array|null $customerInfo Customer info for file naming
 * @return array Upload results
 */
function handleFileUploads($data, $existingCustomer = null, $customerInfo = null) {
    $uploadResults = [];
    $uploadDir = 'uploads/customers/';
    
    // Create upload directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileFields = [
        'contract_scan'      => ['db' => 'contract_scan',      'subdir' => ''],
        'meter_photo'        => ['db' => 'meter_photo',        'subdir' => ''],
        'installation_photo' => ['db' => 'installation_photo', 'subdir' => 'installation/'],
    ];

    foreach ($fileFields as $field => $cfg) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            try {
                $targetDir = $uploadDir . $cfg['subdir'];
                if ($cfg['subdir'] && !is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $fileName = uploadFile($_FILES[$field], $targetDir, $field, $customerInfo);
                $uploadResults[$field] = $cfg['subdir'] . $fileName;

                // Delete old file if updating
                if ($existingCustomer && !empty($existingCustomer[$cfg['db'] . '_path'])) {
                    $oldFile = $uploadDir . $existingCustomer[$cfg['db'] . '_path'];
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }
            } catch (Exception $e) {
                error_log("File upload error for {$field}: " . $e->getMessage());
            }
        }
    }
    
    return $uploadResults;
}

/**
 * Upload a single file with WebP conversion for images
 * 
 * @param array $file $_FILES array element
 * @param string $uploadDir Upload directory
 * @param string $prefix File prefix
 * @param array $customerInfo Customer info for better file naming
 * @return string Generated filename
 * @throws Exception if upload fails
 */
function uploadFile($file, $uploadDir, $prefix, $customerInfo = null) {
    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception("File too large (max 5MB)");
    }
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception("Invalid file type. Only JPEG, PNG, GIF, and PDF files are allowed");
    }
    
    // Generate customer-friendly filename
    $originalExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
    
    if ($customerInfo && isset($customerInfo['lastname']) && isset($customerInfo['firstname'])) {
        // Create customer-friendly filename: LastName_FirstName_DocumentType_CIC
        $lastName = preg_replace('/[^A-Za-z0-9]/', '', $customerInfo['lastname']);
        $firstName = preg_replace('/[^A-Za-z0-9]/', '', $customerInfo['firstname']);
        $docType = ucfirst(str_replace('_', '', $prefix)); // contract_scan -> Contract
        $cic = isset($customerInfo['cic']) ? '_' . $customerInfo['cic'] : '';
        
        $baseFileName = $lastName . '_' . $firstName . '_' . $docType . $cic;
    } else {
        // Fallback to timestamp-based naming
        $baseFileName = $prefix . '_' . date('Y-m-d_H-i-s') . '_' . uniqid();
    }
    
    // Move uploaded file temporarily
    $tempPath = $uploadDir . 'temp_' . $baseFileName . '.' . $originalExtension;
    if (!move_uploaded_file($file['tmp_name'], $tempPath)) {
        throw new Exception("Failed to save uploaded file");
    }
    
    // Convert images to WebP for space savings (50% compression)
    if (in_array($file['type'], ['image/jpeg', 'image/png', 'image/gif'])) {
        $webpFileName = $baseFileName . '.webp';
        $webpPath = $uploadDir . $webpFileName;
        
        try {
            // Convert to WebP
            $success = convertToWebP($tempPath, $webpPath, $file['type']);
            
            if ($success) {
                // Remove temporary file
                unlink($tempPath);
                return $webpFileName;
            } else {
                // Fallback: keep original if conversion fails
                $fallbackFileName = $baseFileName . '.' . $originalExtension;
                $fallbackPath = $uploadDir . $fallbackFileName;
                rename($tempPath, $fallbackPath);
                return $fallbackFileName;
            }
        } catch (Exception $e) {
            // Fallback: keep original if conversion fails
            $fallbackFileName = $baseFileName . '.' . $originalExtension;
            $fallbackPath = $uploadDir . $fallbackFileName;
            rename($tempPath, $fallbackPath);
            return $fallbackFileName;
        }
    } else {
        // For PDFs, keep original format
        $fileName = $baseFileName . '.' . $originalExtension;
        $filePath = $uploadDir . $fileName;
        rename($tempPath, $filePath);
        return $fileName;
    }
}

/**
 * Convert image to WebP format with compression
 * 
 * @param string $sourcePath Source image path
 * @param string $targetPath Target WebP path
 * @param string $mimeType Source image MIME type
 * @return bool Success status
 */
function convertToWebP($sourcePath, $targetPath, $mimeType) {
    // Check if WebP support is available
    if (!function_exists('imagewebp')) {
        return false;
    }
    
    $sourceImage = null;
    
    // Create image resource based on type
    switch ($mimeType) {
        case 'image/jpeg':
            $sourceImage = imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $sourceImage = imagecreatefrompng($sourcePath);
            break;
        case 'image/gif':
            $sourceImage = imagecreatefromgif($sourcePath);
            break;
        default:
            return false;
    }
    
    if ($sourceImage === false) {
        return false;
    }
    
    // Convert palette images to truecolor for WebP compatibility
    $width = imagesx($sourceImage);
    $height = imagesy($sourceImage);
    
    // Create a new truecolor image
    $trueColorImage = imagecreatetruecolor($width, $height);
    
    // Enable alpha blending for PNG transparency
    imagealphablending($trueColorImage, false);
    imagesavealpha($trueColorImage, true);
    
    // Copy palette image to truecolor
    imagecopy($trueColorImage, $sourceImage, 0, 0, 0, 0, $width, $height);
    
    // Convert to WebP with 50% quality for good compression
    $success = imagewebp($trueColorImage, $targetPath, 50);
    
    // Clean up both images
    imagedestroy($sourceImage);
    imagedestroy($trueColorImage);
    
    return $success;
}

/**
 * Delete a customer
 * 
 * @param array $data POST data from form
 * @return array Success/error result
 */
function deleteCustomer($data) {
    try {
        if (empty($data['customer_id'])) {
            return ['success' => false, 'message' => 'Customer ID is required for deletion'];
        }
        
        $db = Database::getInstance();
        $customerId = (int)$data['customer_id'];
        
        // Get customer details before deletion
        $customer = $db->selectOne("SELECT cic, firstname, lastname, contract_scan_path, meter_photo_path, installation_photo_path FROM customers WHERE id = ?", [$customerId]);
        if (!$customer) {
            return ['success' => false, 'message' => 'Customer not found'];
        }
        
        // Begin transaction for cleanup
        $db->beginTransaction();
        
        try {
            // Delete related records first (if any exist)
            // This would include bills, payments, etc. when those modules are implemented
            
            // Delete uploaded files
            $uploadDir = 'uploads/customers/';
            $filesToDelete = ['contract_scan_path', 'meter_photo_path', 'installation_photo_path'];
            
            foreach ($filesToDelete as $fileField) {
                if (!empty($customer[$fileField])) {
                    $filePath = $uploadDir . $customer[$fileField];
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
            }
            
            // Delete customer record
            $rowsAffected = $db->delete('customers', 'id = ?', [$customerId]);
            
            if ($rowsAffected > 0) {
                $db->commit();
                return [
                    'success' => true, 
                    'message' => "Customer deleted successfully: {$customer['firstname']} {$customer['lastname']} (CIC: {$customer['cic']})"
                ];
            } else {
                $db->rollback();
                return ['success' => false, 'message' => 'Customer not found or already deleted'];
            }
            
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
        
    } catch (Exception $e) {
        error_log("Customer deletion error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Validate date format
 * 
 * @param string $date Date string
 * @param string $format Expected format
 * @return bool True if valid
 */
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Format text as proper Title Case
 * 
 * @param string $text Input text
 * @return string Properly formatted title case text
 */
function formatTitleCase($text) {
    if (empty($text)) {
        return '';
    }
    
    // Convert to lowercase first, then title case
    $text = strtolower(trim($text));
    
    // Handle special cases for names and common words
    $specialWords = [
        'de' => 'de',      // "Maria de Santos"
        'del' => 'del',    // "Juan del Mar" 
        'la' => 'la',      // "Rosa la Cruz"
        'van' => 'van',    // "John van Der Berg"
        'von' => 'von',    // "Maria von Habsburg"
        'mc' => 'Mc',      // "John McDonald" -> "John McDonald"
        'mac' => 'Mac',    // "Ian MacLeod" -> "Ian MacLeod"
        'o\'' => 'O\'',    // "Patrick O'Connor" -> "Patrick O'Connor"
    ];
    
    // Roman numerals should stay uppercase
    $romanNumerals = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];
    
    // Split by spaces and capitalize each word
    $words = explode(' ', $text);
    $formattedWords = [];
    
    foreach ($words as $word) {
        if (empty($word)) continue;
        
        // Check for special prefixes
        $formatted = ucfirst($word);
        
        // Handle Mc/Mac prefixes
        if (preg_match('/^mc([a-z]+)$/i', $word, $matches)) {
            $formatted = 'Mc' . ucfirst($matches[1]);
        } elseif (preg_match('/^mac([a-z]+)$/i', $word, $matches)) {
            $formatted = 'Mac' . ucfirst($matches[1]);
        } elseif (preg_match('/^o\'([a-z]+)$/i', $word, $matches)) {
            $formatted = 'O\'' . ucfirst($matches[1]);
        } else {
            // Check if it's a Roman numeral (including compounds like "II-A")
            $upperWord = strtoupper($word);
            if (in_array($upperWord, $romanNumerals)) {
                $formatted = $upperWord;
            } elseif (preg_match('/^([IVX]+)-([A-Z]+)$/i', $word, $matches)) {
                // Handle compound Roman numerals like "II-A", "IV-B"
                $romanPart = strtoupper($matches[1]);
                $letterPart = strtoupper($matches[2]);
                if (in_array($romanPart, $romanNumerals)) {
                    $formatted = $romanPart . '-' . $letterPart;
                } else {
                    $formatted = ucfirst($word);
                }
            } else {
                // Check if it's a special word that should stay lowercase
                $lowerWord = strtolower($word);
                if (isset($specialWords[$lowerWord])) {
                    $formatted = $specialWords[$lowerWord];
                } else {
                    $formatted = ucfirst($word);
                }
            }
        }
        
        $formattedWords[] = $formatted;
    }
    
    return implode(' ', $formattedWords);
}

// Load dropdown data for form
try {
    $db = Database::getInstance();
    
    // Load villages for dropdown
    $villagesStmt = $db->prepare("
        SELECT v.village_code, v.village_name,
            af.block_prefix,
            af.lot_prefix
        FROM village_codes v 
        LEFT JOIN address_formats af ON v.address_format_id = af.format_id 
        WHERE v.is_active = 1 
        ORDER BY v.village_code
    ");
    $villagesStmt->execute();
    $villages = $villagesStmt->fetchAll();
    
    // Load meter sizes for dropdown
    $meterSizesStmt = $db->prepare("
        SELECT size_id, size_description, diameter_inches 
        FROM meter_sizes 
        WHERE is_active = 1 
        ORDER BY CAST(size_id AS UNSIGNED) ASC
    ");
    $meterSizesStmt->execute();
    $meterSizes = $meterSizesStmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error loading dropdown data: " . $e->getMessage());
    $villages = [];
    $meterSizes = [];
}
?>