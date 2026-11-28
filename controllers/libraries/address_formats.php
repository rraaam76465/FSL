<?php
// Address Formats Controller - CRUD operations for address_formats table

// Load core classes if not already loaded
if (!class_exists('Database')) {
    require_once __DIR__ . '/../../core/Database.php';
}
if (!class_exists('Auth')) {
    require_once __DIR__ . '/../../core/Auth.php';
}
if (!class_exists('DataNormalizer')) {
    require_once __DIR__ . '/../../core/DataNormalizer.php';
}

/**
 * Create a new address format
 */
if (!function_exists('createAddressFormat')) {
function createAddressFormat($data) {
    try {
        // Validate required fields
        $validation = validateAddressFormatData($data);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => 'Validation failed: ' . implode(', ', $validation['errors'])];
        }
        
        $db = Database::getInstance();
        
        // Check if format ID already exists
        $existing = $db->selectOne("SELECT id FROM address_formats WHERE format_id = ?", [$data['format_id']]);
        if ($existing) {
            return ['success' => false, 'message' => 'Format ID already exists'];
        }
        
        // Prepare address format data
        $formatData = [
            'format_id' => strtoupper(trim($data['format_id'])),
            'format_name' => trim($data['format_name']),
            'block_prefix' => trim($data['block_prefix']),
            'lot_prefix' => trim($data['lot_prefix'] ?? ''),
            'description' => trim($data['description'] ?? ''),
            'is_active' => isset($data['is_active']) ? 1 : 0
        ];
        
        // Insert address format
        $formatId = $db->insert('address_formats', $formatData);
        
        return [
            'success' => true, 
            'message' => "Address format '{$formatData['format_id']} - {$formatData['format_name']}' created successfully",
            'format_id' => $formatId
        ];
        
    } catch (Exception $e) {
        error_log("Address format creation error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
}

/**
 * Update an existing address format
 */
if (!function_exists('updateAddressFormat')) {
function updateAddressFormat($data) {
    try {
        if (empty($data['id'])) {
            return ['success' => false, 'message' => 'Address format ID is required for update'];
        }
        
        // Validate required fields
        $validation = validateAddressFormatData($data, 'update');
        if (!$validation['valid']) {
            return ['success' => false, 'message' => 'Validation failed: ' . implode(', ', $validation['errors'])];
        }
        
        $db = Database::getInstance();
        $id = (int)$data['id'];
        
        // Get existing format
        $existingFormat = $db->selectOne("SELECT * FROM address_formats WHERE id = ?", [$id]);
        if (!$existingFormat) {
            return ['success' => false, 'message' => 'Address format not found'];
        }
        
        // Check if format ID already exists (excluding current record)
        $existing = $db->selectOne("SELECT id FROM address_formats WHERE format_id = ? AND id != ?", [$data['format_id'], $id]);
        if ($existing) {
            return ['success' => false, 'message' => 'Format ID already exists'];
        }
        
        // Prepare update data
        $formatData = [
            'format_id' => strtoupper(trim($data['format_id'])),
            'format_name' => trim($data['format_name']),
            'block_prefix' => trim($data['block_prefix']),
            'lot_prefix' => trim($data['lot_prefix'] ?? ''),
            'description' => trim($data['description'] ?? ''),
            'is_active' => isset($data['is_active']) ? 1 : 0
        ];
        
        // Update address format
        $rowsAffected = $db->update('address_formats', $formatData, 'id = ?', ['id' => $id]);
        
        if ($rowsAffected > 0) {
            return [
                'success' => true, 
                'message' => "Address format '{$formatData['format_id']} - {$formatData['format_name']}' updated successfully",
                'format_id' => $id
            ];
        } else {
            return ['success' => false, 'message' => 'No changes were made'];
        }
        
    } catch (Exception $e) {
        error_log("Address format update error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
}

/**
 * Delete an address format
 */
if (!function_exists('deleteAddressFormat')) {
function deleteAddressFormat($data) {
    try {
        if (empty($data['id'])) {
            return ['success' => false, 'message' => 'Address format ID is required for deletion'];
        }
        
        $db = Database::getInstance();
        $id = (int)$data['id'];
        
        // Get format details before deletion
        $format = $db->selectOne("SELECT format_id, format_name FROM address_formats WHERE id = ?", [$id]);
        if (!$format) {
            return ['success' => false, 'message' => 'Address format not found'];
        }
        
        // Check if format is used by villages
        $villageCount = $db->selectOne("SELECT COUNT(*) as count FROM village_codes WHERE address_format_id = ?", [$format['format_id']]);
        if ($villageCount['count'] > 0) {
            return ['success' => false, 'message' => "Cannot delete address format '{$format['format_id']}' - it is used by {$villageCount['count']} village(s)"];
        }
        
        // Delete format record
        $rowsAffected = $db->delete('address_formats', 'id = ?', [$id]);
        
        if ($rowsAffected > 0) {
            return [
                'success' => true, 
                'message' => "Address format '{$format['format_id']} - {$format['format_name']}' deleted successfully"
            ];
        } else {
            return ['success' => false, 'message' => 'Address format not found or already deleted'];
        }
        
    } catch (Exception $e) {
        error_log("Address format deletion error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
}

/**
 * Validate address format form data
 */
if (!function_exists('validateAddressFormatData')) {
function validateAddressFormatData($data, $operation = 'create') {
    $errors = [];
    
    // Required fields
    if (empty(trim($data['format_id'] ?? ''))) {
        $errors[] = 'Format ID is required';
    } elseif (!preg_match('/^[A-Z0-9]{1,10}$/', strtoupper(trim($data['format_id'])))) {
        $errors[] = 'Format ID must be 1-10 characters, letters and numbers only';
    }
    
    if (empty(trim($data['format_name'] ?? ''))) {
        $errors[] = 'Format name is required';
    } elseif (strlen(trim($data['format_name'])) > 100) {
        $errors[] = 'Format name cannot exceed 100 characters';
    }
    
    if (empty(trim($data['block_prefix'] ?? ''))) {
        $errors[] = 'Block prefix is required';
    } elseif (strlen(trim($data['block_prefix'])) > 20) {
        $errors[] = 'Block prefix cannot exceed 20 characters';
    }
    
    if (!empty($data['lot_prefix']) && strlen(trim($data['lot_prefix'])) > 20) {
        $errors[] = 'Lot prefix cannot exceed 20 characters';
    }
    
    if (!empty($data['description']) && strlen(trim($data['description'])) > 200) {
        $errors[] = 'Description cannot exceed 200 characters';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}
}

// Initialize auth if not already done
if (!isset($auth)) {
    try {
        $db = Database::getInstance();
        $auth = new Auth($db);
    } catch (Exception $e) {
        error_log("Auth initialization failed in address_formats controller: " . $e->getMessage());
        $auth = null;
    }
}

// Handle form submissions
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$message = $_GET['message'] ?? '';
$error = '';

try {
    switch ($action) {
        case 'create':
            $auth->requirePermission('address_formats.create');
            try {
                $result = createAddressFormat($_POST);
                
                // Check if this is an AJAX request
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode($result);
                    exit;
                } else {
                    if ($result['success']) {
                        header("Location: ?page=address-description&message=" . urlencode($result['message']));
                        exit;
                    } else {
                        $error = $result['message'];
                    }
                }
            } catch (Exception $e) {
                $error = "Failed to create address format: " . $e->getMessage();
                error_log($error);
                
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $error]);
                    exit;
                }
            }
            break;
            
        case 'update':
            $auth->requirePermission('address_formats.update');
            try {
                $result = updateAddressFormat($_POST);
                
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode($result);
                    exit;
                } else {
                    if ($result['success']) {
                        header("Location: ?page=address-description&message=" . urlencode($result['message']));
                        exit;
                    } else {
                        $error = $result['message'];
                    }
                }
            } catch (Exception $e) {
                $error = "Failed to update address format: " . $e->getMessage();
                error_log($error);
                
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $error]);
                    exit;
                }
            }
            break;
            
        case 'delete':
            $auth->requirePermission('address_formats.delete');
            try {
                $result = deleteAddressFormat($_POST);
                
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode($result);
                    exit;
                } else {
                    if ($result['success']) {
                        header("Location: ?page=address-description&message=" . urlencode($result['message']));
                        exit;
                    } else {
                        $error = $result['message'];
                    }
                }
            } catch (Exception $e) {
                $error = "Failed to delete address format: " . $e->getMessage();
                error_log($error);
                
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $error]);
                    exit;
                }
            }
            break;
            
        default:
            // For regular page load, check basic view permission
            try {
                $auth->requirePermission('address_formats.view');
            } catch (Exception $e) {
                header("Location: ?page=dashboard&error=access_denied");
                exit;
            }
            break;
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
    error_log("Address formats controller error: " . $e->getMessage());
}

// Get address formats for display
try {
    $db = Database::getInstance();
    $addressFormats = $db->select("
        SELECT * FROM address_formats 
        ORDER BY format_id
    ");
} catch (Exception $e) {
    $addressFormats = [];
    if (empty($error)) {
        $error = "Could not load address formats: " . $e->getMessage();
    }
}
?>