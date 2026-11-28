<div class="dashboard-welcome">
    <h1 class="dashboard-title">Collections</h1>
    <p class="dashboard-subtitle">Daily collection report</p>
</div>

<!-- Date Filter -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Filter</h3>
    </div>
    <form id="filter-form" class="report-filters">
        <div class="form-group">
            <label>Date</label>
            <input type="date" id="filter-date" name="date" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary" id="btn-load">
                <i class="bi bi-search"></i> Load
            </button>
        </div>
    </form>
</div>

<!-- Summary Stats -->
<div class="stats-grid" id="collections-stats" style="display:none;">
    <div class="stat-card">
        <div class="stat-number" id="stat-count">0</div>
        <div class="stat-label">Transactions</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" id="stat-total">₱0.00</div>
        <div class="stat-label">Total Collected</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" id="stat-penalty">₱0.00</div>
        <div class="stat-label">Penalties</div>
    </div>
    <div class="stat-card">
        <div class="stat-number" id="stat-discount">₱0.00</div>
        <div class="stat-label">Discounts Given</div>
    </div>
</div>

<!-- Payment Method Breakdown -->
<div class="card" id="method-panel" style="display:none;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-bar-chart"></i> By Payment Method</h3>
    </div>
    <div class="panel" id="method-body"></div>
</div>

<!-- OR List -->
<div class="card" id="collections-panel" style="display:none;">
    <div class="table-header">
        <h3 class="table-title" id="collections-title"><i class="bi bi-receipt"></i> O.R. List</h3>
        <button class="btn btn-secondary" id="btn-print">
            <i class="bi bi-printer"></i> Print DCR
        </button>
    </div>
    <div class="panel panel-page-scroll">
        <div class="grid-header collections-grid">
            <div>OR #</div>
            <div>CIC</div>
            <div>CUSTOMER NAME</div>
            <div>VILLAGE</div>
            <div>BILLING PERIOD</div>
            <div>METHOD</div>
            <div class="right">AMOUNT</div>
            <div class="right">PENALTY</div>
            <div>TIME</div>
        </div>
        <div class="grid-body" id="collections-body">
            <div class="empty-state">
                <i class="bi bi-wallet2"></i>
                <p>Select a date and click Load to view collections.</p>
            </div>
        </div>
        <div id="collections-footer" class="grid-footer" style="display:none;">
            <span>OR Range: <strong id="or-range">—</strong></span>
            <span>Total: <strong id="footer-total">₱0.00</strong></span>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    function fmt(n) {
        return '₱' + parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits: 2});
    }
    function fmtTime(dt) {
        if (!dt) return '—';
        const d = new Date(dt);
        return d.toLocaleTimeString('en-PH', {hour: '2-digit', minute: '2-digit'});
    }
    function fmtDateLong(d) {
        if (!d) return '';
        const parts = d.split('-');
        const months = ['January','February','March','April','May','June',
                        'July','August','September','October','November','December'];
        return months[parseInt(parts[1])-1] + ' ' + parseInt(parts[2]) + ', ' + parts[0];
    }

    document.getElementById('filter-form').addEventListener('submit', function(e) {
        e.preventDefault();
        loadCollections();
    });

    document.getElementById('btn-print').addEventListener('click', function() {
        window.print();
    });

    function loadCollections() {
        const btn = document.getElementById('btn-load');
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Loading...';

        fetch('?page=collections', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'get_collections',
                date: document.getElementById('filter-date').value
            })
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-search"></i> Load';

            if (!data.success) { const e=document.createElement('div');e.className='alert alert-error';e.style.cssText='position:fixed;top:20px;right:20px;z-index:9999;padding:12px 16px;border-radius:8px;';e.textContent=data.message;document.body.appendChild(e);setTimeout(()=>e.remove(),4000); return; }

            document.getElementById('stat-count').textContent    = data.total_count;
            document.getElementById('stat-total').textContent    = fmt(data.total_collected);
            document.getElementById('stat-penalty').textContent  = fmt(data.total_penalty);
            document.getElementById('stat-discount').textContent = fmt(data.total_discount);
            document.getElementById('collections-stats').style.display = '';

            // Method breakdown
            const methodPanel = document.getElementById('method-panel');
            if (data.by_method.length) {
                document.getElementById('method-body').innerHTML = data.by_method.map(m => `
                    <div class="grid-row" style="grid-template-columns:1fr auto;">
                        <div>${m.method_name}</div>
                        <div class="right">${m.count} transaction${m.count != 1 ? 's' : ''} &nbsp;—&nbsp; <strong>${fmt(m.total)}</strong></div>
                    </div>
                `).join('');
                methodPanel.style.display = '';
            }

            // Title with date
            const date = document.getElementById('filter-date').value;
            document.getElementById('collections-title').innerHTML =
                `<i class="bi bi-receipt"></i> O.R. List — ${fmtDateLong(date)}`;
            document.getElementById('collections-panel').style.display = '';

            const body = document.getElementById('collections-body');
            if (!data.payments.length) {
                body.innerHTML = '<div class="empty-state"><i class="bi bi-wallet2"></i><p>No collections for this date.</p></div>';
                document.getElementById('collections-footer').style.display = 'none';
                return;
            }

            body.innerHTML = data.payments.map(p => `
                <div class="grid-row collections-grid">
                    <div data-label="OR #"><strong>${p.or_number}</strong></div>
                    <div data-label="CIC">${p.cic}</div>
                    <div data-label="Customer">${p.lastname}, ${p.firstname}</div>
                    <div data-label="Village">${p.village_name}</div>
                    <div data-label="Period">${p.billing_period}</div>
                    <div data-label="Method">${p.method_name}</div>
                    <div data-label="Amount" class="right"><strong>${fmt(p.payment_amount)}</strong></div>
                    <div data-label="Penalty" class="right">${parseFloat(p.penalty_amount||0) > 0 ? fmt(p.penalty_amount) : '—'}</div>
                    <div data-label="Time">${fmtTime(p.created_at)}</div>
                </div>
            `).join('');

            document.getElementById('or-range').textContent  = data.or_from + ' – ' + data.or_to;
            document.getElementById('footer-total').textContent = fmt(data.total_collected);
            document.getElementById('collections-footer').style.display = 'flex';
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-search"></i> Load';
            console.error(err);
        });
    }
});
</script>
