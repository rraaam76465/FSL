<?php
/*
 * 🚨 FUTURE AGENTS: READ CLAUDE.md FIRST
 * All project documentation, architecture, and rules are in CLAUDE.md
 */

// Main Entry Point - CIC-Based Water Billing System
error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Asia/Manila');

// Load core classes
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/CICGenerator.php';

// Initialize database and auth
try {
    $db = Database::getInstance();
    $auth = new Auth($db);
} catch (Exception $e) {
    error_log("System initialization failed: " . $e->getMessage());
    die("System unavailable. Please try again later.");
}

function redirect($query) {
    header("Location: {$query}");
    exit;
}

// Simple routing
$page = $_GET['page'] ?? 'dashboard';
$error = '';

// Handle logout BEFORE any output
if ($page === 'logout') {
    $auth->logout();
    redirect('?page=login');
}

// Handle login processing BEFORE any output
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            if ($auth->login($username, $password)) {
                try {
                    $pdo = Database::getInstance()->getConnection();
                    $pdo->prepare("
                        INSERT INTO activity_logs (user_id, username, action, entity_type, entity_id, description, ip_address, created_at)
                        VALUES (?, ?, 'login', 'user', ?, ?, ?, NOW())
                    ")->execute([
                        $_SESSION['user_id'],
                        $_SESSION['username'],
                        $_SESSION['user_id'],
                        'Logged in: ' . ($_SESSION['full_name'] ?? $username),
                        $_SERVER['REMOTE_ADDR'] ?? null
                    ]);
                } catch (Exception $logEx) {}
                redirect('?page=dashboard');
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (Exception $e) {
            $error = 'Login failed. Please try again.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}

// Check if this is an AJAX request
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Authentication check (except for login page)
if ($page !== 'login' && !$auth->isAuthenticated()) {
    // For AJAX requests, return JSON error instead of redirect
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Authentication required'
        ]);
        exit;
    }
    redirect('?page=login');
}

// Get current user info for views
$currentUser = $auth->getUser();

// Handle export requests BEFORE any output
if (isset($_GET['action']) && $_GET['action'] === 'export_excel' && $page === 'customers-list') {
    require_once "controllers/libraries/customers-export.php";
    exit;
}

