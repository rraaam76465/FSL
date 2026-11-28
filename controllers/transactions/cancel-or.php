<?php
// Cancel O.R Controller - Payment Cancellation with Audit Trail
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
            case 'search_payments':
                $searchTerm = trim($_POST['search_term'] ?? '');
                if (empty($searchTerm)) {
                    echo json_encode(['success' => false, 'message' => 'Please enter search term']);
                    exit;
                }
                
                // Search for completed payments by O.R. number, customer name, or CIC
                $stmt = $pdo->prepare("
                    SELECT p.*, b.bill_number, c.firstname, c.lastname, c.cic, 
                           CONCAT(c.lastname, ', ', c.firstname) as customer_name
                    FROM payments p
                    INNER JOIN bills b ON p.bill_id = b.id
                    INNER JOIN customers c ON b.customer_id = c.id
                    WHERE p.status = 'completed' AND (
                        p.or_number LIKE ? OR 
                        CONCAT(c.firstname, ' ', c.lastname) LIKE ? OR
                        CONCAT(c.lastname, ', ', c.firstname) LIKE ? OR
                        c.cic LIKE ?
                    )
                    ORDER BY p.payment_date DESC, p.created_at DESC
                    LIMIT 10
                ");
                
                $searchPattern = '%' . $searchTerm . '%';
                $stmt->execute([$searchPattern, $searchPattern, $searchPattern, $searchPattern]);
                $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'payments' => $payments]);
                exit;
                
            case 'get_payment_details':
                $paymentId = (int)$_POST['payment_id'];
                if (!$paymentId) {
                    echo json_encode(['success' => false, 'message' => 'Invalid payment ID']);
                    exit;
                }
                
                // Get full payment details with customer and bill information
                $stmt = $pdo->prepare("
                    SELECT p.*, b.bill_number, c.firstname, c.lastname, c.cic,
                           CONCAT(c.lastname, ', ', c.firstname) as customer_name,
                           v.village_name
                    FROM payments p
                    INNER JOIN bills b ON p.bill_id = b.id
                    INNER JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    WHERE p.id = ? AND p.status = 'completed'
                ");
                $stmt->execute([$paymentId]);
                $payment = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$payment) {
                    echo json_encode(['success' => false, 'message' => 'Payment not found or already cancelled']);
                    exit;
                }
                
                // Check if payment has already been cancelled
                $stmt = $pdo->prepare("SELECT id FROM payment_cancellations WHERE payment_id = ?");
                $stmt->execute([$paymentId]);
                if ($stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'This payment has already been cancelled']);
                    exit;
                }
                
                echo json_encode(['success' => true, 'payment' => $payment]);
                exit;
                
            case 'cancel_payment':
                $paymentId = (int)$_POST['payment_id'];
                $cancellationReason = trim($_POST['cancellation_reason'] ?? '');
                $cancelledBy = trim($_POST['cancelled_by'] ?? '');
                $reasonDetails = trim($_POST['reason_details'] ?? '');
                $notes = trim($_POST['notes'] ?? '');
                
                // Validation
                if (!$paymentId || empty($cancellationReason) || empty($cancelledBy)) {
                    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                    exit;
                }
                
                // Valid cancellation reasons
                $validReasons = ['user_error', 'duplicate_payment', 'wrong_amount', 'wrong_customer', 
                               'system_error', 'fraud', 'customer_request', 'other'];
                if (!in_array($cancellationReason, $validReasons)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid cancellation reason']);
                    exit;
                }
                
                $pdo->beginTransaction();
                
                try {
                    // Get payment details for cancellation
                    $stmt = $pdo->prepare("
                        SELECT p.*, b.bill_number, b.id as bill_id
                        FROM payments p
                        INNER JOIN bills b ON p.bill_id = b.id
                        WHERE p.id = ? AND p.status = 'completed'
                    ");
                    $stmt->execute([$paymentId]);
                    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$payment) {
                        throw new Exception('Payment not found or not eligible for cancellation');
                    }
                    
                    // Check if payment has already been cancelled
                    $stmt = $pdo->prepare("SELECT id FROM payment_cancellations WHERE payment_id = ?");
                    $stmt->execute([$paymentId]);
                    if ($stmt->fetch()) {
                        throw new Exception('This payment has already been cancelled');
                    }
                    
                    // Insert cancellation record for audit trail
                    $stmt = $pdo->prepare("
                        INSERT INTO payment_cancellations 
                        (payment_id, or_number, bill_id, cancelled_by, cancellation_reason, 
                         reason_details, original_amount, payment_method, original_payment_date, notes)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $stmt->execute([
                        $paymentId,
                        $payment['or_number'],
                        $payment['bill_id'],
                        $cancelledBy,
                        $cancellationReason,
                        $reasonDetails,
                        $payment['payment_amount'],
                        $payment['payment_method'],
                        $payment['payment_date'],
                        $notes
                    ]);
                    
                    // Update payment status to cancelled
                    $stmt = $pdo->prepare("UPDATE payments SET status = 'cancelled', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$paymentId]);
                    
                    // Update bill status back to unpaid
                    $stmt = $pdo->prepare("UPDATE bills SET status = 'unpaid', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$payment['bill_id']]);

                    // Audit log
                    try {
                        $pdo->prepare("
                            INSERT INTO activity_logs (user_id, username, action, entity_type, entity_id, description, old_values, new_values, ip_address, created_at)
                            VALUES (?, ?, 'cancel', 'payment', ?, ?, ?, ?, ?, NOW())
                        ")->execute([
                            $_SESSION['user_id'] ?? null,
                            $_SESSION['username'] ?? 'system',
                            $paymentId,
                            "Cancelled OR# {$payment['or_number']} — ₱" . number_format($payment['payment_amount'], 2) . ". Reason: {$cancellationReason}" . ($reasonDetails ? " ({$reasonDetails})" : ''),
                            json_encode(['status' => 'completed']),
                            json_encode(['status' => 'cancelled', 'reason' => $cancellationReason, 'cancelled_by' => $cancelledBy]),
                            $_SERVER['REMOTE_ADDR'] ?? null
                        ]);
                    } catch (Exception $e) {}

                    $pdo->commit();
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Payment cancelled successfully',
                        'or_number' => $payment['or_number'],
                        'reason' => $cancellationReason
                    ]);
                    
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;
                
            case 'get_recent_cancellations':
                // Get recent cancellations with customer information
                $stmt = $pdo->prepare("
                    SELECT pc.*, c.firstname, c.lastname,
                           CONCAT(c.lastname, ', ', c.firstname) as customer_name
                    FROM payment_cancellations pc
                    INNER JOIN bills b ON pc.bill_id = b.id
                    INNER JOIN customers c ON b.customer_id = c.id
                    ORDER BY pc.cancelled_at DESC
                    LIMIT 20
                ");
                $stmt->execute();
                $cancellations = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'cancellations' => $cancellations]);
                exit;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                exit;
        }
        
    } catch (Exception $e) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollback();
        }
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Handle regular form submissions (if needed)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = Database::getInstance()->getConnection();
        // Handle non-AJAX form submissions here if needed
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>