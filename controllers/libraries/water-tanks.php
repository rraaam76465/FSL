<?php
// Water Tanks Controller - Library Management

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
            $stmt = $db->prepare("INSERT INTO water_tanks (tank_id, tank_name, location, capacity_liters, status, installation_date, last_maintenance, notes, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([
                strtoupper($_POST['tank_id']),
                $_POST['tank_name'],
                $_POST['location'],
                $_POST['capacity_liters'],
                $_POST['status'],
                $_POST['installation_date'] ?: null,
                $_POST['last_maintenance'] ?: null,
                $_POST['notes'],
                isset($_POST['is_active']) ? 1 : 0
            ]);
            
            if ($result) {
                $message = 'Water tank created successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error creating water tank: ' . $e->getMessage();
        }
    }
    
    if ($action === 'update') {
        try {
            $stmt = $db->prepare("UPDATE water_tanks SET tank_id = ?, tank_name = ?, location = ?, capacity_liters = ?, status = ?, installation_date = ?, last_maintenance = ?, notes = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([
                strtoupper($_POST['tank_id']),
                $_POST['tank_name'],
                $_POST['location'],
                $_POST['capacity_liters'],
                $_POST['status'],
                $_POST['installation_date'] ?: null,
                $_POST['last_maintenance'] ?: null,
                $_POST['notes'],
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['tank_id_pk']
            ]);
            
            if ($result) {
                $message = 'Water tank updated successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error updating water tank: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete') {
        try {
            $stmt = $db->prepare("DELETE FROM water_tanks WHERE id = ?");
            $result = $stmt->execute([$_POST['tank_id']]);
            
            if ($result) {
                $message = 'Water tank deleted successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error deleting water tank: ' . $e->getMessage();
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

// Fetch all water tanks with logical sorting
try {
    $stmt = $db->prepare("SELECT * FROM water_tanks ORDER BY tank_id ASC");
    $stmt->execute();
    $water_tanks = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error fetching water tanks: ' . $e->getMessage();
    $water_tanks = [];
}
?>