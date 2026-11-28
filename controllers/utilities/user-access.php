<?php
// User Access Controller - User Management and Permissions
require_once __DIR__ . '/../../core/Database.php';

$message = '';
$error = '';
$users = [];

// Auto-migration: ensure users table has correct structure
try {
    $pdo = Database::getInstance()->getConnection();

    // 1. Add last_login column if missing
    $check = $pdo->query("
        SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'last_login'
    ");
    if (!(bool)$check->fetchColumn()) {
        $pdo->exec("ALTER TABLE users ADD COLUMN last_login TIMESTAMP NULL DEFAULT NULL");
    }

    // 2. Change role from ENUM to VARCHAR if needed
    $check = $pdo->query("
        SELECT DATA_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'
    ");
    $dataType = $check->fetchColumn();
    if ($dataType === 'enum') {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role VARCHAR(50) NOT NULL DEFAULT 'cashier'");
        $pdo->exec("UPDATE users SET role = 'admin'   WHERE role = 'system_admin'");
        $pdo->exec("UPDATE users SET role = 'reader'  WHERE role = 'meter_reader'");
        $pdo->exec("UPDATE users SET role = 'cashier' WHERE role = '' OR role IS NULL");
    }
} catch (Exception $e) {
    // Non-fatal — log and continue
    error_log("User Access auto-migration failed: " . $e->getMessage());
}

// Access guard — admin only
$uaCallerRole = $_SESSION['role'] ?? '';
if (!in_array($uaCallerRole, ['admin', 'system_admin'])) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }
    header('Location: ?page=dashboard');
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $pdo = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'list_users':
                $stmt = $pdo->query("
                    SELECT id, username, full_name, role, is_active, last_login, created_at
                    FROM users
                    ORDER BY
                        CASE role
                            WHEN 'admin'         THEN 1
                            WHEN 'system_admin'  THEN 1
                            WHEN 'manager'       THEN 2
                            WHEN 'office_manager'THEN 2
                            WHEN 'billing'       THEN 3
                            WHEN 'encoder'       THEN 4
                            WHEN 'technician'    THEN 4
                            WHEN 'cashier'       THEN 5
                            WHEN 'accounting'    THEN 6
                            ELSE 7
                        END,
                        full_name
                ");
                $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get stats
                $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
                $activeCount = $stmt->fetchColumn();

                $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 0");
                $inactiveCount = $stmt->fetchColumn();

                $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'system_admin')");
                $adminCount = $stmt->fetchColumn();

                echo json_encode([
                    'success' => true,
                    'users' => $users,
                    'stats' => [
                        'total' => count($users),
                        'active' => $activeCount,
                        'inactive' => $inactiveCount,
                        'admins' => $adminCount
                    ]
                ]);
                exit;

            case 'get_user':
                $userId = (int)$_POST['user_id'];

                $stmt = $pdo->prepare("SELECT id, username, full_name, role, is_active FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    echo json_encode(['success' => false, 'message' => 'User not found']);
                    exit;
                }

                echo json_encode(['success' => true, 'user' => $user]);
                exit;

            case 'create_user':
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $fullName = trim($_POST['full_name'] ?? '');
                $role = $_POST['role'] ?? 'cashier';
                $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1';

                // Validation
                if (empty($username) || empty($password) || empty($fullName)) {
                    echo json_encode(['success' => false, 'message' => 'Username, password, and full name are required']);
                    exit;
                }

                if (strlen($username) < 3) {
                    echo json_encode(['success' => false, 'message' => 'Username must be at least 3 characters']);
                    exit;
                }

                if (strlen($password) < 6) {
                    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
                    exit;
                }

                // Check for duplicate username
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Username already exists']);
                    exit;
                }

                // Hash password and insert
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users (username, password, full_name, role, is_active)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$username, $hashedPassword, $fullName, $role, $isActive ? 1 : 0]);

                echo json_encode(['success' => true, 'message' => 'User created successfully']);
                exit;

            case 'update_user':
                $userId = (int)$_POST['user_id'];
                $username = trim($_POST['username'] ?? '');
                $fullName = trim($_POST['full_name'] ?? '');
                $role = $_POST['role'] ?? 'cashier';
                $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1';
                $newPassword = $_POST['new_password'] ?? '';

                // Validation
                if (empty($username) || empty($fullName)) {
                    echo json_encode(['success' => false, 'message' => 'Username and full name are required']);
                    exit;
                }

                // Check for duplicate username (exclude current user)
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                $stmt->execute([$username, $userId]);
                if ($stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Username already exists']);
                    exit;
                }

                // Update with or without password
                if (!empty($newPassword)) {
                    if (strlen($newPassword) < 6) {
                        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
                        exit;
                    }

                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        UPDATE users SET username = ?, password = ?, full_name = ?, role = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$username, $hashedPassword, $fullName, $role, $isActive ? 1 : 0, $userId]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users SET username = ?, full_name = ?, role = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$username, $fullName, $role, $isActive ? 1 : 0, $userId]);
                }

                echo json_encode(['success' => true, 'message' => 'User updated successfully']);
                exit;

            case 'toggle_status':
                $userId = (int)$_POST['user_id'];

                // Check if trying to deactivate self
                if ($userId === ($_SESSION['user_id'] ?? 0)) {
                    echo json_encode(['success' => false, 'message' => 'Cannot deactivate your own account']);
                    exit;
                }

                $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
                $stmt->execute([$userId]);

                echo json_encode(['success' => true, 'message' => 'User status updated']);
                exit;

            case 'reset_password':
                $userId = (int)$_POST['user_id'];
                $newPassword = $_POST['new_password'] ?? '';

                if (strlen($newPassword) < 6) {
                    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
                    exit;
                }

                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $userId]);

                echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
                exit;

            case 'delete_user':
                // Only admin can delete
                $callerRole = $_SESSION['role'] ?? '';
                if (!in_array($callerRole, ['admin', 'system_admin'])) {
                    echo json_encode(['success' => false, 'message' => 'Access denied — only administrators can delete users']);
                    exit;
                }

                $userId = (int)$_POST['user_id'];

                // Cannot delete yourself
                if ($userId === ($_SESSION['user_id'] ?? 0)) {
                    echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
                    exit;
                }

                // Ensure at least one admin remains
                $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$targetUser) {
                    echo json_encode(['success' => false, 'message' => 'User not found']);
                    exit;
                }

                if (in_array($targetUser['role'], ['admin', 'system_admin'])) {
                    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'system_admin')");
                    if ((int)$stmt->fetchColumn() <= 1) {
                        echo json_encode(['success' => false, 'message' => 'Cannot delete the last administrator account']);
                        exit;
                    }
                }

                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$userId]);

                echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
                exit;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                exit;
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Page load
try {
    $pdo = Database::getInstance()->getConnection();
    $users = [];
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $users = [];
}
?>
