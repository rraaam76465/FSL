<?php
// Collectables Controller — All outstanding unpaid bills
require_once __DIR__ . '/../../core/Database.php';

$error = '';
$villages = [];
$billingPeriods = [];

try {
    $pdo = Database::getInstance()->getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');

        $action = $_POST['action'] ?? '';

        if ($action === 'generate_report') {
            $billingPeriod = trim($_POST['billing_period'] ?? '');
            $villageCode   = trim($_POST['village_code'] ?? '');
            $billStatus    = trim($_POST['bill_status'] ?? '');

            $where  = ["b.status IN ('unpaid','partial','overdue')"];
            $params = [];

            if ($billingPeriod !== '') {
                $where[] = "b.billing_period = ?";
                $params[] = $billingPeriod;
            }
            if ($villageCode !== '') {
                $where[] = "c.village_code = ?";
                $params[] = $villageCode;
            }
            if ($billStatus !== '') {
                $where[] = "b.status = ?";
                $params[] = $billStatus;
            }

            $whereClause = implode(' AND ', $where);

            $stmt = $pdo->prepare("
                SELECT
                    b.id AS bill_id, b.bill_number, b.billing_period,
                    b.total_amount, b.due_date, b.status AS bill_status,
                    b.penalty_amount, b.discount_amount,
                    DATEDIFF(CURDATE(), b.due_date) AS days_overdue,
                    c.id AS customer_id, c.cic,
                    CONCAT(c.lastname, ', ', c.firstname) AS customer_name,
                    c.village_code,
                    COALESCE(v.village_name, c.village_code) AS village_name
                FROM bills b
                JOIN customers c ON b.customer_id = c.id
                LEFT JOIN village_codes v
                    ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                WHERE $whereClause
                ORDER BY c.village_code, c.cic, b.billing_period
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Group by village
            $byVillage = [];
            foreach ($rows as $row) {
                $vc = $row['village_code'];
                if (!isset($byVillage[$vc])) {
                    $byVillage[$vc] = [
                        'village_code' => $vc,
                        'village_name' => $row['village_name'],
                        'bills'        => [],
                        'total'        => 0,
                        'count'        => 0,
                    ];
                }
                $byVillage[$vc]['bills'][]  = $row;
                $byVillage[$vc]['total']   += floatval($row['total_amount']);
                $byVillage[$vc]['count']++;
            }

            $grandTotal = array_sum(array_column($rows, 'total_amount'));
            $billCount  = count($rows);
            $stCount    = count(array_filter($rows, fn($r) => str_starts_with($r['billing_period'], 'ST-')));
            $waterCount = $billCount - $stCount;

            echo json_encode([
                'success'     => true,
                'by_village'  => array_values($byVillage),
                'bill_count'  => $billCount,
                'water_count' => $waterCount,
                'st_count'    => $stCount,
                'grand_total' => $grandTotal,
            ]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    // Page load
    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_name");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT DISTINCT b.billing_period
        FROM bills b
        WHERE b.status IN ('unpaid','partial','overdue')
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
