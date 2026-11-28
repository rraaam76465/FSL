<?php
// Collection Report Controller - Financial collection tracking
require_once __DIR__ . '/../../core/Database.php';

$message = '';
$error = '';
$villages = [];
$summaryStats = [];

// Auto-migration: ensure payments columns that migration 002 may have missed
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SHOW COLUMNS FROM payments");
    $existingCols = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    $toAdd = [];
    if (!in_array('advance_applied', $existingCols))
        $toAdd[] = "ADD COLUMN advance_applied DECIMAL(10,2) DEFAULT 0.00 AFTER payment_amount";
    if (!in_array('advance_generated', $existingCols))
        $toAdd[] = "ADD COLUMN advance_generated DECIMAL(10,2) DEFAULT 0.00";
    if (!in_array('penalty_amount', $existingCols))
        $toAdd[] = "ADD COLUMN penalty_amount DECIMAL(10,2) DEFAULT 0.00";
    if (!in_array('discount_amount', $existingCols))
        $toAdd[] = "ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00";
    if (!in_array('discount_type', $existingCols))
        $toAdd[] = "ADD COLUMN discount_type VARCHAR(20) NULL";
    if ($toAdd) {
        $pdo->exec("ALTER TABLE payments " . implode(', ', $toAdd));
    }
} catch (Exception $e) {
    // Non-fatal — report the error but don't block the page
    $error = "Auto-migration warning: " . $e->getMessage();
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $pdo = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'generate_report':
                $dateFrom = $_POST['date_from'] ?? date('Y-m-01');
                $dateTo = $_POST['date_to'] ?? date('Y-m-d');
                $villageCode = $_POST['village_code'] ?? '';
                $reportType = $_POST['report_type'] ?? 'detailed';

                // Build base query for payments
                $params = [$dateFrom, $dateTo];
                $villageFilter = '';
                if (!empty($villageCode)) {
                    $villageFilter = " AND c.village_code = ?";
                    $params[] = $villageCode;
                }

                // Get summary totals
                $stmt = $pdo->prepare("
                    SELECT
                        COUNT(DISTINCT p.id) as total_transactions,
                        COALESCE(SUM(p.payment_amount), 0) as total_collections,
                        COALESCE(SUM(p.advance_applied), 0) as total_advance_applied,
                        COALESCE(SUM(p.advance_generated), 0) as total_advance_generated,
                        COALESCE(SUM(p.penalty_amount), 0) as total_penalty,
                        COALESCE(SUM(p.discount_amount), 0) as total_discount
                    FROM payments p
                    JOIN bills b ON p.bill_id = b.id
                    JOIN customers c ON b.customer_id = c.id
                    WHERE p.payment_date BETWEEN ? AND ?
                    {$villageFilter}
                ");
                $stmt->execute($params);
                $summary = $stmt->fetch(PDO::FETCH_ASSOC);

                // Get collection by village
                $stmt = $pdo->prepare("
                    SELECT
                        c.village_code,
                        COALESCE(v.village_name, c.village_code) as village_name,
                        COUNT(DISTINCT p.id) as transaction_count,
                        COALESCE(SUM(p.payment_amount), 0) as total_collected,
                        COALESCE(SUM(p.penalty_amount), 0) as penalty_amount,
                        COALESCE(SUM(p.discount_amount), 0) as discount_amount
                    FROM payments p
                    JOIN bills b ON p.bill_id = b.id
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    WHERE p.payment_date BETWEEN ? AND ?
                    {$villageFilter}
                    GROUP BY c.village_code, v.village_name
                    ORDER BY total_collected DESC
                ");
                $stmt->execute($params);
                $byVillage = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get collection by payment method
                $stmt = $pdo->prepare("
                    SELECT
                        p.payment_method,
                        COALESCE(pm.payment_name, p.payment_method) as method_name,
                        COUNT(*) as transaction_count,
                        COALESCE(SUM(p.payment_amount), 0) as total_collected
                    FROM payments p
                    JOIN bills b ON p.bill_id = b.id
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                    WHERE p.payment_date BETWEEN ? AND ?
                    {$villageFilter}
                    GROUP BY p.payment_method, pm.payment_name
                    ORDER BY total_collected DESC
                ");
                $stmt->execute($params);
                $byMethod = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get detailed transactions if requested
                $transactions = [];
                if ($reportType === 'detailed') {
                    $stmt = $pdo->prepare("
                        SELECT
                            p.or_number, p.payment_date, p.payment_amount, p.payment_method,
                            p.penalty_amount, p.discount_amount, p.advance_applied,
                            c.cic, c.lastname, c.firstname, c.village_code,
                            COALESCE(v.village_name, c.village_code) as village_name,
                            b.bill_number, b.billing_period,
                            COALESCE(pm.payment_name, p.payment_method) as method_name
                        FROM payments p
                        JOIN bills b ON p.bill_id = b.id
                        JOIN customers c ON b.customer_id = c.id
                        LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                        LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                        WHERE p.payment_date BETWEEN ? AND ?
                        {$villageFilter}
                        ORDER BY p.payment_date DESC, p.id DESC
                        LIMIT 500
                    ");
                    $stmt->execute($params);
                    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                // Get daily totals for chart
                $stmt = $pdo->prepare("
                    SELECT
                        p.payment_date,
                        COUNT(*) as transaction_count,
                        COALESCE(SUM(p.payment_amount), 0) as daily_total
                    FROM payments p
                    JOIN bills b ON p.bill_id = b.id
                    JOIN customers c ON b.customer_id = c.id
                    WHERE p.payment_date BETWEEN ? AND ?
                    {$villageFilter}
                    GROUP BY p.payment_date
                    ORDER BY p.payment_date
                ");
                $stmt->execute($params);
                $dailyTotals = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success' => true,
                    'summary' => $summary,
                    'by_village' => $byVillage,
                    'by_method' => $byMethod,
                    'transactions' => $transactions,
                    'daily_totals' => $dailyTotals,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo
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

// Page load - get villages for dropdown
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_name");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $villages = [];
}
?>
