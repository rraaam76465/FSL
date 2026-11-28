<?php
// Enhanced Villages Controller - Library Management with all fields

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
            $stmt = $db->prepare("INSERT INTO villages (village_id, village_name, short_name, address, water_tank_id, company, minimum_usage, compute_zero_usage, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([
                strtoupper($_POST['village_id']),
                $_POST['village_name'],
                $_POST['short_name'],
                $_POST['address'],
                $_POST['water_tank_id'] ?: null,
                $_POST['company'],
                $_POST['minimum_usage'],
                isset($_POST['compute_zero_usage']) ? 1 : 0,
                $_POST['status']
            ]);
            
            if ($result) {
                $message = 'Village created successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error creating village: ' . $e->getMessage();
        }
    }
    
    if ($action === 'update') {
        try {
            $stmt = $db->prepare("UPDATE villages SET village_id = ?, village_name = ?, short_name = ?, address = ?, water_tank_id = ?, company = ?, minimum_usage = ?, compute_zero_usage = ?, status = ? WHERE id = ?");
            $result = $stmt->execute([
                strtoupper($_POST['village_id']),
                $_POST['village_name'],
                $_POST['short_name'],
                $_POST['address'],
                $_POST['water_tank_id'] ?: null,
                $_POST['company'],
                $_POST['minimum_usage'],
                isset($_POST['compute_zero_usage']) ? 1 : 0,
                $_POST['status'],
                $_POST['village_id_pk']
            ]);
            
            if ($result) {
                $message = 'Village updated successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error updating village: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete') {
        try {
            $stmt = $db->prepare("DELETE FROM villages WHERE id = ?");
            $result = $stmt->execute([$_POST['village_id']]);
            
            if ($result) {
                $message = 'Village deleted successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error deleting village: ' . $e->getMessage();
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

// Fetch all villages with water tank information
try {
    $stmt = $db->prepare("
        SELECT v.*, wt.tank_name 
        FROM villages v 
        LEFT JOIN water_tanks wt ON v.water_tank_id = wt.id 
        ORDER BY v.village_id ASC
    ");
    $stmt->execute();
    $villages = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error fetching villages: ' . $e->getMessage();
    $villages = [];
}

// Fetch water tanks for dropdown
try {
    $stmt = $db->prepare("SELECT id, tank_name FROM water_tanks WHERE is_active = 1 ORDER BY tank_name ASC");
    $stmt->execute();
    $water_tanks = $stmt->fetchAll();
} catch (PDOException $e) {
    $water_tanks = [];
}
?>