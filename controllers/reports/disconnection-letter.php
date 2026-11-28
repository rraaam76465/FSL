<?php
// Disconnection Letter Controller
require_once __DIR__ . '/../../core/Database.php';

$error = '';
$villages = [];
$billingPeriods = [];

try {
    $pdo = Database::getInstance()->getConnection();

    // Handle AJAX
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');

        $action = $_POST['action'] ?? '';

        if ($action === 'generate_list') {
            $billingPeriod    = trim($_POST['billing_period'] ?? '');
            $villageCode      = trim($_POST['village_code'] ?? '');
            $minMonthsOverdue = max(1, (int)($_POST['min_months'] ?? 1));

            $where  = ["b.status != 'paid'", "b.due_date < CURDATE()", "COALESCE(c.connection_status, c.status) != 'disconnected'", "TIMESTAMPDIFF(MONTH, b.due_date, CURDATE()) >= ?"];
            $params = [$minMonthsOverdue];

            if ($villageCode !== '') {
                $where[] = "c.village_code = ?";
                $params[] = $villageCode;
            }
            if ($billingPeriod !== '') {
                $where[] = "b.billing_period = ?";
                $params[] = $billingPeriod;
            }

            $whereClause = implode(' AND ', $where);

            $stmt = $pdo->prepare("
                SELECT
                    c.id AS customer_id, c.cic, c.firstname, c.lastname,
                    c.village_code, c.block, c.lot, c.address,
                    COALESCE(v.village_name, c.village_code) AS village_name,
                    b.id AS bill_id, b.bill_number, b.billing_period,
                    b.total_amount, b.due_date,
                    TIMESTAMPDIFF(MONTH, b.due_date, CURDATE()) AS months_overdue
                FROM bills b
                JOIN customers c ON b.customer_id = c.id
                LEFT JOIN village_codes v
                    ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                WHERE $whereClause
                ORDER BY c.village_code, c.cic, b.due_date ASC
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Group by customer
            $customers = [];
            foreach ($rows as $row) {
                $cid = $row['customer_id'];
                if (!isset($customers[$cid])) {
                    $customers[$cid] = [
                        'customer_id'  => $row['customer_id'],
                        'cic'          => $row['cic'],
                        'firstname'    => $row['firstname'],
                        'lastname'     => $row['lastname'],
                        'village_code' => $row['village_code'],
                        'village_name' => $row['village_name'],
                        'block'        => $row['block'],
                        'lot'          => $row['lot'],
                        'address'      => $row['address'],
                        'bills'        => [],
                        'total_balance'=> 0,
                        'bill_count'   => 0,
                        'oldest_due'   => $row['due_date'],
                    ];
                }
                $customers[$cid]['bills'][] = [
                    'bill_number'    => $row['bill_number'],
                    'billing_period' => $row['billing_period'],
                    'total_amount'   => floatval($row['total_amount']),
                    'due_date'       => $row['due_date'],
                    'months_overdue' => $row['months_overdue'],
                ];
                $customers[$cid]['total_balance'] += floatval($row['total_amount']);
                $customers[$cid]['bill_count']++;
            }

            $list = array_values($customers);
            $totalBalance = array_sum(array_column($list, 'total_balance'));

            echo json_encode([
                'success'       => true,
                'customers'     => $list,
                'total'         => count($list),
                'total_balance' => $totalBalance,
                'generated_date'=> date('Y-m-d'),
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
        WHERE b.status != 'paid' AND b.due_date < CURDATE()
          AND b.billing_period NOT LIKE 'ST-%'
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
