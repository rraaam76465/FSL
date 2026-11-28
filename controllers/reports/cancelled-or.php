<?php
// Cancelled O.R Controller - Audit of cancelled receipts
require_once __DIR__ . '/../../core/Database.php';

$message = '';
$error = '';
$villages = [];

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

                // Build filters
                $params = [$dateFrom, $dateTo];
                $villageFilter = '';

                if (!empty($villageCode)) {
                    $villageFilter = " AND c.village_code = ?";
                    $params[] = $villageCode;
                }

                // Get cancelled payments
                $stmt = $pdo->prepare("
                    SELECT
                        p.id, p.or_number, p.payment_amount, p.payment_date,
                        pc.cancelled_at, pc.cancelled_by, pc.cancellation_reason, pc.reason_details,
                        pc.original_amount,
                        b.bill_number, b.billing_period,
                        c.cic, c.firstname, c.lastname, c.village_code,
                        COALESCE(v.village_name, c.village_code) as village_name,
                        COALESCE(u.full_name, pc.cancelled_by) as cancelled_by_name
                    FROM payments p
                    JOIN payment_cancellations pc ON pc.payment_id = p.id
                    JOIN bills b ON p.bill_id = b.id
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN users u ON pc.cancelled_by = u.username
                    WHERE p.status = 'cancelled'
                    AND DATE(pc.cancelled_at) BETWEEN ? AND ?
                    {$villageFilter}
                    ORDER BY pc.cancelled_at DESC
                ");
                $stmt->execute($params);
                $cancelled = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get summary stats
                $totalCancelled = count($cancelled);
                $totalAmount = array_sum(array_column($cancelled, 'original_amount'));
                $villagesAffected = count(array_unique(array_column($cancelled, 'village_code')));

                // Group by reason for breakdown
                $byReason = [];
                foreach ($cancelled as $c) {
                    $reason = $c['cancellation_reason'] ?: 'Not Specified';
                    if (!isset($byReason[$reason])) {
                        $byReason[$reason] = [
                            'reason' => $reason,
                            'count' => 0,
                            'total_amount' => 0
                        ];
                    }
                    $byReason[$reason]['count']++;
                    $byReason[$reason]['total_amount'] += $c['original_amount'];
                }

                // Calculate percentages
                foreach ($byReason as &$r) {
                    $r['percentage'] = $totalCancelled > 0
                        ? round(($r['count'] / $totalCancelled) * 100, 1)
                        : 0;
                }
                unset($r);

                // Sort by count descending
                usort($byReason, function($a, $b) {
                    return $b['count'] - $a['count'];
                });

                echo json_encode([
                    'success' => true,
                    'records' => $cancelled,
                    'summary' => [
                        'total_cancelled' => $totalCancelled,
                        'total_amount' => $totalAmount,
                        'villages_affected' => $villagesAffected
                    ],
                    'by_reason' => array_values($byReason),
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

// Page load - get filter options
try {
    $pdo = Database::getInstance()->getConnection();

    // Get villages
    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_name");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $villages = [];
}
?>
