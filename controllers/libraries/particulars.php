<?php
// Particulars Controller - Library Management
require_once __DIR__ . '/../../core/Database.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$error = '';
$message = '';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'create') {
            $particular_code = strtoupper(trim($_POST['particular_code']));
            $particular_name = trim($_POST['particular_name']);
            $description = trim($_POST['description']);
            $amount = floatval($_POST['amount']);
            $category = $_POST['category'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            // Validation
            if (empty($particular_code) || empty($particular_name) || empty($category)) {
                throw new Exception('Code, name, and category are required.');
            }
            
            $stmt = $pdo->prepare("INSERT INTO particulars (particular_code, particular_name, description, amount, category, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$particular_code, $particular_name, $description, $amount, $category, $is_active]);
            
            $response = ['success' => true, 'message' => 'Particular created successfully'];
            
        } elseif ($action === 'update') {
            $particular_id = intval($_POST['particular_id']);
            $particular_code = strtoupper(trim($_POST['particular_code']));
            $particular_name = trim($_POST['particular_name']);
            $description = trim($_POST['description']);
            $amount = floatval($_POST['amount']);
            $category = $_POST['category'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            // Validation
            if (empty($particular_code) || empty($particular_name) || empty($category)) {
                throw new Exception('Code, name, and category are required.');
            }
            
            $stmt = $pdo->prepare("UPDATE particulars SET particular_code = ?, particular_name = ?, description = ?, amount = ?, category = ?, is_active = ? WHERE particular_id = ?");
            $stmt->execute([$particular_code, $particular_name, $description, $amount, $category, $is_active, $particular_id]);
            
            $response = ['success' => true, 'message' => 'Particular updated successfully'];
            
        } elseif ($action === 'delete') {
            $particular_id = intval($_POST['particular_id']);
            
            $stmt = $pdo->prepare("DELETE FROM particulars WHERE particular_id = ?");
            $stmt->execute([$particular_id]);
            
            $response = ['success' => true, 'message' => 'Particular deleted successfully'];
        }
        
        // Return JSON response for AJAX requests
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        }
        
        $message = $response['message'];
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        
        // Return JSON error for AJAX requests
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error]);
            exit;
        }
    }
}

// Fetch all particulars
try {
    $stmt = $pdo->query("SELECT * FROM particulars ORDER BY category ASC, particular_name ASC");
    $particulars = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = 'Failed to fetch particulars: ' . $e->getMessage();
    $particulars = [];
}
?>