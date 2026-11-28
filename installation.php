<?php
/**
 * installation.php — First Streamline Water Works
 * One-time installer: imports masterlist data from setup/masterlist_import.sql
 *
 * Access: http://[server]/firststreamline/installation.php
 * Lock:   setup/setup_complete.lock prevents re-running after successful install
 *
 * To re-run: delete setup/setup_complete.lock (admin only)
 */

define('SETUP_KEY',  'firststreamline2025');   // change this before sharing
define('SQL_FILE',    __DIR__ . '/setup/masterlist_import.sql');
define('LOCK_FILE',   __DIR__ . '/setup/setup_complete.lock');

ini_set('max_execution_time', 600);
ini_set('memory_limit', '256M');

$step    = 'form';
$errors  = [];
$results = [];

// ── Already installed? ───────────────────────────────────────────────────────
$locked = file_exists(LOCK_FILE);

// ── Handle POST ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$locked) {

    $action   = $_POST['action']   ?? '';
    $key      = $_POST['setup_key']?? '';
    $db_host  = trim($_POST['db_host']  ?? '127.0.0.1');
    $db_name  = trim($_POST['db_name']  ?? 'firststreamline_water');
    $db_user  = trim($_POST['db_user']  ?? 'root');
    $db_pass  = $_POST['db_pass']  ?? '';

    // Validate setup key
    if ($key !== SETUP_KEY) {
        $errors[] = 'Invalid setup key.';
    }

    // Validate SQL file exists
    if (!file_exists(SQL_FILE)) {
        $errors[] = 'Import file not found: setup/masterlist_import.sql — run setup/generate_import.py first.';
    }

    if (empty($errors)) {
        // Test DB connection
        try {
            $pdo = new PDO(
                "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
                $db_user, $db_pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch (PDOException $e) {
            $errors[] = 'DB connection failed: ' . $e->getMessage();
        }
    }

    // ── Preview mode ─────────────────────────────────────────────────────────
    if (empty($errors) && $action === 'preview') {
        $step = 'preview';
        // Count existing customers and what will be cleared
        try {
            $results['current_customers']  = (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
            $results['current_bills']      = (int)$pdo->query('SELECT COUNT(*) FROM bills')->fetchColumn();
            $results['current_payments']   = (int)$pdo->query('SELECT COUNT(*) FROM payments')->fetchColumn();
            // Count INSERT statements in SQL file
            $sql_content = file_get_contents(SQL_FILE);
            $results['import_customers'] = substr_count($sql_content, "INSERT INTO `customers`");
            $results['import_counters']  = substr_count($sql_content, "INSERT INTO `cic_counters`");
            $results['db_host'] = $db_host;
            $results['db_name'] = $db_name;
            $results['db_user'] = $db_user;
            $results['db_pass'] = $db_pass;
            $results['setup_key'] = $key;
        } catch (Exception $e) {
            $errors[] = 'Preview error: ' . $e->getMessage();
            $step = 'form';
        }
    }

    // ── Execute mode ─────────────────────────────────────────────────────────
    if (empty($errors) && $action === 'execute') {
        $step = 'execute';
        try {
            $sql_content = file_get_contents(SQL_FILE);

            // Split into individual statements — one per line, skip blanks/comments
            $lines     = explode("\n", $sql_content);
            $stmts     = [];
            $buffer    = '';

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                    if ($buffer !== '') {
                        $stmts[] = rtrim($buffer, '; ');
                        $buffer  = '';
                    }
                    continue;
                }
                $buffer .= ' ' . $trimmed;
                if (str_ends_with($trimmed, ';')) {
                    $stmts[] = rtrim(trim($buffer), ';');
                    $buffer  = '';
                }
            }
            if ($buffer !== '') {
                $stmts[] = rtrim(trim($buffer), ';');
            }

            $stmts = array_filter($stmts);

            $counts = ['alter' => 0, 'delete' => 0, 'insert_customer' => 0, 'insert_counter' => 0, 'other' => 0];
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

            foreach ($stmts as $stmt) {
                $stmt = trim($stmt);
                if (!$stmt || $stmt === 'SET FOREIGN_KEY_CHECKS = 0' || $stmt === 'SET SQL_MODE = \'NO_AUTO_VALUE_ON_ZERO\'') {
                    continue;
                }
                $upper = strtoupper(substr($stmt, 0, 20));
                try {
                    $pdo->exec($stmt);
                    if (str_starts_with($upper, 'ALTER'))              { $counts['alter']++; }
                    elseif (str_starts_with($upper, 'DELETE'))         { $counts['delete']++; }
                    elseif (str_contains(strtolower($stmt), 'insert into `customers`')) { $counts['insert_customer']++; }
                    elseif (str_contains(strtolower($stmt), 'insert into `cic_counters`')) { $counts['insert_counter']++; }
                    else                                                { $counts['other']++; }
                } catch (PDOException $e) {
                    $msg  = $e->getMessage();
                    $code = $e->getCode();
                    // 42S21 = duplicate column; 42S01 = table already exists — safe to ignore on re-run
                    if ($code === '42S21' || $code === '42S01'
                        || str_contains($msg, 'Duplicate column')
                        || str_contains($msg, 'already exists')) {
                        continue;
                    }
                    throw $e;
                }
            }

            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

            // Write lock file
            file_put_contents(LOCK_FILE, date('Y-m-d H:i:s') . ' — installation complete on ' . $db_host . '/' . $db_name);

            $results = array_merge($results, $counts);
            $results['db_name'] = $db_name;
            $step = 'success';

        } catch (Exception $e) {
            $errors[] = 'Import failed: ' . $e->getMessage();
            $step = 'form';
        }
    }
}

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>First Streamline — Installation</title>
<style>
  :root {
    --blue: #2563eb; --green: #16a34a; --red: #dc2626; --amber: #d97706;
    --bg: #f8fafc; --card: #fff; --border: #e2e8f0; --text: #1e293b; --muted: #64748b;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: -apple-system, BlinkMacSystemFont, 'Inter', sans-serif;
         background: var(--bg); color: var(--text); min-height: 100vh;
         display: flex; align-items: center; justify-content: center; padding: 24px; }
  .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px;
          padding: 40px; width: 100%; max-width: 560px; box-shadow: 0 4px 24px rgba(0,0,0,.06); }
  h1 { font-size: 1.4rem; font-weight: 700; margin-bottom: 4px; }
  .sub { color: var(--muted); font-size: 0.85rem; margin-bottom: 28px; }
  label { display: block; font-size: 0.82rem; font-weight: 600; margin-bottom: 5px; }
  input[type=text], input[type=password] {
    width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 7px;
    font-size: 0.9rem; margin-bottom: 16px; outline: none; }
  input:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
  .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 22px;
         border: none; border-radius: 7px; font-size: 0.9rem; font-weight: 600;
         cursor: pointer; text-decoration: none; }
  .btn-primary { background: var(--blue); color: #fff; }
  .btn-success { background: var(--green); color: #fff; }
  .btn-secondary { background: var(--border); color: var(--text); }
  .btn:hover { opacity: .9; }
  .errors { background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px;
            padding: 14px 16px; margin-bottom: 20px; }
  .errors p { color: var(--red); font-size: 0.85rem; margin-bottom: 4px; }
  .step-badge { display: inline-flex; align-items: center; gap: 6px; background: #eff6ff;
                color: var(--blue); font-size: 0.78rem; font-weight: 600; border-radius: 20px;
                padding: 4px 12px; margin-bottom: 20px; }
  .info-row { display: flex; justify-content: space-between; align-items: center;
              padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 0.87rem; }
  .info-row:last-child { border-bottom: none; }
  .info-val { font-weight: 600; }
  .warn-box { background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px;
              padding: 14px 16px; margin-bottom: 20px; font-size: 0.84rem; color: #92400e; }
  .success-icon { font-size: 3rem; margin-bottom: 16px; }
  .btn-row { display: flex; gap: 10px; margin-top: 20px; }
  .locked { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px;
            padding: 20px; text-align: center; color: var(--green); }
  hr { border: none; border-top: 1px solid var(--border); margin: 24px 0; }
  .db-section { background: var(--bg); border-radius: 8px; padding: 16px; margin-bottom: 16px; }
  .db-section h3 { font-size: 0.8rem; text-transform: uppercase; letter-spacing: .05em;
                   color: var(--muted); margin-bottom: 12px; }
  .count-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; }
  .count-box { background: var(--bg); border-radius: 8px; padding: 14px; text-align: center; }
  .count-num { font-size: 1.8rem; font-weight: 700; color: var(--blue); }
  .count-lbl { font-size: 0.75rem; color: var(--muted); margin-top: 2px; }
  .count-box.clear .count-num { color: var(--red); }
  .count-box.import .count-num { color: var(--green); }
  .steps { list-style: none; margin: 0; padding: 0; }
  .steps li { display: flex; gap: 14px; padding: 12px 0; border-bottom: 1px solid var(--border); font-size: .85rem; }
  .steps li:last-child { border-bottom: none; }
  .step-num { flex-shrink: 0; width: 26px; height: 26px; border-radius: 50%; background: var(--blue);
              color: #fff; font-weight: 700; font-size: .78rem; display: flex; align-items: center; justify-content: center; }
  .step-num.green { background: var(--green); }
  .step-body strong { display: block; margin-bottom: 2px; }
  .step-body span { color: var(--muted); line-height: 1.5; }
  .notice { background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px;
            padding: 12px 14px; font-size: .82rem; color: #92400e; margin-bottom: 16px; }
  .notice strong { display: block; margin-bottom: 4px; }
  .card.wide { max-width: 680px; }
  code { background: #f1f5f9; padding: 1px 5px; border-radius: 4px; font-size: .82rem; }
</style>
</head>
<body>
<div class="card<?= $step === 'success' ? ' wide' : '' ?>"><?php // wider card on success screen ?>

<?php if ($locked && $step !== 'success'): ?>
  <div class="locked">
    <div style="font-size:2.5rem">✓</div>
    <h2 style="margin:8px 0 6px">Installation Complete</h2>
    <p style="font-size:.85rem">This installer has already been run successfully.<br>
       Delete <code>setup/setup_complete.lock</code> to re-run.</p>
    <p style="margin-top:12px;font-size:.8rem;color:var(--muted)">
      <?= htmlspecialchars(file_get_contents(LOCK_FILE)) ?></p>
  </div>

<?php elseif ($step === 'success'): ?>
  <div style="text-align:center">
    <div class="success-icon">✅</div>
    <h1>Import Successful</h1>
    <p class="sub">Database <strong><?= htmlspecialchars($results['db_name']) ?></strong> is ready.</p>
  </div>
  <div class="count-grid">
    <div class="count-box import"><div class="count-num"><?= number_format($results['insert_customer']) ?></div><div class="count-lbl">Customers Imported</div></div>
    <div class="count-box import"><div class="count-num"><?= number_format($results['insert_counter']) ?></div><div class="count-lbl">CIC Counters Created</div></div>
    <div class="count-box clear"><div class="count-num"><?= number_format($results['delete']) ?></div><div class="count-lbl">Tables Cleared</div></div>
    <div class="count-box"><div class="count-num"><?= number_format($results['alter']) ?></div><div class="count-lbl">Schema Updates</div></div>
  </div>
  <hr>
  <h2 style="font-size:1rem;margin-bottom:4px">Getting Started Guide</h2>
  <p style="font-size:.82rem;color:var(--muted);margin-bottom:20px">
    Follow these steps in order. All meter readings start at zero — the first billing cycle establishes
    the baseline; the second cycle is the first real comparison with the old system.
  </p>

  <ol class="steps">
    <li>
      <div class="step-num">1</div>
      <div class="step-body">
        <strong>Log in</strong>
        <span>Open <code><?= htmlspecialchars((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/index.php') ?></code><br>
        Username: <code>admin</code> &nbsp; Password: <code>admin123</code></span>
      </div>
    </li>
    <li>
      <div class="step-num">2</div>
      <div class="step-body">
        <strong>Create user accounts</strong>
        <span>Go to <strong>Utilities → User Access</strong>. Add accounts for billing staff, encoders, and cashiers.
        Change the admin password here before going live.</span>
      </div>
    </li>
    <li>
      <div class="step-num">3</div>
      <div class="step-body">
        <strong>Create the first billing period</strong>
        <span>Go to <strong>Transactions → Prepare Billing</strong>. Enter the billing period dates (e.g., Jun 26 – Jul 25).
        The system will show all active customers ready for encoding.</span>
      </div>
    </li>
    <li>
      <div class="step-num">4</div>
      <div class="step-body">
        <strong>Encoders enter the actual current meter readings</strong>
        <span>Go to <strong>Transactions → Encoding</strong>. Encoders enter the reading they physically took from
        each meter. Because all previous readings start at zero, the computed consumption this month will be
        the full reading value — <em>do not issue bills yet.</em> This month is just establishing the baseline.</span>
      </div>
    </li>
    <li>
      <div class="step-num">5</div>
      <div class="step-body">
        <strong>Verify and generate bills — but run both systems simultaneously</strong>
        <span>Go through <strong>Verification → Billing</strong> to complete the cycle. Keep the old system running
        in parallel this month. The new system's bills will be unusable (based on zero baseline) but the cycle
        must complete so readings are saved.</span>
      </div>
    </li>
    <li>
      <div class="step-num green">6</div>
      <div class="step-body">
        <strong>Second month — first real comparison</strong>
        <span>Create the next billing period. Encoders enter new readings. The system now computes
        <em>new reading minus last month's reading</em> = one month's consumption. Generate bills and compare
        the amounts with the old system. If they match, you are ready to go live on the new system only.</span>
      </div>
    </li>
  </ol>

  <div class="notice" style="margin-top:20px">
    <strong>Before going live — delete these files from the server</strong>
    The files below contain real customer data (names, addresses, meter info) and are accessible
    via URL while they remain in the web folder. Remove them once the import is confirmed.<br><br>
    • <code>docs/Masterlist 20250729.xls</code><br>
    • <code>setup/masterlist_import.sql</code><br>
    • <code>installation.php</code> (this file — so it cannot be re-run)<br><br>
    Also change the admin password in <strong>Utilities → User Access</strong> before handing access to staff.
  </div>

  <div class="btn-row" style="justify-content:center;margin-top:8px">
    <a href="index.php" class="btn btn-primary">Open System →</a>
  </div>

<?php elseif ($step === 'preview'): ?>
  <div class="step-badge">Step 2 of 2 — Confirm Import</div>
  <h1>Ready to Import</h1>
  <p class="sub">Review the details below, then click <strong>Run Import</strong> to proceed.</p>

  <?php if (!empty($errors)): ?>
    <div class="errors"><?php foreach ($errors as $e): ?><p>⚠ <?= htmlspecialchars($e) ?></p><?php endforeach; ?></div>
  <?php endif; ?>

  <div class="db-section">
    <h3>Database</h3>
    <div class="info-row"><span>Host</span><span class="info-val"><?= htmlspecialchars($results['db_host']) ?></span></div>
    <div class="info-row"><span>Database</span><span class="info-val"><?= htmlspecialchars($results['db_name']) ?></span></div>
    <div class="info-row"><span>User</span><span class="info-val"><?= htmlspecialchars($results['db_user']) ?></span></div>
  </div>

  <div class="count-grid">
    <div class="count-box clear">
      <div class="count-num"><?= number_format($results['current_customers']) ?></div>
      <div class="count-lbl">Customers will be deleted</div>
    </div>
    <div class="count-box clear">
      <div class="count-num"><?= number_format($results['current_bills'] + $results['current_payments']) ?></div>
      <div class="count-lbl">Bills/Payments cleared</div>
    </div>
    <div class="count-box import">
      <div class="count-num"><?= number_format($results['import_customers']) ?></div>
      <div class="count-lbl">Customers to import</div>
    </div>
    <div class="count-box import">
      <div class="count-num"><?= number_format($results['import_counters']) ?></div>
      <div class="count-lbl">CIC address counters</div>
    </div>
  </div>

  <div class="warn-box">
    ⚠ <strong>This will delete all existing customer records</strong>, bills, payments, job orders,
    and activity logs. This cannot be undone. Make sure this is a fresh install or you have a backup.
  </div>

  <form method="POST">
    <input type="hidden" name="action"    value="execute">
    <input type="hidden" name="setup_key" value="<?= htmlspecialchars($results['setup_key']) ?>">
    <input type="hidden" name="db_host"   value="<?= htmlspecialchars($results['db_host']) ?>">
    <input type="hidden" name="db_name"   value="<?= htmlspecialchars($results['db_name']) ?>">
    <input type="hidden" name="db_user"   value="<?= htmlspecialchars($results['db_user']) ?>">
    <input type="hidden" name="db_pass"   value="<?= htmlspecialchars($results['db_pass']) ?>">
    <div class="btn-row">
      <button type="submit" class="btn btn-success" onclick="this.disabled=true;this.textContent='Importing — please wait...';this.form.submit()">
        Run Import
      </button>
      <a href="installation.php" class="btn btn-secondary">Back</a>
    </div>
  </form>

<?php else: ?>
  <!-- Step 1: Credentials form -->
  <div class="step-badge">Step 1 of 2 — Configuration</div>
  <h1>First Streamline — Setup</h1>
  <p class="sub">Imports <?= number_format(7094) ?> customer records from the master list into the database.<br>
     This replaces all existing sample data.</p>

  <?php if (!empty($errors)): ?>
    <div class="errors"><?php foreach ($errors as $e): ?><p>⚠ <?= htmlspecialchars($e) ?></p><?php endforeach; ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="hidden" name="action" value="preview">

    <label>Setup Key</label>
    <input type="password" name="setup_key" placeholder="Enter the setup key" autofocus required>

    <hr>

    <div class="db-section">
      <h3>Database Connection</h3>
      <label>Host</label>
      <input type="text" name="db_host" value="127.0.0.1" required>
      <label>Database Name</label>
      <input type="text" name="db_name" value="firststreamline_water" required>
      <label>Username</label>
      <input type="text" name="db_user" value="root" required>
      <label>Password</label>
      <input type="password" name="db_pass" placeholder="Leave blank if no password">
    </div>

    <button type="submit" class="btn btn-primary" style="width:100%">Preview Import →</button>
  </form>

  <div style="margin-top:20px;padding:16px;background:var(--bg);border-radius:8px;font-size:.81rem;color:var(--muted);line-height:1.6">
    <strong style="color:var(--text);display:block;margin-bottom:6px">What this installer does</strong>
    Imports 7,094 customer records from the master list into the database. All meter readings
    are set to zero so the first billing cycle can be used to establish the current reading baseline
    before real billing begins.<br><br>
    <strong style="color:var(--text)">Requirements</strong><br>
    • MySQL database <code>firststreamline_water</code> must already exist (run the migration SQL files first)<br>
    • File <code>setup/masterlist_import.sql</code> must be present<br>
    • Typical import time: 30–120 seconds depending on server speed<br><br>
    <strong style="color:var(--text)">After installation</strong><br>
    A step-by-step guide will appear on the next screen.
  </div>
<?php endif; ?>

</div>
</body>
</html>
