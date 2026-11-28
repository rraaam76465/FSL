<?php
// On Hold Accounts Controller
require_once __DIR__ . '/../../core/Database.php';

$error = '';
$villages = [];
$causes = [];

try {
    $pdo = Database::getInstance()->getConnection();

    // Auto-migrate hold columns
    $existing = $pdo->query("SHOW COLUMNS FROM customers LIKE 'hold_cause_code'")->fetchAll();
    if (empty($existing)) {
        $pdo->exec("ALTER TABLE customers
            ADD COLUMN hold_cause_code VARCHAR(10) NULL,
            ADD COLUMN held_at DATE NULL,
            ADD COLUMN hold_notes VARCHAR(500) NULL");
    }

    // Handle AJAX
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');

        $action = $_POST['action'] ?? '';

        if ($action === 'load_accounts') {
            $villageCode = trim($_POST['village_code'] ?? '');
            $causeCode   = trim($_POST['cause_code'] ?? '');
            $search      = trim($_POST['search'] ?? '');

            $where = ["c.connection_status = 'on_hold'"];
            $params = [];

            if ($villageCode !== '') {
                $where[] = "c.village_code = ?";
                $params[] = $villageCode;
            }
            if ($causeCode !== '') {
                $where[] = "c.hold_cause_code = ?";
                $params[] = $causeCode;
            }
            if ($search !== '') {
                $where[] = "(c.cic LIKE ? OR c.lastname LIKE ? OR c.firstname LIKE ? OR CONCAT(c.lastname,', ',c.firstname) LIKE ?)";
                $like = '%' . $search . '%';
                $params = array_merge($params, [$like, $like, $like, $like]);
            }

            $whereClause = implode(' AND ', $where);

            $stmt = $pdo->prepare("
                SELECT c.id, c.cic,
                       CONCAT(c.lastname, ', ', c.firstname) AS customer_name,
                       c.village_code,
                       COALESCE(v.village_name, c.village_code) AS village_name,
                       c.hold_cause_code,
                       COALESCE(ohc.description, c.hold_cause_code, '—') AS cause_description,
                       c.held_at,
                       DATEDIFF(CURDATE(), c.held_at) AS days_on_hold,
                       c.hold_notes,
                       COALESCE((
                           SELECT SUM(b.total_amount)
                           FROM bills b
                           WHERE b.customer_id = c.id AND b.status IN ('unpaid','partial','overdue')
                       ), 0) AS outstanding_balance
                FROM customers c
                LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                LEFT JOIN on_hold_causes ohc ON c.hold_cause_code = ohc.code
                WHERE $whereClause
                ORDER BY c.held_at ASC, c.lastname, c.firstname
            ");
            $stmt->execute($params);
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $totalBalance = array_sum(array_column($accounts, 'outstanding_balance'));

            echo json_encode([
                'success'       => true,
                'accounts'      => $accounts,
                'total'         => count($accounts),
                'total_balance' => $totalBalance
            ]);
            exit;
        }

        if ($action === 'lift_hold') {
            $isOhaAdmin = in_array($_SESSION['role'] ?? '', ['admin', 'system_admin', 'office_manager']);
            if (!$isOhaAdmin) { echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit; }

            $customerId = intval($_POST['customer_id'] ?? 0);
            if (!$customerId) { echo json_encode(['success' => false, 'message' => 'Invalid customer.']); exit; }

            $pdo->prepare(
                "UPDATE customers SET connection_status='active', status='active',
                 hold_cause_code=NULL, held_at=NULL, hold_notes=NULL WHERE id=?"
            )->execute([$customerId]);

            try {
                $pdo->prepare(
                    "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, created_at)
                     VALUES (?, 'lift_hold', 'customer', ?, ?, NOW())"
                )->execute([$_SESSION['user_id'] ?? 0, $customerId, 'Hold removed — account restored to Active']);
            } catch (Exception $e) {}

            echo json_encode(['success' => true, 'message' => 'Hold lifted. Account restored to Active.']);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    // Page load data
    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_name");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("SELECT code, description FROM on_hold_causes WHERE is_active = 1 ORDER BY description");
    $causes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    $error = $e->getMessage();
}
?>
