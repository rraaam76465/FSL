<?php
$userRole = $currentUser['role'] ?? 'cashier';

// Normalize legacy role aliases
if (in_array($userRole, ['office_manager'])) $userRole = 'manager';
if (in_array($userRole, ['reader', 'meter_reader'])) $userRole = 'encoder';
if ($userRole === 'system_admin') $userRole = 'admin';

$isAdmin      = in_array($userRole, ['admin', 'manager']);
$isBilling    = $userRole === 'billing';
$isEncoder    = $userRole === 'encoder';
$isCashier    = $userRole === 'cashier';
$isTechnician = $userRole === 'technician';
$isAccounting = $userRole === 'accounting';

$dashUserId = (int)($_SESSION['user_id'] ?? 0);

// Pending notification counts (for action panel)
$dashPendingBt  = 0;
$dashAssignedJo = 0;

// Role-specific stats
$stats = [];

try {
    $pdo = Database::getInstance()->getConnection();
    $today      = date('Y-m-d');
    $monthStart = date('Y-m-01');

    // Pending BT count — accounting + admin roles
    if ($isAdmin || $isAccounting) {
        try {
            $s = $pdo->query("SELECT COUNT(*) FROM bank_transfer_submissions WHERE status = 'pending'");
            $dashPendingBt = (int)$s->fetchColumn();
        } catch (Exception $e) {}
    }

    // Assigned JO count — any user with job orders assigned
    if ($dashUserId > 0 && !$isAccounting) {
        try {
            $s = $pdo->prepare("SELECT COUNT(*) FROM job_orders WHERE assigned_to = ? AND status IN ('open','in_progress')");
            $s->execute([$dashUserId]);
            $dashAssignedJo = (int)$s->fetchColumn();
        } catch (Exception $e) {}
    }

    // --- Per-role stat queries ---

    if ($isAdmin) {
        try {
            $s = $pdo->query("SELECT COUNT(*) FROM customers WHERE connection_status IN ('active','on_hold')");
            $stats['customers'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['customers'] = 0; }

        try {
            $s = $pdo->query("SELECT COUNT(*) FROM bills WHERE status IN ('unpaid','overdue')");
            $stats['unpaid_bills'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['unpaid_bills'] = 0; }

        try {
            $s = $pdo->prepare("SELECT COALESCE(SUM(payment_amount),0) FROM payments WHERE status != 'cancelled' AND payment_date = ?");
            $s->execute([$today]);
            $stats['today_collected'] = (float)$s->fetchColumn();
        } catch (Exception $e) { $stats['today_collected'] = 0; }

        try {
            $s = $pdo->query("SELECT COUNT(*) FROM job_orders WHERE status IN ('open','in_progress')");
            $stats['open_jos'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['open_jos'] = 0; }
    }

    if ($isBilling) {
        try {
            $s = $pdo->query("SELECT COUNT(*) FROM meter_readings WHERE status = 'pending' OR status IS NULL OR status = ''");
            $stats['pending_verify'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['pending_verify'] = 0; }

        try {
            $s = $pdo->query("SELECT COUNT(*) FROM bills WHERE status IN ('unpaid','overdue') AND billing_period NOT LIKE 'ST-%'");
            $stats['unpaid_bills'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['unpaid_bills'] = 0; }

        try {
            $s = $pdo->query("SELECT COUNT(*) FROM bank_transfer_submissions WHERE status = 'pending'");
            $stats['pending_bt'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['pending_bt'] = 0; }

        try {
            $s = $pdo->query("SELECT COUNT(*) FROM customers WHERE connection_status = 'disconnected'");
            $stats['disconnected'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['disconnected'] = 0; }
    }

    if ($isEncoder) {
        try {
            // Latest active billing period
            $s = $pdo->query("SELECT id, period_name FROM billing_periods WHERE status = 'active' ORDER BY created_at DESC LIMIT 1");
            $activePeriod = $s->fetch(PDO::FETCH_ASSOC);
            if ($activePeriod) {
                $stats['period_name'] = $activePeriod['period_name'];
                $s = $pdo->prepare("SELECT COUNT(*) FROM prepared_customers WHERE billing_period_id = ?");
                $s->execute([$activePeriod['id']]);
                $stats['assigned_routes'] = (int)$s->fetchColumn();

                $s = $pdo->prepare("SELECT COUNT(DISTINCT mr.prepared_customer_id) FROM meter_readings mr JOIN prepared_customers pc ON mr.prepared_customer_id = pc.id WHERE pc.billing_period_id = ?");
                $s->execute([$activePeriod['id']]);
                $stats['readings_done'] = (int)$s->fetchColumn();
            } else {
                $stats['period_name'] = null;
                $stats['assigned_routes'] = 0;
                $stats['readings_done'] = 0;
            }
        } catch (Exception $e) {
            $stats['period_name'] = null;
            $stats['assigned_routes'] = 0;
            $stats['readings_done'] = 0;
        }
    }

    if ($isCashier) {
        try {
            $s = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(payment_amount),0) FROM payments WHERE status != 'cancelled' AND payment_date = ?");
            $s->execute([$today]);
            $row = $s->fetch(PDO::FETCH_NUM);
            $stats['today_count']     = (int)$row[0];
            $stats['today_collected'] = (float)$row[1];
        } catch (Exception $e) {
            $stats['today_count']     = 0;
            $stats['today_collected'] = 0;
        }

        try {
            $s = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE status = 'cancelled' AND DATE(created_at) = ?");
            $s->execute([$today]);
            $stats['cancelled_today'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['cancelled_today'] = 0; }

        try {
            $s = $pdo->query("SELECT COUNT(*) FROM bills WHERE status = 'unpaid'");
            $stats['unpaid_bills'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['unpaid_bills'] = 0; }
    }

    if ($isTechnician) {
        try {
            $s = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM job_orders WHERE assigned_to = ? GROUP BY status");
            $s->execute([$dashUserId]);
            $joRows = $s->fetchAll(PDO::FETCH_ASSOC);
            $stats['jo_open']       = 0;
            $stats['jo_inprogress'] = 0;
            $stats['jo_completed']  = 0;
            foreach ($joRows as $row) {
                if ($row['status'] === 'open')        $stats['jo_open']       = (int)$row['cnt'];
                if ($row['status'] === 'in_progress') $stats['jo_inprogress'] = (int)$row['cnt'];
                if ($row['status'] === 'completed')   $stats['jo_completed']  = (int)$row['cnt'];
            }
        } catch (Exception $e) {
            $stats['jo_open'] = $stats['jo_inprogress'] = $stats['jo_completed'] = 0;
        }
    }

    if ($isAccounting) {
        try {
            $s = $pdo->prepare("SELECT COALESCE(SUM(payment_amount),0) FROM payments WHERE status != 'cancelled' AND payment_date BETWEEN ? AND ?");
            $s->execute([$monthStart, $today]);
            $stats['monthly_collected'] = (float)$s->fetchColumn();
        } catch (Exception $e) { $stats['monthly_collected'] = 0; }

        try {
            $s = $pdo->prepare("SELECT COALESCE(SUM(payment_amount),0) FROM payments WHERE status != 'cancelled' AND payment_date = ?");
            $s->execute([$today]);
            $stats['today_collected'] = (float)$s->fetchColumn();
        } catch (Exception $e) { $stats['today_collected'] = 0; }

        try {
            $s = $pdo->query("SELECT COUNT(*) FROM bills WHERE status = 'unpaid'");
            $stats['unpaid_bills'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['unpaid_bills'] = 0; }

        try {
            $s = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE status = 'cancelled' AND created_at >= ?");
            $s->execute([$monthStart]);
            $stats['cancelled_or'] = (int)$s->fetchColumn();
        } catch (Exception $e) { $stats['cancelled_or'] = 0; }
    }

} catch (Exception $e) {}
?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Welcome back, <?= htmlspecialchars($currentUser['full_name'] ?? $currentUser['username'] ?? 'User') ?>!</h1>
    <p class="dashboard-subtitle">
        <?php
        $subtitles = [
            'admin'       => "System overview — all modules and users are under your control.",
            'manager'     => "Operational overview — full access to all modules.",
            'billing'     => "Billing dashboard — manage billing cycles, verification, and bank transfers.",
            'encoder'     => "Encoding station — enter meter readings for the active billing period.",
            'cashier'     => "Collection window — process payments and manage receipts.",
            'technician'  => "Field dashboard — view and update your assigned job orders.",
            'accounting'  => "Financial overview for today.",
        ];
        echo $subtitles[$userRole] ?? "Here's what's happening with your water management system today.";
        ?>
    </p>
</div>

<?php if ($dashPendingBt > 0 || $dashAssignedJo > 0): ?>
<div class="dash-notif-panel">
    <?php if ($dashPendingBt > 0): ?>
    <a href="?page=bank-transfers" class="dash-notif-card dash-notif-warning">
        <i class="bi bi-bank"></i>
        <div>
            <strong><?= $dashPendingBt ?> Pending Bank Transfer<?= $dashPendingBt !== 1 ? 's' : '' ?></strong>
            <span>Awaiting accounting verification — click to review</span>
        </div>
        <i class="bi bi-chevron-right"></i>
    </a>
    <?php endif; ?>
    <?php if ($dashAssignedJo > 0): ?>
    <a href="?page=job-orders" class="dash-notif-card dash-notif-info">
        <i class="bi bi-tools"></i>
        <div>
            <strong><?= $dashAssignedJo ?> Job Order<?= $dashAssignedJo !== 1 ? 's' : '' ?> Assigned to You</strong>
            <span>Open or in progress — action required</span>
        </div>
        <i class="bi bi-chevron-right"></i>
    </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php /* ── ADMIN / MANAGER ── */ if ($isAdmin): ?>

<div class="quick-actions">
    <a href="?page=customers" class="action-card">
        <div class="action-icon"><i class="bi bi-people"></i></div>
        <div class="action-title">Customers</div>
        <div class="action-desc">Search, add, and manage customer accounts</div>
    </a>
    <a href="?page=billing" class="action-card">
        <div class="action-icon"><i class="bi bi-receipt"></i></div>
        <div class="action-title">Billing</div>
        <div class="action-desc">Generate bills and manage billing cycles</div>
    </a>
    <a href="?page=payments" class="action-card">
        <div class="action-icon"><i class="bi bi-cash-stack"></i></div>
        <div class="action-title">Payments</div>
        <div class="action-desc">Process and record customer payments</div>
    </a>
    <a href="?page=job-orders" class="action-card">
        <div class="action-icon"><i class="bi bi-tools"></i></div>
        <div class="action-title">Job Orders</div>
        <div class="action-desc">Assign and track field service requests</div>
    </a>
    <a href="?page=collection" class="action-card">
        <div class="action-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
        <div class="action-title">Reports</div>
        <div class="action-desc">Collections, billing summaries, and analytics</div>
    </a>
    <a href="?page=user-access" class="action-card">
        <div class="action-icon"><i class="bi bi-shield-lock"></i></div>
        <div class="action-title">User Access</div>
        <div class="action-desc">Manage user accounts and roles</div>
    </a>
</div>

<div class="stats-grid" style="margin-top:1.5rem;">
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['customers'] ?? 0) ?></div>
        <div class="stat-label">Active Customers</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['unpaid_bills'] ?? 0) ?></div>
        <div class="stat-label">Unpaid Bills</div>
    </div>
    <div class="stat-card">
        <div class="stat-number">₱<?= number_format($stats['today_collected'] ?? 0, 2) ?></div>
        <div class="stat-label">Today's Collections</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['open_jos'] ?? 0) ?></div>
        <div class="stat-label">Open Job Orders</div>
    </div>
</div>

<?php /* ── BILLING ── */ elseif ($isBilling): ?>

<div class="quick-actions">
    <a href="?page=prepare-billing" class="action-card">
        <div class="action-icon"><i class="bi bi-calendar-plus"></i></div>
        <div class="action-title">Prepare Billing</div>
        <div class="action-desc">Set up a new billing period and route list</div>
    </a>
    <a href="?page=verification" class="action-card">
        <div class="action-icon"><i class="bi bi-check2-circle"></i></div>
        <div class="action-title">Verification</div>
        <div class="action-desc">Review and verify submitted meter readings</div>
    </a>
    <a href="?page=billing" class="action-card">
        <div class="action-icon"><i class="bi bi-receipt"></i></div>
        <div class="action-title">Bill Generation</div>
        <div class="action-desc">Generate SOAs for verified readings</div>
    </a>
    <a href="?page=bank-transfers" class="action-card">
        <div class="action-icon"><i class="bi bi-bank"></i></div>
        <div class="action-title">Bank Transfers</div>
        <div class="action-desc">Submit online payment receipts for verification</div>
    </a>
    <a href="?page=disconnection-list" class="action-card">
        <div class="action-icon"><i class="bi bi-plug"></i></div>
        <div class="action-title">Disconnection List</div>
        <div class="action-desc">View overdue accounts eligible for disconnection</div>
    </a>
    <a href="?page=collection" class="action-card">
        <div class="action-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
        <div class="action-title">Reports</div>
        <div class="action-desc">Collections, billing summaries, and analytics</div>
    </a>
</div>

<div class="stats-grid" style="margin-top:1.5rem;">
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['pending_verify'] ?? 0) ?></div>
        <div class="stat-label">Readings to Verify</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['unpaid_bills'] ?? 0) ?></div>
        <div class="stat-label">Unpaid Bills</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['pending_bt'] ?? 0) ?></div>
        <div class="stat-label">Pending Bank Transfers</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['disconnected'] ?? 0) ?></div>
        <div class="stat-label">Disconnected Accounts</div>
    </div>
</div>

<?php /* ── ENCODER ── */ elseif ($isEncoder): ?>

<div class="quick-actions">
    <a href="?page=prepare-billing" class="action-card">
        <div class="action-icon"><i class="bi bi-map"></i></div>
        <div class="action-title">View Route List</div>
        <div class="action-desc">See assigned customers for the active billing period</div>
    </a>
    <a href="?page=encoding" class="action-card">
        <div class="action-icon"><i class="bi bi-pencil-square"></i></div>
        <div class="action-title">Enter Readings</div>
        <div class="action-desc">Submit meter readings for the current billing period</div>
    </a>
    <a href="?page=account-history" class="action-card">
        <div class="action-icon"><i class="bi bi-search"></i></div>
        <div class="action-title">Account Lookup</div>
        <div class="action-desc">Search customer billing and payment history</div>
    </a>
</div>

<?php if (!empty($stats['period_name'])): ?>
<div class="stats-grid" style="margin-top:1.5rem; grid-template-columns: repeat(3, 1fr);">
    <div class="stat-card" style="grid-column:1/-1;text-align:center;padding-bottom:4px;">
        <div class="stat-label" style="font-size:11px;margin-bottom:4px;">Active Billing Period</div>
        <div style="font-weight:600;font-size:1rem;"><?= htmlspecialchars($stats['period_name']) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['assigned_routes'] ?? 0) ?></div>
        <div class="stat-label">Customers in Route</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['readings_done'] ?? 0) ?></div>
        <div class="stat-label">Readings Entered</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format(($stats['assigned_routes'] ?? 0) - ($stats['readings_done'] ?? 0)) ?></div>
        <div class="stat-label">Remaining</div>
    </div>
</div>
<?php else: ?>
<div class="empty-state" style="margin-top:1.5rem;">
    <i class="bi bi-calendar-x"></i>
    <p>No active billing period. Check back when billing preparation has started.</p>
</div>
<?php endif; ?>

<?php /* ── CASHIER ── */ elseif ($isCashier): ?>

<div class="quick-actions">
    <a href="?page=payments" class="action-card">
        <div class="action-icon"><i class="bi bi-cash-stack"></i></div>
        <div class="action-title">Process Payment</div>
        <div class="action-desc">Accept regular bill payments and walk-in service charges</div>
    </a>
    <a href="?page=cancel-or" class="action-card">
        <div class="action-icon"><i class="bi bi-x-circle"></i></div>
        <div class="action-title">Cancel O.R.</div>
        <div class="action-desc">Void a payment receipt with audit trail</div>
    </a>
    <a href="?page=account-history" class="action-card">
        <div class="action-icon"><i class="bi bi-search"></i></div>
        <div class="action-title">Account History</div>
        <div class="action-desc">Look up a customer's billing and payment records</div>
    </a>
    <a href="?page=find-or" class="action-card">
        <div class="action-icon"><i class="bi bi-receipt"></i></div>
        <div class="action-title">Find O.R.</div>
        <div class="action-desc">Search for a specific official receipt</div>
    </a>
</div>

<div class="stats-grid" style="margin-top:1.5rem;">
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['today_count'] ?? 0) ?></div>
        <div class="stat-label">Payments Today</div>
    </div>
    <div class="stat-card">
        <div class="stat-number">₱<?= number_format($stats['today_collected'] ?? 0, 2) ?></div>
        <div class="stat-label">Collected Today</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['cancelled_today'] ?? 0) ?></div>
        <div class="stat-label">Cancelled O.R. Today</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['unpaid_bills'] ?? 0) ?></div>
        <div class="stat-label">Total Unpaid Bills</div>
    </div>
