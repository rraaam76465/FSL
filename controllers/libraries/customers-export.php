<?php
// Customer Excel Export Controller
// Exports customer data to Excel format with applied filters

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

// Get filter parameters (same as list view)
$village_filter = $_GET['village_filter'] ?? '';
$status_filter = $_GET['status_filter'] ?? '';
$rate_class_filter = $_GET['rate_class_filter'] ?? '';
$senior_citizen_filter = $_GET['senior_citizen_filter'] ?? '';
$contract_status_filter = $_GET['contract_status_filter'] ?? '';
$search_filter = $_GET['search_filter'] ?? '';

// Build SQL query with filters (same logic as list controller)
$whereConditions = [];
$params = [];

if (!empty($village_filter)) {
    $whereConditions[] = "c.village_code = ?";
    $params[] = $village_filter;
}

if (!empty($status_filter)) {
    $whereConditions[] = "c.status = ?";
    $params[] = $status_filter;
}

if (!empty($rate_class_filter)) {
    $whereConditions[] = "c.rate_class = ?";
    $params[] = $rate_class_filter;
}

if (!empty($senior_citizen_filter)) {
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

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get comprehensive customer data for export
try {
    $sql = "
        SELECT 
            c.cic as 'CIC',
            c.lastname as 'Last Name',
            c.firstname as 'First Name',
            c.middlename as 'Middle Name',
            CONCAT(c.village_code, ' - ', COALESCE(v.village_name, c.village_code)) as 'Village',
            c.rate_class as 'Rate Class',
            c.contact_number as 'Phone Number',
            c.email as 'Email',
            c.status as 'Status',
            CASE 
                WHEN c.status = 'inactive' AND c.sub_status IS NOT NULL THEN CONCAT(c.status, ' (', REPLACE(c.sub_status, '_', ' '), ')')
                ELSE c.status
            END as 'Detailed Status',
            CASE WHEN c.is_senior_citizen = 1 THEN 'Yes' ELSE 'No' END as 'Senior Citizen',
            c.contract_status as 'Contract Status',
            c.contract_date as 'Contract Date',
            c.contract_signed_by as 'Contract Signed By',
            c.move_in_date as 'Move-In Date',
            c.new_service_connection_date as 'Service Connection Date',
            c.meter_serial_no as 'Meter Serial No',
            c.meter_brand as 'Meter Brand',
            c.meter_location as 'Meter Location',
            c.meter_size as 'Meter Size',
            c.initial_reading as 'Initial Reading',
            c.current_reading as 'Current Reading',
            c.reading_date as 'Last Reading Date',
            c.tin_number as 'TIN Number',
            c.installation_type as 'Installation Type',
            c.remarks as 'Remarks',
            c.created_at as 'Date Created'
        FROM customers c
        LEFT JOIN village_codes v ON c.village_code COLLATE utf8mb4_unicode_ci = v.village_code COLLATE utf8mb4_unicode_ci
        {$whereClause}
        ORDER BY c.village_code, c.lastname, c.firstname
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    // Log error and return error response
    error_log("Excel export error: " . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo "Error generating export: " . $e->getMessage();
    exit;
}

// Generate filename with timestamp and filter info
$filename = 'customer_list_' . date('Y-m-d_H-i-s');
if (!empty($village_filter)) {
    $filename .= '_' . $village_filter;
}
if (!empty($status_filter)) {
    $filename .= '_' . $status_filter;
}
$filename .= '.csv';

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, must-revalidate');

// Create file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for proper Excel encoding
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Add export metadata as comments
fputcsv($output, ['# Customer Export Report']);
fputcsv($output, ['# Generated on: ' . date('Y-m-d H:i:s')]);
fputcsv($output, ['# Total Records: ' . count($customers)]);

if (!empty($village_filter) || !empty($status_filter) || !empty($search_filter)) {
    fputcsv($output, ['# Filters Applied:']);
    if (!empty($village_filter)) fputcsv($output, ['# - Village: ' . $village_filter]);
    if (!empty($status_filter)) fputcsv($output, ['# - Status: ' . $status_filter]);
    if (!empty($rate_class_filter)) fputcsv($output, ['# - Rate Class: ' . $rate_class_filter]);
    if (!empty($senior_citizen_filter)) fputcsv($output, ['# - Senior Citizen: ' . ($senior_citizen_filter == '1' ? 'Yes' : 'No')]);
    if (!empty($contract_status_filter)) fputcsv($output, ['# - Contract Status: ' . $contract_status_filter]);
    if (!empty($search_filter)) fputcsv($output, ['# - Search: ' . $search_filter]);
}

fputcsv($output, ['# ']);

// Output column headers
if (!empty($customers)) {
    fputcsv($output, array_keys($customers[0]));
    
    // Output data rows
    foreach ($customers as $customer) {
        // Clean and format data for CSV
        $row = [];
        foreach ($customer as $value) {
            // Handle NULL values
            if ($value === null) {
                $row[] = '';
            } 
            // Format dates
            elseif (preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $value)) {
                $row[] = $value ? date('Y-m-d', strtotime($value)) : '';
            }
            // Format numbers
            elseif (is_numeric($value) && strpos($value, '.') !== false) {
                $row[] = number_format((float)$value, 3);
            }
            else {
                $row[] = $value;
            }
        }
        fputcsv($output, $row);
    }
} else {
    // No data message
    fputcsv($output, ['No customers found with the specified filters.']);
}

// Close file pointer
fclose($output);
exit;
?>