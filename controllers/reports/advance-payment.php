<?php
// Advance Payment Controller - Track advance payments and applications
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
                $asOfDate = $_POST['as_of_date'] ?? date('Y-m-d');
                $villageCode = $_POST['village_code'] ?? '';
                $orNumber = trim($_POST['or_number'] ?? '');

                // Build filters
                $params = [];
                $villageFilter = '';
                $orFilter = '';

                if (!empty($villageCode)) {
                    $villageFilter = " AND c.village_code = ?";
                    $params[] = $villageCode;
                }

                if (!empty($orNumber)) {
                    $orFilter = " AND p.or_number LIKE ?";
                    $params[] = '%' . $orNumber . '%';
                }

                // Get customers with advance payments
                $stmt = $pdo->prepare("
                    SELECT
                        c.id as customer_id, c.cic, c.firstname, c.lastname, c.village_code,
                        c.advance_payment as advance_balance,
                        COALESCE(v.village_name, c.village_code) as village_name,
                        COALESCE(
                            (SELECT SUM(aph.amount) FROM advance_payment_history aph
                             WHERE aph.customer_id = c.id AND aph.transaction_type = 'credit'), 0
                        ) as total_generated,
                        COALESCE(
                            (SELECT SUM(aph.amount) FROM advance_payment_history aph
                             WHERE aph.customer_id = c.id AND aph.transaction_type = 'debit'), 0
                        ) as total_applied,
                        (SELECT p2.or_number FROM advance_payment_history aph2
                         JOIN payments p2 ON p2.id = aph2.payment_id
                         WHERE aph2.customer_id = c.id AND aph2.transaction_type = 'credit'
                         ORDER BY aph2.created_at DESC LIMIT 1) as last_or_number,
                        (SELECT DATE(aph3.created_at) FROM advance_payment_history aph3
                         WHERE aph3.customer_id = c.id AND aph3.transaction_type = 'credit'
                         ORDER BY aph3.created_at DESC LIMIT 1) as last_payment_date
                    FROM customers c
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    WHERE c.advance_payment > 0 OR EXISTS (
                        SELECT 1 FROM advance_payment_history aph WHERE aph.customer_id = c.id
                    )
                    {$villageFilter}
                    ORDER BY c.advance_payment DESC, c.village_code, c.cic
                ");
                $stmt->execute($params);
                $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Also get specific payments with advance if OR filter is used
                if (!empty($orNumber)) {
                    $stmt = $pdo->prepare("
                        SELECT
                            p.id, p.or_number, p.payment_date, p.payment_amount,
                            aph.amount as advance_generated,
                            c.id as customer_id, c.cic, c.firstname, c.lastname, c.village_code,
                            c.advance_payment as advance_balance,
                            COALESCE(v.village_name, c.village_code) as village_name
                        FROM advance_payment_history aph
                        JOIN payments p ON p.id = aph.payment_id
                        JOIN customers c ON aph.customer_id = c.id
                        LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                        WHERE aph.transaction_type = 'credit'
                        AND p.or_number LIKE ?
                        ORDER BY p.payment_date DESC
                    ");
                    $stmt->execute(['%' . $orNumber . '%']);
                    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $payments = [];
                }

                // Calculate summary
                $totalGenerated = array_sum(array_column($accounts, 'total_generated'));
                $totalApplied   = array_sum(array_column($accounts, 'total_applied'));
                $totalRemaining = array_sum(array_column($accounts, 'advance_balance'));
                $accountsWithAdvance = count(array_filter($accounts, function($a) {
                    return $a['advance_balance'] > 0;
                }));

                echo json_encode([
                    'success' => true,
                    'accounts' => $accounts,
                    'payments' => $payments,
                    'summary' => [
                        'total_generated' => $totalGenerated,
                        'total_applied' => $totalApplied,
                        'total_remaining' => $totalRemaining,
                        'accounts_with_advance' => $accountsWithAdvance
                    ],
                    'as_of_date' => $asOfDate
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
