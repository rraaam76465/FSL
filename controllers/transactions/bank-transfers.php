<?php
// Bank Transfers Controller

$pdo        = Database::getInstance()->getConnection();
$btRole     = $_SESSION['role'] ?? '';
$btUserId   = (int)($_SESSION['user_id'] ?? 0);
$btIsAdmin  = in_array($btRole, ['admin', 'system_admin', 'manager', 'office_manager']);
$btCanSubmit = $btIsAdmin || $btRole === 'billing';
$btCanVerify = $btIsAdmin || $btRole === 'accounting';

// ─── Auto-migration ───────────────────────────────────────────────────────────

try {
    // Create table (bill_id nullable from the start for new installs)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bank_transfer_submissions (
            id               INT AUTO_INCREMENT PRIMARY KEY,
            bill_id          INT NULL DEFAULT NULL,
            customer_id      INT NOT NULL,
            submitted_by     INT NOT NULL,
            bank_name        VARCHAR(100) NOT NULL,
            transfer_date    DATE NOT NULL,
            transfer_amount  DECIMAL(10,2) NOT NULL,
            reference_number VARCHAR(100) DEFAULT NULL,
            notes            TEXT DEFAULT NULL,
            screenshot_path  VARCHAR(500) DEFAULT NULL,
            status           ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
            verified_by      INT DEFAULT NULL,
            verified_at      TIMESTAMP NULL DEFAULT NULL,
            reject_reason    VARCHAR(500) DEFAULT NULL,
            payment_id       INT DEFAULT NULL,
            or_number        VARCHAR(300) DEFAULT NULL,
            or_sent_at       TIMESTAMP NULL DEFAULT NULL,
            or_sent_by       VARCHAR(100) DEFAULT NULL,
            created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_bts_customer (customer_id),
            INDEX idx_bts_status   (status)
        )
    ");
} catch (Exception $e) {
    error_log("BT table create failed: " . $e->getMessage());
}

// Add missing columns to existing tables safely
try {
    $existingCols = $pdo->query("SHOW COLUMNS FROM bank_transfer_submissions")->fetchAll(PDO::FETCH_COLUMN);

    $toAdd = [
        'screenshot_path' => "ALTER TABLE bank_transfer_submissions ADD COLUMN screenshot_path VARCHAR(500) DEFAULT NULL",
        'or_sent_at'      => "ALTER TABLE bank_transfer_submissions ADD COLUMN or_sent_at TIMESTAMP NULL DEFAULT NULL",
        'or_sent_by'      => "ALTER TABLE bank_transfer_submissions ADD COLUMN or_sent_by VARCHAR(100) DEFAULT NULL",
    ];
    foreach ($toAdd as $col => $sql) {
        if (!in_array($col, $existingCols)) {
            $pdo->exec($sql);
        }
    }

    // Make bill_id nullable if an older install has it NOT NULL
    if (in_array('bill_id', $existingCols)) {
        $colInfo = $pdo->query("SHOW COLUMNS FROM bank_transfer_submissions LIKE 'bill_id'")->fetch(PDO::FETCH_ASSOC);
        if ($colInfo && $colInfo['Null'] === 'NO') {
            $pdo->exec("ALTER TABLE bank_transfer_submissions MODIFY COLUMN bill_id INT NULL DEFAULT NULL");
        }
    }

    // Widen or_number to hold comma-separated ORs if still at old size
    $orCol = $pdo->query("SHOW COLUMNS FROM bank_transfer_submissions LIKE 'or_number'")->fetch(PDO::FETCH_ASSOC);
    if ($orCol && stripos($orCol['Type'], 'varchar(50)') !== false) {
        $pdo->exec("ALTER TABLE bank_transfer_submissions MODIFY COLUMN or_number VARCHAR(300) DEFAULT NULL");
    }
} catch (Exception $e) {
    error_log("BT migration failed: " . $e->getMessage());
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function btGenerateOR(PDO $pdo, int $billId): string
{
    $orNumber = date('Y') . '-' . str_pad((int)date('n'), 2, '0', STR_PAD_LEFT)
              . '-' . str_pad($billId, 6, '0', STR_PAD_LEFT);
    $chk = $pdo->prepare("SELECT id FROM payments WHERE or_number = ?");
    $chk->execute([$orNumber]);
    if ($chk->fetch()) {
        $orNumber .= '-' . time();
    }
    return $orNumber;
}

function btHandleScreenshot(array $file): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null; // screenshot is optional
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('Screenshot must be under 5MB.');
    }

    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mimeType, $allowed)) {
        throw new Exception('Screenshot must be a JPG, PNG, or WebP image.');
    }

    $uploadDir = __DIR__ . '/../../uploads/bank_transfers/' . date('Y/m') . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    switch ($mimeType) {
        case 'image/jpeg': $src = imagecreatefromjpeg($file['tmp_name']); break;
        case 'image/png':  $src = imagecreatefrompng($file['tmp_name']);  break;
        case 'image/webp': $src = imagecreatefromwebp($file['tmp_name']); break;
        case 'image/gif':  $src = imagecreatefromgif($file['tmp_name']);  break;
        default: throw new Exception('Unsupported image type.');
    }
    if (!$src) throw new Exception('Could not process image.');

    // Flatten to white background (transfer receipts are never transparent)
    $img = imagecreatetruecolor(imagesx($src), imagesy($src));
    imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
    imagecopy($img, $src, 0, 0, 0, 0, imagesx($src), imagesy($src));
    imagedestroy($src);

    $filename = 'bt_' . time() . '_' . mt_rand(1000, 9999) . '.webp';
    if (!imagewebp($img, $uploadDir . $filename, 82)) {
        imagedestroy($img);
        throw new Exception('Could not save screenshot.');
    }
    imagedestroy($img);

    return 'bank_transfers/' . date('Y/m') . '/' . $filename;
}

