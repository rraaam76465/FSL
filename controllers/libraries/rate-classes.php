<?php
// Rate Classes Controller - Library Management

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
            $stmt = $db->prepare("INSERT INTO rate_classes (rate_class_id, name, minimum_charge, minimum_volume, rate_per_cubic, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([
                strtoupper($_POST['rate_class_id']),
                $_POST['name'],
                $_POST['minimum_charge'],
                $_POST['minimum_volume'],
                $_POST['rate_per_cubic'],
                isset($_POST['is_active']) ? 1 : 0
            ]);
            
            if ($result) {
                $message = 'Rate class created successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error creating rate class: ' . $e->getMessage();
        }
    }
    
    if ($action === 'update') {
        try {
            $stmt = $db->prepare("UPDATE rate_classes SET rate_class_id = ?, name = ?, minimum_charge = ?, minimum_volume = ?, rate_per_cubic = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([
                strtoupper($_POST['rate_class_id']),
                $_POST['name'],
                $_POST['minimum_charge'],
                $_POST['minimum_volume'],
                $_POST['rate_per_cubic'],
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['rate_class_id_pk']
            ]);
            
            if ($result) {
                $message = 'Rate class updated successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error updating rate class: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete') {
        try {
            $stmt = $db->prepare("DELETE FROM rate_classes WHERE id = ?");
            $result = $stmt->execute([$_POST['rate_class_id']]);
            
            if ($result) {
                $message = 'Rate class deleted successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error deleting rate class: ' . $e->getMessage();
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

// Fetch all rate classes with logical sorting
try {
    $stmt = $db->prepare("SELECT * FROM rate_classes ORDER BY minimum_charge ASC, rate_class_id ASC");
    $stmt->execute();
    $rate_classes = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error fetching rate classes: ' . $e->getMessage();
    $rate_classes = [];
}
?>