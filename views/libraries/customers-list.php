<?php
// Account Export View — live filter preview + export
?>

<div class="dashboard-welcome">
    <h1 class="dashboard-title">Account List Export</h1>
    <p class="dashboard-subtitle">Filter accounts and export to Excel</p>
</div>

<!-- Filters + Export -->
<div class="card">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-funnel"></i> Export Filters</h3>
        <div style="display:flex; gap:0.5rem; align-items:center;">
            <span id="loading-indicator" style="display:none; color:var(--muted); font-size:0.85rem;">
                <i class="bi bi-arrow-clockwise"></i> Updating…
            </span>
            <button type="button" id="clear-btn" class="btn btn-secondary">
                <i class="bi bi-x-circle"></i> Clear
            </button>
            <button type="button" id="export-btn" class="btn btn-success">
                <i class="bi bi-file-excel"></i> Export to Excel
            </button>
        </div>
    </div>
    <div style="display:grid; grid-template-columns:2fr 1fr 1fr 1fr 1fr; gap:1rem; padding:1rem;">
        <div class="form-group">
            <label for="search-filter">Search (CIC / Name / Phone)</label>
            <input type="text" id="search-filter" class="form-control" placeholder="Leave blank to include all">
        </div>
        <div class="form-group">
            <label for="village-filter">Village</label>
            <select id="village-filter" class="form-control">
                <option value="">All Villages</option>
                <?php foreach ($villageCodes as $v): ?>
                    <option value="<?= htmlspecialchars($v['village_code']) ?>">
                        <?= htmlspecialchars($v['village_code']) ?> — <?= htmlspecialchars($v['village_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="status-filter">Status</label>
            <select id="status-filter" class="form-control">
                <option value="">All</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="on_hold">On Hold</option>
            </select>
        </div>
        <div class="form-group">
            <label for="rate-filter">Rate Class</label>
            <select id="rate-filter" class="form-control">
                <option value="">All</option>
                <option value="RES">Residential</option>
                <option value="COM">Commercial</option>
                <option value="SEMI">Semi-Commercial</option>
                <option value="IND">Industrial</option>
                <option value="INST">Institutional</option>
            </select>
        </div>
        <div class="form-group">
            <label for="sc-filter">Senior Citizen</label>
            <select id="sc-filter" class="form-control">
                <option value="">All</option>
                <option value="1">SC Only</option>
                <option value="0">Non-SC</option>
            </select>
        </div>
    </div>
</div>

<!-- Live Summary -->
<div class="card" style="margin-top:1rem;">
    <div class="table-header">
        <h3 class="table-title"><i class="bi bi-bar-chart"></i> Export Summary</h3>
        <span id="filter-desc" style="color:var(--muted); font-size:0.875rem;">All accounts</span>
    </div>
    <div id="summary-stats" style="display:grid; grid-template-columns:repeat(5,1fr); gap:1rem; padding:1rem;">
        <div style="text-align:center; padding:0.75rem; background:var(--bg); border-radius:8px;">
            <div id="stat-total" style="font-size:1.75rem; font-weight:700;"><?= number_format($stats['total_customers']) ?></div>
            <div style="font-size:0.8rem; color:var(--muted);">Will Export</div>
        </div>
        <div style="text-align:center; padding:0.75rem; background:var(--bg); border-radius:8px;">
            <div id="stat-active" style="font-size:1.75rem; font-weight:700; color:var(--success);"><?= number_format($stats['active_customers']) ?></div>
            <div style="font-size:0.8rem; color:var(--muted);">Active</div>
        </div>
        <div style="text-align:center; padding:0.75rem; background:var(--bg); border-radius:8px;">
            <div id="stat-inactive" style="font-size:1.75rem; font-weight:700; color:var(--muted);"><?= number_format($stats['inactive_customers']) ?></div>
            <div style="font-size:0.8rem; color:var(--muted);">Inactive</div>
        </div>
        <div style="text-align:center; padding:0.75rem; background:var(--bg); border-radius:8px;">
            <div id="stat-sc" style="font-size:1.75rem; font-weight:700; color:var(--warning);"><?= number_format($stats['senior_citizens']) ?></div>
            <div style="font-size:0.8rem; color:var(--muted);">Senior Citizens</div>
        </div>
        <div style="text-align:center; padding:0.75rem; background:var(--bg); border-radius:8px;">
            <div id="stat-contracts" style="font-size:1.75rem; font-weight:700; color:var(--primary);"><?= number_format($stats['with_contracts']) ?></div>
            <div style="font-size:0.8rem; color:var(--muted);">With Contracts</div>
        </div>
    </div>
</div>

<script>
(function () {
    let currentFilters = {};
    let debounceTimer = null;

    const selects = ['village-filter', 'status-filter', 'rate-filter', 'sc-filter'];
    const searchInput = document.getElementById('search-filter');

    // Dropdowns: update immediately on change
    selects.forEach(id => {
        document.getElementById(id).addEventListener('change', () => fetchSummary());
    });

    // Text search: debounce 400ms
    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchSummary(), 400);
    });

    document.getElementById('clear-btn').addEventListener('click', () => {
        searchInput.value = '';
        selects.forEach(id => document.getElementById(id).value = '');
        fetchSummary();
    });

    document.getElementById('export-btn').addEventListener('click', () => {
        const params = new URLSearchParams({ action: 'export_excel', ...currentFilters });
        window.location.href = '?page=customers-list&' + params.toString();
    });

    function getFilters() {
        return {
            search_filter:         searchInput.value.trim(),
            village_filter:        document.getElementById('village-filter').value,
            status_filter:         document.getElementById('status-filter').value,
            rate_class_filter:     document.getElementById('rate-filter').value,
            senior_citizen_filter: document.getElementById('sc-filter').value,
            contract_status_filter: ''
        };
    }

    async function fetchSummary() {
        const filters = getFilters();
        currentFilters = filters;

        document.getElementById('loading-indicator').style.display = '';

        try {
            const body = new URLSearchParams({ action: 'filter_ajax', page_num: 1, ...filters });
            const resp = await fetch('?page=customers-list', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            });
            const data = await resp.json();
            const s = data.stats;
            if (s) updateStats(s);
            updateFilterDesc(filters);
        } catch (e) {
            // silently ignore — stale counts are acceptable
        } finally {
            document.getElementById('loading-indicator').style.display = 'none';
        }
    }

    function updateStats(s) {
        document.getElementById('stat-total').textContent     = parseInt(s.total_customers   || 0).toLocaleString();
        document.getElementById('stat-active').textContent    = parseInt(s.active_customers  || 0).toLocaleString();
        document.getElementById('stat-inactive').textContent  = parseInt(s.inactive_customers|| 0).toLocaleString();
        document.getElementById('stat-sc').textContent        = parseInt(s.senior_citizens   || 0).toLocaleString();
        document.getElementById('stat-contracts').textContent = parseInt(s.with_contracts    || 0).toLocaleString();
    }

    function updateFilterDesc(f) {
        const parts = [];
        if (f.village_filter)        parts.push('Village: ' + f.village_filter);
        if (f.status_filter)         parts.push('Status: ' + f.status_filter);
        if (f.rate_class_filter)     parts.push('Rate: ' + f.rate_class_filter);
        if (f.senior_citizen_filter === '1') parts.push('Senior Citizens only');
        if (f.senior_citizen_filter === '0') parts.push('Non-Senior Citizens');
        if (f.search_filter)         parts.push('"' + f.search_filter + '"');
        document.getElementById('filter-desc').textContent = parts.length ? parts.join(' · ') : 'All accounts';
    }
})();
</script>