</div>

<?php /* ── TECHNICIAN ── */ elseif ($isTechnician): ?>

<div class="quick-actions">
    <a href="?page=job-orders" class="action-card">
        <div class="action-icon"><i class="bi bi-tools"></i></div>
        <div class="action-title">My Job Orders</div>
        <div class="action-desc">View and update your assigned field work orders</div>
    </a>
    <a href="?page=account-history" class="action-card">
        <div class="action-icon"><i class="bi bi-search"></i></div>
        <div class="action-title">Account Lookup</div>
        <div class="action-desc">Search for customer info and service address on-site</div>
    </a>
</div>

<div class="stats-grid" style="margin-top:1.5rem; grid-template-columns: repeat(3, 1fr);">
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['jo_open'] ?? 0) ?></div>
        <div class="stat-label">Open (Not Started)</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['jo_inprogress'] ?? 0) ?></div>
        <div class="stat-label">In Progress</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['jo_completed'] ?? 0) ?></div>
        <div class="stat-label">Completed (All Time)</div>
    </div>
</div>

<?php /* ── ACCOUNTING ── */ elseif ($isAccounting): ?>

<div class="quick-actions">
    <a href="?page=bank-transfers" class="action-card">
        <div class="action-icon"><i class="bi bi-bank"></i></div>
        <div class="action-title">Bank Transfers</div>
        <div class="action-desc">Verify or reject submitted online payment receipts</div>
    </a>
    <a href="?page=billings" class="action-card">
        <div class="action-icon"><i class="bi bi-file-text"></i></div>
        <div class="action-title">Billings</div>
        <div class="action-desc">View generated SOAs and billing statements</div>
    </a>
    <a href="?page=collections" class="action-card">
        <div class="action-icon"><i class="bi bi-wallet2"></i></div>
        <div class="action-title">Collections</div>
        <div class="action-desc">Daily collection report and O.R. listing</div>
    </a>
    <a href="?page=monthly-summary" class="action-card">
        <div class="action-icon"><i class="bi bi-bar-chart"></i></div>
        <div class="action-title">Monthly Summary</div>
        <div class="action-desc">Village billing, payment methods, and receipt stats</div>
    </a>
</div>

<div class="stats-grid" style="margin-top:1.5rem;">
    <div class="stat-card">
        <div class="stat-number">₱<?= number_format($stats['today_collected'] ?? 0, 2) ?></div>
        <div class="stat-label">Today's Collections</div>
    </div>
    <div class="stat-card">
        <div class="stat-number">₱<?= number_format($stats['monthly_collected'] ?? 0, 2) ?></div>
        <div class="stat-label">This Month's Collections</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['unpaid_bills'] ?? 0) ?></div>
        <div class="stat-label">Unpaid Bills</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= number_format($stats['cancelled_or'] ?? 0) ?></div>
        <div class="stat-label">Cancelled O.R. (This Month)</div>
    </div>
</div>

<?php endif; ?>
