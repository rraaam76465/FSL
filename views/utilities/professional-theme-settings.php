<?php
$tsColors = $themeSettings['colors'] ?? [];
function tsVal($arr, $name, $default) {
    foreach ($arr as $s) {
        if (($s['variable_name'] ?? '') === $name) return $s['current_value'];
    }
    return $default;
}
$currentPrimary = strtolower(tsVal($tsColors, 'color_primary_500', '#3b82f6'));
$themePrimaryMap = ['light'=>'#3b82f6','dark'=>'#60a5fa','ocean'=>'#0891b2','forest'=>'#16a34a','warm'=>'#d97706'];
$activeTheme = 'custom';
foreach ($themePrimaryMap as $tn => $tp) {
    if ($currentPrimary === $tp) { $activeTheme = $tn; break; }
}
?>
<style>
.theme-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
}
.theme-card {
    border: 2px solid var(--color-border-default, #e2e8f0);
    border-radius: 10px;
    padding: 1.25rem;
    cursor: pointer;
    transition: border-color 0.15s, box-shadow 0.15s;
    background: var(--color-card, #fff);
    position: relative;
}
.theme-card:hover {
    border-color: var(--color-primary-400, #60a5fa);
    box-shadow: 0 0 0 3px var(--color-primary-50, #eff6ff);
}
.theme-card.active {
    border-color: var(--color-primary-500, #3b82f6);
    box-shadow: 0 0 0 3px var(--color-primary-50, #eff6ff);
}
.theme-card.active .theme-check {
    display: flex;
}
.theme-check {
    display: none;
    position: absolute;
    top: 0.75rem;
    right: 0.75rem;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: var(--color-primary-500, #3b82f6);
    color: #fff;
    align-items: center;
    justify-content: center;
    font-size: 11px;
}
.theme-name {
    font-weight: 600;
    font-size: 0.9375rem;
    color: #0f172a;
    margin-bottom: 0.25rem;
}
.theme-desc {
    font-size: 0.8125rem;
    color: #64748b;
    margin-bottom: 0.875rem;
    line-height: 1.4;
}
.theme-dots {
    display: flex;
    gap: 6px;
    align-items: center;
}
.theme-dot {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: 1.5px solid rgba(0,0,0,0.10);
    flex-shrink: 0;
}
.ts-two-col {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.ts-preview-panel {
    background: var(--color-card, #fff);
    border: 1px solid var(--color-border-default, #e2e8f0);
    border-radius: 8px;
    padding: 1.25rem;
}
.ts-preview-label {
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #94a3b8;
    margin-bottom: 0.625rem;
}
.ts-mock-page {
    border: 1px solid var(--color-border-default,#e2e8f0);
    border-radius: 8px;
    overflow: hidden;
    font-size: 0.75rem;
}
.ts-mock-nav {
    background: var(--color-primary-500,#3b82f6);
    padding: 8px 14px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.ts-mock-logo {
    color: #fff;
    font-weight: 700;
    font-size: 0.8rem;
    margin-right: 8px;
}
.ts-mock-nav-item {
    color: rgba(255,255,255,0.75);
    font-size: 0.72rem;
    padding: 3px 8px;
    border-radius: 4px;
}
.ts-mock-nav-active {
    background: rgba(255,255,255,0.2);
    color: #fff;
}
.ts-mock-body {
    background: var(--color-surface,#f8fafc);
    padding: 14px;
}
.ts-mock-card-box {
    background: var(--color-card,#fff);
    border: 1px solid var(--color-border-default,#e2e8f0);
    border-radius: 6px;
    overflow: hidden;
}
.ts-mock-card-hdr {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    border-bottom: 1px solid var(--color-border-default,#e2e8f0);
    background: var(--color-card,#fff);
}
.ts-mock-card-title {
    font-weight: 600;
    color: var(--color-text-primary,#1e293b);
    font-size: 0.8rem;
}
.ts-mock-count {
    font-weight: 400;
    color: #94a3b8;
    font-size: 0.7rem;
    margin-left: 4px;
}
.ts-mock-btn {
    font-size: 0.6875rem !important;
    padding: 4px 10px !important;
}
.ts-mock-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 14px;
    border-bottom: 1px solid var(--color-border-default,#e2e8f0);
}
.ts-mock-row:last-of-type { border-bottom: none; }
.ts-mock-cell-name { flex: 1; color: var(--color-text-primary,#1e293b); font-weight: 500; }
.ts-mock-cell-vil  { color: #94a3b8; min-width: 80px; }
.ts-mock-form-row  { display: flex; gap: 6px; padding: 10px 14px; border-top: 1px solid var(--color-border-default,#e2e8f0); justify-content: flex-end; }
.ts-msg-box {
    display: none;
    margin-top: 0.875rem;
    padding: 0.5rem 0.75rem;
    border-radius: 6px;
    font-size: 0.8125rem;
}
</style>

<div class="card">
    <div class="table-header">
        <h2><i class="bi bi-palette"></i> Theme Settings</h2>
        <div class="action-buttons">
            <button class="btn btn-secondary" id="ts-cancel-btn" onclick="tsCancel()" style="display:none;">
                <i class="bi bi-x-circle"></i> Cancel
            </button>
            <button class="btn btn-success" id="ts-apply-btn" onclick="tsApply()" disabled>
                <i class="bi bi-check-circle"></i> Apply Changes
            </button>
        </div>
    </div>

    <div style="padding:1.5rem;">
        <div class="ts-two-col">

            <!-- Theme cards -->
            <div>
                <p style="font-size:0.875rem;color:#64748b;margin:0 0 1rem;">
                    Select a theme to preview it. Click <strong>Apply Changes</strong> to save.
                </p>
                <div class="theme-grid" style="grid-template-columns: repeat(3, 1fr);">

                    <!-- Light -->
                    <div class="theme-card <?= $activeTheme==='light' ? 'active' : '' ?>" id="tc-light" onclick="tsSelectTheme('light')">
                        <div class="theme-check"><i class="bi bi-check"></i></div>
                        <div class="theme-name">Light</div>
                        <div class="theme-desc">Default white background with a blue accent</div>
                        <div class="theme-dots">
                            <div class="theme-dot" style="background:#3b82f6;"></div>
                            <div class="theme-dot" style="background:#eff6ff;box-shadow:inset 0 0 0 1px #e2e8f0;"></div>
                            <div class="theme-dot" style="background:#ffffff;box-shadow:inset 0 0 0 1px #e2e8f0;"></div>
                            <div class="theme-dot" style="background:#f8fafc;box-shadow:inset 0 0 0 1px #e2e8f0;"></div>
                            <div class="theme-dot" style="background:#22c55e;"></div>
                        </div>
                    </div>

                    <!-- Dark -->
                    <div class="theme-card <?= $activeTheme==='dark' ? 'active' : '' ?>" id="tc-dark" onclick="tsSelectTheme('dark')" style="background:#1e293b;border-color:<?= $activeTheme==='dark' ? '#60a5fa' : '#334155' ?>;">
                        <div class="theme-check" style="background:#60a5fa;"><i class="bi bi-check"></i></div>
                        <div class="theme-name" style="color:#f1f5f9;">Dark</div>
                        <div class="theme-desc" style="color:#94a3b8;">Dark navy background with a light blue accent</div>
                        <div class="theme-dots">
                            <div class="theme-dot" style="background:#60a5fa;"></div>
                            <div class="theme-dot" style="background:#0f2744;box-shadow:inset 0 0 0 1px #475569;"></div>
                            <div class="theme-dot" style="background:#0f172a;box-shadow:inset 0 0 0 1px #475569;"></div>
                            <div class="theme-dot" style="background:#1e293b;box-shadow:inset 0 0 0 1px #475569;"></div>
                            <div class="theme-dot" style="background:#22c55e;"></div>
                        </div>
                    </div>

                    <!-- Ocean -->
                    <div class="theme-card <?= $activeTheme==='ocean' ? 'active' : '' ?>" id="tc-ocean" onclick="tsSelectTheme('ocean')">
                        <div class="theme-check"><i class="bi bi-check"></i></div>
                        <div class="theme-name">Ocean</div>
                        <div class="theme-desc">Cool teal accent with light blue-tinted backgrounds</div>
                        <div class="theme-dots">
                            <div class="theme-dot" style="background:#0891b2;" title="Primary"></div>
                            <div class="theme-dot" style="background:#ecfeff;" title="Primary Light"></div>
                            <div class="theme-dot" style="background:#f0f9ff;" title="Background"></div>
                            <div class="theme-dot" style="background:#e0f2fe;" title="Surface"></div>
                            <div class="theme-dot" style="background:#22c55e;" title="Success"></div>
                        </div>
                    </div>

                    <!-- Forest -->
                    <div class="theme-card <?= $activeTheme==='forest' ? 'active' : '' ?>" id="tc-forest" onclick="tsSelectTheme('forest')">
                        <div class="theme-check"><i class="bi bi-check"></i></div>
                        <div class="theme-name">Forest</div>
                        <div class="theme-desc">Fresh green accent with soft, natural backgrounds</div>
                        <div class="theme-dots">
                            <div class="theme-dot" style="background:#16a34a;" title="Primary"></div>
                            <div class="theme-dot" style="background:#f0fdf4;" title="Primary Light"></div>
                            <div class="theme-dot" style="background:#f7fdf9;" title="Background"></div>
                            <div class="theme-dot" style="background:#f0fdf4;" title="Surface"></div>
                            <div class="theme-dot" style="background:#0891b2;" title="Info"></div>
                        </div>
                    </div>

                    <!-- Warm -->
                    <div class="theme-card <?= $activeTheme==='warm' ? 'active' : '' ?>" id="tc-warm" onclick="tsSelectTheme('warm')">
                        <div class="theme-check"><i class="bi bi-check"></i></div>
                        <div class="theme-name">Warm</div>
                        <div class="theme-desc">Amber accent with warm off-white backgrounds</div>
                        <div class="theme-dots">
                            <div class="theme-dot" style="background:#d97706;" title="Primary"></div>
                            <div class="theme-dot" style="background:#fffbeb;" title="Primary Light"></div>
                            <div class="theme-dot" style="background:#fffdf7;" title="Background"></div>
                            <div class="theme-dot" style="background:#fffbeb;" title="Surface"></div>
                            <div class="theme-dot" style="background:#22c55e;" title="Success"></div>
                        </div>
                    </div>

                </div>

                <div class="ts-msg-box" id="ts-msg"></div>
            </div>

            <!-- Live preview -->
            <div class="ts-preview-panel">
                <div class="ts-preview-label">Live Preview</div>
                <div class="ts-mock-page">
                    <!-- Mock nav -->
                    <div class="ts-mock-nav">
                        <span class="ts-mock-logo"><i class="bi bi-droplet-fill"></i> First Streamline</span>
                        <span class="ts-mock-nav-item ts-mock-nav-active">Transactions</span>
                        <span class="ts-mock-nav-item">Reports</span>
                        <span class="ts-mock-nav-item">Utilities</span>
                    </div>
                    <!-- Mock page body -->
                    <div class="ts-mock-body">
                        <div class="ts-mock-card-box">
                            <!-- Card header -->
                            <div class="ts-mock-card-hdr">
                                <span class="ts-mock-card-title">Customers <span class="ts-mock-count">24 total</span></span>
                                <button class="btn btn-primary ts-mock-btn"><i class="bi bi-plus"></i> Add Customer</button>
                            </div>
                            <!-- Grid rows -->
                            <div class="ts-mock-row">
                                <span class="ts-mock-cell-name">Juan dela Cruz</span>
                                <span class="ts-mock-cell-vil">San Nicolas II</span>
                                <span class="status-badge" style="background:var(--color-primary-50,#eff6ff);color:var(--color-primary-600,#2563eb);">Active</span>
                            </div>
                            <div class="ts-mock-row">
                                <span class="ts-mock-cell-name">Maria Santos</span>
                                <span class="ts-mock-cell-vil">Bayanan</span>
                                <span class="status-badge" style="background:#fffbeb;color:#d97706;">On Hold</span>
                            </div>
                            <div class="ts-mock-row">
                                <span class="ts-mock-cell-name">Pedro Reyes</span>
                                <span class="ts-mock-cell-vil">Molino III</span>
                                <span class="status-badge" style="background:#fef2f2;color:#dc2626;">Disconnected</span>
                            </div>
                            <!-- Form actions sample -->
                            <div class="ts-mock-form-row">
                                <button class="btn btn-success ts-mock-btn"><i class="bi bi-check-circle"></i> Save</button>
                                <button class="btn btn-secondary ts-mock-btn"><i class="bi bi-x-circle"></i> Cancel</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div><!-- /.ts-preview-panel -->

        </div>
    </div>
</div>

<!-- Reset Confirm Modal -->
<div id="ts-reset-modal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="max-width:380px;">
        <h3 class="modal-title">Apply Theme?</h3>
        <p id="ts-modal-msg" style="margin:0 0 1.25rem;color:#64748b;font-size:0.875rem;"></p>
        <div class="form-actions">
            <button class="btn btn-success" id="ts-modal-confirm"><i class="bi bi-check-circle"></i> Apply</button>
            <button class="btn btn-secondary" onclick="document.getElementById('ts-reset-modal').style.display='none'"><i class="bi bi-x-circle"></i> Cancel</button>
        </div>
    </div>
</div>

<script>
(function() {
    const THEMES = {
        light: {
            name: 'Light',
            vars: {
                '--color-primary-50':     '#eff6ff',
                '--color-primary-100':    '#dbeafe',
                '--color-primary-200':    '#bfdbfe',
                '--color-primary-300':    '#93c5fd',
                '--color-primary-400':    '#60a5fa',
                '--color-primary-500':    '#3b82f6',
                '--color-primary-600':    '#2563eb',
                '--color-primary-700':    '#1d4ed8',
                '--color-background':     '#ffffff',
                '--color-surface':        '#f8fafc',
                '--color-card':           '#ffffff',
                '--color-gray-50':        '#f8fafc',
                '--color-gray-100':       '#f1f5f9',
                '--color-text-primary':   '#1e293b',
                '--color-border-default': '#e2e8f0',
            }
        },
        dark: {
            name: 'Dark',
            vars: {
                '--color-primary-50':     '#0f2744',
                '--color-primary-100':    '#1e3a5f',
                '--color-primary-200':    '#1e4f8a',
                '--color-primary-300':    '#2563eb',
                '--color-primary-400':    '#3b82f6',
                '--color-primary-500':    '#60a5fa',
                '--color-primary-600':    '#93c5fd',
                '--color-primary-700':    '#bfdbfe',
                '--color-background':     '#0f172a',
                '--color-surface':        '#1e293b',
                '--color-card':           '#334155',
                '--color-gray-50':        '#1e293b',
                '--color-gray-100':       '#334155',
                '--color-text-primary':   '#f1f5f9',
                '--color-border-default': '#475569',
            }
        },
        ocean: {
            name: 'Ocean',
            vars: {
                '--color-primary-50':     '#ecfeff',
                '--color-primary-100':    '#cffafe',
                '--color-primary-200':    '#a5f3fc',
                '--color-primary-300':    '#67e8f9',
                '--color-primary-400':    '#22d3ee',
                '--color-primary-500':    '#0891b2',
                '--color-primary-600':    '#0e7490',
                '--color-primary-700':    '#155e75',
                '--color-background':     '#f0f9ff',
                '--color-surface':        '#e0f2fe',
                '--color-card':           '#ffffff',
                '--color-gray-50':        '#f0f9ff',
                '--color-gray-100':       '#e0f2fe',
                '--color-text-primary':   '#1e293b',
                '--color-border-default': '#bae6fd',
            }
        },
        forest: {
            name: 'Forest',
            vars: {
                '--color-primary-50':     '#f0fdf4',
                '--color-primary-100':    '#dcfce7',
                '--color-primary-200':    '#bbf7d0',
                '--color-primary-300':    '#86efac',
                '--color-primary-400':    '#4ade80',
                '--color-primary-500':    '#16a34a',
                '--color-primary-600':    '#15803d',
                '--color-primary-700':    '#166534',
                '--color-background':     '#f7fdf9',
                '--color-surface':        '#f0fdf4',
                '--color-card':           '#ffffff',
                '--color-gray-50':        '#f7fdf9',
                '--color-gray-100':       '#f0fdf4',
                '--color-text-primary':   '#1e293b',
                '--color-border-default': '#bbf7d0',
            }
        },
        warm: {
            name: 'Warm',
            vars: {
                '--color-primary-50':     '#fffbeb',
                '--color-primary-100':    '#fef3c7',
                '--color-primary-200':    '#fde68a',
                '--color-primary-300':    '#fcd34d',
                '--color-primary-400':    '#fbbf24',
                '--color-primary-500':    '#d97706',
                '--color-primary-600':    '#b45309',
                '--color-primary-700':    '#92400e',
                '--color-background':     '#fffdf7',
                '--color-surface':        '#fffbeb',
                '--color-card':           '#ffffff',
                '--color-gray-50':        '#fffdf7',
                '--color-gray-100':       '#fef9ee',
                '--color-text-primary':   '#1e293b',
                '--color-border-default': '#fde68a',
            }
        }
    };

    let selected = '<?= $activeTheme ?>';
    let original = '<?= $activeTheme ?>';

    function applyVars(themeName) {
        if (!THEMES[themeName]) return;
        const vars = THEMES[themeName].vars;
        for (const [prop, val] of Object.entries(vars)) {
            document.documentElement.style.setProperty(prop, val);
        }
    }

    function setCard(themeName) {
        document.querySelectorAll('.theme-card').forEach(c => c.classList.remove('active'));
        const card = document.getElementById('tc-' + themeName);
        if (card) card.classList.add('active');
    }

    window.tsSelectTheme = function(themeName) {
        if (!THEMES[themeName]) return;
        selected = themeName;
        applyVars(themeName);
        setCard(themeName);
        const changed = selected !== original;
        document.getElementById('ts-apply-btn').disabled = !changed;
        document.getElementById('ts-cancel-btn').style.display = changed ? '' : 'none';
    };

    window.tsApply = async function() {
        if (!THEMES[selected]) return;
        const btn = document.getElementById('ts-apply-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Applying…';

        // Convert CSS property names back to variable_name keys for the DB
        const propToVarName = {
            '--color-primary-50':     'color_primary_50',
            '--color-primary-100':    'color_primary_100',
            '--color-primary-200':    'color_primary_200',
            '--color-primary-300':    'color_primary_300',
            '--color-primary-400':    'color_primary_400',
            '--color-primary-500':    'color_primary_500',
            '--color-primary-600':    'color_primary_600',
            '--color-primary-700':    'color_primary_700',
            '--color-background':     'color_background',
            '--color-surface':        'color_surface',
            '--color-card':           'color_card',
            '--color-gray-50':        'color_gray_50',
            '--color-gray-100':       'color_gray_100',
            '--color-text-primary':   'color_text_primary',
            '--color-border-default': 'color_border_default',
        };
        const settings = {};
        for (const [prop, val] of Object.entries(THEMES[selected].vars)) {
            const dbKey = propToVarName[prop];
            if (dbKey) settings[dbKey] = val;
        }

        try {
            const r1 = await fetch('?page=theme-settings', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: new URLSearchParams({ action: 'update_multiple', settings: JSON.stringify(settings) })
            });
            const d1 = await r1.json();
            if (!d1.success) throw new Error(d1.message || 'Save failed');

            const r2 = await fetch('?page=theme-settings', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: new URLSearchParams({ action: 'generate_css' })
            });
            const d2 = await r2.json();
            if (!d2.success) throw new Error(d2.message || 'CSS generation failed');

            original = selected;
            document.getElementById('ts-cancel-btn').style.display = 'none';
            showMsg('Theme "' + THEMES[selected].name + '" applied. All pages will now use this theme.', false);
        } catch(e) {
            showMsg('Error: ' + e.message, true);
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Apply Changes';
        }
    };

    window.tsCancel = function() {
        selected = original;
        if (THEMES[original]) {
            applyVars(original);
            setCard(original);
        }
        document.getElementById('ts-apply-btn').disabled = true;
        document.getElementById('ts-cancel-btn').style.display = 'none';
    };

    function showMsg(text, isError) {
        const el = document.getElementById('ts-msg');
        el.textContent = text;
        el.style.display = 'block';
        el.style.background = isError ? '#fef2f2' : '#f0fdf4';
        el.style.color = isError ? '#dc2626' : '#16a34a';
        el.style.border = '1px solid ' + (isError ? '#fecaca' : '#bbf7d0');
        setTimeout(() => { el.style.display = 'none'; }, 5000);
    }

    // On load: if we're already on the saved theme, mark the card
    setCard('<?= $activeTheme ?>');
})();
</script>
