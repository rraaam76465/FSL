<?php
// Find O.R / Invoice Controller - Payment Lookup
require_once __DIR__ . '/../../core/Database.php';

$message = '';
$error = '';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $pdo = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'search':
                $q = trim($_POST['q'] ?? '');

                if (empty($q) || strlen($q) < 2) {
                    echo json_encode(['success' => false, 'message' => 'Please enter at least 2 characters']);
                    exit;
                }

                $like = '%' . $q . '%';
                $results = [];

                // Search payments by OR number
                $stmt = $pdo->prepare("
                    SELECT p.*, b.bill_number, b.billing_period, b.total_amount as bill_amount,
                           b.previous_reading, b.current_reading, b.consumption, b.due_date,
                           c.id as customer_id, c.cic, c.firstname, c.lastname, c.village_code,
                           c.rate_class, v.village_name, r.name as rate_class_name,
                           pm.payment_name, 'payment' as record_type
                    FROM payments p
                    JOIN bills b ON p.bill_id = b.id
                    JOIN customers c ON p.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                    LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                    WHERE p.or_number LIKE ?
                    ORDER BY p.payment_date DESC
                    LIMIT 20
                ");
                $stmt->execute([$like]);
                $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

                // Search bills by bill number OR customer CIC
                $stmt = $pdo->prepare("
                    SELECT b.*, c.id as customer_id, c.cic, c.firstname, c.lastname, c.village_code,
                           c.rate_class, v.village_name, r.name as rate_class_name,
                           p.or_number, p.payment_date, p.payment_amount, p.payment_method,
                           pm.payment_name, 'bill' as record_type
                    FROM bills b
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                    LEFT JOIN payments p ON b.id = p.bill_id
                    LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                    WHERE b.bill_number LIKE ? OR c.cic LIKE ?
                    ORDER BY b.created_at DESC
                    LIMIT 20
                ");
                $stmt->execute([$like, $like]);
                $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

                // Remove duplicates based on bill_id + or_number
                $unique = [];
                foreach ($results as $r) {
                    $key = ($r['bill_id'] ?? $r['id']) . '-' . ($r['or_number'] ?? '');
                    if (!isset($unique[$key])) {
                        $unique[$key] = $r;
                    }
                }

                echo json_encode(['success' => true, 'results' => array_values($unique)]);
                exit;

            case 'get_details':
                $billId = (int)$_POST['bill_id'];
                $paymentId = (int)($_POST['payment_id'] ?? 0);

                if (!$billId) {
                    echo json_encode(['success' => false, 'message' => 'Invalid bill ID']);
                    exit;
                }

                // Get bill details
                $stmt = $pdo->prepare("
                    SELECT b.*, c.id as customer_id, c.cic, c.firstname, c.lastname, c.middlename,
                           c.village_code, c.block, c.lot, c.street, c.rate_class, c.meter_number,
                           v.village_name, r.name as rate_class_name,
                           bp.reading_start_date, bp.reading_end_date
                    FROM bills b
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                    LEFT JOIN billing_periods bp ON b.billing_period = bp.period_code
                    WHERE b.id = ?
                ");
                $stmt->execute([$billId]);
                $bill = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$bill) {
                    echo json_encode(['success' => false, 'message' => 'Bill not found']);
                    exit;
                }

                // Get payment if exists
                $payment = null;
                if ($paymentId) {
                    $stmt = $pdo->prepare("
                        SELECT p.*, pm.payment_name
                        FROM payments p
                        LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                        WHERE p.id = ?
                    ");
                    $stmt->execute([$paymentId]);
                    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    // Get latest payment for this bill
                    $stmt = $pdo->prepare("
                        SELECT p.*, pm.payment_name
                        FROM payments p
                        LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                        WHERE p.bill_id = ?
                        ORDER BY p.payment_date DESC
                        LIMIT 1
                    ");
                    $stmt->execute([$billId]);
                    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
                }

                echo json_encode([
                    'success' => true,
                    'bill' => $bill,
                    'payment' => $payment ?: null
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
?>
