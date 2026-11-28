<?php
// Disconnection List Controller - Accounts with unpaid bills
require_once __DIR__ . '/../../core/Database.php';

$message = '';
$error = '';
$villages = [];
$billingPeriods = [];

// Auto-migration: add disconnection tracking columns if missing
try {
    $pdo = Database::getInstance()->getConnection();
    $existing = $pdo->query("SHOW COLUMNS FROM customers LIKE 'disconnection_type'")->fetchAll();
    if (empty($existing)) {
        $pdo->exec("ALTER TABLE customers
            ADD COLUMN disconnection_type ENUM('temporary','permanent') NULL,
            ADD COLUMN disconnected_at DATE NULL,
            ADD COLUMN disconnection_notes VARCHAR(500) NULL");
    }
} catch (Exception $e) {}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $pdo = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'generate_report':
                $billingPeriod    = $_POST['billing_period'] ?? '';
                $villageCode      = $_POST['village_code'] ?? '';
                $minMonthsOverdue = (int)($_POST['min_months_overdue'] ?? 2);
                $perPage          = 20;
                $currentPage      = max(1, (int)($_POST['page'] ?? 1));

                $params = [];
                $villageFilter = '';
                $periodFilter  = '';

                if (!empty($villageCode)) {
                    $villageFilter = " AND c.village_code = ?";
                    $params[] = $villageCode;
                }
                if (!empty($billingPeriod)) {
                    $periodFilter = " AND b.billing_period = ?";
                    $params[] = $billingPeriod;
                }

                $baseParams = array_merge([$minMonthsOverdue], $params);

                // ── 1. Count + aggregate stats ──────────────────────────
                $countStmt = $pdo->prepare("
                    SELECT
                        COUNT(DISTINCT c.id)          AS total_accounts,
                        COUNT(DISTINCT c.village_code) AS villages_affected,
                        ROUND(AVG(TIMESTAMPDIFF(MONTH, b.due_date, CURDATE())), 1) AS avg_months
                    FROM bills b
                    JOIN customers c ON b.customer_id = c.id
                    WHERE b.status != 'paid'
                    AND b.due_date < CURDATE()
                    AND COALESCE(c.connection_status, c.status) != 'disconnected'
                    AND TIMESTAMPDIFF(MONTH, b.due_date, CURDATE()) >= ?
                    {$villageFilter}
                    {$periodFilter}
                ");
                $countStmt->execute($baseParams);
                $countRow         = $countStmt->fetch(PDO::FETCH_ASSOC);
                $totalAccounts    = (int)$countRow['total_accounts'];
                $villagesAffected = (int)$countRow['villages_affected'];
                $avgMonthsOverdue = (float)$countRow['avg_months'];
                $totalPages       = max(1, (int)ceil($totalAccounts / $perPage));
                $currentPage      = min($currentPage, $totalPages);
                $offset           = ($currentPage - 1) * $perPage;

                // ── 2. Village breakdown ────────────────────────────────
                $breakdownStmt = $pdo->prepare("
                    SELECT
                        c.village_code,
                        COALESCE(MAX(v.village_name), c.village_code) AS village_name,
                        COUNT(DISTINCT c.id)                           AS account_count,
                        SUM(b.total_amount)                            AS total_arrears,
                        ROUND(AVG(TIMESTAMPDIFF(MONTH, b.due_date, CURDATE())), 1) AS avg_months
                    FROM bills b
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    WHERE b.status != 'paid'
                    AND b.due_date < CURDATE()
                    AND COALESCE(c.connection_status, c.status) != 'disconnected'
                    AND TIMESTAMPDIFF(MONTH, b.due_date, CURDATE()) >= ?
                    {$villageFilter}
                    {$periodFilter}
                    GROUP BY c.village_code
                    ORDER BY account_count DESC
                ");
                $breakdownStmt->execute($baseParams);
                $byVillage   = $breakdownStmt->fetchAll(PDO::FETCH_ASSOC);
                $totalArrears = array_sum(array_column($byVillage, 'total_arrears'));

                // ── 3. Paginated account rows ───────────────────────────
                $stmt = $pdo->prepare("
                    SELECT
                        c.id AS customer_id, c.cic, c.firstname, c.lastname, c.village_code,
                        c.block, c.lot, c.meter_number, c.connection_status,
                        COALESCE(MAX(v.village_name), c.village_code) AS village_name,
                        MAX(TIMESTAMPDIFF(MONTH, b.due_date, CURDATE())) AS months_overdue,
                        (SELECT COALESCE(SUM(total_amount), 0)
                         FROM bills b2
                         WHERE b2.customer_id = c.id AND b2.status != 'paid') AS total_balance
                    FROM bills b
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    WHERE b.status != 'paid'
                    AND b.due_date < CURDATE()
                    AND COALESCE(c.connection_status, c.status) != 'disconnected'
                    AND TIMESTAMPDIFF(MONTH, b.due_date, CURDATE()) >= ?
                    {$villageFilter}
                    {$periodFilter}
                    GROUP BY c.id, c.cic, c.firstname, c.lastname, c.village_code, c.block, c.lot, c.meter_number, c.connection_status
                    ORDER BY months_overdue DESC, c.village_code, c.cic
                    LIMIT {$perPage} OFFSET {$offset}
                ");
                $stmt->execute($baseParams);
                $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success'  => true,
                    'accounts' => $accounts,
                    'summary'  => [
                        'total_accounts'    => $totalAccounts,
                        'total_arrears'     => $totalArrears,
                        'avg_months_overdue' => $avgMonthsOverdue,
                        'villages_affected' => $villagesAffected
                    ],
                    'by_village' => $byVillage,
                    'pagination' => [
                        'current_page'   => $currentPage,
                        'total_pages'    => $totalPages,
                        'total_filtered' => $totalAccounts,
                        'per_page'       => $perPage
                    ]
                ]);
                exit;

            case 'mark_disconnected':
                $customerId      = (int)($_POST['customer_id'] ?? 0);
                $disconnType     = $_POST['disconnection_type'] ?? '';
                $disconnNotes    = trim($_POST['notes'] ?? '');

                if (!$customerId) {
                    echo json_encode(['success' => false, 'message' => 'Customer ID required']);
                    exit;
                }
                if (!in_array($disconnType, ['temporary', 'permanent'])) {
                    echo json_encode(['success' => false, 'message' => 'Select a disconnection type']);
                    exit;
                }

                $stmt = $pdo->prepare("SELECT id, cic, firstname, lastname, connection_status FROM customers WHERE id = ?");
                $stmt->execute([$customerId]);
                $cust = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$cust) {
                    echo json_encode(['success' => false, 'message' => 'Customer not found']);
                    exit;
                }
                if (($cust['connection_status'] ?? '') === 'disconnected') {
                    echo json_encode(['success' => false, 'message' => 'Account is already marked as disconnected']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    UPDATE customers
                    SET connection_status   = 'disconnected',
                        status             = 'disconnected',
                        disconnection_type = ?,
                        disconnected_at    = CURDATE(),
                        disconnection_notes = ?
                    WHERE id = ?
                ");
                $stmt->execute([$disconnType, $disconnNotes ?: null, $customerId]);

                // Log to activity_logs
                try {
                    $userId   = $_SESSION['user_id'] ?? null;
                    $uname    = $_SESSION['username'] ?? 'system';
                    $desc     = "Marked customer {$cust['cic']} ({$cust['lastname']}, {$cust['firstname']}) as disconnected. Type: {$disconnType}." . ($disconnNotes ? " Notes: {$disconnNotes}" : '');
                    $stmt = $pdo->prepare("
                        INSERT INTO activity_logs (user_id, username, action, entity_type, entity_id, description, old_values, new_values, ip_address, created_at)
                        VALUES (?, ?, 'disconnected', 'customer', ?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $userId, $uname, $customerId, $desc,
                        json_encode(['connection_status' => $cust['connection_status']]),
                        json_encode(['connection_status' => 'disconnected', 'disconnection_type' => $disconnType, 'disconnected_at' => date('Y-m-d')]),
                        $_SERVER['REMOTE_ADDR'] ?? null
                    ]);
                } catch (Exception $e) {}

                echo json_encode([
                    'success'       => true,
                    'message'       => "Account {$cust['cic']} ({$cust['lastname']}, {$cust['firstname']}) has been marked as disconnected.",
                    'customer_id'   => $customerId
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

// Page load - get filter options
try {
    $pdo = Database::getInstance()->getConnection();

    // Get villages
    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_name");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get billing periods with unpaid bills
    $stmt = $pdo->query("
        SELECT DISTINCT billing_period
        FROM bills
        WHERE status != 'paid'
        ORDER BY billing_period DESC
    ");
    $billingPeriods = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $villages = [];
    $billingPeriods = [];
}
?>
