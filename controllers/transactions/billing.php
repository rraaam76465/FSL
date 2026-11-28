<?php
// Billing Controller - Generate bills from verified readings only
require_once __DIR__ . '/../../core/Database.php';

$message = '';
$error = '';
$pdo = Database::getInstance()->getConnection();

// Get current user info
$currentUser = $auth->getUser() ?? ['username' => 'Admin User', 'full_name' => 'System Administrator', 'id' => 1];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'get_billing_stats':
                $periodId = (int)$_POST['period_id'];

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                // Get period info
                $stmt = $pdo->prepare("SELECT * FROM billing_periods WHERE id = ?");
                $stmt->execute([$periodId]);
                $period = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$period) {
                    throw new Exception('Billing period not found');
                }

                // Get stats - count readings ready for billing or already billed
                $stmt = $pdo->prepare("
                    SELECT
                        SUM(CASE WHEN mr.status = 'billed' THEN 1 ELSE 0 END) as billed,
                        SUM(CASE WHEN mr.status = 'verified' THEN 1 ELSE 0 END) as pending_billing
                    FROM meter_readings mr
                    WHERE mr.billing_period_id = ?
                ");
                $stmt->execute([$periodId]);
                $readingStats = $stmt->fetch(PDO::FETCH_ASSOC);

                // Get bills info
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as bill_count, COALESCE(SUM(total_amount), 0) as total_amount
                    FROM bills WHERE billing_period = ?
                ");
                $stmt->execute([$period['period_code']]);
                $billStats = $stmt->fetch(PDO::FETCH_ASSOC);

                // Get village breakdown
                $stmt = $pdo->prepare("
                    SELECT pc.village_code, vc.village_name,
                           COUNT(*) as verified_count,
                           SUM(CASE WHEN mr.status = 'billed' THEN 1 ELSE 0 END) as billed_count,
                           SUM(CASE WHEN mr.status = 'verified' THEN 1 ELSE 0 END) as pending_count,
                           (SELECT COALESCE(SUM(b.total_amount), 0) FROM bills b
                            JOIN customers c ON b.customer_id = c.id
                            WHERE b.billing_period = ? AND c.village_code COLLATE utf8mb4_unicode_ci = pc.village_code COLLATE utf8mb4_unicode_ci) as village_amount
                    FROM prepared_customers pc
                    JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
                    LEFT JOIN village_codes vc ON pc.village_code COLLATE utf8mb4_unicode_ci = vc.village_code COLLATE utf8mb4_unicode_ci
                    WHERE pc.billing_period_id = ? AND mr.status IN ('verified', 'billed')
                    GROUP BY pc.village_code, vc.village_name
                    ORDER BY pc.village_code
                ");
                $stmt->execute([$period['period_code'], $periodId]);
                $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success' => true,
                    'period' => $period,
                    'stats' => [
                        'pending_billing' => $readingStats['pending_billing'] ?? 0,
                        'billed' => $readingStats['billed'] ?? 0,
                        'bill_count' => $billStats['bill_count'] ?? 0,
                        'total_amount' => $billStats['total_amount'] ?? 0
                    ],
                    'villages' => $villages
                ]);
                exit;

            case 'generate_bills':
                $periodId = (int)$_POST['period_id'];
                $villageCode = $_POST['village_code'] ?? ''; // Empty = all villages

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                // Get period info
                $stmt = $pdo->prepare("SELECT * FROM billing_periods WHERE id = ?");
                $stmt->execute([$periodId]);
                $period = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$period) {
                    throw new Exception('Billing period not found');
                }

                // Get rate classes
                $stmt = $pdo->query("SELECT * FROM rate_classes WHERE is_active = 1");
                $rateClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $rateClassMap = [];
                foreach ($rateClasses as $rate) {
                    $rateClassMap[$rate['rate_class_id']] = $rate;
                }

                // Get verified readings that haven't been billed yet
                $query = "
                    SELECT mr.*, c.cic, c.rate_class, c.is_senior_citizen, pc.village_code
                    FROM meter_readings mr
                    JOIN prepared_customers pc ON mr.prepared_customer_id = pc.id
                    JOIN customers c ON mr.customer_id = c.id
                    WHERE mr.billing_period_id = ? AND mr.status = 'verified'
                ";
                $params = [$periodId];

                if ($villageCode) {
                    $query .= " AND pc.village_code = ?";
                    $params[] = $villageCode;
                }

                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $readings = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($readings)) {
                    echo json_encode(['success' => false, 'message' => 'No verified readings to bill']);
                    exit;
                }

                $pdo->beginTransaction();
                $billsCreated = 0;
                $totalAmount = 0;

                // Track next sequence number per village (YYYY-MM-VVV-NNNNN format)
                // Uses MAX() so billing can be resumed safely if run partially
                $villageSeq = [];
                $maxSeqStmt = $pdo->prepare("
                    SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(bill_number, '-', -1) AS UNSIGNED)), 0)
                    FROM bills
                    WHERE billing_period = ? AND bill_number LIKE ?
                ");

                try {
                    foreach ($readings as $reading) {
                        $rateClass = $rateClassMap[$reading['rate_class']] ?? $rateClassMap['RES'] ?? null;
                        if (!$rateClass) continue;

                        $consumption = $reading['consumption'] ?? 0;
                        $basicCharge = $rateClass['minimum_charge'];
                        $excessCharge = 0;

                        // Calculate excess charge
                        if ($consumption > $rateClass['minimum_volume']) {
                            $excess = $consumption - $rateClass['minimum_volume'];
                            $excessCharge = $excess * $rateClass['rate_per_cubic'];
                        }

                        // Apply senior citizen discount (5%)
                        $discount = 0;
                        if ($reading['is_senior_citizen']) {
                            $discount = ($basicCharge + $excessCharge) * 0.05;
                        }

                        $billTotal = $basicCharge + $excessCharge - $discount;

                        // Skip if customer already has a bill for this period
                        $stmt = $pdo->prepare("SELECT id FROM bills WHERE customer_id = ? AND billing_period = ?");
                        $stmt->execute([$reading['customer_id'], $period['period_code']]);
                        if ($stmt->fetch()) {
                            continue;
                        }

                        // Generate bill number: YYYY-MM-VVV-NNNNN (sequential per village per period)
                        $vc = $reading['village_code'];
                        if (!isset($villageSeq[$vc])) {
                            $maxSeqStmt->execute([$period['period_code'], $period['period_code'] . '-' . $vc . '-%']);
                            $villageSeq[$vc] = (int)$maxSeqStmt->fetchColumn();
                        }
                        $villageSeq[$vc]++;
                        $billNumber = $period['period_code'] . '-' . $vc . '-' . str_pad($villageSeq[$vc], 5, '0', STR_PAD_LEFT);

                        // Insert bill
                        $stmt = $pdo->prepare("
                            INSERT INTO bills
                            (customer_id, account_no, bill_number, billing_period,
                             previous_reading, current_reading, consumption,
                             basic_charge, excess_charge, penalty, discount, total_amount,
                             due_date, status, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 'unpaid', NOW())
                        ");
                        $stmt->execute([
                            $reading['customer_id'],
                            $reading['cic'],
                            $billNumber,
                            $period['period_code'],
                            $reading['previous_reading'],
                            $reading['current_reading'],
                            $consumption,
                            $basicCharge,
                            $excessCharge,
                            $discount,
                            $billTotal,
                            $period['due_date']
                        ]);

                        // Update meter reading status
                        $stmt = $pdo->prepare("UPDATE meter_readings SET status = 'billed' WHERE id = ?");
                        $stmt->execute([$reading['id']]);

                        // Update prepared_customer status
                        $stmt = $pdo->prepare("UPDATE prepared_customers SET status = 'billed' WHERE id = ?");
                        $stmt->execute([$reading['prepared_customer_id']]);

                        $billsCreated++;
                        $totalAmount += $billTotal;
                    }

                    // Update billing period status if all done
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) as remaining
                        FROM meter_readings
                        WHERE billing_period_id = ? AND status = 'verified'
                    ");
                    $stmt->execute([$periodId]);
                    $remaining = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($remaining['remaining'] == 0) {
                        $stmt = $pdo->prepare("UPDATE billing_periods SET status = 'completed' WHERE id = ?");
                        $stmt->execute([$periodId]);
                    }

                    try {
                        $pdo->prepare("
                            INSERT INTO activity_logs (user_id, username, action, entity_type, entity_id, description, ip_address, created_at)
                            VALUES (?, ?, 'billing_generated', 'billing_period', ?, ?, ?, NOW())
                        ")->execute([
                            $_SESSION['user_id'] ?? null,
                            $_SESSION['username'] ?? 'system',
                            $periodId,
                            "Generated {$billsCreated} bills totaling ₱" . number_format($totalAmount, 2) . " for period {$period['period_code']}" . ($villageCode ? " (village: {$villageCode})" : ''),
                            $_SERVER['REMOTE_ADDR'] ?? null
                        ]);
                    } catch (Exception $e) {}

                    $pdo->commit();

                    echo json_encode([
                        'success' => true,
                        'message' => "Generated {$billsCreated} bills totaling ₱" . number_format($totalAmount, 2),
                        'bills_created' => $billsCreated,
                        'total_amount' => $totalAmount
                    ]);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'get_bills_for_print':
                $periodId = (int)$_POST['period_id'];
                $villageCode = $_POST['village_code'] ?? '';

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                // Get period info
                $stmt = $pdo->prepare("SELECT * FROM billing_periods WHERE id = ?");
                $stmt->execute([$periodId]);
                $period = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$period) {
                    throw new Exception('Billing period not found');
                }

                // Get bills for this period
                $query = "
                    SELECT b.*, c.firstname, c.lastname, c.rate_class,
                           c.meter_serial_no as meter_number, c.cic, c.address,
                           c.village_code, vc.village_name
                    FROM bills b
                    JOIN customers c ON b.customer_id = c.id
                    LEFT JOIN village_codes vc ON c.village_code COLLATE utf8mb4_unicode_ci = vc.village_code COLLATE utf8mb4_unicode_ci
                    WHERE b.billing_period = ?
                ";
                $params = [$period['period_code']];

                if ($villageCode) {
                    $query .= " AND c.village_code = ?";
                    $params[] = $villageCode;
                }

                $query .= " ORDER BY c.village_code, c.cic";

                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($bills)) {
                    echo json_encode(['success' => false, 'message' => 'No bills found for this period']);
                    exit;
                }

                echo json_encode([
                    'success' => true,
                    'bills' => $bills,
                    'period' => $period,
                    'total_bills' => count($bills)
                ]);
                exit;

            case 'preview_bill':
                $readingId = (int)$_POST['reading_id'];

                if (!$readingId) {
                    throw new Exception('Reading ID required');
                }

                $stmt = $pdo->prepare("
                    SELECT mr.*, c.cic, c.firstname, c.lastname, c.address, c.rate_class, c.is_senior_citizen,
                           r.name as rate_class_name, r.minimum_charge, r.minimum_volume, r.rate_per_cubic,
                           bp.due_date
                    FROM meter_readings mr
                    JOIN customers c ON mr.customer_id = c.id
                    JOIN billing_periods bp ON mr.billing_period_id = bp.id
                    LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                    WHERE mr.id = ?
                ");
                $stmt->execute([$readingId]);
                $data = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$data) {
                    throw new Exception('Reading not found');
                }

                // Calculate bill
                $consumption = $data['consumption'] ?? 0;
                $basicCharge = $data['minimum_charge'] ?? 150;
                $excessCharge = 0;
                $minVolume = $data['minimum_volume'] ?? 10;
                $ratePerCubic = $data['rate_per_cubic'] ?? 15;

                if ($consumption > $minVolume) {
                    $excessCharge = ($consumption - $minVolume) * $ratePerCubic;
                }

                $discount = 0;
                if ($data['is_senior_citizen']) {
                    $discount = ($basicCharge + $excessCharge) * 0.05;
                }

                $total = $basicCharge + $excessCharge - $discount;

                echo json_encode([
                    'success' => true,
                    'preview' => [
                        'customer' => [
                            'cic' => $data['cic'],
                            'name' => $data['lastname'] . ', ' . $data['firstname'],
                            'address' => $data['address'],
                            'rate_class' => $data['rate_class_name'] ?? $data['rate_class'],
                            'is_senior' => $data['is_senior_citizen']
                        ],
                        'reading' => [
                            'previous' => $data['previous_reading'],
                            'current' => $data['current_reading'],
                            'consumption' => $consumption
                        ],
                        'charges' => [
                            'basic' => $basicCharge,
                            'excess' => $excessCharge,
                            'discount' => $discount,
                            'total' => $total
                        ],
                        'due_date' => $data['due_date']
                    ]
                ]);
                exit;

            default:
                throw new Exception('Invalid action');
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Get billing periods ready for billing
$billingPeriods = [];
$selectedPeriodId = $_GET['period_id'] ?? '';

