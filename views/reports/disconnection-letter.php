<div class="dashboard-welcome">
    <h1 class="dashboard-title">Disconnection Letter</h1>
    <p class="dashboard-subtitle">Generate and print formal disconnection notices for overdue accounts</p>
</div>

<!-- Notification modal -->
<div id="orl-notif" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="orl-notif-title" style="font-size:1rem;"></strong>
            <button id="orl-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="orl-notif-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="text-align:right;">
            <button id="orl-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Notice Parameters</h3>
    </div>
    <form id="orl-form" class="report-filters">
        <div class="form-group">
            <label for="orl-period">Billing Period</label>
            <select id="orl-period" name="billing_period" class="form-control">
                <option value="">All Overdue Periods</option>
                <?php foreach ($billingPeriods as $p): ?>
                    <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="orl-village">Village</label>
            <select id="orl-village" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $v): ?>
                    <option value="<?= htmlspecialchars($v['village_code']) ?>"><?= htmlspecialchars($v['village_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="orl-months">Min. Months Overdue</label>
            <select id="orl-months" name="min_months" class="form-control">
                <option value="1">1 month</option>
                <option value="2">2 months</option>
                <option value="3" selected>3 months</option>
                <option value="4">4 months</option>
                <option value="6">6 months</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Generate</button>
            <button type="button" id="orl-print-all-btn" class="btn btn-secondary" style="display:none;">
                <i class="bi bi-printer"></i> Print All
            </button>
        </div>
    </form>
</div>

<!-- Stats -->
<div id="orl-stats" style="display:none;grid-template-columns:repeat(3,1fr);gap:1rem;margin-top:1rem;">
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="orl-stat-total" style="font-size:2rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Notices to Generate</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="orl-stat-balance" style="font-size:1.6rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Outstanding</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="orl-stat-villages" style="font-size:2rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Villages Affected</div>
    </div>
</div>

<!-- Results list -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-envelope-exclamation"></i> Disconnection Notices</h3>
        <span id="orl-count" style="color:var(--muted,#64748b);font-size:.875rem;"></span>
    </div>

    <div id="orl-loading" style="display:none;padding:32px;text-align:center;color:var(--muted,#64748b);">
        <i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;display:inline-block;font-size:1.4rem;"></i>
        <span style="margin-left:8px;font-size:.9rem;">Generating list...</span>
    </div>

    <div id="orl-empty" class="empty-state" style="display:none;">
        <i class="bi bi-envelope-check" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>No overdue accounts found for the selected criteria.</p>
    </div>

    <div id="orl-initial" class="empty-state">
        <i class="bi bi-funnel" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>Set the parameters above and click <strong>Generate</strong>.</p>
    </div>

    <div id="orl-grid-wrap" style="display:none;">
        <div class="grid-header orl-grid">
            <div>#</div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div>Unpaid Bills</div>
            <div>Oldest Due</div>
            <div class="right">Total Outstanding</div>
            <div>Actions</div>
        </div>
        <div id="orl-grid-body"></div>
    </div>
</div>

<!-- Hidden print area — shown only during window.print() -->
<div id="orl-print-area"></div>

<style>
.orl-grid {
    grid-template-columns: 40px 110px 1fr 150px 90px 100px 140px 90px;
}
@media (max-width: 768px) {
    .orl-grid { grid-template-columns: 1fr; }
}

/* ── Print styles ── */
@media print {
    * { visibility: hidden !important; }
    #orl-print-area,
    #orl-print-area * { visibility: visible !important; }
    #orl-print-area {
        display: block !important;
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
    }
}
#orl-print-area { display: none; }

.dc-letter {
    font-family: 'Times New Roman', Times, serif;
    font-size: 12pt;
    color: #000;
    padding: 40px 56px;
    page-break-after: always;
    background: #fff;
    min-height: 100vh;
    box-sizing: border-box;
}
.dc-letter:last-child { page-break-after: auto; }
.dc-letter-header { text-align: center; margin-bottom: 28px; border-bottom: 2px solid #000; padding-bottom: 12px; }
.dc-letter-header h1 { font-size: 16pt; font-weight: bold; margin: 0; text-transform: uppercase; letter-spacing: .04em; }
.dc-letter-header p  { margin: 4px 0 0; font-size: 10pt; }
.dc-letter h2 { text-align: center; font-size: 14pt; text-transform: uppercase; margin: 24px 0 20px; text-decoration: underline; }
.dc-letter table { border-collapse: collapse; width: 100%; margin: 12px 0; font-size: 11pt; }
.dc-letter table th, .dc-letter table td { border: 1px solid #555; padding: 5px 10px; text-align: left; }
.dc-letter table th { background: #f0f0f0; font-weight: bold; }
.dc-letter table td.right { text-align: right; }
.dc-letter-body p { margin: 10px 0; line-height: 1.6; text-align: justify; }
.dc-letter-footer { margin-top: 40px; }
</style>

<script>
(function () {
    const form        = document.getElementById('orl-form');
    const loading     = document.getElementById('orl-loading');
    const empty       = document.getElementById('orl-empty');
    const initial     = document.getElementById('orl-initial');
    const gridWrap    = document.getElementById('orl-grid-wrap');
    const gridBody    = document.getElementById('orl-grid-body');
    const countEl     = document.getElementById('orl-count');
    const statsEl     = document.getElementById('orl-stats');
    const printAllBtn = document.getElementById('orl-print-all-btn');
    const printArea   = document.getElementById('orl-print-area');
    const notifModal  = document.getElementById('orl-notif');

    let currentList = [];

    function showNotif(title, msg) {
        document.getElementById('orl-notif-title').textContent = title;
        document.getElementById('orl-notif-msg').textContent   = msg;
        notifModal.style.display = 'flex';
    }
    document.getElementById('orl-notif-close').addEventListener('click', () => notifModal.style.display = 'none');
    document.getElementById('orl-notif-ok').addEventListener('click', () => notifModal.style.display = 'none');

    function fmt(n) {
        return '₱' + parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
    function fmtDate(d) {
        if (!d) return '—';
        return new Date(d).toLocaleDateString('en-PH', {month: 'long', day: 'numeric', year: 'numeric'});
    }
    function fmtDateShort(d) {
        if (!d) return '—';
        return new Date(d).toLocaleDateString('en-PH', {month: 'short', day: 'numeric', year: 'numeric'});
    }
    function esc(s) {
        if (!s && s !== 0) return '';
        const d = document.createElement('div');
        d.textContent = String(s);
        return d.innerHTML;
    }
    function deadlineDate() {
        const dt = new Date();
        dt.setDate(dt.getDate() + 7);
        return dt.toLocaleDateString('en-PH', {month: 'long', day: 'numeric', year: 'numeric'});
    }

    function buildLetter(cust, generatedDate) {
        const name       = (cust.lastname + ', ' + cust.firstname).toUpperCase();
        const fullName   = cust.firstname + ' ' + cust.lastname;
        const addrLine   = cust.address
            ? cust.address
            : (cust.block && cust.lot ? 'Block ' + cust.block + ', Lot ' + cust.lot + ', ' + cust.village_name : cust.village_name);

        let billRows = '';
        cust.bills.forEach(b => {
            billRows += `<tr>
                <td>${esc(b.bill_number)}</td>
                <td>${esc(b.billing_period)}</td>
                <td class="right">${fmt(b.total_amount)}</td>
                <td>${fmtDateShort(b.due_date)}</td>
                <td>${b.months_overdue} mo.</td>
            </tr>`;
        });

        return `<div class="dc-letter">
            <div class="dc-letter-header">
                <h1>First Streamline Water Works</h1>
                <p>Dasmariñas, Cavite &nbsp;·&nbsp; Tel: (046) XXX-XXXX</p>
            </div>

            <p style="text-align:right;margin-bottom:20px;">
                <strong>Date:</strong> ${fmtDate(generatedDate)}
            </p>

            <p style="margin-bottom:4px;"><strong>To:</strong> ${esc(fullName)}</p>
            <p style="margin-bottom:4px;padding-left:32px;">${esc(addrLine)}</p>
            <p style="margin-bottom:20px;padding-left:32px;">Dasmariñas, Cavite</p>

            <p><strong>Account No.:</strong> ${esc(cust.cic)}</p>

            <h2>Notice of Disconnection</h2>

            <div class="dc-letter-body">
                <p>Dear <strong>${esc(cust.firstname)}</strong>,</p>

                <p>This is to formally inform you that your water service account has an outstanding
                balance of <strong>${fmt(cust.total_balance)}</strong> covering
                <strong>${cust.bill_count} unpaid billing period${cust.bill_count !== 1 ? 's' : ''}</strong>
                as detailed below:</p>

                <table>
                    <thead>
                        <tr>
                            <th>Bill Number</th>
                            <th>Billing Period</th>
                            <th class="right">Amount</th>
                            <th>Due Date</th>
                            <th>Months Overdue</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${billRows}
                        <tr>
                            <td colspan="2"><strong>TOTAL OUTSTANDING</strong></td>
                            <td class="right"><strong>${fmt(cust.total_balance)}</strong></td>
                            <td colspan="2"></td>
                        </tr>
                    </tbody>
                </table>

                <p>Please settle your account <strong>on or before ${deadlineDate()}</strong> to
                avoid disconnection of your water service connection.</p>

                <p>Should you fail to pay within the given period, we will be constrained to
                disconnect your water service without further notice, in accordance with our
                billing and collection policy.</p>

                <p>You may pay at our cashier or through any of our accredited payment channels.
                For inquiries or payment arrangements, please visit our office or call
                (046) XXX-XXXX during business hours.</p>

                <p>We trust that you will give this matter your immediate attention.</p>
            </div>

            <div class="dc-letter-footer">
                <p>Respectfully yours,</p>
                <br><br>
                <p><strong>_______________________________</strong></p>
                <p><strong>FIRST STREAMLINE WATER WORKS</strong></p>
                <p style="font-size:10pt;color:#555;">Authorized Representative</p>
            </div>
        </div>`;
    }

    function printLetters(customers, generatedDate) {
        if (customers.length === 0) return;
        printArea.innerHTML = customers.map(c => buildLetter(c, generatedDate)).join('');
        window.print();
    }

    form.addEventListener('submit', e => {
        e.preventDefault();
        const fd = new FormData(form);
        fd.append('action', 'generate_list');

        initial.style.display    = 'none';
        empty.style.display      = 'none';
        gridWrap.style.display   = 'none';
        statsEl.style.display    = 'none';
        loading.style.display    = 'block';
        countEl.textContent      = '';
        printAllBtn.style.display = 'none';
        currentList = [];

        fetch('?page=disconnection-letter', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data.success) { showNotif('Error', data.message || 'Failed to generate list.'); return; }

            currentList = data.customers;
            const gen   = data.generated_date;
            countEl.textContent = data.total + ' account' + (data.total !== 1 ? 's' : '');

            if (data.total === 0) { empty.style.display = 'block'; return; }

            // Stats
            const villages = new Set(data.customers.map(c => c.village_code));
            document.getElementById('orl-stat-total').textContent    = data.total;
            document.getElementById('orl-stat-balance').textContent  = fmt(data.total_balance);
            document.getElementById('orl-stat-villages').textContent = villages.size;
            statsEl.style.display = 'grid';

            printAllBtn.style.display = 'inline-flex';

            // Grid
            gridBody.innerHTML = '';
            data.customers.forEach((c, i) => {
                const row = document.createElement('div');
                row.className = 'grid-row orl-grid';
                row.innerHTML = `
                    <div data-label="#">${i + 1}</div>
                    <div data-label="CIC"><code style="font-size:.82rem;">${esc(c.cic)}</code></div>
                    <div data-label="Customer Name"><strong>${esc(c.lastname + ', ' + c.firstname)}</strong></div>
                    <div data-label="Village" style="font-size:.85rem;">${esc(c.village_name)}</div>
                    <div data-label="Unpaid Bills" style="font-weight:600;color:var(--danger,#dc3545);text-align:center;">${c.bill_count}</div>
                    <div data-label="Oldest Due" style="font-size:.85rem;">${fmtDateShort(c.oldest_due)}</div>
                    <div data-label="Total Outstanding" class="right" style="font-weight:600;color:var(--danger,#dc3545);">${fmt(c.total_balance)}</div>
                    <div data-label="Actions">
                        <div class="action-buttons">
                            <button class="action-btn orl-print-one" data-idx="${i}" title="Print Letter"><i class="bi bi-printer"></i></button>
                        </div>
                    </div>
                `;
                gridBody.appendChild(row);
            });
            gridWrap.style.display = 'block';

            // Per-row print buttons
            gridBody.querySelectorAll('.orl-print-one').forEach(btn => {
                btn.addEventListener('click', () => {
                    const idx = parseInt(btn.dataset.idx);
                    printLetters([currentList[idx]], gen);
                });
            });
        })
        .catch(() => { loading.style.display = 'none'; showNotif('Error', 'Network error. Please try again.'); });
    });

    printAllBtn.addEventListener('click', () => {
        if (currentList.length === 0) return;
        printLetters(currentList, new Date().toISOString().split('T')[0]);
    });
}());
</script>
