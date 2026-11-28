<?php
// Accounting - Collections Controller (daily collection report)
require_once __DIR__ . '/../../core/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $pdo = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';

        if ($action === 'get_collections') {
            $date = $_POST['date'] ?? date('Y-m-d');

            // OR list — get customer through bills (payments has no customer_id)
            $stmt = $pdo->prepare("
                SELECT
                    p.id, p.or_number, p.payment_amount, p.payment_method,
                    p.penalty_amount, p.discount_amount, p.payment_date,
                    p.created_at,
                    c.cic, c.firstname, c.lastname,
                    COALESCE(v.village_name, c.village_code) as village_name,
                    b.bill_number, b.billing_period,
                    COALESCE(pm.payment_name, p.payment_method) as method_name,
                    COALESCE(u.full_name, p.processed_by) as cashier_name
                FROM payments p
                JOIN bills b ON p.bill_id = b.id
                JOIN customers c ON b.customer_id = c.id
                LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                LEFT JOIN users u ON p.processed_by = u.username
                WHERE p.status != 'cancelled'
                AND p.payment_date = ?
                ORDER BY p.created_at ASC
            ");
            $stmt->execute([$date]);
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // By payment method summary (no customer join needed)
            $stmt = $pdo->prepare("
                SELECT
                    p.payment_method,
                    COALESCE(pm.payment_name, p.payment_method) as method_name,
                    COUNT(*) as count,
                    COALESCE(SUM(p.payment_amount), 0) as total
                FROM payments p
                LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                WHERE p.status != 'cancelled'
                AND p.payment_date = ?
                GROUP BY p.payment_method, pm.payment_name
                ORDER BY total DESC
            ");
            $stmt->execute([$date]);
            $byMethod = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $totalCollected = array_sum(array_column($payments, 'payment_amount'));
            $totalPenalty   = array_sum(array_column($payments, 'penalty_amount'));
            $totalDiscount  = array_sum(array_column($payments, 'discount_amount'));
            $totalCount     = count($payments);

            $orNumbers = array_filter(array_column($payments, 'or_number'));
            $orFrom = !empty($orNumbers) ? min($orNumbers) : '-';
            $orTo   = !empty($orNumbers) ? max($orNumbers) : '-';

            echo json_encode([
                'success'         => true,
                'date'            => $date,
                'payments'        => $payments,
                'by_method'       => $byMethod,
                'total_collected' => $totalCollected,
                'total_penalty'   => $totalPenalty,
                'total_discount'  => $totalDiscount,
                'total_count'     => $totalCount,
                'or_from'         => $orFrom,
                'or_to'           => $orTo,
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
