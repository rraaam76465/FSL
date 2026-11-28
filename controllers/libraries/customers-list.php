<?php
// Customer List Controller - List view with filtering and export capabilities

// Load core classes
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Auth.php';

// Initialize
$db = Database::getInstance();
$pdo = $db->getConnection();

// Initialize auth
try {
    $auth = new Auth($db);
    $auth->requirePermission('customers.view');
} catch (Exception $e) {
    header("Location: ?page=dashboard&error=access_denied");
    exit;
}

// Handle AJAX search suggestions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'search') {
    header('Content-Type: application/json');
    
    $query = $_POST['query'] ?? '';
    
    if (strlen($query) >= 2) {
        try {
            $searchTerm = "%{$query}%";
            $stmt = $pdo->prepare("
                SELECT 
                    c.cic,
                    c.lastname,
                    c.firstname,
                    c.village_code,
                    c.rate_class,
                    v.village_name
                FROM customers c
                LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
                WHERE (c.cic LIKE ? OR c.lastname LIKE ? OR c.firstname LIKE ? OR c.contact_number LIKE ?)
                ORDER BY 
                    CASE 
                        WHEN c.cic LIKE ? THEN 1
                        WHEN c.lastname LIKE ? THEN 2
                        WHEN c.firstname LIKE ? THEN 3
                        ELSE 4
                    END,
                    c.lastname, c.firstname
                LIMIT 10
            ");
            
            $stmt->execute([
                $searchTerm, $searchTerm, $searchTerm, $searchTerm,
                $searchTerm, $searchTerm, $searchTerm
            ]);
            
            $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'status' => 'success',
                'customers' => $customers
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Search error: ' . $e->getMessage()
            ]);
        }
    } else {
        echo json_encode([
            'status' => 'success',
            'customers' => []
        ]);
    }
    
    exit;
}

