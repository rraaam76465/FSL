<?php
// On Hold Bills Controller
require_once __DIR__ . '/../../core/Database.php';

$error = '';
$villages = [];
$billingPeriods = [];

try {
    $pdo = Database::getInstance()->getConnection();

    // Auto-migrate hold columns (same check, safe to re-run)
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

        if ($action === 'load_bills') {
            $villageCode    = trim($_POST['village_code'] ?? '');
            $billingPeriod  = trim($_POST['billing_period'] ?? '');
            $search         = trim($_POST['search'] ?? '');

            $where = ["c.connection_status = 'on_hold'", "b.status IN ('unpaid','partial','overdue')"];
            $params = [];

            if ($villageCode !== '') {
                $where[] = "c.village_code = ?";
                $params[] = $villageCode;
            }
            if ($billingPeriod !== '') {
                $where[] = "b.billing_period = ?";
                $params[] = $billingPeriod;
            }
            if ($search !== '') {
                $where[] = "(c.cic LIKE ? OR b.bill_number LIKE ? OR c.lastname LIKE ? OR c.firstname LIKE ?)";
                $like = '%' . $search . '%';
                $params = array_merge($params, [$like, $like, $like, $like]);
            }

            $whereClause = implode(' AND ', $where);

            $stmt = $pdo->prepare("
                SELECT b.id, b.bill_number, b.billing_period, b.total_amount,
                       b.due_date, b.status AS bill_status,
                       DATEDIFF(CURDATE(), b.due_date) AS days_overdue,
                       c.id AS customer_id, c.cic,
                       CONCAT(c.lastname, ', ', c.firstname) AS customer_name,
                       c.village_code,
                       COALESCE(v.village_name, c.village_code) AS village_name,
                       c.hold_cause_code,
                       COALESCE(ohc.description, c.hold_cause_code, '—') AS cause_description
                FROM bills b
                JOIN customers c ON b.customer_id = c.id
                LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                LEFT JOIN on_hold_causes ohc ON c.hold_cause_code = ohc.code
                WHERE $whereClause
                ORDER BY b.due_date ASC, c.lastname, b.bill_number
            ");
            $stmt->execute($params);
            $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $totalAmount = array_sum(array_column($bills, 'total_amount'));

            echo json_encode([
                'success'      => true,
                'bills'        => $bills,
                'total'        => count($bills),
                'total_amount' => $totalAmount
            ]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    // Page load data
    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_name");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT DISTINCT b.billing_period
        FROM bills b
        JOIN customers c ON b.customer_id = c.id
        WHERE c.connection_status = 'on_hold' AND b.billing_period NOT LIKE 'ST-%'
        ORDER BY b.billing_period DESC
    ");
    $billingPeriods = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (Exception $e) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    $error = $e->getMessage();
}
?>
