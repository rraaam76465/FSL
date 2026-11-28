<?php
// Log History Controller - System Activity Audit Trail
require_once __DIR__ . '/../../core/Database.php';

$message = '';
$error = '';
$users = [];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $pdo = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'get_logs':
                $dateFrom = $_POST['date_from'] ?? date('Y-m-d', strtotime('-7 days'));
                $dateTo = $_POST['date_to'] ?? date('Y-m-d');
                $userId = $_POST['user_id'] ?? '';
                $entityType = $_POST['entity_type'] ?? '';
                $actionFilter = $_POST['action_filter'] ?? '';
                $perPage = 50;
                $currentPage = max(1, (int)($_POST['page'] ?? 1));
                $offset = ($currentPage - 1) * $perPage;

                // Check if activity_logs table exists
                $tableExists = false;
                try {
                    $stmt = $pdo->query("SELECT 1 FROM activity_logs LIMIT 1");
                    $tableExists = true;
                } catch (Exception $e) {
                    $tableExists = false;
                }

                if ($tableExists) {
                    // Build WHERE clause
                    $params = [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'];
                    $filters = "";

                    if (!empty($userId)) {
                        $filters .= " AND a.user_id = ?";
                        $params[] = $userId;
                    }

                    if (!empty($entityType)) {
                        $filters .= " AND a.entity_type = ?";
                        $params[] = $entityType;
                    }

                    if (!empty($actionFilter)) {
                        $filters .= " AND a.action = ?";
                        $params[] = $actionFilter;
                    }

                    // Total count for pagination (uses same filters)
                    $countStmt = $pdo->prepare("
                        SELECT COUNT(*) FROM activity_logs a
                        WHERE a.created_at BETWEEN ? AND ?
                        {$filters}
                    ");
                    $countStmt->execute($params);
                    $totalFiltered = (int)$countStmt->fetchColumn();
                    $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
                    $currentPage = min($currentPage, $totalPages);
                    $offset = ($currentPage - 1) * $perPage;

                    $stmt = $pdo->prepare("
                        SELECT a.*, u.full_name
                        FROM activity_logs a
                        LEFT JOIN users u ON a.user_id = u.id
                        WHERE a.created_at BETWEEN ? AND ?
                        {$filters}
                        ORDER BY a.created_at DESC
                        LIMIT {$perPage} OFFSET {$offset}
                    ");
                    $stmt->execute($params);
                    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Stats use full date range (unfiltered by action/entity)
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) as total FROM activity_logs WHERE created_at BETWEEN ? AND ?
                    ");
                    $stmt->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
                    $totalLogs = $stmt->fetchColumn();

                    $stmt = $pdo->prepare("
                        SELECT COUNT(DISTINCT user_id) FROM activity_logs WHERE created_at BETWEEN ? AND ?
                    ");
                    $stmt->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
                    $activeUsers = $stmt->fetchColumn();

                } else {
                    // Fall back to recent payments and bills for activity
                    $logs = [];

                    // Get recent payments
                    $stmt = $pdo->prepare("
                        SELECT
                            p.id, 'payment' as entity_type,
                            CASE WHEN p.status = 'cancelled' THEN 'cancel' ELSE 'create' END as action,
                            CONCAT('Payment ', p.or_number, ' - P', FORMAT(p.payment_amount, 2)) as description,
                            p.created_at, p.payment_date,
                            COALESCE(p.created_by, 'system') as username,
                            NULL as user_id, NULL as ip_address, NULL as full_name
                        FROM payments p
                        WHERE p.payment_date BETWEEN ? AND ?
                        ORDER BY p.created_at DESC
                        LIMIT 100
                    ");
                    $stmt->execute([$dateFrom, $dateTo]);
                    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Get recent bills
                    $stmt = $pdo->prepare("
                        SELECT
                            b.id, 'bill' as entity_type, 'create' as action,
                            CONCAT('Bill ', b.bill_number, ' - P', FORMAT(b.total_amount, 2)) as description,
                            b.created_at, b.created_at as payment_date,
                            'system' as username,
                            NULL as user_id, NULL as ip_address, NULL as full_name
                        FROM bills b
                        WHERE DATE(b.created_at) BETWEEN ? AND ?
                        ORDER BY b.created_at DESC
                        LIMIT 100
                    ");
                    $stmt->execute([$dateFrom, $dateTo]);
                    $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    $logs = array_merge($payments, $bills);
                    usort($logs, function($a, $b) {
                        return strtotime($b['created_at']) - strtotime($a['created_at']);
                    });
                    $logs = array_slice($logs, 0, 200);

                    $totalLogs = count($logs);
                    $activeUsers = 1;
                }

                // Get action breakdown
                $actionBreakdown = [];
                foreach ($logs as $log) {
                    $a = $log['action'];
                    if (!isset($actionBreakdown[$a])) {
                        $actionBreakdown[$a] = 0;
                    }
                    $actionBreakdown[$a]++;
                }

                echo json_encode([
                    'success' => true,
                    'logs' => $logs,
                    'stats' => [
                        'total_logs' => $totalLogs,
                        'active_users' => $activeUsers,
                        'action_breakdown' => $actionBreakdown
                    ],
                    'pagination' => [
                        'current_page' => $currentPage,
                        'total_pages'  => $totalPages ?? 1,
                        'total_filtered' => $totalFiltered ?? count($logs),
                        'per_page'     => $perPage
                    ],
                    'table_exists' => $tableExists
                ]);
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

// Page load - get users for filter dropdown
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT id, username, full_name FROM users ORDER BY full_name");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $users = [];
}
?>
