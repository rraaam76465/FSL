<?php
// Cubic Meter Used Controller — Water consumption per period
require_once __DIR__ . '/../../core/Database.php';

$error = '';
$billingPeriods = [];
$villages = [];
$rateClasses = [];

try {
    $pdo = Database::getInstance()->getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');

        $action = $_POST['action'] ?? '';

        if ($action === 'generate_report') {
            $billingPeriod = trim($_POST['billing_period'] ?? '');
            $villageCode   = trim($_POST['village_code'] ?? '');
            $rateClass     = trim($_POST['rate_class'] ?? '');

            if (empty($billingPeriod)) {
                echo json_encode(['success' => false, 'message' => 'Please select a billing period.']);
                exit;
            }

            $where  = ["b.billing_period = ?", "b.billing_period NOT LIKE 'ST-%'", "b.status != 'cancelled'"];
            $params = [$billingPeriod];

            if ($villageCode !== '') {
                $where[] = "c.village_code = ?";
                $params[] = $villageCode;
            }
            if ($rateClass !== '') {
                $where[] = "c.rate_class = ?";
                $params[] = $rateClass;
            }

            $whereClause = implode(' AND ', $where);

            // Main query — one row per bill (one bill per customer per period)
            $stmt = $pdo->prepare("
                SELECT
                    b.id AS bill_id,
                    b.consumption, b.total_amount, b.status AS bill_status,
                    c.id AS customer_id, c.cic,
                    CONCAT(c.lastname, ', ', c.firstname) AS customer_name,
                    c.village_code, c.rate_class,
                    COALESCE(v.village_name, c.village_code) AS village_name,
                    COALESCE(r.name, c.rate_class) AS rate_class_name
                FROM bills b
                JOIN customers c ON b.customer_id = c.id
                LEFT JOIN village_codes v
                    ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                LEFT JOIN rate_classes r ON c.rate_class = r.rate_class_id
                WHERE $whereClause
                ORDER BY c.village_code, c.cic
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                echo json_encode(['success' => true, 'empty' => true, 'billing_period' => $billingPeriod]);
                exit;
            }

            $consumptions = array_map('floatval', array_column($rows, 'consumption'));
            $totalConsumption = array_sum($consumptions);
            $meterCount       = count($rows);
            $avgConsumption   = $meterCount > 0 ? $totalConsumption / $meterCount : 0;
            $minConsumption   = min($consumptions);
            $maxConsumption   = max($consumptions);
            $totalBilled      = array_sum(array_column($rows, 'total_amount'));

            // Group by village
            $byVillage = [];
            foreach ($rows as $row) {
                $vc = $row['village_code'];
                if (!isset($byVillage[$vc])) {
                    $byVillage[$vc] = [
                        'village_code' => $vc,
                        'village_name' => $row['village_name'],
                        'meter_count'  => 0,
                        'total_cu'     => 0,
                        'min_cu'       => PHP_FLOAT_MAX,
                        'max_cu'       => 0,
                        'total_billed' => 0,
                    ];
                }
                $cu = floatval($row['consumption']);
                $byVillage[$vc]['meter_count']++;
                $byVillage[$vc]['total_cu']     += $cu;
                $byVillage[$vc]['total_billed'] += floatval($row['total_amount']);
                if ($cu < $byVillage[$vc]['min_cu']) $byVillage[$vc]['min_cu'] = $cu;
                if ($cu > $byVillage[$vc]['max_cu']) $byVillage[$vc]['max_cu'] = $cu;
            }
            // Fix min_cu for villages with one meter
            foreach ($byVillage as &$vg) {
                $vg['avg_cu'] = $vg['meter_count'] > 0 ? $vg['total_cu'] / $vg['meter_count'] : 0;
                if ($vg['min_cu'] === PHP_FLOAT_MAX) $vg['min_cu'] = 0;
            }

            // Group by rate class
            $byRateClass = [];
            foreach ($rows as $row) {
                $rc = $row['rate_class'];
                if (!isset($byRateClass[$rc])) {
                    $byRateClass[$rc] = [
                        'rate_class'      => $rc,
                        'rate_class_name' => $row['rate_class_name'],
                        'meter_count'     => 0,
                        'total_cu'        => 0,
                        'total_billed'    => 0,
                    ];
                }
                $byRateClass[$rc]['meter_count']++;
                $byRateClass[$rc]['total_cu']     += floatval($row['consumption']);
                $byRateClass[$rc]['total_billed'] += floatval($row['total_amount']);
            }

            echo json_encode([
                'success'           => true,
                'empty'             => false,
                'billing_period'    => $billingPeriod,
                'meter_count'       => $meterCount,
                'total_consumption' => $totalConsumption,
                'avg_consumption'   => $avgConsumption,
                'min_consumption'   => $minConsumption,
                'max_consumption'   => $maxConsumption,
                'total_billed'      => $totalBilled,
                'by_village'        => array_values($byVillage),
                'by_rate_class'     => array_values($byRateClass),
            ]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    // Page load
    $stmt = $pdo->query("
        SELECT period_code, billing_year, billing_month
        FROM billing_periods
        ORDER BY billing_year DESC, billing_month DESC
    ");
    $billingPeriods = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("SELECT village_code, village_name FROM village_codes ORDER BY village_name");
    $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("SELECT rate_class_id, name FROM rate_classes WHERE is_active = 1 ORDER BY name");
    $rateClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    $error = $e->getMessage();
}
?>
