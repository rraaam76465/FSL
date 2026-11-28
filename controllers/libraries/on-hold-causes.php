<?php
// On Hold Causes Controller - Library Management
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
            $code = strtoupper(trim($_POST['code']));
            $description = trim($_POST['description']);
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($code) || empty($description)) {
                throw new Exception('Code and description are required.');
            }
            
            $stmt = $pdo->prepare("INSERT INTO on_hold_causes (code, description, is_active) VALUES (?, ?, ?)");
            $stmt->execute([$code, $description, $is_active]);
            
            $response = ['success' => true, 'message' => 'On hold cause created successfully'];
            
        } elseif ($action === 'update') {
            $id = intval($_POST['id']);
            $code = strtoupper(trim($_POST['code']));
            $description = trim($_POST['description']);
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($code) || empty($description)) {
                throw new Exception('Code and description are required.');
            }
            
            $stmt = $pdo->prepare("UPDATE on_hold_causes SET code = ?, description = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$code, $description, $is_active, $id]);
            
            $response = ['success' => true, 'message' => 'On hold cause updated successfully'];
            
        } elseif ($action === 'delete') {
            $id = intval($_POST['id']);
            
            $stmt = $pdo->prepare("DELETE FROM on_hold_causes WHERE id = ?");
            $stmt->execute([$id]);
            
            $response = ['success' => true, 'message' => 'On hold cause deleted successfully'];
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
        
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error]);
            exit;
        }
    }
}

// Fetch all on hold causes
try {
    $stmt = $pdo->query("SELECT * FROM on_hold_causes ORDER BY code ASC");
    $onHoldCauses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = 'Failed to fetch on hold causes: ' . $e->getMessage();
    $onHoldCauses = [];
}
?>