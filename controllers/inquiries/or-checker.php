<?php
// O.R. Checker Controller — OR sequence verification for accounting
require_once __DIR__ . '/../../core/Database.php';

$error = '';

try {
    $pdo = Database::getInstance()->getConnection();

    // Handle AJAX
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');

        $action = $_POST['action'] ?? '';

        if ($action === 'check_or') {
            $dateFrom  = trim($_POST['date_from'] ?? '');
            $dateTo    = trim($_POST['date_to'] ?? '');
            $orFrom    = trim($_POST['or_from'] ?? '');
            $orTo      = trim($_POST['or_to'] ?? '');
            $payMethod = trim($_POST['payment_method'] ?? '');

            if (empty($dateFrom) && empty($dateTo) && empty($orFrom) && empty($orTo)) {
                echo json_encode(['success' => false, 'message' => 'Please enter a date range or OR number range.']);
                exit;
            }

            $where  = ['1=1'];
            $params = [];

            if ($dateFrom !== '') {
                $where[] = 'p.payment_date >= ?';
                $params[] = $dateFrom;
            }
            if ($dateTo !== '') {
                $where[] = 'p.payment_date <= ?';
                $params[] = $dateTo;
            }
            if ($orFrom !== '') {
                $where[] = 'p.or_number >= ?';
                $params[] = $orFrom;
            }
            if ($orTo !== '') {
                $where[] = 'p.or_number <= ?';
                $params[] = $orTo;
            }
            if ($payMethod !== '') {
                $where[] = 'p.payment_method = ?';
                $params[] = $payMethod;
            }

            $whereClause = implode(' AND ', $where);

            $stmt = $pdo->prepare("
                SELECT p.id, p.or_number, p.payment_date, p.payment_amount,
                       p.payment_method, p.status AS payment_status,
                       p.discount_type, p.discount_amount, p.penalty_amount,
                       p.processed_by, p.payment_notes,
                       b.bill_number, b.billing_period,
                       c.cic, CONCAT(c.lastname, ', ', c.firstname) AS customer_name,
                       c.village_code,
                       COALESCE(v.village_name, c.village_code) AS village_name,
                       pm.payment_name
                FROM payments p
                JOIN bills b ON p.bill_id = b.id
                JOIN customers c ON b.customer_id = c.id
                LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                LEFT JOIN payment_particulars pm ON p.payment_method = pm.payment_code
                WHERE $whereClause
                ORDER BY p.or_number ASC
            ");
            $stmt->execute($params);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Stats
            $total     = count($records);
            $valid     = count(array_filter($records, fn($r) => $r['payment_status'] !== 'cancelled'));
            $cancelled = $total - $valid;
            $totalAmt  = array_sum(array_filter(array_column($records, 'payment_amount'), fn($a, $i) => $records[$i]['payment_status'] !== 'cancelled', ARRAY_FILTER_USE_BOTH));

            // Gap detection — extract numeric suffix from OR numbers (format: YYYY-MM-NNNNNN)
            $gaps = [];
            if ($total > 1) {
                $suffixes = [];
                $orByNum  = [];
                foreach ($records as $r) {
                    $parts = explode('-', $r['or_number']);
                    if (count($parts) >= 3) {
                        $numStr = end($parts);
                        if (ctype_digit($numStr)) {
                            $n = (int)$numStr;
                            $prefix = implode('-', array_slice($parts, 0, count($parts) - 1));
                            $suffixes[$prefix][] = $n;
                            $orByNum[$prefix][$n] = $r['or_number'];
                        }
                    }
                }
                foreach ($suffixes as $prefix => $nums) {
                    sort($nums);
                    $minN = min($nums);
                    $maxN = max($nums);
                    // Only flag gaps if the range is reasonable (≤ 10,000 to avoid huge loops)
                    if (($maxN - $minN) <= 10000) {
                        for ($n = $minN; $n <= $maxN; $n++) {
                            if (!in_array($n, $nums, true)) {
                                $gaps[] = $prefix . '-' . str_pad($n, strlen((string)$maxN), '0', STR_PAD_LEFT);
                            }
                        }
                    }
                }
            }

            echo json_encode([
                'success'   => true,
                'records'   => $records,
                'total'     => $total,
                'valid'     => $valid,
                'cancelled' => $cancelled,
                'total_amt' => $totalAmt,
                'gaps'      => $gaps
            ]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    // Page load — get payment methods for filter
    $payMethods = $pdo->query("SELECT payment_code, payment_name FROM payment_particulars WHERE is_active = 1 ORDER BY payment_name")->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    $error = $e->getMessage();
    $payMethods = [];
}
?>
