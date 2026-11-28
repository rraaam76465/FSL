<?php
// Collectables by Date Controller — Outstanding bills filtered by due date range
require_once __DIR__ . '/../../core/Database.php';

$error = '';
$villages = [];

try {
    $pdo = Database::getInstance()->getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');

        $action = $_POST['action'] ?? '';

        if ($action === 'generate_report') {
            $dateFrom   = trim($_POST['date_from'] ?? '');
            $dateTo     = trim($_POST['date_to'] ?? '');
            $villageCode = trim($_POST['village_code'] ?? '');
            $billStatus  = trim($_POST['bill_status'] ?? '');

            if (empty($dateFrom) && empty($dateTo)) {
                echo json_encode(['success' => false, 'message' => 'Please enter a date range.']);
                exit;
            }

            $where  = ["b.status IN ('unpaid','partial','overdue')"];
            $params = [];

            if ($dateFrom !== '') {
                $where[] = "b.due_date >= ?";
                $params[] = $dateFrom;
            }
            if ($dateTo !== '') {
                $where[] = "b.due_date <= ?";
                $params[] = $dateTo;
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
                    DATEDIFF(CURDATE(), b.due_date) AS days_overdue,
                    c.cic,
                    CONCAT(c.lastname, ', ', c.firstname) AS customer_name,
                    c.village_code,
                    COALESCE(v.village_name, c.village_code) AS village_name
                FROM bills b
                JOIN customers c ON b.customer_id = c.id
                LEFT JOIN village_codes v
                    ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                WHERE $whereClause
                ORDER BY b.due_date ASC, c.village_code, c.cic
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $billCount  = count($rows);
            $grandTotal = array_sum(array_column($rows, 'total_amount'));

            // Aging buckets
            $aging = [
                'current'  => ['label' => 'Current (Not Yet Due)',  'count' => 0, 'total' => 0],
                'd1_30'    => ['label' => '1–30 Days Overdue',      'count' => 0, 'total' => 0],
                'd31_60'   => ['label' => '31–60 Days Overdue',     'count' => 0, 'total' => 0],
                'd61_90'   => ['label' => '61–90 Days Overdue',     'count' => 0, 'total' => 0],
                'd90plus'  => ['label' => '90+ Days Overdue',       'count' => 0, 'total' => 0],
            ];
            foreach ($rows as $r) {
                $days = (int)$r['days_overdue'];
                $amt  = floatval($r['total_amount']);
                if ($days <= 0)       { $aging['current']['count']++; $aging['current']['total'] += $amt; }
                elseif ($days <= 30)  { $aging['d1_30']['count']++;   $aging['d1_30']['total']   += $amt; }
                elseif ($days <= 60)  { $aging['d31_60']['count']++;  $aging['d31_60']['total']  += $amt; }
                elseif ($days <= 90)  { $aging['d61_90']['count']++;  $aging['d61_90']['total']  += $amt; }
                else                  { $aging['d90plus']['count']++; $aging['d90plus']['total'] += $amt; }
            }

            $overdueCount = array_sum(array_column(
                array_filter($rows, fn($r) => (int)$r['days_overdue'] > 0),
                'total_amount'
            ));

            echo json_encode([
                'success'       => true,
                'bills'         => $rows,
                'bill_count'    => $billCount,
                'grand_total'   => $grandTotal,
                'overdue_count' => count(array_filter($rows, fn($r) => (int)$r['days_overdue'] > 0)),
                'aging'         => array_values($aging),
            ]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_name");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    $error = $e->getMessage();
}
?>
