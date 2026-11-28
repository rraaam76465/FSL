# First Streamline Water Works — Developer Notes

## Stack

- **Backend**: Vanilla PHP (no Composer, no frameworks)
- **Database**: MySQL 8.x
- **Frontend**: Plain HTML5 / CSS3 / JS (no jQuery, no React)
- **CSS Libraries**: Bootstrap Icons 1.11, Inter font (Google Fonts)
- **Local server**: Laragon (Apache + MySQL)

---

## File Structure

```
firststreamline/
├── index.php               # Entry point + AJAX router (register all AJAX cases here)
├── core/
│   ├── Auth.php            # Session auth + role permission checks
│   ├── Database.php        # PDO wrapper
│   └── CICGenerator.php    # CIC (Client ID Code) generation logic
├── assets/
│   ├── css/
│   │   ├── base/           # reset, typography, utilities
│   │   ├── layout/         # header, dashboard, grid
│   │   ├── components/     # buttons, cards, forms, badges, grid-table
│   │   ├── pages/          # per-module styles
│   │   └── index.css       # single import file (include this only)
│   └── js/app.js           # global JS (logout modal, dropdowns, tooltips)
├── views/
│   ├── layout/header.php   # navigation (role-based menu visibility)
│   ├── libraries/          # customer & settings modules
│   ├── transactions/       # billing + payment modules
│   ├── inquiries/          # account lookup modules
│   ├── reports/            # report modules
│   └── utilities/          # user management, logs
├── controllers/            # business logic (mirrors views/)
├── migrations/             # SQL migration files (001–006)
├── uploads/customers/      # uploaded files
│   ├── meter picture/      # meter photos (WebP, organised by village/block)
│   ├── scanned contract/   # contract TIF scans (files not yet on server)
│   └── installation/       # installation photos (new uploads go here)
└── setup/                  # one-time import scripts (safe to archive after use)
    ├── generate_import.py  # regenerates masterlist_import.sql from XLS
    ├── masterlist_import.sql
    ├── convert_to_webp.py  # batch JPG→WebP converter
    └── link_missing_photos.py
```

---

## Routing

Everything goes through `index.php`. Page loads use `?page=slug`. AJAX calls use `?page=slug&action=verb` with `Content-Type: application/json` responses.

**When adding a new module:**
1. Register the `?page=` slug in the AJAX switch block in `index.php`
2. Add the menu link in `views/layout/header.php`
3. Create `views/{section}/module.php` and `controllers/{section}/module.php`

If a module is not registered in the switch block, AJAX responses will get HTML prepended and break JSON parsing — this is the most common bug.

---

## CSS Conventions

- **Data lists**: Always use CSS Grid (`grid-header` / `grid-row` classes). Never `<table>` except for print layouts.
- **CSS variables**: Use `var(--color-primary-500, #3b82f6)` for blue. `var(--primary)` does not exist.
- **Do not add inline styles** to PHP files. Put styles in the appropriate CSS file under `assets/css/`.
- **Bootstrap Icons**: Version 1.11 — `bi-droplet-slash` does not exist. Use `bi-droplet-half` and `bi-slash-circle` for water-related icons.

---

## CRUD Pattern

- Form starts hidden (`display: none`). "Add" button shows it.
- Edit: inline form injected below the row, not at top of page.
- No `alert()` or `confirm()` — use in-page toast/modal.
- No auto-scroll or auto-focus on form open.

---

## Database

**Connection**: `127.0.0.1`, user `root`, no password, database `firststreamline_water`

### Key Tables

| Table | Purpose |
|-------|---------|
| `customers` | Main customer registry (7,094 records from masterlist) |
| `cic_counters` | Sequential ordinal per village/block/lot/suffix |
| `village_codes` | 35 active subdivisions |
| `billing_periods` | Rolling date-range periods (e.g. Jan 26 – Feb 25) |
| `prepared_customers` | Route sequence per billing period |
| `meter_readings` | Encoder entries; has `is_unusual` + `verification_status` |
| `bills` | Generated per customer per period |
| `payments` | OR records; links to bills |
| `activity_logs` | Audit trail |

### CIC Format

`VILLAGE-BBLL[x]-OOO` — e.g. `A1-0506A-001`

