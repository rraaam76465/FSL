<?php
// Job Orders Controller
require_once __DIR__ . '/../../core/Database.php';

$pdo = Database::getInstance()->getConnection();

// Auto-migration: create job_orders table
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `job_orders` (
        `id`               INT AUTO_INCREMENT PRIMARY KEY,
        `jo_number`        VARCHAR(20) NOT NULL UNIQUE,
        `customer_id`      INT NULL,
        `job_type`         VARCHAR(50) NOT NULL,
        `description`      TEXT NULL,
        `priority`         ENUM('normal','urgent') NOT NULL DEFAULT 'normal',
        `status`           ENUM('open','in_progress','completed','closed','cancelled') NOT NULL DEFAULT 'open',
        `assigned_to`      INT NULL,
        `requested_by`     INT NOT NULL,
        `scheduled_date`   DATE NULL,
        `completed_date`   DATE NULL,
        `completion_notes` TEXT NULL,
        `location_notes`   VARCHAR(500) NULL,
        `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}

// Job type labels (used in view too)
$jobTypes = [
    'meter_installation' => 'Meter Installation',
    'meter_replacement'  => 'Meter Replacement',
    'meter_relocation'   => 'Meter Relocation',
    'leak_repair'        => 'Leak Repair',
    'pressure_issue'     => 'Pressure Issue',
    'line_extension'     => 'Line Extension',
    'disconnection_fw'   => 'Disconnection (Field)',
    'reconnection_fw'    => 'Reconnection (Field)',
    'others'             => 'Others',
];

// Role flags for view
$joUserRole = $_SESSION['role'] ?? '';
$joIsAdmin  = in_array($joUserRole, ['admin', 'system_admin', 'manager', 'office_manager']);
$joIsReader = in_array($joUserRole, ['technician', 'reader', 'meter_reader']);
$joUserId   = (int)($_SESSION['user_id'] ?? 0);

// Users list for assign dropdowns (page load)
$joUsers = [];
try {
    $stmt = $pdo->query("SELECT id, full_name, role FROM users WHERE is_active = 1 ORDER BY full_name");
    $joUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Handle AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {

            case 'load_job_orders':
                $status    = $_POST['status'] ?? '';
                $job_type  = $_POST['job_type'] ?? '';
                $assigned  = $_POST['assigned_to'] ?? '';
                $search    = trim($_POST['search'] ?? '');
                $date_from = $_POST['date_from'] ?? '';
                $date_to   = $_POST['date_to'] ?? '';

                $where  = ['1=1'];
                $params = [];

                // Readers only see their assigned JOs
                if ($joIsReader && !$joIsAdmin) {
                    $where[]  = 'jo.assigned_to = ?';
                    $params[] = $joUserId;
                }

                if ($status)   { $where[] = 'jo.status = ?';    $params[] = $status; }
                if ($job_type) { $where[] = 'jo.job_type = ?';  $params[] = $job_type; }
                if ($assigned) { $where[] = 'jo.assigned_to = ?'; $params[] = $assigned; }
                if ($search) {
                    $where[] = '(jo.jo_number LIKE ? OR c.cic LIKE ? OR c.lastname LIKE ? OR c.firstname LIKE ?)';
                    $like = '%' . $search . '%';
                    array_push($params, $like, $like, $like, $like);
                }
                if ($date_from) { $where[] = 'DATE(jo.created_at) >= ?'; $params[] = $date_from; }
                if ($date_to)   { $where[] = 'DATE(jo.created_at) <= ?'; $params[] = $date_to; }

                $sql = "SELECT jo.*,
                            c.cic,
                            CONCAT(c.lastname, ', ', c.firstname) AS customer_name,
                            u_a.full_name AS assigned_name,
                            u_r.full_name AS requested_name
                        FROM job_orders jo
                        LEFT JOIN customers c    ON jo.customer_id = c.id
                        LEFT JOIN users u_a      ON jo.assigned_to = u_a.id
                        LEFT JOIN users u_r      ON jo.requested_by = u_r.id
                        WHERE " . implode(' AND ', $where) . "
                        ORDER BY
                            FIELD(jo.priority, 'urgent', 'normal'),
                            FIELD(jo.status, 'open', 'in_progress', 'completed', 'closed', 'cancelled'),
                            jo.scheduled_date ASC,
                            jo.created_at DESC";

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Stats — scope to assigned JOs for readers
                $statsWhere = $joIsReader && !$joIsAdmin
                    ? "WHERE assigned_to = " . $joUserId
                    : "";
                $stats = $pdo->query("SELECT
                        SUM(status = 'open') AS open_count,
                        SUM(status = 'in_progress') AS in_progress_count,
                        SUM(status = 'completed') AS completed_count,
                        SUM(priority = 'urgent' AND status NOT IN ('closed','cancelled')) AS urgent_count
                    FROM job_orders $statsWhere")->fetch(PDO::FETCH_ASSOC);

                echo json_encode(['status' => 'ok', 'rows' => $rows, 'stats' => $stats]);
                break;

            case 'search_customers':
                if (!$joIsAdmin) { echo json_encode(['status' => 'error', 'message' => 'Unauthorized']); break; }
                $q = trim($_POST['q'] ?? '');
                if (strlen($q) < 2) { echo json_encode(['status' => 'ok', 'results' => []]); break; }
                $stmt = $pdo->prepare(
                    "SELECT id, cic, lastname, firstname, block_lot, village_code
                     FROM customers
                     WHERE is_active = 1
                       AND (cic LIKE ? OR lastname LIKE ? OR firstname LIKE ?
                            OR CONCAT(lastname, ' ', firstname) LIKE ?
                            OR CONCAT(firstname, ' ', lastname) LIKE ?)
                     ORDER BY lastname, firstname LIMIT 10"
                );
                $like = '%' . $q . '%';
                $stmt->execute([$like, $like, $like, $like, $like]);
                echo json_encode(['status' => 'ok', 'results' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
                break;

            case 'create_job_order':
                if (!$joIsAdmin) { echo json_encode(['status' => 'error', 'message' => 'Unauthorized']); break; }

                $job_type    = trim($_POST['job_type'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $priority    = in_array($_POST['priority'] ?? '', ['normal','urgent']) ? $_POST['priority'] : 'normal';
                $assigned    = intval($_POST['assigned_to'] ?? 0) ?: null;
                $scheduled   = $_POST['scheduled_date'] ?? '';
                $customer_id = intval($_POST['customer_id'] ?? 0) ?: null;
                $location    = trim($_POST['location_notes'] ?? '');

                if (!$job_type) {
                    echo json_encode(['status' => 'error', 'message' => 'Job type is required.']);
                    break;
                }

                // Generate JO number: JO-YYYY-NNNNN
                $year      = date('Y');
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM job_orders WHERE YEAR(created_at) = ?");
                $countStmt->execute([$year]);
                $jo_number = 'JO-' . $year . '-' . str_pad($countStmt->fetchColumn() + 1, 5, '0', STR_PAD_LEFT);

                $pdo->prepare(
                    "INSERT INTO job_orders
                        (jo_number, customer_id, job_type, description, priority, status,
                         assigned_to, requested_by, scheduled_date, location_notes)
                     VALUES (?, ?, ?, ?, ?, 'open', ?, ?, ?, ?)"
                )->execute([
                    $jo_number, $customer_id, $job_type, $description ?: null, $priority,
                    $assigned, $joUserId, $scheduled ?: null, $location ?: null
                ]);

                $newId = $pdo->lastInsertId();

                try {
                    $pdo->prepare(
                        "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, created_at)
                         VALUES (?, 'created', 'job_order', ?, ?, NOW())"
                    )->execute([$joUserId, $newId, "Created job order $jo_number"]);
                } catch (Exception $e) {}

                echo json_encode(['status' => 'ok', 'message' => "Job order $jo_number created.", 'jo_number' => $jo_number]);
                break;

            case 'update_status':
                $jo_id     = intval($_POST['jo_id'] ?? 0);
                $newStatus = $_POST['new_status'] ?? '';
                $notes     = trim($_POST['completion_notes'] ?? '');

                $jo = $pdo->prepare("SELECT * FROM job_orders WHERE id = ?");
                $jo->execute([$jo_id]);
                $jo = $jo->fetch(PDO::FETCH_ASSOC);

                if (!$jo) { echo json_encode(['status' => 'error', 'message' => 'Job order not found.']); break; }

                // Readers: only their JOs, only allowed transitions
                if (!$joIsAdmin) {
                    if ((int)$jo['assigned_to'] !== $joUserId) {
                        echo json_encode(['status' => 'error', 'message' => 'You can only update your own assigned job orders.']); break;
                    }
                    $allowed = ['open' => 'in_progress', 'in_progress' => 'completed'];
                    if (!isset($allowed[$jo['status']]) || $allowed[$jo['status']] !== $newStatus) {
                        echo json_encode(['status' => 'error', 'message' => 'Invalid status transition.']); break;
                    }
                } else {
                    // Admin: cannot re-open closed/cancelled
                    if (in_array($jo['status'], ['closed', 'cancelled'])) {
                        echo json_encode(['status' => 'error', 'message' => 'Closed or cancelled job orders cannot be changed.']); break;
                    }
                }

                $set    = ['status = ?', 'updated_at = NOW()'];
                $params = [$newStatus];

                if ($newStatus === 'completed') {
                    $set[] = 'completed_date = CURDATE()';
                    if ($notes) { $set[] = 'completion_notes = ?'; $params[] = $notes; }
                }

                $params[] = $jo_id;
                $pdo->prepare("UPDATE job_orders SET " . implode(', ', $set) . " WHERE id = ?")
                    ->execute($params);

                try {
                    $pdo->prepare(
                        "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, created_at)
                         VALUES (?, ?, 'job_order', ?, ?, NOW())"
                    )->execute([$joUserId, $newStatus, $jo_id, "Status → $newStatus for {$jo['jo_number']}"]);
                } catch (Exception $e) {}

                echo json_encode(['status' => 'ok', 'message' => 'Job order updated successfully.']);
                break;

            case 'assign_job_order':
                if (!$joIsAdmin) { echo json_encode(['status' => 'error', 'message' => 'Unauthorized']); break; }
                $jo_id     = intval($_POST['jo_id'] ?? 0);
                $assigned  = intval($_POST['assigned_to'] ?? 0) ?: null;
                $scheduled = $_POST['scheduled_date'] ?? '';

                $pdo->prepare(
                    "UPDATE job_orders SET assigned_to = ?, scheduled_date = ?, updated_at = NOW() WHERE id = ?"
                )->execute([$assigned, $scheduled ?: null, $jo_id]);

                echo json_encode(['status' => 'ok', 'message' => 'Assignment updated.']);
                break;

            default:
                echo json_encode(['status' => 'error', 'message' => 'Unknown action.']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
