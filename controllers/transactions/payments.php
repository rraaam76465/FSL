<?php
// Payments Controller - Payment Processing and Management
// Includes: Advance Payment, VAT Calculation, Receipt Generation
require_once __DIR__ . '/../../core/Database.php';

$message = '';
$error = '';

// Auto-migration: ensure disconnection tracking columns exist
try {
    $pdo = Database::getInstance()->getConnection();
    $existing = $pdo->query("SHOW COLUMNS FROM customers LIKE 'disconnection_type'")->fetchAll();
    if (empty($existing)) {
        $pdo->exec("ALTER TABLE customers
            ADD COLUMN disconnection_type ENUM('temporary','permanent') NULL,
            ADD COLUMN disconnected_at DATE NULL,
            ADD COLUMN disconnection_notes VARCHAR(500) NULL");
    }
} catch (Exception $e) {}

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
} catch (Exception $e) {}
$selectedBill = null;
$paymentMethods = [];
$systemSettings = [];

// Helper function to get system settings
function getSystemSettings($pdo) {
    $settings = [];
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Exception $e) {
        // Use defaults if table doesn't exist
        $settings = [
            'vat_rate' => '12',
            'penalty_rate' => '2',
            'company_name' => 'First Streamline Waterworks Inc.',
            'company_address' => 'Bacoor, Cavite',
            'company_tin' => '000-000-000-000'
        ];
    }
    return $settings;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $pdo = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';
        $settings = getSystemSettings($pdo);

        switch ($action) {
            case 'search_bills':
                // Returns 1 row per customer — grouped summary for the search results list
                $searchTerm = trim($_POST['search_term'] ?? '');
                if (empty($searchTerm)) {
                    echo json_encode(['success' => false, 'message' => 'Please enter search term']);
                    exit;
                }

                $hasAdvanceCol = false;
                try {
                    $check = $pdo->query("SHOW COLUMNS FROM customers LIKE 'advance_payment'");
                    $hasAdvanceCol = $check->rowCount() > 0;
                } catch (Exception $e) {}

                $advanceCol = $hasAdvanceCol ? 'c.advance_payment' : '0';
                $searchPattern = '%' . $searchTerm . '%';

                $stmt = $pdo->prepare("
                    SELECT c.id as customer_id, c.cic, c.lastname, c.firstname,
                           c.village_code, v.village_name,
                           c.connection_status, c.status,
                           ({$advanceCol}) as advance_payment,
                           COUNT(b.id) as bill_count,
                           SUM(b.total_amount) as total_balance,
                           MIN(b.due_date) as earliest_due
                    FROM customers c
                    JOIN bills b ON b.customer_id = c.id AND b.status IN ('unpaid','partial')
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    WHERE (
                        c.cic LIKE ? OR
                        CONCAT(c.firstname, ' ', c.lastname) LIKE ? OR
                        CONCAT(c.lastname, ', ', c.firstname) LIKE ? OR
                        b.bill_number LIKE ?
                    )
                    GROUP BY c.id
                    ORDER BY c.lastname, c.firstname
                    LIMIT 10
                ");
                $stmt->execute([$searchPattern, $searchPattern, $searchPattern, $searchPattern]);
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'customers' => $customers]);
                exit;

            case 'get_customer_unpaid_bills':
                // Returns full customer info + all unpaid bills for the payment form
                $customerId = (int)($_POST['customer_id'] ?? 0);
                if (!$customerId) throw new Exception('Customer ID required');

                $hasAdvanceCol = false;
                try {
                    $check = $pdo->query("SHOW COLUMNS FROM customers LIKE 'advance_payment'");
                    $hasAdvanceCol = $check->rowCount() > 0;
                } catch (Exception $e) {}

                $advanceCol = $hasAdvanceCol ? 'c.advance_payment,' : '0 as advance_payment,';
                $stmt = $pdo->prepare("
                    SELECT c.id, c.cic, c.lastname, c.firstname,
                           c.village_code, v.village_name,
                           c.connection_status, c.status,
                           c.is_senior_citizen, c.rate_class,
                           r.name as rate_class_name,
                           {$advanceCol}
                           c.block, c.lot, c.address
                    FROM customers c
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                    WHERE c.id = ?
                ");
                $stmt->execute([$customerId]);
                $customer = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$customer) throw new Exception('Customer not found');

                $stmt = $pdo->prepare("
                    SELECT id, bill_number, billing_period, total_amount, due_date, status,
                           previous_reading, current_reading, consumption,
                           basic_charge, excess_charge, penalty, discount,
                           CASE WHEN due_date < CURDATE() AND status = 'unpaid' THEN 1 ELSE 0 END as is_overdue
                    FROM bills
                    WHERE customer_id = ? AND status IN ('unpaid','partial')
                    ORDER BY due_date ASC
                ");
                $stmt->execute([$customerId]);
                $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success'  => true,
                    'customer' => $customer,
                    'bills'    => $bills,
                ]);
                exit;

            case 'get_bill_details':
                $billId = (int)$_POST['bill_id'];
                if (!$billId) {
                    echo json_encode(['success' => false, 'message' => 'Invalid bill ID']);
                    exit;
                }

                // Check if advance_payment column exists
                $hasAdvanceCol = false;
                try {
                    $check = $pdo->query("SHOW COLUMNS FROM customers LIKE 'advance_payment'");
                    $hasAdvanceCol = $check->rowCount() > 0;
                } catch (Exception $e) {}

                // Get detailed bill information - use only core columns that definitely exist
                $advanceCol = $hasAdvanceCol ? 'c.advance_payment,' : '0 as advance_payment,';
                $stmt = $pdo->prepare("
                    SELECT b.*, c.id as customer_id, c.cic, c.lastname, c.firstname, c.address, c.block, c.lot,
                           c.contact_number, c.rate_class, c.village_code,
                           {$advanceCol} c.is_senior_citizen,
                           v.village_name, r.name as rate_class_name
                    FROM bills b
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                    WHERE b.id = ? AND b.status IN ('unpaid', 'partial')
                ");
                $stmt->execute([$billId]);
                $bill = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$bill) {
                    echo json_encode(['success' => false, 'message' => 'Bill not found or already paid']);
                    exit;
                }

                // Calculate VAT breakdown
                $vatRate = floatval($settings['vat_rate'] ?? 12);
                $totalAmount = floatval($bill['total_amount']);
                $vatableAmount = $totalAmount / (1 + ($vatRate / 100));
                $vatAmount = $totalAmount - $vatableAmount;

                $bill['vat_rate'] = $vatRate;
                $bill['vatable_amount'] = round($vatableAmount, 2);
                $bill['vat_amount'] = round($vatAmount, 2);
                $bill['advance_payment'] = floatval($bill['advance_payment'] ?? 0);

                // Calculate net amount after advance payment
                $bill['net_amount'] = max(0, $totalAmount - $bill['advance_payment']);

                // Get payment history for this customer
                $stmt = $pdo->prepare("
                    SELECT p.*, b.bill_number, pm.payment_name
                    FROM payments p
                    JOIN bills b ON p.bill_id = b.id
                    LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                    WHERE b.customer_id = ?
                    ORDER BY p.payment_date DESC
                    LIMIT 5
                ");
                $stmt->execute([$bill['customer_id']]);
                $paymentHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get advance payment history
                $stmt = $pdo->prepare("
                    SELECT * FROM advance_payment_history
                    WHERE customer_id = ?
                    ORDER BY created_at DESC
                    LIMIT 5
                ");
                try {
                    $stmt->execute([$bill['customer_id']]);
                    $advanceHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    $advanceHistory = [];
                }

                echo json_encode([
                    'success' => true,
                    'bill' => $bill,
                    'payment_history' => $paymentHistory,
                    'advance_history' => $advanceHistory,
                    'settings' => $settings
                ]);
                exit;

            case 'process_payment':
                $billId = (int)$_POST['bill_id'];
                $paymentAmount = (float)$_POST['payment_amount'];
                $paymentMethod = $_POST['payment_method'] ?? '';
                $paymentReference = trim($_POST['payment_reference'] ?? '');
                $paymentNotes = trim($_POST['payment_notes'] ?? '');
                // advance is always auto-applied server-side

                // New fields: penalty, discount, cheque
                $withPenalty = isset($_POST['with_penalty']) && $_POST['with_penalty'] === '1';
                $discountType = $_POST['discount_type'] ?? '';
                $discountAmount = (float)($_POST['discount_amount'] ?? 0);
                $scTinNo = trim($_POST['sc_tin_no'] ?? '');
                $oscaPwdNo = trim($_POST['osca_pwd_no'] ?? '');
                $bankName = trim($_POST['bank_name'] ?? '');
                $chequeNumber = trim($_POST['cheque_number'] ?? '');
                $chequeDate = $_POST['cheque_date'] ?? null;
                $paymentDate = $_POST['payment_date'] ?? date('Y-m-d');

                if (!$billId || $paymentAmount < 0 || empty($paymentMethod)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid payment data provided']);
                    exit;
                }

                // Validate cheque fields if payment method is CHK
                if ($paymentMethod === 'CHK') {
                    if (empty($bankName) || empty($chequeNumber)) {
                        echo json_encode(['success' => false, 'message' => 'Bank and Cheque Number are required for cheque payments']);
                        exit;
                    }
                }

                $pdo->beginTransaction();

                try {
                    // Get bill details and verify it's unpaid
                    $stmt = $pdo->prepare("
                        SELECT b.*, c.id as customer_id, c.cic, c.lastname, c.firstname, c.advance_payment
                        FROM bills b
                        JOIN customers c ON b.customer_id = c.id
                        WHERE b.id = ? AND b.status IN ('unpaid', 'partial')
                    ");
                    $stmt->execute([$billId]);
                    $bill = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$bill) {
                        throw new Exception('Bill not found or already paid');
                    }

                    $customerId = $bill['customer_id'];
                    $billAmount = floatval($bill['total_amount']);
                    $currentAdvance = floatval($bill['advance_payment']);

                    // Calculate penalty using configured rate
                    $penaltyRate = floatval($settings['penalty_rate'] ?? 2) / 100;
                    $penaltyAmount = $withPenalty ? round($billAmount * $penaltyRate, 2) : 0;

                    // Calculate discount
                    $vatDivisor = 1 + (floatval($settings['vat_rate'] ?? 12) / 100);
                    $calculatedDiscount = 0;
                    if ($discountType === 'SC' || $discountType === 'PWD') {
                        // SC/PWD: 5% discount on vatable amount
                        $vatableAmount = $billAmount / $vatDivisor;
                        $calculatedDiscount = round($vatableAmount * 0.05, 2);
                    } elseif ($discountType === 'WTAX') {
                        // Withholding Tax: 2% of vatable
                        $vatableAmount = $billAmount / $vatDivisor;
                        $calculatedDiscount = round($vatableAmount * 0.02, 2);
                    } elseif ($discountType === 'OTHER' && $discountAmount > 0) {
                        $calculatedDiscount = $discountAmount;
                    }

                    // Calculate amount due (bill + penalty - discount)
                    $amountDue = max(0, $billAmount + $penaltyAmount - $calculatedDiscount);

                    // Auto-apply advance (always, up to amount due)
                    $advanceToApply = min($currentAdvance, $amountDue);
                    $advanceGenerated = 0; // overpayment = cash change, not stored as advance
                    $effectivePayment = $paymentAmount + $advanceToApply;

                    // Generate OR (Official Receipt) number
                    $orNumber = date('Y') . '-' . str_pad(date('n'), 2, '0', STR_PAD_LEFT) . '-' .
                               str_pad($billId, 6, '0', STR_PAD_LEFT);

                    // Check if OR number already exists
                    $stmt = $pdo->prepare("SELECT id FROM payments WHERE or_number = ?");
                    $stmt->execute([$orNumber]);
                    if ($stmt->fetch()) {
                        $orNumber .= '-' . time();
                    }

                    // Build remarks with penalty/discount info
                    $remarks = $paymentNotes;
                    if ($withPenalty) {
                        $remarks .= ($remarks ? '; ' : '') . "Penalty: P" . number_format($penaltyAmount, 2);
                    }
                    if ($calculatedDiscount > 0) {
                        $remarks .= ($remarks ? '; ' : '') . "Discount ({$discountType}): P" . number_format($calculatedDiscount, 2);
                    }

                    // Insert payment record
                    $stmt = $pdo->prepare("
                        INSERT INTO payments
                        (bill_id, or_number, payment_amount, advance_applied, advance_generated,
                         payment_method, payment_reference, payment_date, payment_notes, processed_by,
                         penalty_amount, discount_type, discount_amount, sc_tin_no, osca_pwd_no,
                         bank_name, cheque_number, cheque_date)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                                ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $cashier = $_SESSION['full_name'] ?? 'System Administrator';
                    $stmt->execute([
                        $billId,
                        $orNumber,
                        $paymentAmount,
                        $advanceToApply,
                        $advanceGenerated,
                        $paymentMethod,
                        $paymentReference,
                        $paymentDate,
                        $remarks,
                        $cashier,
                        $penaltyAmount,
                        $discountType ?: null,
                        $calculatedDiscount,
                        $scTinNo ?: null,
                        $oscaPwdNo ?: null,
                        $bankName ?: null,
                        $chequeNumber ?: null,
                        $chequeDate ?: null
                    ]);

                    $paymentId = $pdo->lastInsertId();

                    // Update bill status
                    if ($effectivePayment >= $amountDue) {
                        $billStatus = 'paid';
                    } else {
                        $billStatus = 'partial';
                    }

                    $stmt = $pdo->prepare("UPDATE bills SET status = ?, penalty_amount = ?, discount_amount = ? WHERE id = ?");
                    $stmt->execute([$billStatus, $penaltyAmount, $calculatedDiscount, $billId]);

                    // Deduct applied advance from customer balance
                    $newAdvanceBalance = $currentAdvance - $advanceToApply;
                    $stmt = $pdo->prepare("UPDATE customers SET advance_payment = ? WHERE id = ?");
                    $stmt->execute([$newAdvanceBalance, $customerId]);

                    // Record advance debit in history
                    if ($advanceToApply > 0) {
                        try {
                            $stmt = $pdo->prepare("
                                INSERT INTO advance_payment_history
                                (customer_id, payment_id, transaction_type, amount, balance_before, balance_after, description)
                                VALUES (?, ?, 'debit', ?, ?, ?, ?)
                            ");
                            $stmt->execute([
                                $customerId, $paymentId, $advanceToApply,
                                $currentAdvance, $newAdvanceBalance,
                                "Applied to bill {$bill['bill_number']}"
                            ]);
                        } catch (Exception $e) {}
                    }

                    try {
                        $pdo->prepare("
                            INSERT INTO activity_logs (user_id, username, action, entity_type, entity_id, description, ip_address, created_at)
                            VALUES (?, ?, 'paid', 'payment', ?, ?, ?, NOW())
                        ")->execute([
                            $_SESSION['user_id'] ?? null,
                            $_SESSION['username'] ?? 'system',
                            $paymentId,
                            "OR# {$orNumber} — ₱" . number_format($paymentAmount, 2) . ". {$bill['cic']} ({$bill['lastname']}, {$bill['firstname']})" . ($billStatus === 'partial' ? ' [partial]' : ''),
                            $_SERVER['REMOTE_ADDR'] ?? null
                        ]);
                    } catch (Exception $e) {}

                    $pdo->commit();

                    echo json_encode([
                        'success' => true,
                        'message' => 'Payment processed successfully',
                        'payment_id' => $paymentId,
                        'or_number' => $orNumber,
                        'bill_status' => $billStatus,
                        'bill_amount' => $billAmount,
                        'penalty_amount' => $penaltyAmount,
                        'discount_type' => $discountType,
                        'discount_amount' => $calculatedDiscount,
                        'amount_due' => $amountDue,
                        'advance_applied' => $advanceToApply,
                        'new_advance_balance' => $newAdvanceBalance
                    ]);

                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'get_receipt':
                $paymentId = (int)$_POST['payment_id'];
                if (!$paymentId) {
                    echo json_encode(['success' => false, 'message' => 'Invalid payment ID']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    SELECT
                        p.id AS payment_id, p.or_number, p.payment_amount, p.payment_reference,
                        p.payment_date, p.payment_notes, p.processed_by, p.penalty_amount,
                        p.discount_type, p.discount_amount, p.advance_applied, p.advance_generated,
                        p.payment_method,
                        b.id AS bill_id, b.bill_number, b.billing_period,
                        b.previous_reading, b.current_reading, b.consumption,
                        b.basic_charge, b.excess_charge, b.total_amount, b.due_date, b.status AS bill_status,
                        c.cic, c.lastname, c.firstname, c.middlename, c.address,
                        c.meter_number, c.rate_class,
                        v.village_name, r.name AS rate_class_name,
                        pm.payment_name
                    FROM payments p
                    JOIN bills b ON p.bill_id = b.id
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                    LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                    WHERE p.id = ?
                ");
                $stmt->execute([$paymentId]);
                $receipt = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$receipt) {
                    echo json_encode(['success' => false, 'message' => 'Receipt not found']);
                    exit;
                }

                echo json_encode([
                    'success' => true,
                    'receipt' => $receipt,
                    'settings' => $settings
                ]);
                exit;

            case 'search_customers':
                $term = trim($_POST['search_term'] ?? '');
                if (strlen($term) < 2) {
                    echo json_encode(['success' => false, 'message' => 'Enter at least 2 characters']);
                    exit;
                }
                $like = '%' . $term . '%';
                $stmt = $pdo->prepare("
                    SELECT c.id, c.cic, c.firstname, c.lastname,
                           c.village_code, v.village_name, c.connection_status, c.status
                    FROM customers c
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    WHERE c.status IN ('active','on_hold','disconnected') AND (
                        c.cic LIKE ? OR
                        CONCAT(c.lastname, ', ', c.firstname) LIKE ? OR
                        CONCAT(c.firstname, ' ', c.lastname) LIKE ?
                    )
                    ORDER BY c.lastname, c.firstname
                    LIMIT 10
                ");
                $stmt->execute([$like, $like, $like]);
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'customers' => $customers]);
                exit;

            case 'get_customer_particulars':
                $customerId = (int)($_POST['customer_id'] ?? 0);
                if (!$customerId) {
                    echo json_encode(['success' => false, 'message' => 'Customer ID required']);
                    exit;
                }
                $stmt = $pdo->prepare("
                    SELECT c.id, c.cic, c.firstname, c.lastname, c.village_code,
                           v.village_name, c.connection_status, c.status,
                           c.disconnection_type, c.disconnected_at
                    FROM customers c
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    WHERE c.id = ?
                ");
                $stmt->execute([$customerId]);
                $customer = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$customer) {
                    echo json_encode(['success' => false, 'message' => 'Customer not found']);
                    exit;
                }
                $connStatus = $customer['connection_status'] ?: $customer['status'];
                $stmt = $pdo->query("
                    SELECT particular_id, particular_code, particular_name, amount, category
                    FROM particulars
                    WHERE is_active = 1 AND particular_code NOT IN ('WTR','PNL')
                    ORDER BY category, particular_name
                ");
                $allParticulars = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $particulars = [];
                foreach ($allParticulars as $p) {
                    if ($p['particular_code'] === 'RCN' && $connStatus !== 'disconnected') continue;
                    if ($p['particular_code'] === 'DCF' && $connStatus === 'disconnected') continue;
                    $particulars[] = $p;
                }
                echo json_encode(['success' => true, 'customer' => $customer, 'particulars' => $particulars]);
                exit;

            case 'create_and_pay':
                $customerId    = (int)($_POST['customer_id'] ?? 0);
                $particularId  = (int)($_POST['particular_id'] ?? 0);
                $amount        = (float)($_POST['amount'] ?? 0);
                $paymentMethod = $_POST['payment_method'] ?? '';
                $paymentDate   = $_POST['payment_date'] ?? date('Y-m-d');
                $paymentRef    = trim($_POST['payment_reference'] ?? '');
                $paymentNotes  = trim($_POST['payment_notes'] ?? '');
                $bankName      = trim($_POST['bank_name'] ?? '');
                $chequeNumber  = trim($_POST['cheque_number'] ?? '');
                $chequeDate    = $_POST['cheque_date'] ?: null;

                if (!$customerId || !$particularId || $amount <= 0 || empty($paymentMethod)) {
                    echo json_encode(['success' => false, 'message' => 'Customer, service, amount, and payment method are required.']);
                    exit;
                }
                if ($paymentMethod === 'CHK' && (empty($bankName) || empty($chequeNumber))) {
                    echo json_encode(['success' => false, 'message' => 'Bank and Cheque Number are required for cheque payments.']);
                    exit;
                }

                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("
                        SELECT c.*, v.village_name FROM customers c
                        LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                        WHERE c.id = ?
                    ");
                    $stmt->execute([$customerId]);
                    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$customer) throw new Exception('Customer not found.');

                    $stmt = $pdo->prepare("SELECT * FROM particulars WHERE particular_id = ? AND is_active = 1 AND particular_code NOT IN ('WTR','PNL')");
                    $stmt->execute([$particularId]);
                    $particular = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$particular) throw new Exception('Service not found.');

                    // Generate ST bill number
                    $periodCode = 'ST-' . date('Y-m');
                    $stmt = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(bill_number,'-',-1) AS UNSIGNED)),0) FROM bills WHERE billing_period = ?");
                    $stmt->execute([$periodCode]);
                    $seq = (int)$stmt->fetchColumn() + 1;
                    $billNumber = $periodCode . '-' . str_pad($seq, 5, '0', STR_PAD_LEFT);

                    $stmt = $pdo->prepare("
                        INSERT INTO bills
                        (customer_id, account_no, bill_number, billing_period,
                         previous_reading, current_reading, consumption,
                         basic_charge, excess_charge, penalty, discount, total_amount,
                         due_date, status, created_at)
                        VALUES (?, ?, ?, ?, 0, 0, 0, ?, 0, 0, 0, ?, ?, 'unpaid', NOW())
                    ");
                    $stmt->execute([$customerId, $customer['cic'], $billNumber, $periodCode, $amount, $amount, $paymentDate]);
                    $billId = $pdo->lastInsertId();

                    // Generate OR number
                    $orNumber = date('Y') . '-' . str_pad(date('n'), 2, '0', STR_PAD_LEFT) . '-' . str_pad($billId, 6, '0', STR_PAD_LEFT);
                    $stmt = $pdo->prepare("SELECT id FROM payments WHERE or_number = ?");
                    $stmt->execute([$orNumber]);
                    if ($stmt->fetch()) $orNumber .= '-' . time();

                    $remarks = $particular['particular_name'];
                    if ($paymentNotes) $remarks .= '; ' . $paymentNotes;
                    $cashier = $_SESSION['full_name'] ?? 'System Administrator';

                    $stmt = $pdo->prepare("
                        INSERT INTO payments
                        (bill_id, or_number, payment_amount, advance_applied, advance_generated,
                         payment_method, payment_reference, payment_date, payment_notes, processed_by,
                         penalty_amount, discount_type, discount_amount, sc_tin_no, osca_pwd_no,
                         bank_name, cheque_number, cheque_date)
                        VALUES (?, ?, ?, 0, 0, ?, ?, ?, ?, ?, 0, NULL, 0, NULL, NULL, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $billId, $orNumber, $amount,
                        $paymentMethod, $paymentRef, $paymentDate, $remarks, $cashier,
                        $bankName ?: null, $chequeNumber ?: null, $chequeDate
                    ]);
                    $paymentId = $pdo->lastInsertId();

                    $stmt = $pdo->prepare("UPDATE bills SET status = 'paid' WHERE id = ?");
                    $stmt->execute([$billId]);

                    // If this is a reconnection (RCN), restore account to active
                    if ($particular['particular_code'] === 'RCN') {
                        $stmt = $pdo->prepare("
                            UPDATE customers
                            SET connection_status   = 'active',
                                status             = 'active',
                                disconnection_type = NULL,
                                disconnected_at    = NULL,
                                disconnection_notes = NULL
                            WHERE id = ?
                        ");
                        $stmt->execute([$customerId]);

                        try {
                            $userId = $_SESSION['user_id'] ?? null;
                            $uname  = $_SESSION['username'] ?? 'system';
                            $stmt   = $pdo->prepare("
                                INSERT INTO activity_logs (user_id, username, action, entity_type, entity_id, description, old_values, new_values, ip_address, created_at)
                                VALUES (?, ?, 'reconnected', 'customer', ?, ?, ?, ?, ?, NOW())
                            ");
                            $stmt->execute([
                                $userId, $uname, $customerId,
                                "Reconnection fee paid OR# {$orNumber}. Account {$customer['cic']} ({$customer['lastname']}, {$customer['firstname']}) restored to active.",
                                json_encode(['connection_status' => 'disconnected']),
                                json_encode(['connection_status' => 'active', 'disconnection_type' => null]),
                                $_SERVER['REMOTE_ADDR'] ?? null
                            ]);
                        } catch (Exception $e) {}
                    }

                    // If this is an advance payment particular, credit the customer's advance balance
                    $isAdvancePayment = ($particular['particular_code'] === 'ADV');
                    if ($isAdvancePayment) {
                        $stmt = $pdo->prepare("UPDATE customers SET advance_payment = COALESCE(advance_payment, 0) + ? WHERE id = ?");
                        $stmt->execute([$amount, $customerId]);
                        // Record in advance_payment_history if table exists
                        try {
                            $stmt = $pdo->prepare("SELECT COALESCE(advance_payment, 0) FROM customers WHERE id = ?");
                            $stmt->execute([$customerId]);
                            $newBalance = (float)$stmt->fetchColumn();
                            $stmt = $pdo->prepare("
                                INSERT INTO advance_payment_history
                                (customer_id, payment_id, transaction_type, amount, balance_before, balance_after, description)
                                VALUES (?, ?, 'credit', ?, ?, ?, ?)
                            ");
                            $stmt->execute([
                                $customerId, $paymentId, $amount,
                                $newBalance - $amount, $newBalance,
                                "Advance payment via OR# {$orNumber}"
                            ]);
                        } catch (Exception $e) {}
                    }

                    try {
                        $pdo->prepare("
                            INSERT INTO activity_logs (user_id, username, action, entity_type, entity_id, description, ip_address, created_at)
                            VALUES (?, ?, 'paid', 'payment', ?, ?, ?, NOW())
                        ")->execute([
                            $_SESSION['user_id'] ?? null,
                            $_SESSION['username'] ?? 'system',
                            $paymentId,
                            "Walk-in OR# {$orNumber} — ₱" . number_format($amount, 2) . ". {$customer['cic']} ({$customer['lastname']}, {$customer['firstname']}) — {$particular['particular_name']}",
                            $_SERVER['REMOTE_ADDR'] ?? null
                        ]);
                    } catch (Exception $e) {}

                    $pdo->commit();
                    echo json_encode([
                        'success'           => true,
                        'message'           => 'Payment processed successfully.',
                        'payment_id'        => $paymentId,
                        'or_number'         => $orNumber,
                        'bill_number'       => $billNumber,
                        'customer_name'     => $customer['lastname'] . ', ' . $customer['firstname'],
                        'particular_name'   => $particular['particular_name'],
                        'particular_code'   => $particular['particular_code'],
                        'customer_id'       => $customerId,
                        'amount'            => $amount,
                        'is_advance'        => $isAdvancePayment,
                        'account_restored'  => ($particular['particular_code'] === 'RCN'),
                        'prompt_disconnect' => ($particular['particular_code'] === 'DCF'),
                    ]);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'mark_disconnected':
                $customerId   = (int)($_POST['customer_id'] ?? 0);
                $disconnType  = $_POST['disconnection_type'] ?? 'temporary';
                $disconnNotes = trim($_POST['notes'] ?? '');

                if (!$customerId || !in_array($disconnType, ['temporary', 'permanent'])) {
                    echo json_encode(['success' => false, 'message' => 'Invalid request']);
                    exit;
                }
                $stmt = $pdo->prepare("SELECT id, cic, firstname, lastname, connection_status FROM customers WHERE id = ?");
                $stmt->execute([$customerId]);
                $cust = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$cust || ($cust['connection_status'] ?? '') === 'disconnected') {
                    echo json_encode(['success' => false, 'message' => 'Account already disconnected or not found']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    UPDATE customers
                    SET connection_status   = 'disconnected',
                        status             = 'disconnected',
                        disconnection_type = ?,
                        disconnected_at    = CURDATE(),
                        disconnection_notes = ?
                    WHERE id = ?
                ");
                $stmt->execute([$disconnType, $disconnNotes ?: null, $customerId]);

                try {
                    $userId = $_SESSION['user_id'] ?? null;
                    $uname  = $_SESSION['username'] ?? 'system';
                    $stmt   = $pdo->prepare("
                        INSERT INTO activity_logs (user_id, username, action, entity_type, entity_id, description, old_values, new_values, ip_address, created_at)
                        VALUES (?, ?, 'disconnected', 'customer', ?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $userId, $uname, $customerId,
                        "Marked customer {$cust['cic']} ({$cust['lastname']}, {$cust['firstname']}) as disconnected (type: {$disconnType}) after DCF payment.",
                        json_encode(['connection_status' => $cust['connection_status']]),
                        json_encode(['connection_status' => 'disconnected', 'disconnection_type' => $disconnType, 'disconnected_at' => date('Y-m-d')]),
                        $_SERVER['REMOTE_ADDR'] ?? null
                    ]);
                } catch (Exception $e) {}

                echo json_encode([
                    'success' => true,
                    'message' => "Account {$cust['cic']} ({$cust['lastname']}, {$cust['firstname']}) has been marked as disconnected."
                ]);
                exit;

            case 'free_reconnect':
                $customerId = (int)($_POST['customer_id'] ?? 0);
                if (!$customerId) {
                    echo json_encode(['success' => false, 'message' => 'Customer ID required']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    SELECT id, cic, firstname, lastname, connection_status, disconnection_type, disconnected_at
                    FROM customers WHERE id = ?
                ");
                $stmt->execute([$customerId]);
                $cust = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$cust) {
                    echo json_encode(['success' => false, 'message' => 'Customer not found']);
                    exit;
                }
                if (($cust['connection_status'] ?? '') !== 'disconnected') {
                    echo json_encode(['success' => false, 'message' => 'Account is not disconnected']);
                    exit;
                }
                if (($cust['disconnection_type'] ?? '') !== 'temporary') {
                    echo json_encode(['success' => false, 'message' => 'Free reinstallation only applies to temporary (voluntary) disconnections']);
                    exit;
                }
                if (!empty($cust['disconnected_at'])) {
                    $daysSince = (int)(new DateTime())->diff(new DateTime($cust['disconnected_at']))->days;
                    if ($daysSince > 180) {
                        echo json_encode(['success' => false, 'message' => 'Free reinstallation period has expired — more than 6 months have passed since disconnection']);
                        exit;
                    }
                }

                $stmt = $pdo->prepare("
                    UPDATE customers
                    SET connection_status   = 'active',
                        status             = 'active',
                        disconnection_type = NULL,
                        disconnected_at    = NULL,
                        disconnection_notes = NULL
                    WHERE id = ?
                ");
                $stmt->execute([$customerId]);

                try {
                    $userId = $_SESSION['user_id'] ?? null;
                    $uname  = $_SESSION['username'] ?? 'system';
                    $stmt   = $pdo->prepare("
                        INSERT INTO activity_logs (user_id, username, action, entity_type, entity_id, description, old_values, new_values, ip_address, created_at)
                        VALUES (?, ?, 'reconnected', 'customer', ?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $userId, $uname, $customerId,
                        "Free reinstallation (temporary, under 6 months). Account {$cust['cic']} ({$cust['lastname']}, {$cust['firstname']}) restored to active.",
                        json_encode(['connection_status' => 'disconnected', 'disconnection_type' => 'temporary']),
                        json_encode(['connection_status' => 'active', 'disconnection_type' => null]),
                        $_SERVER['REMOTE_ADDR'] ?? null
                    ]);
                } catch (Exception $e) {}

                echo json_encode([
                    'success'       => true,
                    'message'       => "Free reinstallation processed. Account {$cust['cic']} ({$cust['lastname']}, {$cust['firstname']}) is now active.",
                    'customer_name' => $cust['lastname'] . ', ' . $cust['firstname'],
                    'cic'           => $cust['cic'],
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

// Get payment methods for dropdown
$banks = [];
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT * FROM payment_particulars WHERE is_active = 1 ORDER BY payment_name");
    $paymentMethods = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get banks for cheque payments
    try {
        $stmt = $pdo->query("SELECT id, bank_name FROM banks WHERE is_active = 1 ORDER BY bank_name");
        $banks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Banks table might not exist, use empty array
        $banks = [];
    }


} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle regular form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = Database::getInstance()->getConnection();
        $action = $_POST['action'] ?? '';
        
        // Handle non-AJAX form submissions here if needed
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
