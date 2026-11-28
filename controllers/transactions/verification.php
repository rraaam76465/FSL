<?php
// Verification Controller - Review and approve meter readings before billing
require_once __DIR__ . '/../../core/Database.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$error = '';
$message = '';
$billingPeriods = [];

// Get current user info
$currentUser = $auth->getUser() ?? ['username' => 'Admin User', 'full_name' => 'System Administrator', 'id' => 1];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    try {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'get_verification_stats':
                $periodId = (int)$_POST['period_id'];

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                // Get overall stats (treat empty/NULL status as pending, 'billed' as verified)
                $stmt = $pdo->prepare("
                    SELECT
                        COUNT(*) as total_readings,
                        SUM(CASE WHEN mr.status = 'pending' OR mr.status IS NULL OR mr.status = '' THEN 1 ELSE 0 END) as pending_review,
                        SUM(CASE WHEN mr.status IN ('verified', 'billed') THEN 1 ELSE 0 END) as verified,
                        SUM(CASE WHEN mr.status IN ('on_hold', 'rejected') THEN 1 ELSE 0 END) as rejected,
                        SUM(CASE WHEN mr.is_unusual = 1 THEN 1 ELSE 0 END) as unusual
                    FROM meter_readings mr
                    WHERE mr.billing_period_id = ?
                ");
                $stmt->execute([$periodId]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);

                // Get village breakdown (treat empty/NULL status as pending, 'billed' as verified)
                $stmt = $pdo->prepare("
                    SELECT pc.village_code, vc.village_name,
                           COUNT(*) as total,
                           SUM(CASE WHEN mr.status = 'pending' OR mr.status IS NULL OR mr.status = '' THEN 1 ELSE 0 END) as pending,
                           SUM(CASE WHEN mr.status IN ('verified', 'billed') THEN 1 ELSE 0 END) as verified,
                           SUM(CASE WHEN mr.is_unusual = 1 AND (mr.status = 'pending' OR mr.status IS NULL OR mr.status = '') THEN 1 ELSE 0 END) as unusual
                    FROM prepared_customers pc
                    JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
                    LEFT JOIN village_codes vc ON pc.village_code COLLATE utf8mb4_unicode_ci = vc.village_code COLLATE utf8mb4_unicode_ci
                    WHERE pc.billing_period_id = ?
                    GROUP BY pc.village_code, vc.village_name
                    ORDER BY pc.village_code
                ");
                $stmt->execute([$periodId]);
                $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success' => true,
                    'stats' => $stats,
                    'villages' => $villages
                ]);
                exit;

            case 'get_readings_for_review':
                $periodId = (int)$_POST['period_id'];
                $filter = $_POST['filter'] ?? 'pending'; // pending, unusual, verified, rejected, all
                $villageCode = $_POST['village_code'] ?? '';

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                $query = "
                    SELECT mr.*, pc.village_code,
                           c.cic, c.firstname, c.lastname, c.address, c.meter_serial_no, c.rate_class,
                           vc.village_name,
                           u.full_name as entered_by_name,
                           v.full_name as verified_by_name
                    FROM meter_readings mr
                    JOIN prepared_customers pc ON mr.prepared_customer_id = pc.id
                    JOIN customers c ON mr.customer_id = c.id
                    LEFT JOIN village_codes vc ON pc.village_code COLLATE utf8mb4_unicode_ci = vc.village_code COLLATE utf8mb4_unicode_ci
                    LEFT JOIN users u ON mr.entered_by = u.id
                    LEFT JOIN users v ON mr.verified_by = v.id
                    WHERE mr.billing_period_id = ?
                ";
                $params = [$periodId];

                // Apply filter (treat empty/NULL status as pending)
                switch ($filter) {
                    case 'pending':
                        $query .= " AND (mr.status = 'pending' OR mr.status IS NULL OR mr.status = '')";
                        break;
                    case 'unusual':
                        $query .= " AND mr.is_unusual = 1 AND (mr.status = 'pending' OR mr.status IS NULL OR mr.status = '')";
                        break;
                    case 'verified':
                        $query .= " AND mr.status = 'verified'";
                        break;
                    case 'on_hold':
                    case 'rejected':
                        $query .= " AND mr.status IN ('on_hold', 'rejected')";
                        break;
                    // 'all' - no filter
                }

                if ($villageCode) {
                    $query .= " AND pc.village_code = ?";
                    $params[] = $villageCode;
                }

                $query .= " ORDER BY mr.is_unusual DESC, pc.village_code, c.lastname, c.firstname";

                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $readings = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Add 6-month average for each
                foreach ($readings as &$reading) {
                    $stmt = $pdo->prepare("
                        SELECT AVG(consumption) as avg_consumption
                        FROM meter_readings
                        WHERE customer_id = ? AND status = 'billed'
                          AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    ");
                    $stmt->execute([$reading['customer_id']]);
                    $avg = $stmt->fetch(PDO::FETCH_ASSOC);
                    $reading['avg_consumption'] = $avg['avg_consumption'] ?? 0;
                }

                echo json_encode([
                    'success' => true,
                    'readings' => $readings,
                    'count' => count($readings)
                ]);
                exit;

            case 'approve_reading':
                $readingId = (int)$_POST['reading_id'];

                if (!$readingId) {
                    throw new Exception('Reading ID required');
                }

                $pdo->beginTransaction();
                try {
                    // Update reading status
                    $stmt = $pdo->prepare("
                        UPDATE meter_readings SET
                            status = 'verified',
                            verified_by = ?,
                            verified_at = NOW(),
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$currentUser['id'] ?? 1, $readingId]);

                    // Update prepared_customer status
                    $stmt = $pdo->prepare("
                        UPDATE prepared_customers pc
                        SET status = 'verified'
                        WHERE id = (SELECT prepared_customer_id FROM meter_readings WHERE id = ?)
                    ");
                    $stmt->execute([$readingId]);

                    $pdo->commit();

                    echo json_encode(['success' => true, 'message' => 'Reading approved']);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'onhold_reading':
            case 'reject_reading': // backward compat
                $readingId = (int)$_POST['reading_id'];
                $reason = trim($_POST['reason'] ?? '');

                if (!$readingId) {
                    throw new Exception('Reading ID required');
                }

                if (empty($reason)) {
                    throw new Exception('On hold reason required');
                }

                $pdo->beginTransaction();
                try {
                    // Update reading status to on_hold
                    $stmt = $pdo->prepare("
                        UPDATE meter_readings SET
                            status = 'on_hold',
                            rejection_reason = ?,
                            verified_by = ?,
                            verified_at = NOW(),
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$reason, $currentUser['id'] ?? 1, $readingId]);

                    // Update prepared_customer status
                    $stmt = $pdo->prepare("
                        UPDATE prepared_customers pc
                        SET status = 'on_hold'
                        WHERE id = (SELECT prepared_customer_id FROM meter_readings WHERE id = ?)
                    ");
                    $stmt->execute([$readingId]);

                    $pdo->commit();

                    echo json_encode(['success' => true, 'message' => 'Reading placed on hold']);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'bulk_approve':
                $readingIds = json_decode($_POST['reading_ids'] ?? '[]', true);

                if (empty($readingIds)) {
                    throw new Exception('No readings selected');
                }

                $pdo->beginTransaction();
                try {
                    $approvedCount = 0;

                    foreach ($readingIds as $readingId) {
                        // Update reading
                        $stmt = $pdo->prepare("
                            UPDATE meter_readings SET
                                status = 'verified',
                                verified_by = ?,
                                verified_at = NOW(),
                                updated_at = NOW()
                            WHERE id = ? AND status = 'pending'
                        ");
                        $stmt->execute([$currentUser['id'] ?? 1, $readingId]);

                        if ($stmt->rowCount() > 0) {
                            $approvedCount++;

                            // Update prepared_customer
                            $stmt = $pdo->prepare("
                                UPDATE prepared_customers pc
                                SET status = 'verified'
                                WHERE id = (SELECT prepared_customer_id FROM meter_readings WHERE id = ?)
                            ");
                            $stmt->execute([$readingId]);
                        }
                    }

                    $pdo->commit();

                    echo json_encode([
                        'success' => true,
                        'message' => "Approved {$approvedCount} readings"
                    ]);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'reenter_reading':
                // Allow re-entering a rejected reading - DELETE the reading so user can enter fresh
                $readingId = (int)$_POST['reading_id'];

                if (!$readingId) {
                    throw new Exception('Reading ID required');
                }

                $pdo->beginTransaction();
                try {
                    // Get prepared_customer_id before deleting
                    $stmt = $pdo->prepare("SELECT prepared_customer_id FROM meter_readings WHERE id = ? AND status IN ('on_hold', 'rejected')");
                    $stmt->execute([$readingId]);
                    $reading = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$reading) {
                        throw new Exception('Reading not found or not in on_hold/rejected status');
                    }

                    // Delete the reading so encoding shows it as pending
                    $stmt = $pdo->prepare("DELETE FROM meter_readings WHERE id = ?");
                    $stmt->execute([$readingId]);

                    // Reset prepared_customer status to 'prepared' (no reading entered yet)
                    $stmt = $pdo->prepare("UPDATE prepared_customers SET status = 'prepared' WHERE id = ?");
                    $stmt->execute([$reading['prepared_customer_id']]);

                    $pdo->commit();

                    echo json_encode(['success' => true, 'message' => 'Reading deleted. Customer will appear in Encoding for fresh entry.']);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'unapprove_reading':
                // Unapprove a single verified reading
                $readingId = (int)$_POST['reading_id'];

                if (!$readingId) {
                    throw new Exception('Reading ID required');
                }

                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("
                        UPDATE meter_readings SET
                            status = 'pending',
                            verified_by = NULL,
                            verified_at = NULL,
                            updated_at = NOW()
                        WHERE id = ? AND status = 'verified'
                    ");
                    $stmt->execute([$readingId]);

                    if ($stmt->rowCount() === 0) {
                        throw new Exception('Reading not found or not in verified status');
                    }

                    // Reset prepared_customer status
                    $stmt = $pdo->prepare("
                        UPDATE prepared_customers pc
                        SET status = 'reading_entered'
                        WHERE id = (SELECT prepared_customer_id FROM meter_readings WHERE id = ?)
                    ");
                    $stmt->execute([$readingId]);

                    $pdo->commit();

                    echo json_encode(['success' => true, 'message' => 'Reading unapproved']);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'bulk_unapprove':
                // Unapprove all verified readings
                $periodId = (int)$_POST['period_id'];
                $villageCode = $_POST['village_code'] ?? '';

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                $pdo->beginTransaction();
                try {
                    $query = "
                        UPDATE meter_readings mr
                        JOIN prepared_customers pc ON mr.prepared_customer_id = pc.id
                        SET mr.status = 'pending',
                            mr.verified_by = NULL,
                            mr.verified_at = NULL,
                            mr.updated_at = NOW()
                        WHERE mr.billing_period_id = ?
                          AND mr.status = 'verified'
                    ";
                    $params = [$periodId];

                    if ($villageCode) {
                        $query .= " AND pc.village_code = ?";
                        $params[] = $villageCode;
                    }

                    $stmt = $pdo->prepare($query);
                    $stmt->execute($params);
                    $unapprovedCount = $stmt->rowCount();

                    // Reset prepared_customers
                    $query = "
                        UPDATE prepared_customers pc
                        SET status = 'reading_entered'
                        WHERE pc.billing_period_id = ?
                          AND EXISTS (
                              SELECT 1 FROM meter_readings mr
                              WHERE mr.prepared_customer_id = pc.id
                                AND mr.status = 'pending'
                          )
                    ";
                    $params = [$periodId];

                    if ($villageCode) {
                        $query .= " AND pc.village_code = ?";
                        $params[] = $villageCode;
                    }

                    $stmt = $pdo->prepare($query);
                    $stmt->execute($params);

                    $pdo->commit();

                    echo json_encode([
                        'success' => true,
                        'message' => "Unapproved {$unapprovedCount} readings"
                    ]);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'bulk_approve_normal':
                // Approve all non-unusual pending readings
                $periodId = (int)$_POST['period_id'];
                $villageCode = $_POST['village_code'] ?? '';

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                $pdo->beginTransaction();
                try {
                    $query = "
                        UPDATE meter_readings mr
                        JOIN prepared_customers pc ON mr.prepared_customer_id = pc.id
                        SET mr.status = 'verified',
                            mr.verified_by = ?,
                            mr.verified_at = NOW(),
                            mr.updated_at = NOW()
                        WHERE mr.billing_period_id = ?
                          AND (mr.status = 'pending' OR mr.status IS NULL OR mr.status = '')
                          AND mr.is_unusual = 0
                    ";
                    $params = [$currentUser['id'] ?? 1, $periodId];

                    if ($villageCode) {
                        $query .= " AND pc.village_code = ?";
                        $params[] = $villageCode;
                    }

                    $stmt = $pdo->prepare($query);
                    $stmt->execute($params);
                    $approvedCount = $stmt->rowCount();

                    // Update prepared_customers
                    $query = "
                        UPDATE prepared_customers pc
                        SET status = 'verified'
                        WHERE pc.billing_period_id = ?
                          AND EXISTS (
                              SELECT 1 FROM meter_readings mr
                              WHERE mr.prepared_customer_id = pc.id
                                AND mr.status = 'verified'
                          )
                    ";
                    $params = [$periodId];

                    if ($villageCode) {
                        $query .= " AND pc.village_code = ?";
                        $params[] = $villageCode;
                    }

                    $stmt = $pdo->prepare($query);
                    $stmt->execute($params);

                    $pdo->commit();

                    echo json_encode([
                        'success' => true,
                        'message' => "Approved {$approvedCount} normal readings"
                    ]);
                } catch (Exception $e) {
                    $pdo->rollback();
                    throw $e;
                }
                exit;

            case 'finalize_verification':
                // Update billing period status to 'verification' complete
                $periodId = (int)$_POST['period_id'];
                $forceFinalize = isset($_POST['force']) && $_POST['force'] === '1';

                if (!$periodId) {
                    throw new Exception('Billing period required');
                }

                // Check for pending NORMAL readings (must be zero)
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as pending
                    FROM meter_readings
                    WHERE billing_period_id = ? AND status = 'pending' AND is_unusual = 0
                ");
                $stmt->execute([$periodId]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($result['pending'] > 0) {
                    throw new Exception("Cannot finalize: {$result['pending']} normal readings still pending review. Use 'Approve All Normal Readings' first.");
                }

                // Check for pending UNUSUAL readings (can proceed with warning)
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as pending_unusual
                    FROM meter_readings
                    WHERE billing_period_id = ? AND status = 'pending' AND is_unusual = 1
                ");
                $stmt->execute([$periodId]);
                $unusualResult = $stmt->fetch(PDO::FETCH_ASSOC);

                // Check for on_hold readings
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as rejected
                    FROM meter_readings
                    WHERE billing_period_id = ? AND status IN ('on_hold', 'rejected')
                ");
                $stmt->execute([$periodId]);
                $rejectedResult = $stmt->fetch(PDO::FETCH_ASSOC);

                // Check for skipped customers
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as skipped
                    FROM prepared_customers
                    WHERE billing_period_id = ? AND status = 'skipped'
                ");
                $stmt->execute([$periodId]);
                $skippedResult = $stmt->fetch(PDO::FETCH_ASSOC);

                // Build warning message if there are pending unusual/rejected/skipped
                $warnings = [];
                if ($unusualResult['pending_unusual'] > 0) {
                    $warnings[] = "{$unusualResult['pending_unusual']} pending unusual readings";
                }
                if ($rejectedResult['rejected'] > 0) {
                    $warnings[] = "{$rejectedResult['rejected']} on-hold readings";
                }
                if ($skippedResult['skipped'] > 0) {
                    $warnings[] = "{$skippedResult['skipped']} skipped customers";
                }

                // If there are warnings and not force-finalized, return warning
                if (!empty($warnings) && !$forceFinalize) {
                    echo json_encode([
                        'success' => false,
                        'needs_confirmation' => true,
                        'message' => 'Warning: ' . implode(', ', $warnings) . ' will NOT be billed. Continue anyway?',
                        'pending_unusual_count' => $unusualResult['pending_unusual'],
                        'rejected_count' => $rejectedResult['rejected'],
                        'skipped_count' => $skippedResult['skipped']
                    ]);
                    exit;
                }

                $stmt = $pdo->prepare("UPDATE billing_periods SET status = 'billing' WHERE id = ?");
                $stmt->execute([$periodId]);

                $finalMessage = 'Verification complete. Ready for billing.';
                if (!empty($warnings)) {
                    $finalMessage .= ' Note: ' . implode(' and ', $warnings) . ' excluded.';
                }

                echo json_encode([
                    'success' => true,
                    'message' => $finalMessage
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

// For page load - get billing periods with readings
try {
    // Fix any billing periods that have readings but are still 'prepared'
    $pdo->exec("
        UPDATE billing_periods bp
        SET bp.status = 'encoding'
        WHERE bp.status = 'prepared'
          AND EXISTS (
              SELECT 1 FROM prepared_customers pc
              JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
              WHERE pc.billing_period_id = bp.id
          )
    ");

    // Get billing periods that have readings (include completed for review)
    $stmt = $pdo->query("
        SELECT bp.*,
               (SELECT COUNT(*) FROM meter_readings mr
                JOIN prepared_customers pc ON mr.prepared_customer_id = pc.id
                WHERE pc.billing_period_id = bp.id) as readings_count,
               (SELECT COUNT(*) FROM meter_readings mr
                JOIN prepared_customers pc ON mr.prepared_customer_id = pc.id
                WHERE pc.billing_period_id = bp.id AND mr.status = 'pending') as pending_count,
               (SELECT COUNT(*) FROM meter_readings mr
                JOIN prepared_customers pc ON mr.prepared_customer_id = pc.id
                WHERE pc.billing_period_id = bp.id AND mr.status = 'verified') as verified_count
        FROM billing_periods bp
        WHERE bp.status IN ('prepared', 'encoding', 'verification', 'billing', 'completed')
          AND EXISTS (
              SELECT 1 FROM prepared_customers pc
              JOIN meter_readings mr ON mr.prepared_customer_id = pc.id
              WHERE pc.billing_period_id = bp.id
          )
        ORDER BY bp.billing_year DESC, bp.billing_month DESC
        LIMIT 12
    ");
    $billingPeriods = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Auto-select from URL or most recent
    $selectedPeriodId = $_GET['period_id'] ?? '';
    if (empty($selectedPeriodId) && !empty($billingPeriods)) {
        $selectedPeriodId = $billingPeriods[0]['id'];
    }
} catch (Exception $e) {
    $error = 'Failed to fetch billing periods: ' . $e->getMessage();
    $billingPeriods = [];
}
?>
