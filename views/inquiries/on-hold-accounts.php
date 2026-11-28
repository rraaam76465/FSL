<div class="dashboard-welcome">
    <h1 class="dashboard-title">On-Hold Accounts</h1>
    <p class="dashboard-subtitle">Accounts currently suspended — service charges suspended until hold is resolved</p>
</div>

<!-- Lift Hold confirm modal -->
<?php if (in_array($_SESSION['role'] ?? '', ['admin','system_admin','office_manager'])): ?>
<div id="oha-lift-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9100;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong style="font-size:1rem;"><i class="bi bi-play-circle" style="color:var(--success,#16a34a);margin-right:6px;"></i>Lift Hold</strong>
            <button id="oha-lift-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="oha-lift-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="display:flex;gap:.5rem;justify-content:flex-end;">
            <button id="oha-lift-no" class="btn btn-secondary">Cancel</button>
            <button id="oha-lift-yes" class="btn btn-success"><i class="bi bi-play-circle"></i> Lift Hold</button>
        </div>
        <input type="hidden" id="oha-lift-id">
    </div>
</div>
<?php endif; ?>

<!-- Notification modal -->
<div id="oha-notif" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9000;align-items:center;justify-content:center;">
    <div style="background:var(--card,#fff);border:1px solid var(--border,#e2e8f0);border-radius:8px;padding:24px;min-width:320px;max-width:440px;width:90%;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="oha-notif-title" style="font-size:1rem;"></strong>
            <button id="oha-notif-close" style="background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted,#64748b);">&times;</button>
        </div>
        <p id="oha-notif-msg" style="font-size:.9rem;color:var(--text,#1e293b);margin-bottom:16px;line-height:1.5;"></p>
        <div style="text-align:right;">
            <button id="oha-notif-ok" class="btn btn-primary" style="min-width:80px;">OK</button>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Filter Accounts</h3>
    </div>
    <form id="oha-filter-form" class="report-filters">
        <div class="form-group">
            <label for="oha-village">Village</label>
            <select id="oha-village" name="village_code" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villages as $v): ?>
                    <option value="<?= htmlspecialchars($v['village_code']) ?>"><?= htmlspecialchars($v['village_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="oha-cause">Hold Cause</label>
            <select id="oha-cause" name="cause_code" class="form-control">
                <option value="">All Causes</option>
                <?php foreach ($causes as $c): ?>
                    <option value="<?= htmlspecialchars($c['code']) ?>"><?= htmlspecialchars($c['code']) ?> — <?= htmlspecialchars($c['description']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="oha-search">Search</label>
            <input type="text" id="oha-search" name="search" class="form-control" placeholder="CIC or customer name">
        </div>
    </form>
</div>

<!-- Stats -->
<div id="oha-stats" style="display:none;grid-template-columns:repeat(3,1fr);gap:1rem;margin-top:1rem;">
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="oha-stat-total" style="font-size:2rem;font-weight:700;color:var(--warning,#f59e0b);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Accounts On Hold</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="oha-stat-balance" style="font-size:1.6rem;font-weight:700;color:var(--danger,#dc3545);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Total Outstanding Balance</div>
    </div>
    <div class="card" style="padding:1.25rem;text-align:center;">
        <div id="oha-stat-avg" style="font-size:2rem;font-weight:700;color:var(--primary,#3b82f6);">—</div>
        <div style="font-size:.8rem;color:var(--muted,#64748b);margin-top:4px;">Avg. Days On Hold</div>
    </div>
</div>

<!-- Results -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-pause-circle"></i> On-Hold Accounts</h3>
        <span id="oha-count" style="color:var(--muted,#64748b);font-size:.875rem;"></span>
    </div>

    <div id="oha-loading" style="display:none;padding:32px;text-align:center;color:var(--muted,#64748b);">
        <i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;display:inline-block;font-size:1.4rem;"></i>
        <span style="margin-left:8px;font-size:.9rem;">Loading...</span>
    </div>

    <div id="oha-empty" class="empty-state" style="display:none;">
        <i class="bi bi-pause-circle" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>No on-hold accounts found.</p>
        <p style="font-size:.85rem;">Try adjusting your filters or check back later.</p>
    </div>

    <div id="oha-initial" class="empty-state">
        <i class="bi bi-funnel" style="font-size:2.5rem;color:var(--muted,#94a3b8);"></i>
        <p>Use the filters above and click <strong>Search</strong> to load results.</p>
    </div>

    <div id="oha-grid-wrap" style="display:none;">
        <div class="grid-header oha-grid">
            <div>#</div>
            <div>CIC</div>
            <div>Customer Name</div>
            <div>Village</div>
            <div>Hold Cause</div>
            <div>Date Held</div>
            <div>Days</div>
            <div class="right">Outstanding</div>
            <?php if (in_array($_SESSION['role'] ?? '', ['admin','system_admin','office_manager'])): ?>
            <div></div>
            <?php endif; ?>
        </div>
        <div id="oha-grid-body"></div>
    </div>
</div>

<style>
.oha-grid {
    grid-template-columns: 40px 110px 1fr 140px 200px 100px 56px 120px <?= in_array($_SESSION['role'] ?? '', ['admin','system_admin','office_manager']) ? '80px' : '' ?>;
}
@media (max-width: 768px) {
    .oha-grid { grid-template-columns: 1fr; }
}
</style>

<script>
(function () {
    const OHA_IS_ADMIN = <?= json_encode(in_array($_SESSION['role'] ?? '', ['admin','system_admin','office_manager'])) ?>;

    const form       = document.getElementById('oha-filter-form');
    const loading    = document.getElementById('oha-loading');
    const empty      = document.getElementById('oha-empty');
    const initial    = document.getElementById('oha-initial');
    const gridWrap   = document.getElementById('oha-grid-wrap');
    const gridBody   = document.getElementById('oha-grid-body');
    const countEl    = document.getElementById('oha-count');
    const statsEl    = document.getElementById('oha-stats');
    const statTotal  = document.getElementById('oha-stat-total');
    const statBal    = document.getElementById('oha-stat-balance');
    const statAvg    = document.getElementById('oha-stat-avg');
    const notifModal = document.getElementById('oha-notif');

    function showNotif(title, msg) {
        document.getElementById('oha-notif-title').textContent = title;
        document.getElementById('oha-notif-msg').textContent   = msg;
        notifModal.style.display = 'flex';
    }
    document.getElementById('oha-notif-close').addEventListener('click', () => notifModal.style.display = 'none');
    document.getElementById('oha-notif-ok').addEventListener('click', () => notifModal.style.display = 'none');

    // Lift Hold modal
    if (OHA_IS_ADMIN) {
        document.getElementById('oha-lift-close').onclick =
        document.getElementById('oha-lift-no').onclick = () =>
            document.getElementById('oha-lift-modal').style.display = 'none';

        document.getElementById('oha-lift-yes').onclick = () => {
            const id = document.getElementById('oha-lift-id').value;
            const fd = new FormData();
            fd.append('action', 'lift_hold');
            fd.append('customer_id', id);
            fetch('?page=on-hold-accounts', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: fd
            })
            .then(r => r.json())
            .then(res => {
                document.getElementById('oha-lift-modal').style.display = 'none';
                showNotif(res.success ? 'Done' : 'Error', res.message || 'An error occurred.');
                if (res.success) loadAccounts();
            })
            .catch(() => { document.getElementById('oha-lift-modal').style.display = 'none'; showNotif('Error', 'Network error.'); });
        };
    }

    function fmt(n) {
        return '₱' + parseFloat(n).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
    function fmtDate(d) {
        if (!d) return '—';
        const dt = new Date(d);
        return dt.toLocaleDateString('en-PH', {month: 'short', day: 'numeric', year: 'numeric'});
    }

    function loadAccounts() {
        const fd = new FormData(form);
        fd.append('action', 'load_accounts');

        initial.style.display  = 'none';
        empty.style.display    = 'none';
        gridWrap.style.display = 'none';
        statsEl.style.display  = 'none';
        loading.style.display  = 'block';
        countEl.textContent    = '';

        fetch('?page=on-hold-accounts', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data.success) { showNotif('Error', data.message || 'Failed to load accounts.'); return; }

            const accounts = data.accounts;
            countEl.textContent = accounts.length + ' account' + (accounts.length !== 1 ? 's' : '');

            if (accounts.length === 0) { empty.style.display = 'block'; return; }

            // Stats
            const totalDays = accounts.reduce((s, a) => s + (parseInt(a.days_on_hold) || 0), 0);
            const avgDays   = accounts.length > 0 ? Math.round(totalDays / accounts.length) : 0;
            statTotal.textContent = accounts.length;
            statBal.textContent   = fmt(data.total_balance);
            statAvg.textContent   = avgDays + 'd';
            statsEl.style.display = 'grid';

            // Grid
            gridBody.innerHTML = '';
            accounts.forEach((a, i) => {
                const days = parseInt(a.days_on_hold) || 0;
                const daysColor = days > 90 ? 'var(--danger,#dc3545)' : days > 30 ? 'var(--warning,#f59e0b)' : 'var(--text,#1e293b)';
                const bal = parseFloat(a.outstanding_balance);

                const row = document.createElement('div');
                row.className = 'grid-row oha-grid';
                const liftBtn = OHA_IS_ADMIN
                    ? `<div data-label="Action"><div class="action-buttons">
                        <button class="action-btn" title="Lift Hold" style="color:var(--success,#16a34a);"
                            onclick="ohaLiftHold(${a.id},'${esc(a.customer_name)}')">
                            <i class="bi bi-play-circle"></i>
                        </button></div></div>`
                    : '';

                row.innerHTML = `
                    <div data-label="#">${i + 1}</div>
                    <div data-label="CIC"><code style="font-size:.82rem;">${esc(a.cic)}</code></div>
                    <div data-label="Customer Name"><strong>${esc(a.customer_name)}</strong></div>
                    <div data-label="Village" style="font-size:.85rem;">${esc(a.village_name)}</div>
                    <div data-label="Hold Cause" style="font-size:.83rem;">
                        ${a.hold_cause_code ? `<span class="status-badge" style="background:rgba(245,158,11,.1);color:var(--warning,#f59e0b);border:1px solid rgba(245,158,11,.25);">${esc(a.hold_cause_code)}</span>` : ''}
                        <span style="color:var(--muted,#64748b);margin-left:4px;">${esc(a.cause_description)}</span>
                    </div>
                    <div data-label="Date Held" style="font-size:.85rem;">${fmtDate(a.held_at)}</div>
                    <div data-label="Days" style="font-weight:600;color:${daysColor};">${a.held_at ? days : '—'}</div>
                    <div data-label="Outstanding" class="right" style="font-weight:600;${bal > 0 ? 'color:var(--danger,#dc3545);' : ''}">${fmt(bal)}</div>
                    ${liftBtn}
                `;
                gridBody.appendChild(row);
            });
            gridWrap.style.display = 'block';
        })
        .catch(() => { loading.style.display = 'none'; showNotif('Error', 'Network error. Please try again.'); });
    }

    function esc(s) {
        if (!s) return '—';
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    let ohaSearchTimeout = null;
    document.getElementById('oha-village').addEventListener('change', loadAccounts);
    document.getElementById('oha-cause').addEventListener('change', loadAccounts);
    document.getElementById('oha-search').addEventListener('input', function() {
        clearTimeout(ohaSearchTimeout);
        ohaSearchTimeout = setTimeout(loadAccounts, 300);
    });

    // Auto-load on page open
    loadAccounts();
}());

function ohaLiftHold(id, name) {
    document.getElementById('oha-lift-id').value  = id;
    document.getElementById('oha-lift-msg').textContent = 'Remove hold from ' + name + '? The account will be restored to Active.';
    document.getElementById('oha-lift-modal').style.display = 'flex';
}
</script>
