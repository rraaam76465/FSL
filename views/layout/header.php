<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/index.css">
    <title>First Streamline Water Works Inc. - Management System</title>
</head>
<body>

<?php if (isset($_GET['page']) && $_GET['page'] !== 'login'): ?>
    <?php
    $userRole     = $currentUser['role'] ?? 'cashier';
    $isAdmin      = in_array($userRole, ['admin', 'system_admin', 'manager', 'office_manager']);
    $isAccounting = $userRole === 'accounting';
    $isBilling    = $userRole === 'billing';
    $isEncoder    = in_array($userRole, ['encoder', 'reader', 'meter_reader']);
    $isCashier    = $userRole === 'cashier';
    $isReader     = $isEncoder; // backward-compat alias
    $curPage      = $_GET['page'] ?? 'dashboard';
    ?>
    <!-- Dashboard Header -->
    <header class="header">
        <div class="header-top">
            <div class="logo-section">
                <img src="assets/images/logos/First-Streamline-Logo.png" alt="First Streamline Logo" class="logo-main">
            </div>

            <div class="user-section">
                <div class="user-info">
                    <div class="user-avatar">
                        <img src="assets/images/profiles/user-avatar.png" alt="User Avatar" class="avatar-image">
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?= strtoupper($currentUser['full_name'] ?? $currentUser['username'] ?? 'User') ?></div>
                        <div class="user-position"><?= $auth->getRoleDisplayName() ?></div>
                    </div>
                </div>

                <a href="?page=logout" class="logout-btn">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </div>
        </div>

        <nav class="header-nav">
            <div class="nav-menu">
                <a href="?page=dashboard" class="nav-item <?= $curPage === 'dashboard' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>

                <?php if ($isAccounting): ?>
                <a href="?page=billings" class="nav-item <?= $curPage === 'billings' ? 'active' : '' ?>">
                    <i class="bi bi-file-text"></i>
                    <span>Billings</span>
                </a>
                <a href="?page=collections" class="nav-item <?= $curPage === 'collections' ? 'active' : '' ?>">
                    <i class="bi bi-wallet2"></i>
                    <span>Collections</span>
                </a>
                <?php endif; ?>

                <!-- Accounts — all roles -->
                <div class="nav-item <?= in_array($curPage, ['customers', 'customers-list']) ? 'active' : '' ?>" data-menu="accounts">
                    <i class="bi bi-people"></i>
                    <span>Accounts</span>
                    <div class="dropdown-menu">
                        <a href="?page=customers" class="dropdown-item">
                            <i class="bi bi-search"></i>Account Search
                        </a>
                        <?php if ($isAdmin): ?>
                        <a href="?page=customers-list" class="dropdown-item">
                            <i class="bi bi-list-ul"></i>List & Export
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Transactions -->
                <div class="nav-item <?= in_array($curPage, ['prepare-billing', 'encoding', 'verification', 'billing', 'payments', 'cancel-or', 'bank-transfers', 'job-orders']) ? 'active' : '' ?>" data-menu="transactions">
                    <i class="bi bi-arrow-left-right"></i>
                    <span>Transactions</span>
                    <span class="nav-notif-badge" id="nav-notif-badge"></span>
                    <div class="dropdown-menu">
                        <?php if ($isAdmin || $isBilling): ?>
                        <a href="?page=prepare-billing" class="dropdown-item">
                            <i class="bi bi-clipboard-check"></i>Prepare Billing
                        </a>
                        <?php endif; ?>
                        <?php if ($isAdmin || $isEncoder): ?>
                        <a href="?page=encoding" class="dropdown-item">
                            <i class="bi bi-pencil-square"></i>Encoding
                        </a>
                        <?php endif; ?>
                        <?php if ($isAdmin || $isBilling): ?>
                        <a href="?page=verification" class="dropdown-item">
                            <i class="bi bi-check-square"></i>Verification
                        </a>
                        <a href="?page=billing" class="dropdown-item">
                            <i class="bi bi-receipt"></i>Billing
                        </a>
                        <?php endif; ?>
                        <?php if ($isAdmin || $isCashier): ?>
                        <a href="?page=payments" class="dropdown-item">
                            <i class="bi bi-cash-stack"></i>Payment
                        </a>
                        <?php endif; ?>
                        <?php if ($isAdmin || $isCashier || $isBilling): ?>
                        <a href="?page=cancel-or" class="dropdown-item">
                            <i class="bi bi-x-circle"></i>Cancel O.R
                        </a>
                        <?php endif; ?>
                        <?php if ($isAdmin || $isBilling || $isAccounting): ?>
                        <a href="?page=bank-transfers" class="dropdown-item">
                            <i class="bi bi-bank"></i>Bank Transfers
                            <span class="dropdown-notif-badge" id="dropdown-notif-bt"></span>
                        </a>
                        <?php endif; ?>
                        <a href="?page=job-orders" class="dropdown-item">
                            <i class="bi bi-tools"></i>Job Orders
                            <span class="dropdown-notif-badge" id="dropdown-notif-jo"></span>
                        </a>
                    </div>
                </div>

                <!-- Inquiries — all roles -->
                <div class="nav-item <?= in_array($curPage, ['account-history', 'on-hold-accounts', 'on-hold-bills', 'find-or', 'or-checker']) ? 'active' : '' ?>" data-menu="inquiries">
                    <i class="bi bi-search"></i>
                    <span>Inquiries</span>
                    <div class="dropdown-menu">
                        <a href="?page=account-history" class="dropdown-item">
                            <i class="bi bi-file-text"></i>Account History
                        </a>
                        <a href="?page=on-hold-accounts" class="dropdown-item">
                            <i class="bi bi-pause-circle"></i>On Hold Accounts
                        </a>
                        <a href="?page=on-hold-bills" class="dropdown-item">
                            <i class="bi bi-receipt"></i>On Hold Bills
                        </a>
                        <a href="?page=find-or" class="dropdown-item">
                            <i class="bi bi-search"></i>Find O.R / Invoice
                        </a>
                        <a href="?page=or-checker" class="dropdown-item">
                            <i class="bi bi-check-square"></i>O.R Checker
                        </a>
                    </div>
                </div>

                <!-- Reports — admin, manager, billing, accounting -->
                <?php if ($isAdmin || $isBilling || $isAccounting): ?>
                <div class="nav-item <?= in_array($curPage, ['cancelled-or', 'disconnection-list', 'disconnection-letter', 'collection', 'collectables', 'collectables-by-date', 'advance-payment', 'cubic-meter-used', 'monthly-summary']) ? 'active' : '' ?>" data-menu="reports">
                    <i class="bi bi-file-earmark-text"></i>
                    <span>Reports</span>
                    <div class="dropdown-menu">
                        <a href="?page=cancelled-or" class="dropdown-item">
                            <i class="bi bi-x-circle"></i>Cancelled O.R
                        </a>
                        <a href="?page=disconnection-list" class="dropdown-item">
                            <i class="bi bi-plug"></i>Disconnection List
                        </a>
                        <a href="?page=disconnection-letter" class="dropdown-item">
                            <i class="bi bi-envelope"></i>Disconnection Letter
                        </a>
                        <a href="?page=collection" class="dropdown-item">
                            <i class="bi bi-wallet"></i>Collection
                        </a>
                        <a href="?page=collectables" class="dropdown-item">
                            <i class="bi bi-bar-chart"></i>Collectables
                        </a>
                        <a href="?page=collectables-by-date" class="dropdown-item">
                            <i class="bi bi-calendar-date"></i>Collectables by Date
                        </a>
                        <a href="?page=advance-payment" class="dropdown-item">
                            <i class="bi bi-cash-stack"></i>Advance Payment
                        </a>
                        <a href="?page=cubic-meter-used" class="dropdown-item">
                            <i class="bi bi-rulers"></i>Cubic Meter Used
                        </a>
                        <a href="?page=monthly-summary" class="dropdown-item">
                            <i class="bi bi-graph-up"></i>Monthly Summary
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                <!-- Utilities — Admin only -->
                <div class="nav-item <?= in_array($curPage, ['user-access', 'log-history', 'theme-settings', 'villages', 'address-description', 'rate-classes', 'water-tanks', 'meter-sizes', 'banks', 'particulars', 'payment-particulars', 'on-hold-causes', 'developer']) ? 'active' : '' ?>" data-menu="utilities">
                    <i class="bi bi-tools"></i>
                    <span>Utilities</span>
                    <div class="dropdown-menu">
                        <a href="?page=user-access" class="dropdown-item">
                            <i class="bi bi-person-gear"></i>User Access
                        </a>
                        <a href="?page=log-history" class="dropdown-item">
                            <i class="bi bi-journal-text"></i>Log History
                        </a>
                        <a href="?page=theme-settings" class="dropdown-item">
                            <i class="bi bi-palette"></i>Theme Settings
                        </a>
                        <div class="dropdown-separator"></div>
                        <?php
                        $libraryPages = ['villages','address-description','rate-classes','water-tanks','meter-sizes','banks','particulars','payment-particulars','on-hold-causes','developer'];
                        $librariesOpen = in_array($curPage, $libraryPages);
                        ?>
                        <button class="dropdown-item dropdown-submenu-toggle <?= $librariesOpen ? 'open' : '' ?>" type="button">
                            <i class="bi bi-collection"></i>Libraries
                            <i class="bi bi-chevron-right submenu-arrow"></i>
                        </button>
                        <div class="dropdown-submenu <?= $librariesOpen ? 'open' : '' ?>">
                            <a href="?page=villages" class="dropdown-item">
                                <i class="bi bi-houses"></i>Villages
                            </a>
                            <a href="?page=address-description" class="dropdown-item">
                                <i class="bi bi-geo-alt"></i>Address Description
                            </a>
                            <a href="?page=rate-classes" class="dropdown-item">
                                <i class="bi bi-speedometer"></i>Rate Classes
                            </a>
                            <a href="?page=water-tanks" class="dropdown-item">
                                <i class="bi bi-droplet"></i>Water Tanks
                            </a>
                            <a href="?page=meter-sizes" class="dropdown-item">
                                <i class="bi bi-rulers"></i>Meter Sizes
                            </a>
                            <a href="?page=banks" class="dropdown-item">
                                <i class="bi bi-bank"></i>Banks
                            </a>
                            <a href="?page=particulars" class="dropdown-item">
                                <i class="bi bi-clipboard"></i>Particulars
                            </a>
                            <a href="?page=payment-particulars" class="dropdown-item">
                                <i class="bi bi-credit-card"></i>Payment Particulars
                            </a>
                            <a href="?page=on-hold-causes" class="dropdown-item">
                                <i class="bi bi-pause-circle"></i>On Hold Causes
                            </a>
                            <a href="?page=developer" class="dropdown-item">
                                <i class="bi bi-building"></i>Developer
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </nav>
    </header>

    <!-- Logout Confirm Modal -->
    <div id="logout-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:9999; align-items:center; justify-content:center;">
        <div style="background:#fff; border-radius:10px; padding:1.5rem; width:100%; max-width:360px; box-shadow:0 10px 30px rgba(0,0,0,0.15);">
            <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:0.75rem;">
                <i class="bi bi-box-arrow-right" style="font-size:1.25rem; color:#ef4444;"></i>
                <strong style="font-size:1rem;">Confirm Logout</strong>
            </div>
            <p style="color:#64748b; font-size:0.875rem; margin-bottom:1.25rem;">Are you sure you want to log out?</p>
            <div style="display:flex; gap:0.5rem; justify-content:flex-end;">
                <button id="logout-cancel" style="padding:0.5rem 1rem; border:1px solid #e5e7eb; border-radius:6px; background:#fff; cursor:pointer; font-size:0.875rem;">Cancel</button>
                <button id="logout-confirm" style="padding:0.5rem 1rem; border:none; border-radius:6px; background:#ef4444; color:#fff; cursor:pointer; font-size:0.875rem; font-weight:500;">Log Out</button>
            </div>
        </div>
    </div>

    <main class="content">
<?php endif; ?>
