<?php
// Monthly Summary Controller — Billed vs Collected vs Outstanding per period
require_once __DIR__ . '/../../core/Database.php';

$error = '';
$billingPeriods = [];

try {
    $pdo = Database::getInstance()->getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');

        $action = $_POST['action'] ?? '';

        if ($action === 'generate_report') {
            $periodCode = trim($_POST['period_code'] ?? '');
            if (empty($periodCode)) {
                echo json_encode(['success' => false, 'message' => 'Please select a billing period.']);
                exit;
            }

            // Load period info
            $stmt = $pdo->prepare("SELECT * FROM billing_periods WHERE period_code = ?");
            $stmt->execute([$periodCode]);
            $period = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$period) {
                echo json_encode(['success' => false, 'message' => 'Billing period not found.']);
                exit;
            }

            // ── Billing by village ──────────────────────────────────────────
            $stmt = $pdo->prepare("
                SELECT
                    c.village_code,
                    COALESCE(v.village_name, c.village_code) AS village_name,
                    COUNT(b.id) AS bill_count,
                    SUM(b.total_amount) AS billed_amount,
                    SUM(COALESCE(b.consumption, 0)) AS total_consumption,
                    COALESCE(SUM(p.pay_sum), 0) AS collected_amount
                FROM bills b
                JOIN customers c ON b.customer_id = c.id
                LEFT JOIN village_codes v
                    ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                LEFT JOIN (
                    SELECT bill_id, SUM(payment_amount) AS pay_sum
                    FROM payments
                    WHERE status != 'cancelled'
                    GROUP BY bill_id
                ) p ON p.bill_id = b.id
                WHERE b.billing_period = ? AND b.billing_period NOT LIKE 'ST-%'
                GROUP BY c.village_code, v.village_name
                ORDER BY c.village_code
            ");
            $stmt->execute([$periodCode]);
            $villageRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $totalBilled      = array_sum(array_column($villageRows, 'billed_amount'));
            $totalCollected   = array_sum(array_column($villageRows, 'collected_amount'));
            $totalOutstanding = $totalBilled - $totalCollected;
            $totalBillCount   = array_sum(array_column($villageRows, 'bill_count'));
            $totalConsumption = array_sum(array_column($villageRows, 'total_consumption'));

            // Add outstanding + rate to each row
            foreach ($villageRows as &$row) {
                $row['outstanding']      = floatval($row['billed_amount']) - floatval($row['collected_amount']);
                $row['collection_rate']  = floatval($row['billed_amount']) > 0
                    ? round(floatval($row['collected_amount']) / floatval($row['billed_amount']) * 100, 1)
                    : 0;
            }

            // ── Payment method breakdown ────────────────────────────────────
            $stmt = $pdo->prepare("
                SELECT
                    COALESCE(pm.payment_name, p.payment_method) AS method_name,
                    COUNT(p.id) AS tx_count,
                    SUM(p.payment_amount) AS total_amount
                FROM payments p
                JOIN bills b ON p.bill_id = b.id
                LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                WHERE b.billing_period = ? AND p.status != 'cancelled'
                GROUP BY p.payment_method, pm.payment_name
                ORDER BY tx_count DESC
            ");
            $stmt->execute([$periodCode]);
            $payMethods = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // ── OR stats for period ─────────────────────────────────────────
            $stmt = $pdo->prepare("
                SELECT COUNT(p.id) AS or_issued,
                       COALESCE(SUM(CASE WHEN p.status = 'cancelled' THEN 1 ELSE 0 END), 0) AS or_cancelled,
                       COALESCE(SUM(CASE WHEN b.status = 'partial' THEN 1 ELSE 0 END), 0) AS partial_payments
                FROM payments p
                JOIN bills b ON p.bill_id = b.id
                WHERE b.billing_period = ?
            ");
            $stmt->execute([$periodCode]);
            $orStats = $stmt->fetch(PDO::FETCH_ASSOC);

            // ── Account activity in period ──────────────────────────────────
            $periodStart = $period['reading_start_date'] ?? null;
            $periodEnd   = $period['reading_end_date']   ?? null;

            $newConnections  = 0;
            $disconnections  = 0;
            $reconnections   = 0;

            if ($periodStart && $periodEnd) {
                $stmt = $pdo->prepare("
                    SELECT action, COUNT(*) AS cnt
                    FROM activity_logs
                    WHERE action IN ('disconnected','reconnected','created')
                      AND created_at BETWEEN ? AND ?
                    GROUP BY action
                ");
                $stmt->execute([$periodStart . ' 00:00:00', $periodEnd . ' 23:59:59']);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    if ($r['action'] === 'disconnected')  $disconnections  = $r['cnt'];
                    elseif ($r['action'] === 'reconnected') $reconnections = $r['cnt'];
                    elseif ($r['action'] === 'created')   $newConnections  = $r['cnt'];
                }
            }

            $activeAccounts  = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE connection_status = 'active'")->fetchColumn();
            $onHoldAccounts  = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE connection_status = 'on_hold'")->fetchColumn();
            $disconAccounts  = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE connection_status = 'disconnected'")->fetchColumn();

            echo json_encode([
                'success'           => true,
                'period'            => $period,
                'total_billed'      => $totalBilled,
                'total_collected'   => $totalCollected,
                'total_outstanding' => $totalOutstanding,
                'total_consumption' => $totalConsumption,
                'total_bill_count'  => $totalBillCount,
                'collection_rate'   => $totalBilled > 0 ? round($totalCollected / $totalBilled * 100, 1) : 0,
                'by_village'        => $villageRows,
                'pay_methods'       => $payMethods,
                'or_issued'         => (int)($orStats['or_issued'] ?? 0),
                'or_cancelled'      => (int)($orStats['or_cancelled'] ?? 0),
                'partial_payments'  => (int)($orStats['partial_payments'] ?? 0),
                'new_connections'   => $newConnections,
                'disconnections'    => $disconnections,
                'reconnections'     => $reconnections,
                'active_accounts'   => $activeAccounts,
                'on_hold_accounts'  => $onHoldAccounts,
                'disc_accounts'     => $disconAccounts,
            ]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    $stmt = $pdo->query("
        SELECT period_code, billing_year, billing_month, status
        FROM billing_periods
        ORDER BY billing_year DESC, billing_month DESC
    ");
    $billingPeriods = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    $error = $e->getMessage();
}
?>
