<?php
// Prepare Billing Controller - SIMPLIFIED
// Creates billing period and prepares ALL active customers automatically
require_once __DIR__ . '/../../core/Database.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$error = '';
$message = '';
$billingPeriods = [];
$preparedCustomers = [];
$stats = [];

// Get current user info
$currentUser = $auth->getUser() ?? ['username' => 'Admin User', 'full_name' => 'System Administrator', 'id' => 1];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'create_period':
                $billing_month = filter_var($_POST['billing_month'] ?? null, FILTER_VALIDATE_INT);
                $billing_year = filter_var($_POST['billing_year'] ?? null, FILTER_VALIDATE_INT);
                if (!$billing_month || $billing_month < 1 || $billing_month > 12 || !$billing_year || $billing_year < 2000 || $billing_year > 2100) {
                    throw new Exception('Select a valid billing month and year.');
                }
                $monthStart = new DateTimeImmutable(sprintf('%04d-%02d-01', $billing_year, $billing_month));
                $monthEnd = $monthStart->modify('last day of this month');
                $reading_start_date = $monthStart->format('Y-m-d');
                $reading_end_date = $monthEnd->format('Y-m-d');
                $due_date = $monthEnd->modify('+14 days')->format('Y-m-d');
                $disconnection_date = $monthEnd->modify('+21 days')->format('Y-m-d');

                // Extract month/year from start date for period_code
                $period_code = sprintf('%04d-%02d', $billing_year, $billing_month);

                // Check if period already exists
                $stmt = $pdo->prepare("SELECT id FROM billing_periods WHERE period_code = ?");
                $stmt->execute([$period_code]);

                if ($stmt->fetch()) {
                    throw new Exception("Billing period {$period_code} already exists.");
                }

                $pdo->beginTransaction();
                try {
                    // Create billing period
                    $stmt = $pdo->prepare("
                        INSERT INTO billing_periods
                        (period_code, billing_month, billing_year, reading_start_date, reading_end_date, due_date, disconnection_date, status, prepared_by, prepared_at, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'prepared', ?, NOW(), NOW())
                    ");
                    $stmt->execute([
                        $period_code,
                        $billing_month,
                        $billing_year,
                        $reading_start_date,
                        $reading_end_date,
                        $due_date,
                        $disconnection_date,
                        $currentUser['id'] ?? 1
                    ]);

                    $periodId = $pdo->lastInsertId();

                    // Prepare ALL customers (inactive ones will be flagged)
                    $stmt = $pdo->query("
                        SELECT c.id, c.village_code, c.route_sequence, c.status,
                               COALESCE(c.current_reading, c.initial_reading, 0) as previous_reading
                        FROM customers c
                        ORDER BY c.village_code, c.route_sequence, c.lastname
                    ");
                    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Check if customer_status column exists
                    $columns = $pdo->query("SHOW COLUMNS FROM prepared_customers")->fetchAll(PDO::FETCH_COLUMN);
                    $hasCustomerStatus = in_array('customer_status', $columns);

                    if ($hasCustomerStatus) {
                        $insertStmt = $pdo->prepare("
                            INSERT INTO prepared_customers
                            (billing_period_id, customer_id, village_code, route_sequence, previous_reading, customer_status, status, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
                        ");
                    } else {
                        $insertStmt = $pdo->prepare("
                            INSERT INTO prepared_customers
                            (billing_period_id, customer_id, village_code, route_sequence, previous_reading, status, created_at)
                            VALUES (?, ?, ?, ?, ?, 'pending', NOW())
                        ");
                    }

                    $customersAdded = 0;
                    foreach ($customers as $customer) {
                        if ($hasCustomerStatus) {
                            $insertStmt->execute([
                                $periodId,
                                $customer['id'],
                                $customer['village_code'],
                                $customer['route_sequence'],
                                $customer['previous_reading'],
                                $customer['status'] ?? 'active'
                            ]);
                        } else {
                            $insertStmt->execute([
                                $periodId,
                                $customer['id'],
                                $customer['village_code'],
                                $customer['route_sequence'],
                                $customer['previous_reading']
                            ]);
                        }
                        $customersAdded++;
                    }

                    $pdo->commit();

                    echo json_encode([
                        'success' => true,
                        'message' => "Created {$period_code} with {$customersAdded} customers prepared!",
                        'period_id' => $periodId,
                        'customers_added' => $customersAdded
                    ]);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'get_prepared_customers':
                $periodId = (int)$_POST['period_id'];
                $villageFilter = $_POST['village_code'] ?? '';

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

                // Check if customer_status column exists
                $columns = $pdo->query("SHOW COLUMNS FROM prepared_customers")->fetchAll(PDO::FETCH_COLUMN);
                $hasCustomerStatus = in_array('customer_status', $columns);

                // Build query using actual customer table columns
                if ($hasCustomerStatus) {
                    $query = "
                        SELECT pc.id as prepared_id, pc.customer_id, pc.village_code, pc.route_sequence,
                               pc.previous_reading, pc.status as prep_status, pc.customer_status,
                               c.cic, c.firstname, c.lastname, c.meter_serial_no, c.meter_serial, c.rate_class
                        FROM prepared_customers pc
                        JOIN customers c ON pc.customer_id = c.id
                        WHERE pc.billing_period_id = ?
                    ";
                } else {
                    $query = "
                        SELECT pc.id as prepared_id, pc.customer_id, pc.village_code, pc.route_sequence,
                               pc.previous_reading, pc.status as prep_status, c.status as customer_status,
                               c.cic, c.firstname, c.lastname, c.meter_serial_no, c.meter_serial, c.rate_class
                        FROM prepared_customers pc
                        JOIN customers c ON pc.customer_id = c.id
                        WHERE pc.billing_period_id = ?
                    ";
                }
                $params = [$periodId];

                if ($villageFilter) {
                    $query .= " AND pc.village_code = ?";
                    $params[] = $villageFilter;
                }

                $query .= " ORDER BY pc.village_code, pc.route_sequence, c.lastname, c.firstname";

                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get village names separately to avoid collation issues
                $villageNames = [];
                $villageStmt = $pdo->query("SELECT village_code, village_name FROM village_codes");
                while ($row = $villageStmt->fetch(PDO::FETCH_ASSOC)) {
                    $villageNames[$row['village_code']] = $row['village_name'];
                }

                // Add village names to customers
                foreach ($customers as &$c) {
                    $c['village_name'] = $villageNames[$c['village_code']] ?? $c['village_code'];
                }

                // Group by village
                $grouped = [];
                foreach ($customers as $c) {
                    $vcode = $c['village_code'];
                    if (!isset($grouped[$vcode])) {
                        $grouped[$vcode] = [
                            'village_code' => $vcode,
                            'village_name' => $c['village_name'],
                            'customers' => []
                        ];
                    }
                    $grouped[$vcode]['customers'][] = $c;
                }

                // Get stats
                if ($hasCustomerStatus) {
                    $stmt = $pdo->prepare("
                        SELECT
                            COUNT(*) as total,
                            COUNT(DISTINCT village_code) as villages,
                            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                            SUM(CASE WHEN status = 'reading_entered' THEN 1 ELSE 0 END) as encoded,
                            SUM(CASE WHEN customer_status = 'active' OR customer_status IS NULL THEN 1 ELSE 0 END) as active,
                            SUM(CASE WHEN customer_status IS NOT NULL AND customer_status != 'active' THEN 1 ELSE 0 END) as inactive
                        FROM prepared_customers WHERE billing_period_id = ?
                    ");
                } else {
                    $stmt = $pdo->prepare("
                        SELECT
                            COUNT(*) as total,
                            COUNT(DISTINCT village_code) as villages,
                            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                            SUM(CASE WHEN status = 'reading_entered' THEN 1 ELSE 0 END) as encoded,
                            COUNT(*) as active,
                            0 as inactive
                        FROM prepared_customers WHERE billing_period_id = ?
                    ");
                }
                $stmt->execute([$periodId]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);

                // Get village list for filter
                $stmt = $pdo->prepare("
                    SELECT DISTINCT pc.village_code, COUNT(*) as count
                    FROM prepared_customers pc
                    WHERE pc.billing_period_id = ?
                    GROUP BY pc.village_code
                    ORDER BY pc.village_code
                ");
                $stmt->execute([$periodId]);
                $villageList = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Add village names
                foreach ($villageList as &$v) {
                    $v['village_name'] = $villageNames[$v['village_code']] ?? $v['village_code'];
                }

                echo json_encode([
                    'success' => true,
                    'period' => $period,
                    'villages' => array_values($grouped),
                    'village_list' => $villageList,
                    'stats' => $stats,
                    'total_customers' => count($customers)
                ]);
                exit;

            case 'update_route_sequence':
                $sequences = json_decode($_POST['sequences'] ?? '[]', true);
                $periodId = (int)($_POST['period_id'] ?? 0);

                if (empty($sequences)) {
                    throw new Exception('No sequences to update');
                }

                $pdo->beginTransaction();
                try {
                    // Update customers table (persists to future periods)
                    $stmtCustomer = $pdo->prepare("UPDATE customers SET route_sequence = ? WHERE id = ?");

                    // Update prepared_customers table (for current period display)
                    $stmtPrepared = $pdo->prepare("UPDATE prepared_customers SET route_sequence = ? WHERE customer_id = ? AND billing_period_id = ?");

                    $updated = 0;
                    foreach ($sequences as $seq) {
                        if (!empty($seq['customer_id'])) {
                            // Update main customers table
                            $stmtCustomer->execute([$seq['sequence'], $seq['customer_id']]);
                            $updated += $stmtCustomer->rowCount();

                            // Update prepared_customers for current period
                            if ($periodId) {
                                $stmtPrepared->execute([$seq['sequence'], $seq['customer_id'], $periodId]);
                            }
                        }
                    }
                    $pdo->commit();

                    echo json_encode([
                        'success' => true,
                        'message' => "Route sequences saved! ({$updated} updated)",
                        'updated' => $updated
                    ]);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            default:
                throw new Exception('Invalid action');
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Page load - get existing billing periods
try {
    $stmt = $pdo->query("
        SELECT bp.*,
               (SELECT COUNT(*) FROM prepared_customers pc WHERE pc.billing_period_id = bp.id) as prepared_count,
               (SELECT COUNT(*) FROM meter_readings mr WHERE mr.billing_period_id = bp.id) as readings_count,
               u.full_name as prepared_by_name
        FROM billing_periods bp
        LEFT JOIN users u ON bp.prepared_by = u.id
        ORDER BY bp.billing_year DESC, bp.billing_month DESC
        LIMIT 12
    ");
    $billingPeriods = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = 'Failed to load billing periods: ' . $e->getMessage();
    $billingPeriods = [];
}

// Get total active customers count
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM customers WHERE status = 'active'");
    $totalActiveCustomers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
} catch (Exception $e) {
    $totalActiveCustomers = 0;
}

// Get suggested dates for new period (based on last period's end date)
$nextBillingMonth = new DateTimeImmutable('first day of next month');

try {
    $stmt = $pdo->query("SELECT reading_end_date FROM billing_periods ORDER BY reading_end_date DESC LIMIT 1");
    $lastPeriod = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($lastPeriod && !empty($lastPeriod['reading_end_date'])) {
        $lastPeriodMonth = new DateTimeImmutable(substr($lastPeriod['reading_end_date'], 0, 7) . '-01');
        $nextBillingMonth = $lastPeriodMonth->modify('+1 month');
    }
} catch (Exception $e) {
    // Keep defaults
}
?>