// Handle AJAX requests for Libraries and Transactions modules
if ($isAjax && $_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($page) {
        // Transactions modules
        case 'prepare-billing':
            include "controllers/transactions/prepare-billing.php";
            exit;
        case 'billing':
            include "controllers/transactions/billing.php";
            exit;
        case 'encoding':
            include "controllers/transactions/encoding.php";
            exit;
        case 'verification':
            include "controllers/transactions/verification.php";
            exit;
        case 'payments':
            include "controllers/transactions/payments.php";
            exit;
        case 'bank-transfers':
            include "controllers/transactions/bank-transfers.php";
            exit;
        case 'cancel-or':
            include "controllers/transactions/cancel-or.php";
            exit;
        case 'job-orders':
            include "controllers/transactions/job-orders.php";
            exit;
        case 'rate-classes':
            include "controllers/libraries/rate-classes.php";
            exit; // Important: exit after JSON response
        case 'water-tanks':
            include "controllers/libraries/water-tanks.php";
            exit;
        case 'meter-sizes':
            include "controllers/libraries/meter-sizes.php";
            exit;
        case 'developer':
            include "controllers/libraries/developer.php";
            exit;
        case 'banks':
            include "controllers/libraries/banks.php";
            exit;
        case 'villages':
            include "controllers/libraries/villages.php";
            exit;
        case 'address-description':
            include "controllers/libraries/address_formats.php";
            exit;
        case 'customers':
            include "controllers/libraries/customers.php";
            exit;
        case 'particulars':
            include "controllers/libraries/particulars.php";
            exit;
        case 'payment-particulars':
            include "controllers/libraries/payment-particulars.php";
            exit;
        case 'on-hold-causes':
            include "controllers/libraries/on-hold-causes.php";
            exit;
        case 'customers-list':
            include "controllers/libraries/customers-list.php";
            exit;
        // Utilities
        case 'user-access':
            include "controllers/utilities/user-access.php";
            exit;
        case 'log-history':
            include "controllers/utilities/log-history.php";
            exit;
        case 'theme-settings':
            include "controllers/utilities/professional-theme-settings.php";
            exit;
        // Inquiries
        case 'account-history':
            include "controllers/inquiries/account-history.php";
            exit;
        case 'on-hold-accounts':
            include "controllers/inquiries/on-hold-accounts.php";
            exit;
        case 'on-hold-bills':
            include "controllers/inquiries/on-hold-bills.php";
            exit;
        case 'or-checker':
            include "controllers/inquiries/or-checker.php";
            exit;
        case 'find-or':
            include "controllers/inquiries/find-or.php";
            exit;
        // Accounting
        case 'billings':
            include "controllers/accounting/billings.php";
            exit;
        case 'collections':
            include "controllers/accounting/collections.php";
            exit;
        // Reports
        case 'collection':
            include "controllers/reports/collection.php";
            exit;
        case 'disconnection-list':
            include "controllers/reports/disconnection-list.php";
            exit;
        case 'disconnection-letter':
            include "controllers/reports/disconnection-letter.php";
            exit;
        case 'cancelled-or':
            include "controllers/reports/cancelled-or.php";
            exit;
        case 'advance-payment':
            include "controllers/reports/advance-payment.php";
            exit;
        case 'collectables':
            include "controllers/reports/collectables.php";
            exit;
        case 'collectables-by-date':
            include "controllers/reports/collectables-by-date.php";
            exit;
        case 'cubic-meter-used':
            include "controllers/reports/cubic-meter-used.php";
            exit;
        case 'monthly-summary':
            include "controllers/reports/monthly-summary.php";
            exit;
        case 'notifications':
            header('Content-Type: application/json');
            try {
                $notifPdo    = Database::getInstance()->getConnection();
                $notifRole   = $_SESSION['role'] ?? '';
                $notifUserId = (int)($_SESSION['user_id'] ?? 0);
                $counts = ['pending_bt' => 0, 'assigned_jo' => 0];
                if (in_array($notifRole, ['accounting', 'admin', 'system_admin', 'manager', 'office_manager'])) {
                    try {
                        $s = $notifPdo->query("SELECT COUNT(*) FROM bank_transfer_submissions WHERE status = 'pending'");
                        $counts['pending_bt'] = (int)$s->fetchColumn();
                    } catch (Exception $e) {}
                }
                if ($notifUserId > 0) {
                    try {
                        $s = $notifPdo->prepare("SELECT COUNT(*) FROM job_orders WHERE assigned_to = ? AND status IN ('open','in_progress')");
                        $s->execute([$notifUserId]);
                        $counts['assigned_jo'] = (int)$s->fetchColumn();
                    } catch (Exception $e) {}
                }
                echo json_encode(['success' => true] + $counts);
            } catch (Exception $e) {
                echo json_encode(['success' => true, 'pending_bt' => 0, 'assigned_jo' => 0]);
            }
            exit;
    }
}

// Handle customer form submissions BEFORE any output
if ($page === 'customers' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once "controllers/libraries/customers.php";
    // If createCustomer returns success with redirect, exit before any output
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        $auth->requirePermission('customers.create');
        try {
            $result = createCustomer($_POST);
            if ($result['success']) {
                redirect('?page=customers&message=' . urlencode($result['message']));
            } else {
                $error = $result['message'];
            }
        } catch (Exception $e) {
            $error = "Failed to create customer: " . $e->getMessage();
            error_log($error);
        }
    }
}

include "views/layout/header.php";