- `BB` = 2-digit block, `LL` = 2-digit lot, `x` = optional letter suffix for apartment units (A, B, C…)
- `OOO` = 3-digit ordinal (sequential per address, increments on ownership change)
- `cic_counters` tracks the next ordinal per `(village_code, block, lot, lot_suffix)`

### Schema Notes

- `customers.lot` is `smallint` (not tinyint) — lots go up to 2830
- `customers.lot_suffix VARCHAR(2)` — empty string for regular lots, letter for apartment units
- `customers.current_reading` — all set to 0 (fresh start; encoder takes first real readings)
- `customers.disconnection_type` ENUM('temporary','permanent') — set when marked disconnected
- Auto-migrations run on page load for: disconnection fields (page: disconnection-list or payments), hold fields (page: on-hold-accounts or on-hold-bills), user role VARCHAR conversion (page: user-access)

---

## Roles

| Role | Access |
|------|--------|
| `admin` / `system_admin` | Everything — user management, developer settings |
| `manager` / `office_manager` | Full operational access except user delete / developer settings |
| `billing` | Prepare Billing, Verification, Bill generation, Cancel O.R., Reports, Inquiries |
| `encoder` | Encoding only, view route list |
| `cashier` | Cash payments, Cancel O.R., Inquiries |
| `accounting` | Reports and Inquiries only |

Roles stored as `VARCHAR(50)` in `users` table. `office_manager` is treated as `manager`; `reader`/`meter_reader` treated as `encoder` (backward-compat in Auth.php).

---

## File Uploads

All uploads served relative to `uploads/customers/`. Stored path in DB is relative to that root.

- Meter photos: `meter picture/{VillageName}/Blk {N}/filename.webp`
- Contract scans: `scanned contract/{subfolder}/Blk {N}/filename.tif` — **files not on server yet**
- Installation photos: `installation/filename.webp`

Images are auto-converted to WebP on upload (via `convertToWebP()` in customers controller). Max upload size: 5 MB.

---

## Known Data Issues

- **Contract TIF files**: 2,500 customers have `contract_scan_path` set pointing to TIF scans. The `scanned contract/` folder is empty — the actual files haven't been copied to the server. The UI shows a TIF badge but can't open the files.
- **Multi-lot entries**: Some XLS entries had lot values like `5,6` or `2&4`. Only the first number was imported. These ~20 entries may need manual correction.
- **Casa Jessica Condo**: 123 "UNIT NNN" entries use approximate CICs — the unit number was used as the lot number.
- **1 remaining JPG**: One meter photo was not converted to WebP during batch conversion (minor).

---

## Setup Scripts (in `setup/`)

These were used for initial data migration. Safe to archive after handover.

| Script | Purpose |
|--------|---------|
| `generate_import.py` | Reads `docs/Masterlist 20250729.xls`, outputs `masterlist_import.sql`. Run with `python setup/generate_import.py`. Requires `pip install xlrd`. |
| `masterlist_import.sql` | Generated SQL; run via `installation.php` |
| `convert_to_webp.py` | Batch converts JPG→WebP in `uploads/customers/meter picture/`. Requires `pip install Pillow mysql-connector-python`. |
| `link_missing_photos.py` | Scans disk for meter photos and links them to customers with null photo paths. |

`installation.php` in the project root is the web-based installer. It's protected by a setup key and creates `setup/setup_complete.lock` after running. **Delete or restrict access to `installation.php` after go-live.**

---

## Common Bugs & Fixes

| Symptom | Cause | Fix |
|---------|-------|-----|
| AJAX response has HTML at the start | Module not registered in `index.php` switch block | Add `case 'module-slug':` to the router |
| Role not saving correctly | `users.role` was ENUM; auto-migration converts to VARCHAR | Load `?page=user-access` to trigger auto-migration |
| Grid header/body misaligned | `1fr` as last grid column — scrollbar causes mismatch | Make the last column a fixed `px` width |
| File display doesn't update when switching customers | Selector only matched `.file-upload-area`, missed `.file-info-area` | Use `.file-upload-area, .file-info-area` selector |
| Icons grey on coloured buttons | Global `.action-btn.btn-danger i { color: #64748b }` overrides button color | Add scoped `i { color: white }` rule in the specific component CSS |
