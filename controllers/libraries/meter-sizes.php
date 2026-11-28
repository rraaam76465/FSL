<?php
// Meter Sizes Controller - Library Management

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
            $stmt = $db->prepare("INSERT INTO meter_sizes (size_id, size_description, diameter_inches, is_active) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([
                $_POST['size_id'],
                $_POST['size_description'],
                $_POST['diameter_inches'],
                isset($_POST['is_active']) ? 1 : 0
            ]);
            
            if ($result) {
                $message = 'Meter size created successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error creating meter size: ' . $e->getMessage();
        }
    }
    
    if ($action === 'update') {
        try {
            $stmt = $db->prepare("UPDATE meter_sizes SET size_id = ?, size_description = ?, diameter_inches = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([
                $_POST['size_id'],
                $_POST['size_description'],
                $_POST['diameter_inches'],
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['size_id_pk']
            ]);
            
            if ($result) {
                $message = 'Meter size updated successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error updating meter size: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete') {
        try {
            $stmt = $db->prepare("DELETE FROM meter_sizes WHERE id = ?");
            $result = $stmt->execute([$_POST['size_id']]);
            
            if ($result) {
                $message = 'Meter size deleted successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error deleting meter size: ' . $e->getMessage();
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

// Fetch all meter sizes with logical sorting
try {
    $stmt = $db->prepare("SELECT * FROM meter_sizes ORDER BY CAST(size_id AS UNSIGNED) ASC");
    $stmt->execute();
    $meter_sizes = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error fetching meter sizes: ' . $e->getMessage();
    $meter_sizes = [];
}
?>