switch ($page) {
    case "login":
        // Only include login view for GET requests or failed POST
        include "views/auth/login.php";
        break;
    
    // Accounts menu pages
    case "customers":
        include "controllers/libraries/customers.php";
        include "views/libraries/customers.php";
        break;
    case "customers-list":
        include "controllers/libraries/customers-list.php";
        include "views/libraries/customers-list.php";
        break;
    case "villages":
        include "controllers/libraries/villages.php";
        include "views/libraries/villages.php";
        break;
    case "address-description":
        include "controllers/libraries/address_formats.php";
        include "views/libraries/address-description.php";
        break;
    case "rate-classes":
        include "controllers/libraries/rate-classes.php";
        include "views/libraries/rate-classes.php";
        break;
    case "water-tanks":
        include "controllers/libraries/water-tanks.php";
        include "views/libraries/water-tanks.php";
        break;
    case "meter-sizes":
        include "controllers/libraries/meter-sizes.php";
        include "views/libraries/meter-sizes.php";
        break;
    case "banks":
        include "controllers/libraries/banks.php";
        include "views/libraries/banks.php";
        break;
    case "particulars":
        include "controllers/libraries/particulars.php";
        include "views/libraries/particulars.php";
        break;
    case "payment-particulars":
        include "controllers/libraries/payment-particulars.php";
        include "views/libraries/payment-particulars.php";
        break;
    case "on-hold-causes":
        include "controllers/libraries/on-hold-causes.php";
        include "views/libraries/on-hold-causes.php";
        break;
    case "developer":
        include "controllers/libraries/developer.php";
        include "views/libraries/developer.php";
        break;
    
    // Transactions submenu pages
    case "prepare-billing":
        include "controllers/transactions/prepare-billing.php";
        include "views/transactions/prepare-billing.php";
        break;
    case "billing":
        include "controllers/transactions/billing.php";
        include "views/transactions/billing.php";
        break;
    case "encoding":
        include "controllers/transactions/encoding.php";
        include "views/transactions/encoding.php";
        break;
    case "verification":
        include "controllers/transactions/verification.php";
        include "views/transactions/verification.php";
        break;
    case "payments":
        include "controllers/transactions/payments.php";
        include "views/transactions/payments.php";
        break;
    case "bank-transfers":
        include "controllers/transactions/bank-transfers.php";
        include "views/transactions/bank-transfers.php";
        break;
    case "cancel-or":
        include "controllers/transactions/cancel-or.php";
        include "views/transactions/cancel-or.php";
        break;
    case "update-or":
        include "controllers/transactions/update-or.php";
        include "views/transactions/update-or.php";
        break;
    case "job-orders":
        include "controllers/transactions/job-orders.php";
        include "views/transactions/job-orders.php";
        break;

    // Inquiries submenu pages
    case "account-history":
        include "controllers/inquiries/account-history.php";
        include "views/inquiries/account-history.php";
        break;
    case "on-hold-accounts":
        include "controllers/inquiries/on-hold-accounts.php";
        include "views/inquiries/on-hold-accounts.php";
        break;
    case "on-hold-bills":
        include "controllers/inquiries/on-hold-bills.php";
        include "views/inquiries/on-hold-bills.php";
        break;
    case "find-or":
        include "controllers/inquiries/find-or.php";
        include "views/inquiries/find-or.php";
        break;
    case "or-checker":
        include "controllers/inquiries/or-checker.php";
        include "views/inquiries/or-checker.php";
        break;
    
    // Reports submenu pages
    case "cancelled-or":
        include "controllers/reports/cancelled-or.php";
        include "views/reports/cancelled-or.php";
        break;
    case "disconnection-list":
        include "controllers/reports/disconnection-list.php";
        include "views/reports/disconnection-list.php";
        break;
    case "disconnection-letter":
        include "controllers/reports/disconnection-letter.php";
        include "views/reports/disconnection-letter.php";
        break;
    case "collection":
        include "controllers/reports/collection.php";
        include "views/reports/collection.php";
        break;
    case "collectables":
        include "controllers/reports/collectables.php";
        include "views/reports/collectables.php";
        break;
    case "collectables-by-date":
        include "controllers/reports/collectables-by-date.php";
        include "views/reports/collectables-by-date.php";
        break;
    case "advance-payment":
        include "controllers/reports/advance-payment.php";
        include "views/reports/advance-payment.php";
        break;
    case "cubic-meter-used":
        include "controllers/reports/cubic-meter-used.php";
        include "views/reports/cubic-meter-used.php";
        break;
    case "monthly-summary":
        include "controllers/reports/monthly-summary.php";
        include "views/reports/monthly-summary.php";
        break;
    
    // Accounting pages
    case "billings":
        include "controllers/accounting/billings.php";
        include "views/accounting/billings.php";
        break;
    case "collections":
        include "controllers/accounting/collections.php";
        include "views/accounting/collections.php";
        break;

    // Utilities submenu pages
    case "user-access":
        include "controllers/utilities/user-access.php";
        include "views/utilities/user-access.php";
        break;
    case "log-history":
        include "controllers/utilities/log-history.php";
        include "views/utilities/log-history.php";
        break;
    case "theme-settings":
        include "controllers/utilities/professional-theme-settings.php";
        include "views/utilities/professional-theme-settings.php";
        break;
    
    default:
        include "views/dashboard/index.php";
}

if ($page !== 'login') {
    include "views/layout/footer.php";
}
?>