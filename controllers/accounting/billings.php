<?php
// Accounting - Billings Controller (read-only SOA view)
require_once __DIR__ . '/../../core/Database.php';

$billingPeriods = [];
$villages       = [];
$defaultPeriod  = '';

try {
    $pdo = Database::getInstance()->getConnection();

    $stmt = $pdo->query("SELECT id, period_code, reading_start_date, reading_end_date FROM billing_periods ORDER BY reading_start_date DESC");
    $billingPeriods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $defaultPeriod  = !empty($billingPeriods) ? $billingPeriods[0]['period_code'] : '';

    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_code");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Accounting billings load error: " . $e->getMessage());
}

// Handle AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $pdo    = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';

        if ($action === 'get_billings') {
            $periodCode  = $_POST['period_code'] ?? '';
            $villageCode = $_POST['village_code'] ?? '';
            $status      = $_POST['status'] ?? '';
            $page        = max(1, (int)($_POST['page'] ?? 1));
            $perPage     = 100;
            $offset      = ($page - 1) * $perPage;

            $where  = ['1=1'];
            $params = [];

            if (!empty($periodCode)) {
                $where[]  = 'b.billing_period = ?';
                $params[] = $periodCode;
            }
            if (!empty($villageCode)) {
                $where[]  = 'c.village_code = ?';
                $params[] = $villageCode;
            }
            if ($status === 'paid') {
                $where[] = "b.status IN ('paid', 'partial')";
            } elseif ($status === 'unpaid') {
                $where[] = "b.status = 'unpaid'";
            }

            $whereClause = implode(' AND ', $where);

            // Stats query — full result set (no LIMIT) so totals always reflect the filter
            $stmtStats = $pdo->prepare("
                SELECT
                    COUNT(*)                                                           AS totalBills,
                    COALESCE(SUM(b.total_amount), 0)                                  AS totalAmount,
                    SUM(CASE WHEN b.status IN ('paid','partial') THEN 1 ELSE 0 END)  AS paidBills
                FROM bills b
                JOIN customers c ON b.customer_id = c.id
                WHERE {$whereClause}
            ");
            $stmtStats->execute($params);
            $row         = $stmtStats->fetch(PDO::FETCH_ASSOC);
            $totalBills  = (int)$row['totalBills'];
            $totalAmount = (float)$row['totalAmount'];
            $paidBills   = (int)$row['paidBills'];
            $unpaidBills = $totalBills - $paidBills;
            $totalPages  = $totalBills > 0 ? (int)ceil($totalBills / $perPage) : 1;

            // Data query — paginated
            $stmtData = $pdo->prepare("
                SELECT
                    b.id, b.bill_number, b.billing_period, b.total_amount,
                    b.due_date, b.status,
                    c.cic, c.firstname, c.lastname,
                    c.village_code,
                    p.or_number
                FROM bills b
                JOIN customers c ON b.customer_id = c.id
                LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                LEFT JOIN payments p ON p.bill_id = b.id AND p.status != 'cancelled'
                WHERE {$whereClause}
                ORDER BY b.bill_number ASC
                LIMIT ? OFFSET ?
            ");
            $stmtData->execute(array_merge($params, [$perPage, $offset]));
            $bills = $stmtData->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success'     => true,
                'bills'       => $bills,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => $totalPages,
                'stats'       => compact('totalBills', 'totalAmount', 'paidBills', 'unpaidBills'),
            ]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action']);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}
?>