try {
    $stmt = $pdo->query("
        SELECT bp.*,
               (SELECT COUNT(*) FROM meter_readings mr WHERE mr.billing_period_id = bp.id AND mr.status = 'verified') as verified_count,
               (SELECT COUNT(*) FROM meter_readings mr WHERE mr.billing_period_id = bp.id AND mr.status = 'billed') as billed_count,
               (SELECT COUNT(*) FROM bills b WHERE b.billing_period COLLATE utf8mb4_unicode_ci = bp.period_code COLLATE utf8mb4_unicode_ci) as bill_count,
               (SELECT COALESCE(SUM(total_amount), 0) FROM bills b WHERE b.billing_period COLLATE utf8mb4_unicode_ci = bp.period_code COLLATE utf8mb4_unicode_ci) as total_amount
        FROM billing_periods bp
        WHERE bp.status IN ('billing', 'completed')
           OR EXISTS (SELECT 1 FROM meter_readings mr WHERE mr.billing_period_id = bp.id AND mr.status = 'verified')
        ORDER BY bp.billing_year DESC, bp.billing_month DESC
        LIMIT 12
    ");
    $billingPeriods = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Auto-select most recent if none specified
    if (empty($selectedPeriodId) && !empty($billingPeriods)) {
        $selectedPeriodId = $billingPeriods[0]['id'];
    }
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
