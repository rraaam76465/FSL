<?php
// Developer Controller - Library Management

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
            $stmt = $db->prepare("INSERT INTO developers (developer_id, developer_name, developer_initial, is_active) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([
                strtoupper($_POST['developer_id']),
                $_POST['developer_name'],
                strtoupper($_POST['developer_initial']),
                isset($_POST['is_active']) ? 1 : 0
            ]);
            
            if ($result) {
                $message = 'Developer created successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error creating developer: ' . $e->getMessage();
        }
    }
    
    if ($action === 'update') {
        try {
            $stmt = $db->prepare("UPDATE developers SET developer_id = ?, developer_name = ?, developer_initial = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([
                strtoupper($_POST['developer_id']),
                $_POST['developer_name'],
                strtoupper($_POST['developer_initial']),
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['developer_id_pk']
            ]);
            
            if ($result) {
                $message = 'Developer updated successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error updating developer: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete') {
        try {
            $stmt = $db->prepare("DELETE FROM developers WHERE id = ?");
            $result = $stmt->execute([$_POST['company_id']]);
            
            if ($result) {
                $message = 'Developer deleted successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error deleting developer: ' . $e->getMessage();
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

// Fetch all companies with logical sorting
try {
    $stmt = $db->prepare("SELECT * FROM developers ORDER BY developer_id ASC");
    $stmt->execute();
    $developers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error fetching developers: ' . $e->getMessage();
    $developers = [];
}
?>