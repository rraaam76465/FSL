<!-- Print header (hidden on screen, shown when printing) -->
<div class="print-only print-header">
    <img src="assets/images/logos/First-Streamline-Logo.png" alt="First Streamline" class="print-logo">
    <div class="print-report-title">
        <h2 id="print-title">Billing Statement</h2>
        <p id="print-meta"></p>
    </div>
</div>

<div class="dashboard-welcome no-print">
    <h1 class="dashboard-title">Billings</h1>
    <p class="dashboard-subtitle">View generated statements of account</p>
</div>

<!-- Filters -->
<div class="card no-print">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Filters</h3>
    </div>
    <form id="filter-form" class="report-filters">
        <div class="form-group">
            <label>Billing Period</label>
            <select id="filter-period" name="period_code" class="form-control">
                <option value="">All Periods</option>
                <?php foreach ($billingPeriods as $bp): ?>
                    <option value="<?= htmlspecialchars($bp['period_code']) ?>"
                        <?= $bp['period_code'] === $defaultPeriod ? 'selected' : '' ?>>
                        <?= htmlspecialchars($bp['period_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Village</label>
            <select id="filter-village" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $v): ?>
                    <option value="<?= htmlspecialchars($v['village_code']) ?>">
                        <?= htmlspecialchars($v['village_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select id="filter-status" name="status" class="form-control">
                <option value="">All</option>
                <option value="paid">Paid</option>
                <option value="unpaid">Unpaid</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary" id="btn-load">
                <i class="bi bi-search"></i> Load
            </button>
        </div>
    </form>
</div>

<!-- Stats -->
<div class="stats-grid no-print" id="billings-stats" style="display:none;">
    <div class="stat-card">
        <div class="stat-number" id="stat-total-bills">0</div>
        <div class="stat-label">Total Bills</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" id="stat-total-amount">₱0.00</div>
        <div class="stat-label">Total Amount</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" id="stat-paid">0</div>
        <div class="stat-label">Paid</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" id="stat-unpaid">0</div>
        <div class="stat-label">Unpaid</div>
    </div>
</div>

<!-- Bills List -->
<div class="card" id="billings-panel" style="display:none;">
    <div class="table-header no-print">
        <h3 class="table-title"><i class="bi bi-file-text"></i> Bills</h3>
        <button class="btn btn-secondary" id="btn-print">
            <i class="bi bi-printer"></i> Print
        </button>
    </div>
    <div class="panel panel-page-scroll">
        <div class="grid-header billings-grid">
            <div>BILL #</div>
            <div>CIC</div>
            <div>CUSTOMER NAME</div>
            <div class="center">VLG</div>
            <div class="center">BILLING PERIOD</div>
            <div class="right">AMOUNT DUE</div>
            <div class="center">DUE DATE</div>
            <div>STATUS</div>
            <div>OR #</div>
        </div>
        <div class="grid-body" id="billings-body">
            <div class="empty-state">
                <i class="bi bi-file-text"></i>
                <p>Select filters and click Load to view billings.</p>
            </div>
        </div>
        <div class="pagination-bar no-print" id="billings-pagination" style="display:none;">
            <button class="page-btn" id="btn-prev" disabled>
                <i class="bi bi-chevron-left"></i> Prev
            </button>
            <span class="page-info" id="page-info"></span>
            <button class="page-btn" id="btn-next" disabled>
                Next <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    let currentPage = 1;
    let currentDueDate = '';

    function fmt(n) {
        return '₱' + parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits: 2});
    }
    function fmtDate(d) {
        if (!d) return '—';
        const parts = d.split('-');
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return months[parseInt(parts[1])-1] + ' ' + parseInt(parts[2]) + ', ' + parts[0];
    }

    // Auto-load latest period on page load
    loadBillings(1);

    document.getElementById('filter-form').addEventListener('submit', function(e) {
        e.preventDefault();
        loadBillings(1); // Reset to page 1 on new filter
    });

    document.getElementById('btn-prev').addEventListener('click', function() {
        if (currentPage > 1) loadBillings(currentPage - 1);
    });

    document.getElementById('btn-next').addEventListener('click', function() {
        loadBillings(currentPage + 1);
    });

    document.getElementById('btn-print').addEventListener('click', function() {
        const period  = document.getElementById('filter-period').value || 'All Periods';
        const village = document.getElementById('filter-village').options[document.getElementById('filter-village').selectedIndex].text;
        const status  = document.getElementById('filter-status').value || 'All';
        const now     = new Date().toLocaleDateString('en-PH', {year:'numeric', month:'long', day:'numeric'});

        const dueStr = currentDueDate ? '  |  Due: ' + fmtDate(currentDueDate) : '';
        document.getElementById('print-title').textContent = 'Billing Statement — ' + period;
        document.getElementById('print-meta').textContent  = 'Village: ' + village + dueStr + '  |  Status: ' + status + '  |  Printed: ' + now;

        // Blank document title so browser doesn't print it as a header
        const originalTitle = document.title;
        document.title = '';
        window.print();
        document.title = originalTitle;
    });

    function loadBillings(page) {
        const btn = document.getElementById('btn-load');
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Loading...';

        fetch('?page=billings', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action:       'get_billings',
                period_code:  document.getElementById('filter-period').value,
                village_code: document.getElementById('filter-village').value,
                status:       document.getElementById('filter-status').value,
                page:         page,
            })
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-search"></i> Load';

            if (!data.success) { const e=document.createElement('div');e.className='alert alert-error';e.style.cssText='position:fixed;top:20px;right:20px;z-index:9999;padding:12px 16px;border-radius:8px;';e.textContent=data.message;document.body.appendChild(e);setTimeout(()=>e.remove(),4000); return; }

            currentPage = data.page;

            // Capture due date from first bill (same for all bills in a period)
            if (data.bills.length > 0) currentDueDate = data.bills[0].due_date || '';

            // Update stats (always reflects full filtered set, not just current page)
            const s = data.stats;
            document.getElementById('stat-total-bills').textContent  = s.totalBills.toLocaleString();
            document.getElementById('stat-total-amount').textContent = fmt(s.totalAmount);
            document.getElementById('stat-paid').textContent         = s.paidBills.toLocaleString();
            document.getElementById('stat-unpaid').textContent       = s.unpaidBills.toLocaleString();
            document.getElementById('billings-stats').style.display  = '';
            document.getElementById('billings-panel').style.display  = '';

            // Render rows
            const body = document.getElementById('billings-body');
            if (!data.bills.length) {
                body.innerHTML = '<div class="empty-state"><i class="bi bi-file-text"></i><p>No bills found.</p></div>';
                document.getElementById('billings-pagination').style.display = 'none';
                return;
            }

            body.innerHTML = data.bills.map(b => {
                const isPaid  = ['paid','partial'].includes(b.status);
                const billNum = (b.bill_number || '—').replace(/^BILL-/, '').replace(/^20(\d{2}-)/, '$1');
                return `<div class="grid-row billings-grid">
                    <div data-label="Bill #"><span class="mono">${billNum}</span></div>
                    <div data-label="CIC">${b.cic}</div>
                    <div data-label="Customer">${b.lastname}, ${b.firstname}</div>
                    <div data-label="Village" class="center">${b.village_code}</div>
                    <div data-label="Period" class="center">${b.billing_period}</div>
                    <div data-label="Amount Due" class="right"><strong>${fmt(b.total_amount)}</strong></div>
                    <div data-label="Due Date" class="center">${fmtDate(b.due_date)}</div>
                    <div data-label="Status">
                        <span class="status-badge ${isPaid ? 'status-entered' : 'status-pending'}">
                            ${isPaid ? 'Paid' : 'Unpaid'}
                        </span>
                    </div>
                    <div data-label="OR #">${b.or_number || '—'}</div>
                </div>`;
            }).join('');

            // Update pagination
            const totalPages = data.total_pages;
            const start = (currentPage - 1) * data.per_page + 1;
            const end   = Math.min(currentPage * data.per_page, s.totalBills);

            document.getElementById('page-info').textContent =
                `Page ${currentPage} of ${totalPages}  ·  Showing ${start.toLocaleString()}–${end.toLocaleString()} of ${s.totalBills.toLocaleString()}`;

            document.getElementById('btn-prev').disabled = currentPage <= 1;
            document.getElementById('btn-next').disabled = currentPage >= totalPages;

            const pag = document.getElementById('billings-pagination');
            pag.style.display = totalPages > 1 ? '' : 'none';
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-search"></i> Load';
            console.error(err);
        });
    }
});
</script>