// ─── AJAX handler ─────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    try {
        $action = $_POST['action'] ?? '';

        switch ($action) {

            // ── Load submission list ──────────────────────────────────────────
            case 'load_submissions':
                $filterStatus   = $_POST['status'] ?? '';
                $filterDateFrom = $_POST['date_from'] ?? '';
                $filterDateTo   = $_POST['date_to'] ?? '';

                $where  = ['1=1'];
                $params = [];
                if ($filterStatus && in_array($filterStatus, ['pending','verified','rejected'])) {
                    $where[] = 'bts.status = ?';
                    $params[] = $filterStatus;
                }
                if ($filterDateFrom) { $where[] = 'bts.transfer_date >= ?'; $params[] = $filterDateFrom; }
                if ($filterDateTo)   { $where[] = 'bts.transfer_date <= ?'; $params[] = $filterDateTo; }

                $whereStr = implode(' AND ', $where);
                $stmt = $pdo->prepare("
                    SELECT bts.*,
                           CONCAT(c.lastname, ', ', c.firstname) AS customer_name,
                           c.cic,
                           COALESCE(c.advance_payment, 0) AS customer_advance,
                           b.bill_number, b.billing_period, b.total_amount AS bill_amount,
                           u.full_name  AS submitted_by_name,
                           uv.full_name AS verified_by_name,
                           DATEDIFF(NOW(), bts.created_at) AS days_pending
                    FROM bank_transfer_submissions bts
                    JOIN customers c ON bts.customer_id = c.id
                    LEFT JOIN bills b ON bts.bill_id = b.id
                    JOIN users u ON bts.submitted_by = u.id
                    LEFT JOIN users uv ON bts.verified_by = uv.id
                    WHERE $whereStr
                    ORDER BY bts.created_at DESC
                ");
                $stmt->execute($params);
                $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $statsRow = $pdo->query("
                    SELECT
                        COUNT(CASE WHEN status = 'pending'                           THEN 1 END) AS pending,
                        COUNT(CASE WHEN status = 'verified' AND or_sent_at IS NULL  THEN 1 END) AS or_ready,
                        COUNT(CASE WHEN status = 'verified' AND or_sent_at IS NOT NULL THEN 1 END) AS sent,
                        COUNT(CASE WHEN status = 'rejected'                          THEN 1 END) AS rejected
                    FROM bank_transfer_submissions
                ")->fetch(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'submissions' => $submissions, 'stats' => $statsRow]);
                exit;

            // ── Customer search ───────────────────────────────────────────────
            case 'search_customers':
                $q = trim($_POST['q'] ?? '');
                if (strlen($q) < 2) { echo json_encode(['success' => true, 'customers' => []]); exit; }
                $like = "%$q%";
                $stmt = $pdo->prepare("
                    SELECT c.id, c.cic,
                           CONCAT(c.lastname, ', ', c.firstname) AS full_name,
                           c.connection_status,
                           COALESCE(c.advance_payment, 0) AS advance_payment,
                           (SELECT COUNT(*) FROM bills b
                            WHERE b.customer_id = c.id
                              AND b.status IN ('unpaid','partial','overdue')
                              AND b.billing_period NOT LIKE 'ST-%') AS unpaid_count
                    FROM customers c
                    WHERE (c.firstname LIKE ? OR c.lastname LIKE ? OR c.cic LIKE ?)
                      AND c.connection_status != 'closed'
                    ORDER BY c.lastname, c.firstname
                    LIMIT 10
                ");
                $stmt->execute([$like, $like, $like]);
                echo json_encode(['success' => true, 'customers' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
                exit;

            // ── Submit bank transfer receipt ──────────────────────────────────
            case 'submit':
                if (!$btCanSubmit) { echo json_encode(['success' => false, 'message' => 'Access denied']); exit; }

                $customerId   = (int)($_POST['customer_id'] ?? 0);
                $bankName     = trim($_POST['bank_name'] ?? '');
                $transferDate = trim($_POST['transfer_date'] ?? '');
                $amount       = (float)($_POST['transfer_amount'] ?? 0);
                $reference    = trim($_POST['reference_number'] ?? '');
                $notes        = trim($_POST['notes'] ?? '');

                if (!$customerId || !$bankName || !$transferDate || $amount <= 0 || !$reference) {
                    echo json_encode(['success' => false, 'message' => 'Customer, bank, date, amount, and reference number are required.']);
                    exit;
                }

                // Confirm customer exists
                $stmt = $pdo->prepare("SELECT id FROM customers WHERE id = ? AND connection_status != 'closed'");
                $stmt->execute([$customerId]);
                if (!$stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Customer not found.']);
                    exit;
                }

                // Prevent duplicate: same customer + same reference still pending
                $stmt = $pdo->prepare("SELECT id FROM bank_transfer_submissions WHERE customer_id = ? AND reference_number = ? AND status = 'pending'");
                $stmt->execute([$customerId, $reference]);
                if ($stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'A pending submission with this reference number already exists for this customer.']);
                    exit;
                }

                // Handle screenshot upload (optional)
                $screenshotPath = null;
                if (!empty($_FILES['screenshot']['name'])) {
                    $screenshotPath = btHandleScreenshot($_FILES['screenshot']);
                }

                $stmt = $pdo->prepare("
                    INSERT INTO bank_transfer_submissions
                    (customer_id, submitted_by, bank_name, transfer_date, transfer_amount, reference_number, notes, screenshot_path)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$customerId, $btUserId, $bankName, $transferDate, $amount, $reference, $notes ?: null, $screenshotPath]);
                $newId = (int)$pdo->lastInsertId();

                try {
                    $pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, created_at) VALUES (?, 'bank_transfer_submitted', 'bank_transfer', ?, ?, NOW())")
                        ->execute([$btUserId, $newId, "Submitted bank transfer ₱" . number_format($amount, 2) . " ref# $reference"]);
                } catch (Exception $e) {}

                echo json_encode(['success' => true, 'message' => 'Submission recorded. Awaiting accounting verification.']);
                exit;

            // ── Verify: credit advance → pay oldest bills → handle advance-only ─
            case 'verify':
                if (!$btCanVerify) { echo json_encode(['success' => false, 'message' => 'Access denied — accounting only']); exit; }

                $submissionId = (int)($_POST['submission_id'] ?? 0);

                $stmt = $pdo->prepare("
                    SELECT bts.*, CONCAT(c.lastname, ', ', c.firstname) AS customer_name, c.cic
                    FROM bank_transfer_submissions bts
                    JOIN customers c ON bts.customer_id = c.id
                    WHERE bts.id = ? AND bts.status = 'pending'
                ");
                $stmt->execute([$submissionId]);
                $sub = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$sub) {
                    echo json_encode(['success' => false, 'message' => 'Submission not found or already processed.']);
                    exit;
                }

                $pdo->beginTransaction();
                try {
                    $verifierName  = $_SESSION['full_name'] ?? 'Accounting';
                    $remaining     = (float)$sub['transfer_amount'];
                    $orNumbers     = [];
                    $paymentIds    = [];
                    $paymentMethod = 'BANK TRANSFER';

                    // Get payment method name from payment_particulars if available
                    $pmRow = $pdo->query("SELECT payment_name FROM payment_particulars WHERE is_active = 1 AND (LOWER(payment_name) LIKE '%bank%' OR LOWER(payment_name) LIKE '%transfer%') LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                    if ($pmRow) $paymentMethod = $pmRow['payment_name'];

                    $payNotes = "Bank transfer verified. Bank: {$sub['bank_name']}. Ref: " . ($sub['reference_number'] ?: 'N/A');

                    // Fetch oldest unpaid bills for this customer (non-ST only)
                    $billsStmt = $pdo->prepare("
                        SELECT b.*,
                               COALESCE((SELECT SUM(p.payment_amount + p.advance_applied) FROM payments p WHERE p.bill_id = b.id), 0) AS paid_so_far
                        FROM bills b
                        WHERE b.customer_id = ?
                          AND b.status IN ('unpaid','partial','overdue')
                          AND b.billing_period NOT LIKE 'ST-%'
                        ORDER BY b.due_date ASC
                    ");
                    $billsStmt->execute([$sub['customer_id']]);
                    $unpaidBills = $billsStmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($unpaidBills as $bill) {
                        if ($remaining <= 0.001) break;

                        $amountDue = (float)$bill['total_amount'] - (float)$bill['paid_so_far'];
                        if ($amountDue <= 0.001) continue;

                        $toApply  = round(min($remaining, $amountDue), 2);
                        $orNumber = btGenerateOR($pdo, (int)$bill['id']);

                        $pdo->prepare("
                            INSERT INTO payments
                            (bill_id, or_number, payment_amount, advance_applied, advance_generated,
                             payment_method, payment_reference, payment_date, payment_notes, processed_by,
                             penalty_amount, discount_type, discount_amount, sc_tin_no, osca_pwd_no,
                             bank_name, cheque_number, cheque_date)
                            VALUES (?, ?, ?, 0, 0, ?, ?, ?, ?, ?, 0, NULL, 0, NULL, NULL, ?, NULL, NULL)
                        ")->execute([
                            $bill['id'], $orNumber, $toApply,
                            $paymentMethod, $sub['reference_number'], $sub['transfer_date'],
                            $payNotes, $verifierName, $sub['bank_name']
                        ]);
                        $paymentIds[] = (int)$pdo->lastInsertId();

                        $newBillStatus = ($toApply >= $amountDue - 0.001) ? 'paid' : 'partial';
                        $pdo->prepare("UPDATE bills SET status = ? WHERE id = ?")->execute([$newBillStatus, $bill['id']]);

                        $remaining -= $toApply;
                        $orNumbers[] = $orNumber;
                    }

                    // Handle remaining amount (advance or purely advance)
                    if ($remaining > 0.001) {
                        $remaining = round($remaining, 2);

                        if (empty($orNumbers)) {
                            // Purely advance — create ADV ST bill so the client gets an OR
                            $periodCode = 'ST-' . date('Y-m');
                            $seqStmt    = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(bill_number,'-',-1) AS UNSIGNED)),0) FROM bills WHERE billing_period = ?");
                            $seqStmt->execute([$periodCode]);
                            $seq        = (int)$seqStmt->fetchColumn() + 1;
                            $billNumber = $periodCode . '-' . str_pad($seq, 5, '0', STR_PAD_LEFT);

                            $pdo->prepare("
                                INSERT INTO bills
                                (customer_id, account_no, bill_number, billing_period,
                                 previous_reading, current_reading, consumption,
                                 basic_charge, excess_charge, penalty, discount, total_amount,
                                 due_date, status, created_at)
                                VALUES (?, ?, ?, ?, 0, 0, 0, ?, 0, 0, 0, ?, ?, 'unpaid', NOW())
                            ")->execute([
                                $sub['customer_id'], $sub['cic'], $billNumber, $periodCode,
                                $remaining, $remaining, $sub['transfer_date']
                            ]);
                            $advBillId = (int)$pdo->lastInsertId();

                            $orNumber = btGenerateOR($pdo, $advBillId);
                            $pdo->prepare("
                                INSERT INTO payments
                                (bill_id, or_number, payment_amount, advance_applied, advance_generated,
                                 payment_method, payment_reference, payment_date, payment_notes, processed_by,
                                 penalty_amount, discount_type, discount_amount, sc_tin_no, osca_pwd_no,
                                 bank_name, cheque_number, cheque_date)
                                VALUES (?, ?, ?, 0, 0, ?, ?, ?, ?, ?, 0, NULL, 0, NULL, NULL, ?, NULL, NULL)
                            ")->execute([
                                $advBillId, $orNumber, $remaining,
                                $paymentMethod, $sub['reference_number'], $sub['transfer_date'],
                                "Advance payment deposit via bank transfer. Bank: {$sub['bank_name']}. Ref: " . ($sub['reference_number'] ?: 'N/A'),
                                $verifierName, $sub['bank_name']
                            ]);
                            $paymentIds[] = (int)$pdo->lastInsertId();

                            $pdo->prepare("UPDATE bills SET status = 'paid' WHERE id = ?")->execute([$advBillId]);
                            $orNumbers[] = $orNumber;
                        }

                        // Credit advance_payment for the remaining amount
                        $pdo->prepare("UPDATE customers SET advance_payment = COALESCE(advance_payment, 0) + ? WHERE id = ?")
                            ->execute([$remaining, $sub['customer_id']]);

                        try {
                            $balStmt = $pdo->prepare("SELECT COALESCE(advance_payment, 0) FROM customers WHERE id = ?");
                            $balStmt->execute([$sub['customer_id']]);
                            $newBalance = (float)$balStmt->fetchColumn();
                            $pdo->prepare("
                                INSERT INTO advance_payment_history
                                (customer_id, payment_id, transaction_type, amount, balance_before, balance_after, description)
                                VALUES (?, ?, 'credit', ?, ?, ?, ?)
                            ")->execute([
                                $sub['customer_id'],
                                end($paymentIds) ?: null,
                                $remaining,
                                $newBalance - $remaining,
                                $newBalance,
                                "Bank transfer advance credit. Ref# " . ($sub['reference_number'] ?: 'N/A')
                            ]);
                        } catch (Exception $e) {}
                    }

                    $orNumberStr    = implode(',', $orNumbers);
                    $firstPaymentId = $paymentIds[0] ?? null;

                    $pdo->prepare("
                        UPDATE bank_transfer_submissions
                        SET status = 'verified', verified_by = ?, verified_at = NOW(), payment_id = ?, or_number = ?
                        WHERE id = ?
                    ")->execute([$btUserId, $firstPaymentId, $orNumberStr, $submissionId]);

                    try {
                        $pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, created_at) VALUES (?, 'bank_transfer_verified', 'bank_transfer', ?, ?, NOW())")
                            ->execute([$btUserId, $submissionId, "BT verified. ORs: $orNumberStr. Amount: ₱{$sub['transfer_amount']}"]);
                    } catch (Exception $e) {}

                    $pdo->commit();
                    echo json_encode([
                        'success'    => true,
                        'message'    => 'Transfer verified. O.R. issued: ' . $orNumberStr,
                        'or_numbers' => $orNumbers,
                    ]);

                } catch (Exception $e) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
                }
                exit;

            // ── Reject ────────────────────────────────────────────────────────
            case 'reject':
                if (!$btCanVerify) { echo json_encode(['success' => false, 'message' => 'Access denied']); exit; }

                $submissionId = (int)($_POST['submission_id'] ?? 0);
                $reason       = trim($_POST['reject_reason'] ?? '');
                if (!$reason) { echo json_encode(['success' => false, 'message' => 'Rejection reason is required.']); exit; }

                $stmt = $pdo->prepare("
                    UPDATE bank_transfer_submissions
                    SET status = 'rejected', verified_by = ?, verified_at = NOW(), reject_reason = ?
                    WHERE id = ? AND status = 'pending'
                ");
                $stmt->execute([$btUserId, $reason, $submissionId]);

                if ($stmt->rowCount() === 0) {
                    echo json_encode(['success' => false, 'message' => 'Submission not found or already processed.']);
                    exit;
                }

                try {
                    $pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, created_at) VALUES (?, 'bank_transfer_rejected', 'bank_transfer', ?, ?, NOW())")
                        ->execute([$btUserId, $submissionId, "BT rejected: $reason"]);
                } catch (Exception $e) {}

                echo json_encode(['success' => true, 'message' => 'Submission rejected.']);
                exit;

            // ── Mark OR as sent to client ─────────────────────────────────────
            case 'mark_or_sent':
                if (!$btCanSubmit) { echo json_encode(['success' => false, 'message' => 'Access denied']); exit; }

                $submissionId = (int)($_POST['submission_id'] ?? 0);
                $stmt = $pdo->prepare("
                    UPDATE bank_transfer_submissions
                    SET or_sent_at = NOW(), or_sent_by = ?
                    WHERE id = ? AND status = 'verified' AND or_sent_at IS NULL
                ");
                $stmt->execute([$_SESSION['full_name'] ?? 'Billing', $submissionId]);

                if ($stmt->rowCount() === 0) {
                    echo json_encode(['success' => false, 'message' => 'Submission not found, not verified, or OR already marked as sent.']);
                    exit;
                }

                echo json_encode(['success' => true, 'message' => 'OR marked as sent to client.']);
                exit;

            // ── Get OR details for printing ───────────────────────────────────
            case 'get_or_details':
                $submissionId = (int)($_POST['submission_id'] ?? 0);
                $stmt = $pdo->prepare("
                    SELECT bts.*,
                           CONCAT(c.lastname, ', ', c.firstname) AS customer_name,
                           c.cic, c.address,
                           COALESCE(v.village_name, c.village_code) AS village_name,
                           uv.full_name AS verified_by_name
                    FROM bank_transfer_submissions bts
                    JOIN customers c ON bts.customer_id = c.id
                    LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN users uv ON bts.verified_by = uv.id
                    WHERE bts.id = ? AND bts.status = 'verified'
                ");
                $stmt->execute([$submissionId]);
                $sub = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$sub) {
                    echo json_encode(['success' => false, 'message' => 'Submission not found or not yet verified.']);
                    exit;
                }

                // Fetch all payment records linked to this submission via or_number
                $payments = [];
                if ($sub['or_number']) {
                    $ors          = array_filter(array_map('trim', explode(',', $sub['or_number'])));
                    $placeholders = implode(',', array_fill(0, count($ors), '?'));
                    $payStmt      = $pdo->prepare("
                        SELECT p.*, b.bill_number, b.billing_period
                        FROM payments p
                        LEFT JOIN bills b ON p.bill_id = b.id
                        WHERE p.or_number IN ($placeholders)
                        ORDER BY p.id ASC
                    ");
                    $payStmt->execute($ors);
                    $payments = $payStmt->fetchAll(PDO::FETCH_ASSOC);
                }

                echo json_encode(['success' => true, 'submission' => $sub, 'payments' => $payments]);
                exit;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

// ─── Page-load data ───────────────────────────────────────────────────────────
$btBanks = [];
try {
    $stmt    = $pdo->query("SELECT id, bank_code, bank_name FROM banks WHERE is_active = 1 ORDER BY bank_name");
    $btBanks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
