<?php
// Encoding Controller - Enter meter readings from paper sheets
// Includes unusual reading detection (50%+ variance and fixed thresholds)
require_once __DIR__ . '/../../core/Database.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$error = '';
$message = '';
$billingPeriods = [];
$villages = [];
$selectedPeriod = null;

// Get current user info
$currentUser = $auth->getUser() ?? ['username' => 'Admin User', 'full_name' => 'System Administrator', 'id' => 1];

// Get system settings for unusual reading thresholds
function getEncodingSettings($pdo) {
    $settings = [
        'unusual_high_threshold' => 100,
        'unusual_variance_percent' => 100
    ];
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('unusual_high_threshold', 'unusual_variance_percent')");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = floatval($row['setting_value']);
        }
    } catch (Exception $e) {
        // Use defaults if table doesn't exist
    }
    return $settings;
}

$encodingSettings = getEncodingSettings($pdo);

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'get_period_villages':
                $periodId = (int)$_POST['period_id'];

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                // Check if customer_status column exists
                $columns = $pdo->query("SHOW COLUMNS FROM prepared_customers")->fetchAll(PDO::FETCH_COLUMN);
                $hasCustomerStatus = in_array('customer_status', $columns);

                // Get villages with prepared customers - count based on actual readings
                if ($hasCustomerStatus) {
                    $stmt = $pdo->prepare("
                        SELECT pc.village_code, vc.village_name,
                               COUNT(*) as total_customers,
                               SUM(CASE WHEN mr.id IS NULL THEN 1 ELSE 0 END) as pending,
                               SUM(CASE WHEN mr.id IS NOT NULL THEN 1 ELSE 0 END) as entered
                        FROM prepared_customers pc
                        LEFT JOIN village_codes vc ON pc.village_code COLLATE utf8mb4_unicode_ci = vc.village_code COLLATE utf8mb4_unicode_ci
                        LEFT JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
                        WHERE pc.billing_period_id = ?
                          AND (pc.customer_status = 'active' OR pc.customer_status IS NULL)
                        GROUP BY pc.village_code, vc.village_name
                        ORDER BY pc.village_code
                    ");
                } else {
                    $stmt = $pdo->prepare("
                        SELECT pc.village_code, vc.village_name,
                               COUNT(*) as total_customers,
                               SUM(CASE WHEN mr.id IS NULL THEN 1 ELSE 0 END) as pending,
                               SUM(CASE WHEN mr.id IS NOT NULL THEN 1 ELSE 0 END) as entered
                        FROM prepared_customers pc
                        LEFT JOIN village_codes vc ON pc.village_code COLLATE utf8mb4_unicode_ci = vc.village_code COLLATE utf8mb4_unicode_ci
                        LEFT JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
                        WHERE pc.billing_period_id = ?
                        GROUP BY pc.village_code, vc.village_name
                        ORDER BY pc.village_code
                    ");
                }
                $stmt->execute([$periodId]);
                $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'villages' => $villages]);
                exit;

            case 'get_customers_for_entry':
                $periodId = (int)$_POST['period_id'];
                $villageCode = $_POST['village_code'] ?? '';

                if (!$periodId || !$villageCode) {
                    throw new Exception('Billing period and village required');
                }

                // Check if customer_status column exists
                $columns = $pdo->query("SHOW COLUMNS FROM prepared_customers")->fetchAll(PDO::FETCH_COLUMN);
                $hasCustomerStatus = in_array('customer_status', $columns);

                // Get prepared customers for this village (only active customers for encoding)
                if ($hasCustomerStatus) {
                    $stmt = $pdo->prepare("
                        SELECT pc.id as prepared_id, pc.customer_id, pc.previous_reading, pc.status as pc_status,
                               pc.customer_status,
                               c.cic, c.firstname, c.lastname, c.meter_serial, c.rate_class,
                               mr.id as reading_id, mr.current_reading, mr.consumption, mr.is_unusual,
                               mr.unusual_reason, mr.status as reading_status, mr.notes
                        FROM prepared_customers pc
                        JOIN customers c ON pc.customer_id = c.id
                        LEFT JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
                        WHERE pc.billing_period_id = ? AND pc.village_code = ?
                          AND (pc.customer_status = 'active' OR pc.customer_status IS NULL)
                        ORDER BY pc.route_sequence, c.lastname, c.firstname
                    ");
                } else {
                    $stmt = $pdo->prepare("
                        SELECT pc.id as prepared_id, pc.customer_id, pc.previous_reading, pc.status as pc_status,
                               'active' as customer_status,
                               c.cic, c.firstname, c.lastname, c.meter_serial, c.rate_class,
                               mr.id as reading_id, mr.current_reading, mr.consumption, mr.is_unusual,
                               mr.unusual_reason, mr.status as reading_status, mr.notes
                        FROM prepared_customers pc
                        JOIN customers c ON pc.customer_id = c.id
                        LEFT JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
                        WHERE pc.billing_period_id = ? AND pc.village_code = ?
                        ORDER BY pc.route_sequence, c.lastname, c.firstname
                    ");
                }
                $stmt->execute([$periodId, $villageCode]);
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get 6-month average for each customer
                foreach ($customers as &$customer) {
                    $stmt = $pdo->prepare("
                        SELECT AVG(consumption) as avg_consumption
                        FROM meter_readings
                        WHERE customer_id = ?
                          AND status = 'billed'
                          AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    ");
                    $stmt->execute([$customer['customer_id']]);
                    $avg = $stmt->fetch(PDO::FETCH_ASSOC);
                    $customer['avg_consumption'] = $avg['avg_consumption'] ?? 0;
                }

                // Calculate stats
                $stats = [
                    'total' => count($customers),
                    'pending' => count(array_filter($customers, fn($c) => !$c['current_reading'])),
                    'entered' => count(array_filter($customers, fn($c) => $c['current_reading'] !== null)),
                    'unusual' => count(array_filter($customers, fn($c) => $c['is_unusual']))
                ];

                echo json_encode([
                    'success' => true,
                    'customers' => $customers,
                    'stats' => $stats
                ]);
                exit;

            case 'save_reading':
                $preparedId = (int)$_POST['prepared_id'];
                $customerId = (int)$_POST['customer_id'];
                $periodId = (int)$_POST['period_id'];
                $currentReading = (int)round((float)$_POST['current_reading']);
                $previousReading = (float)$_POST['previous_reading'];
                $readingDate = $_POST['reading_date'] ?? date('Y-m-d');
                $notes = trim($_POST['notes'] ?? '');

                if (!$preparedId || !$customerId || !$periodId) {
                    throw new Exception('Invalid data');
                }

                // Get period info for billing_period code
                $stmt = $pdo->prepare("SELECT period_code FROM billing_periods WHERE id = ?");
                $stmt->execute([$periodId]);
                $period = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$period) {
                    throw new Exception('Billing period not found');
                }

                // Validate reading
                if ($currentReading < $previousReading) {
                    throw new Exception('Current reading cannot be less than previous reading');
                }

                $consumption = $currentReading - $previousReading;

                // Check for unusual reading - ONLY flag HIGH consumption
                $isUnusual = false;
                $unusualReason = '';

                // Get configurable thresholds
                $highThreshold = $encodingSettings['unusual_high_threshold'];
                $variancePercent = $encodingSettings['unusual_variance_percent'];

                // Only flag very high consumption (potential leak or misread)
                if ($consumption > $highThreshold) {
                    $isUnusual = true;
                    $unusualReason = sprintf('Very high consumption (> %.0f m³) - possible leak or misread', $highThreshold);
                }

                // Average comparison - only flag if significantly HIGHER than average (potential leak)
                if (!$isUnusual) {
                    $stmt = $pdo->prepare("
                        SELECT AVG(consumption) as avg_consumption
                        FROM meter_readings
                        WHERE customer_id = ?
                          AND status = 'billed'
                          AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    ");
                    $stmt->execute([$customerId]);
                    $avg = $stmt->fetch(PDO::FETCH_ASSOC);
                    $avgConsumption = $avg['avg_consumption'] ?? 0;

                    // Only flag if consumption exceeds variance threshold
                    if ($avgConsumption > 0 && $consumption > $avgConsumption) {
                        $increasePercent = (($consumption - $avgConsumption) / $avgConsumption) * 100;
                        if ($increasePercent >= $variancePercent) {
                            $isUnusual = true;
                            $unusualReason = sprintf('%.0f%% higher than 6-month average (%.1f m³) - please verify',
                                $increasePercent, $avgConsumption);
                        }
                    }
                }

                $pdo->beginTransaction();
                try {
                    // Check if reading already exists
                    $stmt = $pdo->prepare("SELECT id FROM meter_readings WHERE prepared_customer_id = ?");
                    $stmt->execute([$preparedId]);
                    $existingReading = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($existingReading) {
                        // Update existing reading
                        $stmt = $pdo->prepare("
                            UPDATE meter_readings SET
                                current_reading = ?,
                                consumption = ?,
                                reading_date = ?,
                                is_unusual = ?,
                                unusual_reason = ?,
                                notes = ?,
                                entered_by = ?,
                                status = 'pending',
                                updated_at = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $currentReading,
                            $consumption,
                            $readingDate,
                            $isUnusual ? 1 : 0,
                            $unusualReason,
                            $notes,
                            $currentUser['id'] ?? 1,
                            $existingReading['id']
                        ]);
                    } else {
                        // Insert new reading
                        $stmt = $pdo->prepare("
                            INSERT INTO meter_readings
                            (prepared_customer_id, customer_id, billing_period_id, billing_period,
                             previous_reading, current_reading, consumption, reading_date,
                             is_unusual, unusual_reason, status, entered_by, notes, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, NOW())
                        ");
                        $stmt->execute([
                            $preparedId,
                            $customerId,
                            $periodId,
                            $period['period_code'],
                            $previousReading,
                            $currentReading,
                            $consumption,
                            $readingDate,
                            $isUnusual ? 1 : 0,
                            $unusualReason,
                            $currentUser['id'] ?? 1,
                            $notes
                        ]);
                    }

                    // Update prepared_customer status
                    $stmt = $pdo->prepare("UPDATE prepared_customers SET status = 'reading_entered' WHERE id = ?");
                    $stmt->execute([$preparedId]);

                    // Update customer's current reading
                    $stmt = $pdo->prepare("UPDATE customers SET current_reading = ?, reading_date = ? WHERE id = ?");
                    $stmt->execute([$currentReading, $readingDate, $customerId]);

                    // Update billing period status to 'encoding' if still 'prepared'
                    $stmt = $pdo->prepare("UPDATE billing_periods SET status = 'encoding' WHERE id = ? AND status = 'prepared'");
                    $stmt->execute([$periodId]);

                    $pdo->commit();

                    echo json_encode([
                        'success' => true,
                        'message' => 'Reading saved',
                        'consumption' => $consumption,
                        'is_unusual' => $isUnusual,
                        'unusual_reason' => $unusualReason
                    ]);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'save_batch':
                $readings = json_decode($_POST['readings'] ?? '[]', true);
                $periodId = (int)$_POST['period_id'];

                if (empty($readings)) {
                    throw new Exception('No readings to save');
                }

                // Get period info
                $stmt = $pdo->prepare("SELECT period_code FROM billing_periods WHERE id = ?");
                $stmt->execute([$periodId]);
                $period = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$period) {
                    throw new Exception('Billing period not found');
                }

                $pdo->beginTransaction();
                $savedCount = 0;
                $unusualCount = 0;
                $errors = [];

                try {
                    foreach ($readings as $reading) {
                        $preparedId = (int)$reading['prepared_id'];
                        $customerId = (int)$reading['customer_id'];
                        $currentReading = (int)round((float)$reading['current_reading']);
                        $previousReading = (float)$reading['previous_reading'];
                        $readingDate = $reading['reading_date'] ?? date('Y-m-d');
                        $notes = trim($reading['notes'] ?? '');

                        // Validate
                        if ($currentReading < $previousReading) {
                            $errors[] = "CIC {$reading['cic']}: Current < Previous";
                            continue;
                        }

                        $consumption = $currentReading - $previousReading;

                        // Check for unusual reading - ONLY flag HIGH consumption
                        $isUnusual = false;
                        $unusualReason = '';

                        // Get configurable thresholds
                        $highThreshold = $encodingSettings['unusual_high_threshold'];
                        $variancePercent = $encodingSettings['unusual_variance_percent'];

                        if ($consumption > $highThreshold) {
                            $isUnusual = true;
                            $unusualReason = sprintf('Very high consumption (> %.0f m³) - possible leak', $highThreshold);
                        } else {
                            // Check average - only flag if significantly HIGHER (potential leak)
                            $stmt = $pdo->prepare("
                                SELECT AVG(consumption) as avg_consumption
                                FROM meter_readings
                                WHERE customer_id = ? AND status = 'billed'
                                  AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                            ");
                            $stmt->execute([$customerId]);
                            $avg = $stmt->fetch(PDO::FETCH_ASSOC);
                            $avgConsumption = $avg['avg_consumption'] ?? 0;

                            // Only flag if consumption exceeds variance threshold
                            if ($avgConsumption > 0 && $consumption > $avgConsumption) {
                                $increasePercent = (($consumption - $avgConsumption) / $avgConsumption) * 100;
                                if ($increasePercent >= $variancePercent) {
                                    $isUnusual = true;
                                    $unusualReason = sprintf('%.0f%% higher than average - verify', $increasePercent);
                                }
                            }
                        }

                        if ($isUnusual) $unusualCount++;

                        // Check existing reading
                        $stmt = $pdo->prepare("SELECT id FROM meter_readings WHERE prepared_customer_id = ?");
                        $stmt->execute([$preparedId]);
                        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

                        if ($existing) {
                            $stmt = $pdo->prepare("
                                UPDATE meter_readings SET
                                    current_reading = ?, consumption = ?, reading_date = ?,
                                    is_unusual = ?, unusual_reason = ?, notes = ?,
                                    entered_by = ?, status = 'pending', updated_at = NOW()
                                WHERE id = ?
                            ");
                            $stmt->execute([
                                $currentReading, $consumption, $readingDate,
                                $isUnusual ? 1 : 0, $unusualReason, $notes,
                                $currentUser['id'] ?? 1, $existing['id']
                            ]);
                        } else {
                            $stmt = $pdo->prepare("
                                INSERT INTO meter_readings
                                (prepared_customer_id, customer_id, billing_period_id, billing_period,
                                 previous_reading, current_reading, consumption, reading_date,
                                 is_unusual, unusual_reason, status, entered_by, notes, created_at)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, NOW())
                            ");
                            $stmt->execute([
                                $preparedId, $customerId, $periodId, $period['period_code'],
                                $previousReading, $currentReading, $consumption, $readingDate,
                                $isUnusual ? 1 : 0, $unusualReason, $currentUser['id'] ?? 1, $notes
                            ]);
                        }

                        // Update prepared_customer
                        $stmt = $pdo->prepare("UPDATE prepared_customers SET status = 'reading_entered' WHERE id = ?");
                        $stmt->execute([$preparedId]);

                        // Update customer
                        $stmt = $pdo->prepare("UPDATE customers SET current_reading = ?, reading_date = ? WHERE id = ?");
                        $stmt->execute([$currentReading, $readingDate, $customerId]);

                        $savedCount++;
                    }

                    $pdo->commit();

                    $message = "Saved {$savedCount} readings";
                    if ($unusualCount > 0) {
                        $message .= " ({$unusualCount} flagged as unusual)";
                    }
                    if (!empty($errors)) {
                        $message .= ". Errors: " . implode('; ', array_slice($errors, 0, 3));
                    }

                    echo json_encode([
                        'success' => true,
                        'message' => $message,
                        'saved_count' => $savedCount,
                        'unusual_count' => $unusualCount
                    ]);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'mark_skip':
                $preparedId = (int)$_POST['prepared_id'];
                $reason = trim($_POST['reason'] ?? 'No access');

                if (!$preparedId) {
                    throw new Exception('Invalid prepared customer');
                }

                $stmt = $pdo->prepare("UPDATE prepared_customers SET status = 'skipped', skip_reason = ? WHERE id = ?");
                $stmt->execute([$reason, $preparedId]);

                echo json_encode(['success' => true, 'message' => 'Customer marked as skipped']);
                exit;

            case 'search_customer':
                $searchTerm = trim($_POST['search_term'] ?? '');
                $periodId = (int)$_POST['period_id'];

                if (empty($searchTerm) || !$periodId) {
                    echo json_encode(['success' => false, 'message' => 'Search term and period required']);
                    exit;
                }

                // Check if customer_status column exists
                $columns = $pdo->query("SHOW COLUMNS FROM prepared_customers")->fetchAll(PDO::FETCH_COLUMN);
                $hasCustomerStatus = in_array('customer_status', $columns);

                if ($hasCustomerStatus) {
                    $stmt = $pdo->prepare("
                        SELECT pc.id as prepared_id, pc.customer_id, pc.previous_reading, pc.village_code,
                               c.cic, c.firstname, c.lastname, c.meter_serial,
                               mr.current_reading, mr.is_unusual
                        FROM prepared_customers pc
                        JOIN customers c ON pc.customer_id = c.id
                        LEFT JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
                        WHERE pc.billing_period_id = ?
                          AND (pc.customer_status = 'active' OR pc.customer_status IS NULL)
                          AND (c.cic LIKE ? OR CONCAT(c.firstname, ' ', c.lastname) LIKE ?)
                        ORDER BY c.lastname, c.firstname
                        LIMIT 20
                    ");
                } else {
                    $stmt = $pdo->prepare("
                        SELECT pc.id as prepared_id, pc.customer_id, pc.previous_reading, pc.village_code,
                               c.cic, c.firstname, c.lastname, c.meter_serial,
                               mr.current_reading, mr.is_unusual
                        FROM prepared_customers pc
                        JOIN customers c ON pc.customer_id = c.id
                        LEFT JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
                        WHERE pc.billing_period_id = ?
                          AND (c.cic LIKE ? OR CONCAT(c.firstname, ' ', c.lastname) LIKE ?)
                        ORDER BY c.lastname, c.firstname
                        LIMIT 20
                    ");
                }
                $pattern = '%' . $searchTerm . '%';
                $stmt->execute([$periodId, $pattern, $pattern]);
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'customers' => $results]);
                exit;

            case 'get_flagged_count':
                $periodId = (int)$_POST['period_id'];

                if (!$periodId) {
                    echo json_encode(['success' => false, 'count' => 0]);
                    exit;
                }

                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as count
                    FROM meter_readings mr
                    WHERE mr.billing_period_id = ? AND mr.is_unusual = 1
                ");
                $stmt->execute([$periodId]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'count' => (int)$result['count']]);
                exit;

            case 'get_all_flagged':
                $periodId = (int)$_POST['period_id'];

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                // Get all flagged readings across all villages
                $stmt = $pdo->prepare("
                    SELECT pc.id as prepared_id, pc.customer_id, pc.previous_reading, pc.village_code,
                           c.cic, c.firstname, c.lastname, c.meter_serial, c.rate_class,
                           mr.id as reading_id, mr.current_reading, mr.consumption, mr.is_unusual,
                           mr.unusual_reason, mr.status as reading_status, mr.notes
                    FROM meter_readings mr
                    JOIN prepared_customers pc ON mr.prepared_customer_id = pc.id
                    JOIN customers c ON pc.customer_id = c.id
                    WHERE mr.billing_period_id = ? AND mr.is_unusual = 1
                    ORDER BY pc.village_code, c.lastname, c.firstname
                ");
                $stmt->execute([$periodId]);
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get 6-month average for each customer
                foreach ($customers as &$customer) {
                    $stmt = $pdo->prepare("
                        SELECT AVG(consumption) as avg_consumption
                        FROM meter_readings
                        WHERE customer_id = ?
                          AND status = 'billed'
                          AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    ");
                    $stmt->execute([$customer['customer_id']]);
                    $avg = $stmt->fetch(PDO::FETCH_ASSOC);
                    $customer['avg_consumption'] = $avg['avg_consumption'] ?? 0;
                }

                // Stats for flagged view
                $stats = [
                    'total' => count($customers),
                    'pending' => 0,
                    'entered' => count($customers),
                    'unusual' => count($customers)
                ];

                echo json_encode([
                    'success' => true,
                    'customers' => $customers,
                    'stats' => $stats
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

// For page load - get billing periods that are ready for encoding
try {
    // Check if customer_status column exists
    $columns = $pdo->query("SHOW COLUMNS FROM prepared_customers")->fetchAll(PDO::FETCH_COLUMN);
    $hasCustomerStatus = in_array('customer_status', $columns);

    // Build query to exclude inactive customers from counts
    $activeCondition = $hasCustomerStatus ? "AND (pc.customer_status = 'active' OR pc.customer_status IS NULL)" : "";

    $stmt = $pdo->query("
        SELECT bp.*,
               (SELECT COUNT(*) FROM prepared_customers pc WHERE pc.billing_period_id = bp.id $activeCondition) as prepared_count,
               (SELECT COUNT(*) FROM prepared_customers pc
                WHERE pc.billing_period_id = bp.id
                $activeCondition
                AND NOT EXISTS (SELECT 1 FROM meter_readings mr WHERE mr.prepared_customer_id = pc.id)
               ) as pending_count,
               (SELECT COUNT(*) FROM meter_readings mr WHERE mr.billing_period_id = bp.id) as readings_count
        FROM billing_periods bp
        WHERE bp.status IN ('prepared', 'encoding', 'verification', 'billing', 'completed')
          AND EXISTS (SELECT 1 FROM prepared_customers pc WHERE pc.billing_period_id = bp.id)
        ORDER BY bp.billing_year DESC, bp.billing_month DESC
        LIMIT 12
    ");
    $billingPeriods = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Auto-select period from URL or most recent
    $selectedPeriodId = $_GET['period_id'] ?? '';
    if (empty($selectedPeriodId) && !empty($billingPeriods)) {
        $selectedPeriodId = $billingPeriods[0]['id'];
    }
} catch (Exception $e) {
    $error = 'Failed to fetch billing periods: ' . $e->getMessage();
    $billingPeriods = [];
}
?>
