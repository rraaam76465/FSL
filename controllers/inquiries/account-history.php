<?php
// Account History Controller - Customer Account Lookup & History
require_once __DIR__ . '/../../core/Database.php';

$message = '';
$error = '';
$villages = [];
$holdCauses = [];
$ahIsAdmin = in_array($_SESSION['role'] ?? '', ['admin', 'system_admin', 'office_manager']);

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $pdo = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'search_customer':
                $q = trim($_POST['q'] ?? '');
                $villageCode = trim($_POST['village_code'] ?? '');

                if (empty($q) && empty($villageCode)) {
                    echo json_encode(['success' => false, 'message' => 'Please enter a name, CIC, or select a village']);
                    exit;
                }

                // Build search query
                $query = "
                    SELECT c.*, v.village_name, r.name as rate_class_name,
                           COALESCE(c.advance_payment, 0) as advance_payment
                    FROM customers c
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                    WHERE 1=1
                ";
                $params = [];

                if (!empty($villageCode)) {
                    $query .= " AND c.village_code = ?";
                    $params[] = $villageCode;
                }

                if (!empty($q)) {
                    $query .= " AND (c.cic LIKE ? OR c.firstname LIKE ? OR c.lastname LIKE ? OR CONCAT(c.firstname, ' ', c.lastname) LIKE ? OR CONCAT(c.lastname, ', ', c.firstname) LIKE ?)";
                    $like = '%' . $q . '%';
                    $params[] = $like;
                    $params[] = $like;
                    $params[] = $like;
                    $params[] = $like;
                    $params[] = $like;
                }

                $query .= " ORDER BY c.lastname, c.firstname LIMIT 20";

                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get total balance for each customer
                foreach ($customers as &$customer) {
                    $stmt = $pdo->prepare("
                        SELECT COALESCE(SUM(total_amount), 0) as total_balance
                        FROM bills
                        WHERE customer_id = ? AND status IN ('unpaid', 'partial')
                    ");
                    $stmt->execute([$customer['id']]);
                    $balance = $stmt->fetch(PDO::FETCH_ASSOC);
                    $customer['total_balance'] = floatval($balance['total_balance']);
                }

                echo json_encode(['success' => true, 'customers' => $customers]);
                exit;

            case 'get_customer_details':
                $customerId = (int)$_POST['customer_id'];
                if (!$customerId) {
                    echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
                    exit;
                }

                // Get customer info
                $stmt = $pdo->prepare("
                    SELECT c.*, v.village_name, r.name as rate_class_name,
                           COALESCE(c.advance_payment, 0) as advance_payment
                    FROM customers c
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                    WHERE c.id = ?
                ");
                $stmt->execute([$customerId]);
                $customer = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$customer) {
                    echo json_encode(['success' => false, 'message' => 'Customer not found']);
                    exit;
                }

                // Get total unpaid balance
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(total_amount), 0) as total_balance
                    FROM bills
                    WHERE customer_id = ? AND status IN ('unpaid', 'partial')
                ");
                $stmt->execute([$customerId]);
                $balance = $stmt->fetch(PDO::FETCH_ASSOC);
                $customer['total_balance'] = floatval($balance['total_balance']);

                echo json_encode(['success' => true, 'customer' => $customer]);
                exit;

            case 'get_billing_history':
                $customerId = (int)$_POST['customer_id'];
                if (!$customerId) {
                    echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    SELECT b.*, bp.reading_start_date, bp.reading_end_date
                    FROM bills b
                    LEFT JOIN billing_periods bp ON b.billing_period = bp.period_code
                    WHERE b.customer_id = ?
                    ORDER BY b.created_at DESC, b.id DESC
                    LIMIT 24
                ");
                $stmt->execute([$customerId]);
                $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'bills' => $bills]);
                exit;

            case 'get_payment_history':
                $customerId = (int)$_POST['customer_id'];
                if (!$customerId) {
                    echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    SELECT p.*, b.bill_number, b.billing_period, pm.payment_name
                    FROM payments p
                    JOIN bills b ON p.bill_id = b.id
                    LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                    WHERE p.customer_id = ?
                    ORDER BY p.payment_date DESC, p.id DESC
                    LIMIT 24
                ");
                $stmt->execute([$customerId]);
                $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'payments' => $payments]);
                exit;

            case 'get_advance_history':
                $customerId = (int)$_POST['customer_id'];
                if (!$customerId) {
                    echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
                    exit;
                }

                try {
                    $stmt = $pdo->prepare("
                        SELECT * FROM advance_payment_history
                        WHERE customer_id = ?
                        ORDER BY created_at DESC
                        LIMIT 20
                    ");
                    $stmt->execute([$customerId]);
                    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    $history = [];
                }

                echo json_encode(['success' => true, 'history' => $history]);
                exit;

            case 'hold_account':
                if (!$ahIsAdmin) { echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit; }
                $customerId = intval($_POST['customer_id'] ?? 0);
                $causeCode  = trim($_POST['cause_code'] ?? '');
                $notes      = trim($_POST['hold_notes'] ?? '');
                $heldAt     = $_POST['held_at'] ?? date('Y-m-d');

                if (!$customerId) { echo json_encode(['success' => false, 'message' => 'Invalid customer.']); exit; }
                if (!$causeCode)  { echo json_encode(['success' => false, 'message' => 'Hold cause is required.']); exit; }

                $pdo->prepare(
                    "UPDATE customers SET connection_status='on_hold', status='on_hold',
                     hold_cause_code=?, held_at=?, hold_notes=? WHERE id=?"
                )->execute([$causeCode, $heldAt, $notes ?: null, $customerId]);

                try {
                    $pdo->prepare(
                        "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, created_at)
                         VALUES (?, 'hold', 'customer', ?, ?, NOW())"
                    )->execute([$_SESSION['user_id'] ?? 0, $customerId, "Account placed on hold (cause: $causeCode)"]);
                } catch (Exception $e) {}

                echo json_encode(['success' => true, 'message' => 'Account placed on hold.']);
                exit;

            case 'lift_hold':
                if (!$ahIsAdmin) { echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit; }
                $customerId = intval($_POST['customer_id'] ?? 0);
                if (!$customerId) { echo json_encode(['success' => false, 'message' => 'Invalid customer.']); exit; }

                $pdo->prepare(
                    "UPDATE customers SET connection_status='active', status='active',
                     hold_cause_code=NULL, held_at=NULL, hold_notes=NULL WHERE id=?"
                )->execute([$customerId]);

                try {
                    $pdo->prepare(
                        "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, created_at)
                         VALUES (?, 'lift_hold', 'customer', ?, ?, NOW())"
                    )->execute([$_SESSION['user_id'] ?? 0, $customerId, 'Hold removed — account restored to Active']);
                } catch (Exception $e) {}

                echo json_encode(['success' => true, 'message' => 'Hold lifted. Account restored to Active.']);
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

// Page load - get villages and hold causes for dropdowns
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_name");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    try {
        $stmt = $pdo->query("SELECT code, description FROM on_hold_causes WHERE is_active = 1 ORDER BY description");
        $holdCauses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $villages = [];
}
?>