// Handle AJAX filter requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'filter_ajax') {
    header('Content-Type: application/json');

    try {
        $village_filter = $_POST['village_filter'] ?? '';
        $status_filter = $_POST['status_filter'] ?? '';
        $rate_class_filter = $_POST['rate_class_filter'] ?? '';
        $senior_citizen_filter = $_POST['senior_citizen_filter'] ?? '';
        $contract_status_filter = $_POST['contract_status_filter'] ?? '';
        $search_filter = $_POST['search_filter'] ?? '';
        $page_num = max(1, (int)($_POST['page_num'] ?? 1));
        $per_page = 50;
        $offset = ($page_num - 1) * $per_page;

        $hasFilter = !empty($village_filter) || !empty($status_filter) || !empty($rate_class_filter)
                  || $senior_citizen_filter !== '' || !empty($contract_status_filter) || !empty($search_filter);

        // No filter — return overall stats without loading rows
        if (!$hasFilter) {
            $st = $pdo->query("
                SELECT COUNT(*) as total_customers,
                    COALESCE(SUM(CASE WHEN connection_status='active' THEN 1 ELSE 0 END),0) as active_customers,
                    COALESCE(SUM(CASE WHEN connection_status='inactive' THEN 1 ELSE 0 END),0) as inactive_customers,
                    COALESCE(SUM(CASE WHEN is_senior_citizen=1 THEN 1 ELSE 0 END),0) as senior_citizens,
                    COALESCE(SUM(CASE WHEN contract_status='yes' THEN 1 ELSE 0 END),0) as with_contracts
                FROM customers
            ")->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'no_filter', 'stats' => $st, 'pagination' => ['total' => $st['total_customers']]]);
            exit;
        }

        $whereConditions = [];
        $params = [];

        if (!empty($village_filter)) {
            $whereConditions[] = "c.village_code = ?";
            $params[] = $village_filter;
        }
        if (!empty($status_filter)) {
            $whereConditions[] = "c.connection_status = ?";
            $params[] = $status_filter;
        }
        if (!empty($rate_class_filter)) {
            $whereConditions[] = "c.rate_class = ?";
            $params[] = $rate_class_filter;
        }
        if ($senior_citizen_filter !== '') {
            $whereConditions[] = "c.is_senior_citizen = ?";
            $params[] = (int)$senior_citizen_filter;
        }
        if (!empty($contract_status_filter)) {
            $whereConditions[] = "c.contract_status = ?";
            $params[] = $contract_status_filter;
        }
        if (!empty($search_filter)) {
            $whereConditions[] = "(c.cic LIKE ? OR c.lastname LIKE ? OR c.firstname LIKE ? OR c.contact_number LIKE ?)";
            $searchTerm = "%{$search_filter}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $whereClause = "WHERE " . implode(" AND ", $whereConditions);

        // Count total matching records
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c {$whereClause}");
        $countStmt->execute($params);
        $totalCount = (int)$countStmt->fetchColumn();
        $totalPages = (int)ceil($totalCount / $per_page);

        // Get paginated customer data
        $sql = "
            SELECT c.id, c.cic, c.lastname, c.firstname, c.middlename,
                c.village_code, c.rate_class, c.contact_number,
                c.connection_status, c.sub_status, c.contract_status,
                c.is_senior_citizen, c.current_reading, c.created_at,
                v.village_name
            FROM customers c
            LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
            {$whereClause}
            ORDER BY c.village_code, c.lastname, c.firstname
            LIMIT {$per_page} OFFSET {$offset}
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Summary stats for the filtered set (no pagination)
        $statsSQL = "
            SELECT
                COUNT(*) as total_customers,
                COALESCE(SUM(CASE WHEN connection_status = 'active' THEN 1 ELSE 0 END), 0) as active_customers,
                COALESCE(SUM(CASE WHEN connection_status = 'inactive' THEN 1 ELSE 0 END), 0) as inactive_customers,
                COALESCE(SUM(CASE WHEN is_senior_citizen = 1 THEN 1 ELSE 0 END), 0) as senior_citizens,
                COALESCE(SUM(CASE WHEN contract_status = 'yes' THEN 1 ELSE 0 END), 0) as with_contracts
            FROM customers c {$whereClause}
        ";
        $statsStmt = $pdo->prepare($statsSQL);
        $statsStmt->execute($params);
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'status' => 'success',
            'customers' => $customers,
            'stats' => $stats,
            'pagination' => [
                'total' => $totalCount,
                'per_page' => $per_page,
                'current_page' => $page_num,
                'total_pages' => $totalPages
            ]
        ]);

    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }

    exit;
}

$message = $_GET['message'] ?? '';
$error = '';

// Page load: only fetch dropdown data (villages, stats summary) — no customer rows
$customers = [];
$stats = ['total_customers' => 0, 'active_customers' => 0, 'inactive_customers' => 0, 'senior_citizens' => 0, 'with_contracts' => 0];

// Overall count summary (lightweight — no customer rows)
try {
    $statsStmt = $pdo->query("
        SELECT
            COUNT(*) as total_customers,
            COALESCE(SUM(CASE WHEN connection_status = 'active' THEN 1 ELSE 0 END), 0) as active_customers,
            COALESCE(SUM(CASE WHEN connection_status = 'inactive' THEN 1 ELSE 0 END), 0) as inactive_customers,
            COALESCE(SUM(CASE WHEN is_senior_citizen = 1 THEN 1 ELSE 0 END), 0) as senior_citizens,
            COALESCE(SUM(CASE WHEN contract_status = 'yes' THEN 1 ELSE 0 END), 0) as with_contracts
        FROM customers
    ");
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error loading statistics: " . $e->getMessage();
}

// Get village codes for filter dropdown
try {
    $villageStmt = $pdo->prepare("
        SELECT village_code, village_name
        FROM village_codes
        WHERE is_active = 1
        ORDER BY village_code
    ");
    $villageStmt->execute();
    $villageCodes = $villageStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = "Error loading villages: " . $e->getMessage();
    $villageCodes = [];
}
?>