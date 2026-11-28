<?php
// Banks Controller - Library Management

// Database connection
try {
    $db = new PDO('mysql:host=127.0.0.1;dbname=firststreamline_water', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        try {
            $stmt = $db->prepare("INSERT INTO banks (bank_code, bank_name, bank_branch, bank_address, contact_number, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([
                strtoupper($_POST['bank_code']),
                $_POST['bank_name'],
                $_POST['bank_branch'],
                $_POST['bank_address'],
                $_POST['contact_number'],
                isset($_POST['is_active']) ? 1 : 0
            ]);
            
            if ($result) {
                $message = 'Bank created successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error creating bank: ' . $e->getMessage();
        }
    }
    
    if ($action === 'update') {
        try {
            $stmt = $db->prepare("UPDATE banks SET bank_code = ?, bank_name = ?, bank_branch = ?, bank_address = ?, contact_number = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([
                strtoupper($_POST['bank_code']),
                $_POST['bank_name'],
                $_POST['bank_branch'],
                $_POST['bank_address'],
                $_POST['contact_number'],
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['bank_id_pk']
            ]);
            
            if ($result) {
                $message = 'Bank updated successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error updating bank: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete') {
        try {
            $stmt = $db->prepare("DELETE FROM banks WHERE id = ?");
            $result = $stmt->execute([$_POST['bank_id']]);
            
            if ($result) {
                $message = 'Bank deleted successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error deleting bank: ' . $e->getMessage();
        }
    }
    
    // Handle AJAX requests
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => empty($error),
            'message' => empty($error) ? $message : $error
        ]);
        exit;
    }
}

// Fetch all banks with logical sorting
try {
    $stmt = $db->prepare("SELECT * FROM banks ORDER BY bank_code ASC");
    $stmt->execute();
    $banks = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error fetching banks: ' . $e->getMessage();
    $banks = [];
}
?>