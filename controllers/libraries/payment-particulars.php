<?php
// Payment Particulars Controller - Library Management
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
            $payment_code = strtoupper(trim($_POST['payment_code']));
            $payment_name = trim($_POST['payment_name']);
            $description = trim($_POST['description']);
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($payment_code) || empty($payment_name)) {
                throw new Exception('Code and name are required.');
            }
            
            $stmt = $pdo->prepare("INSERT INTO payment_particulars (payment_code, payment_name, description, is_active) VALUES (?, ?, ?, ?)");
            $stmt->execute([$payment_code, $payment_name, $description, $is_active]);
            
            $response = ['success' => true, 'message' => 'Payment particular created successfully'];
            
        } elseif ($action === 'update') {
            $payment_particular_id = intval($_POST['payment_particular_id']);
            $payment_code = strtoupper(trim($_POST['payment_code']));
            $payment_name = trim($_POST['payment_name']);
            $description = trim($_POST['description']);
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($payment_code) || empty($payment_name)) {
                throw new Exception('Code and name are required.');
            }
            
            $stmt = $pdo->prepare("UPDATE payment_particulars SET payment_code = ?, payment_name = ?, description = ?, is_active = ? WHERE payment_particular_id = ?");
            $stmt->execute([$payment_code, $payment_name, $description, $is_active, $payment_particular_id]);
            
            $response = ['success' => true, 'message' => 'Payment particular updated successfully'];
            
        } elseif ($action === 'delete') {
            $payment_particular_id = intval($_POST['payment_particular_id']);
            
            $stmt = $pdo->prepare("DELETE FROM payment_particulars WHERE payment_particular_id = ?");
            $stmt->execute([$payment_particular_id]);
            
            $response = ['success' => true, 'message' => 'Payment particular deleted successfully'];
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

// Fetch all payment particulars
try {
    $stmt = $pdo->query("SELECT * FROM payment_particulars ORDER BY payment_name ASC");
    $paymentParticulars = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = 'Failed to fetch payment particulars: ' . $e->getMessage();
    $paymentParticulars = [];
}
?>