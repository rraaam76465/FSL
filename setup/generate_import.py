"""
generate_import.py
Reads docs/Masterlist 20250729.xls and generates setup/masterlist_import.sql
Run from the firststreamline project root:
    python setup/generate_import.py
Requires: pip install xlrd
"""

import xlrd
import sys
import os
import re
from datetime import datetime

# Pre-compiled pattern for extracting base lot number from mixed strings like "2-A", "3 & 4"
_LOT_NUM = re.compile(r'^(\d+)')

# Pre-compiled pattern for lot suffix: "6-A" -> num=6, suffix='A'
_LOT_SUFFIX = re.compile(r'^(\d+)-([A-Za-z])$')

# Fix meter photo filenames: B5L6 → B5-L6, B5L6A → B5-L6 A
_PHOTO_FILE = re.compile(r'B(\d+)L(\d+)([A-Za-z])?')

def _fix_photo_fname(m):
    base = f'B{m.group(1)}-L{m.group(2)}'
    return f'{base} {m.group(3).upper()}' if m.group(3) else base

# Subfolder mapping: XLS abbreviated names → actual folder names in uploads/customers/meter picture/
PHOTO_DIR_MAP = {
    '1':          'Addas 1',
    '4':          'Addas 4',
    '4 A':        'Addas 4A',
    '4 B':        'Addas 4B',
    '2A com':     'Addas 2A com',
    '2C RH':      'Addas 2C RowHouse',
    '2D 1':       'Addas Greenfield Ph1',
    '2D 2':       'Addas Greenfield Ph2',
    '2D Com':     'Addas Greenfield Com',
    'TH':         'Addas Town House',
    'Casa Condo': 'Casa Jessica Condo',
    'CJ':         'Casa Jessica Condo',
    'CJ COM':     'Casa Jessica COM',
    'CV':         'Coco Ville',
    'CLV':        'CollinVille',
    'LV':         'Las Villas',
    'MV':         'Monterra Villas',
    'SM':         'Sunset Meadow',
    'BACEMCO':    'BACEMCO',
    'VA 1':       'Villa Antonina Ph1',
    'VA 2':       'Villa Antonina Ph2',
    'VA Com':     'Villa Antonina Com',
    'VA Township':'Villa Antonina Township',
    'VAR 1':      'Villa Arsenia Ph1',
    'VAR 2':      'Villa Arsenia Ph2',
    'VAR 3':      'Villa Arsenia Ph3',
    'VF':         'Villa Felicia',
}

def normalize_photo_path(raw):
    """Convert XLS meter photo path to the path stored in uploads/customers/."""
    if not raw or raw in ('', 'none', '0.0'):
        return None
    # Normalise slashes
    p = raw.replace('\\', '/')
    parts = p.split('/')
    # Expected: ['METER PICTURE', subfolder, 'Blk X', 'filename.jpg']
    if len(parts) >= 1:
        parts[0] = 'meter picture'          # always lowercase on disk
    if len(parts) >= 2:
        parts[1] = PHOTO_DIR_MAP.get(parts[1], parts[1])
    # Fix filename: B5L6 → B5-L6
    if len(parts) >= 1:
        parts[-1] = _PHOTO_FILE.sub(_fix_photo_fname, parts[-1])
    return '/'.join(parts)

# ── Paths ────────────────────────────────────────────────────────────────────
SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
ROOT_DIR   = os.path.dirname(SCRIPT_DIR)
XLS_FILE   = os.path.join(ROOT_DIR, 'docs', 'Masterlist 20250729.xls')
OUT_FILE   = os.path.join(SCRIPT_DIR, 'masterlist_import.sql')

# ── Village code map: XLS Sub-Subd (col 1) → DB village_code ─────────────────
VILLAGE_MAP = {
    'Addas I':                   'A1',
    'Addas II':                  'A2',
    'Addas II-A':                'A2A',
    'Addas II-A COM':            'A2AC',
    'Addas II-C':                'A2C',
    'Addas II-C Rowhouse':       'A2CR',
    'Addas ll-C':                'A2C',   # typo in source
    'Addas 2D COM':              'AGC',
    'Addas II-D Phase 1':        'AGP1',
    'Addas II-D Phase 2':        'AGP2',
    'Addas IV':                  'A4',
    'Addas IV-A':                'A4A',
    'Addas IV-B':                'A4B',
    'Addas Townhouse':           'AT',
    'Las Villas':                'LV',
    'Casa Jessica':              'CJC',
    'Casa Jessica Com':          'CJCC',
    'PTT COMMERCIAL CENTER':     'CJCC',
    'Cocoville':                 'CV',
    'Cocoville Commercial':      'CVC',
    'Collinville':               'CLV',
    'Monterra Villas':           'MV',
    'Sunset Meadow':             'SM',
    'BACEMCO':                   'BB',
    'TOWNSHIP':                  'ATP',
    'Villa Antonina Com':        'VAC',
    'Villa Antonina Phase 1':    'VAP1',
    'Villa Antonina Phase 2':    'VAP2',
    'Villa Arsenia Phase 1':     'VARP1',
    'Villa Arsenia Phase 2':     'VARP2',
    'Villa Arsenia Phase 3':     'VARP3',
    'Villa Felicia':             'VF',
    'Villa Felicia Commercial':  'VFC',
}

# ── Rate class map: XLS Category (col 10) → rate_class_id ────────────────────
RATE_MAP = {
    'Residential': 'RES',
    'Commercial':  'COM',
    'Apartment':   'RES',
    'Occupied':    'RES',
}

# ── Status map: XLS Status (col 12) → (connection_status, disconnection_type, special_status) ──
STATUS_MAP = {
    'Active':                    ('active',       None,        None),
    'Inactive':                  ('inactive',     None,        None),
    'Cut (Waterbill)':           ('disconnected', 'permanent', 'cut_waterbill'),
    'Cut (Housing)':             ('disconnected', 'permanent', 'cut_housing'),
    'Cut (Temp. Cut)':           ('disconnected', 'temporary', 'cut_temp'),
    'Cut (Illegal Connection)':  ('disconnected', 'permanent', 'cut_illegal'),
    'Vacant Lot':                ('inactive',     None,        'vacant_lot'),
    'Terminate':                 ('inactive',     None,        'terminated'),
    'Back-out':                  ('inactive',     None,        'backout'),
}

# ── Helpers ───────────────────────────────────────────────────────────────────

def esc(s):
    """Escape a string for SQL single-quote literals."""
    if s is None:
        return 'NULL'
    return "'" + str(s).replace("\\", "\\\\").replace("'", "\\'") + "'"

def sql_date(val, wb_datemode):
    """Convert Excel date float or string to YYYY-MM-DD, or NULL."""
    if val is None or val == '' or str(val).strip() in ('', ' '):
        return 'NULL'
    if isinstance(val, float) and val > 0:
        try:
            d = xlrd.xldate_as_datetime(val, wb_datemode)
            return esc(d.strftime('%Y-%m-%d'))
        except:
            return 'NULL'
    s = str(val).strip()
    for fmt in ('%Y-%m-%d', '%m/%d/%Y', '%d/%m/%Y'):
        try:
            return esc(datetime.strptime(s, fmt).strftime('%Y-%m-%d'))
        except:
            pass
    return 'NULL'

def sql_decimal(val):
    """Return a decimal literal or NULL."""
    if val is None or str(val).strip() in ('', ' '):
        return 'NULL'
    try:
        f = float(val)
        return str(round(f, 3))
    except:
        return 'NULL'

def title_case(s):
    """Convert ALL CAPS name to Title Case, preserving particles."""
    if not s:
        return ''
    lower_words = {'de', 'del', 'la', 'los', 'las', 'van', 'von', 'ng', 'sa', 'mga'}
    words = s.strip().split()
    result = []
    for i, w in enumerate(words):
        if w.lower() in lower_words and i > 0:
            result.append(w.lower())
        else:
            result.append(w.capitalize())
    return ' '.join(result)

def split_name(raw):
    """Split 'LASTNAME, FIRSTNAME [MIDDLE]' into (lastname, firstname, middlename)."""
    raw = str(raw).strip()
    if not raw:
        return ('', '', '')
    if ',' in raw:
        parts = raw.split(',', 1)
        lastname  = title_case(parts[0].strip())
        rest      = parts[1].strip()
        name_parts = rest.split(None, 1)
        firstname  = title_case(name_parts[0]) if name_parts else ''
        middlename = title_case(name_parts[1]) if len(name_parts) > 1 else ''
    else:
        lastname  = title_case(raw)
        firstname = ''
        middlename = ''
    return (lastname, firstname, middlename)

def installed_bool(val):
    """'Installed' → 1, 'Uninstalled'/'' → 0."""
    s = str(val).strip().lower()
    if s == 'installed':
        return '1'
    return '0'

def non_empty(val):
    s = str(val).strip()
    return s not in ('', ' ', '0.0', 'none')

def to_int_or_zero(val):
    try:
        return int(float(str(val).strip()))
    except:
        return 0

# ── Main ──────────────────────────────────────────────────────────────────────

def main():
    if not os.path.exists(XLS_FILE):
        print(f"ERROR: XLS file not found: {XLS_FILE}")
        sys.exit(1)

    print(f"Reading {XLS_FILE} ...")
    wb = xlrd.open_workbook(XLS_FILE)
    ws = wb.sheet_by_index(4)  # 'Data' sheet
    total_rows = ws.nrows - 1  # exclude header
    print(f"Found {total_rows} data rows.")

    rows_inserted   = 0
    rows_skipped    = 0
    skipped_reasons = {}

    # CIC ordinal counter: (village_code, block, lot) → next_ordinal
    ordinal_counter = {}

    # For non-numeric block/lot within a village: track sequential lot
    special_lot_counter = {}

    lines = []

    lines.append("-- ============================================================")
    lines.append("-- Masterlist Import — generated by generate_import.py")
    lines.append(f"-- Source: docs/Masterlist 20250729.xls")
    lines.append(f"-- Generated: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}")
    lines.append("-- ============================================================")
    lines.append("")
    lines.append("SET FOREIGN_KEY_CHECKS = 0;")
    lines.append("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';")
    lines.append("")
    lines.append("-- Fix lot column type to accommodate lot numbers > 127")
    lines.append("ALTER TABLE customers MODIFY COLUMN lot smallint NOT NULL DEFAULT 0;")
    lines.append("ALTER TABLE cic_counters MODIFY COLUMN lot smallint NOT NULL DEFAULT 0;")
    lines.append("")
    # Use PREPARE trick: conditionally add column only if it doesn't already exist
    # (MySQL does not support ALTER TABLE ADD COLUMN IF NOT EXISTS)
    def add_col(table, col_name, col_def):
        safe = col_def.replace("'", "\\'")
        return [
            f"SET @_c=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{table}' AND COLUMN_NAME='{col_name}');",
            f"SET @_s=IF(@_c>0,'SELECT 1','ALTER TABLE `{table}` ADD COLUMN `{col_name}` {safe}');",
            "PREPARE _p FROM @_s; EXECUTE _p; DEALLOCATE PREPARE _p;",
        ]

    lines.append("-- Add columns if missing (safe to re-run)")
    for ln in add_col('customers',    'lot_suffix',                "VARCHAR(2) NOT NULL DEFAULT '' AFTER `lot`"): lines.append(ln)
    for ln in add_col('cic_counters', 'lot_suffix',                "VARCHAR(2) NOT NULL DEFAULT '' AFTER `lot`"): lines.append(ln)
    for ln in add_col('customers',    'gi_plug_installed',         "tinyint(1) NOT NULL DEFAULT 0"): lines.append(ln)
    for ln in add_col('customers',    'tail_piece_after_installed', "tinyint(1) NOT NULL DEFAULT 0"): lines.append(ln)
    lines.append("")
    lines.append("-- Rebuild unique key on cic_counters to include lot_suffix (drop old, add new)")
    lines.append("SET @_i=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cic_counters' AND INDEX_NAME='unique_location' AND COLUMN_NAME='lot_suffix');")
    lines.append("SET @_s=IF(@_i>0,'SELECT 1','ALTER TABLE cic_counters DROP INDEX unique_location, ADD UNIQUE KEY unique_location (village_code,block,lot,lot_suffix)');")
    lines.append("PREPARE _p FROM @_s; EXECUTE _p; DEALLOCATE PREPARE _p;")
    lines.append("")
    lines.append("-- Clear existing sample/test data (safe to re-run; preserves system tables)")
    lines.append("DELETE FROM meter_readings;")
    lines.append("DELETE FROM prepared_customers;")
    lines.append("DELETE FROM bills;")
    lines.append("DELETE FROM payments;")
    lines.append("DELETE FROM payment_cancellations;")
    lines.append("DELETE FROM advance_payment_history;")
    lines.append("DELETE FROM bank_transfer_submissions;")
    lines.append("DELETE FROM job_orders;")
    lines.append("DELETE FROM activity_logs;")
    lines.append("DELETE FROM cic_counters;")
    lines.append("DELETE FROM customers;")
    lines.append("ALTER TABLE customers AUTO_INCREMENT = 1;")
    lines.append("ALTER TABLE cic_counters AUTO_INCREMENT = 1;")
    lines.append("")
    lines.append("-- ── Customer data ──────────────────────────────────────────")
    lines.append("")

    for r in range(1, ws.nrows):
        # ── Read raw values ──────────────────────────────────────────────────
        subdivision  = str(ws.cell_value(r, 0)).strip()
        sub_subd     = str(ws.cell_value(r, 1)).strip()
        name_raw     = str(ws.cell_value(r, 2)).strip()
        blk_raw      = ws.cell_value(r, 3)
        lot_raw      = ws.cell_value(r, 4)
        has_contract = str(ws.cell_value(r, 5)).strip()
        signed_by    = str(ws.cell_value(r, 6)).strip()
        date_signed  = ws.cell_value(r, 7)
        new_conn     = ws.cell_value(r, 8)
        move_in      = ws.cell_value(r, 9)
        category     = str(ws.cell_value(r, 10)).strip()
        meter_loc    = str(ws.cell_value(r, 11)).strip()
        status_raw   = str(ws.cell_value(r, 12)).strip()
        cut_status   = str(ws.cell_value(r, 13)).strip()
        meter_serial = str(ws.cell_value(r, 14)).strip()
        meter_brand  = str(ws.cell_value(r, 15)).strip()
        reading      = ws.cell_value(r, 16)
        reading_as_of= ws.cell_value(r, 17)
        date_install = ws.cell_value(r, 18)
        last_test    = ws.cell_value(r, 19)
        test_report  = str(ws.cell_value(r, 20)).strip()
        siphoning    = str(ws.cell_value(r, 21)).strip()
        # col 22 arrears empty, skip
        meter_pic    = str(ws.cell_value(r, 23)).strip()
        install_type = str(ws.cell_value(r, 24)).strip()
        nipple_1     = str(ws.cell_value(r, 25)).strip()  # Nipple 1/2" (before)
        gate_valve   = str(ws.cell_value(r, 26)).strip()
        gi_elbow     = str(ws.cell_value(r, 27)).strip()  # G.I. St. Elbow
        gi_cap       = str(ws.cell_value(r, 28)).strip()
        tp_before    = str(ws.cell_value(r, 29)).strip()  # Tail Piece Before
        tp_after     = str(ws.cell_value(r, 30)).strip()  # Tail Piece After
        gi_plug      = str(ws.cell_value(r, 31)).strip()  # G.I. Plug 3/4"
        gi_elbow_red = str(ws.cell_value(r, 32)).strip()  # G.I. Elbow Reducer
        nipple_2     = str(ws.cell_value(r, 33)).strip()  # Nipple 1/2" (after)
        scan_contract= str(ws.cell_value(r, 34)).strip()
        remarks_raw  = str(ws.cell_value(r, 35)).strip()

        # ── Skip blank rows ───────────────────────────────────────────────────
        if not subdivision and not sub_subd and not name_raw:
            rows_skipped += 1
            skipped_reasons['blank_row'] = skipped_reasons.get('blank_row', 0) + 1
            continue

        # ── Village code ──────────────────────────────────────────────────────
        village_code = VILLAGE_MAP.get(sub_subd)
        if not village_code:
            # Try using subdivision as fallback
            village_code = VILLAGE_MAP.get(subdivision)
        if not village_code:
            rows_skipped += 1
            reason = f'no_village:{repr(sub_subd)}'
            skipped_reasons[reason] = skipped_reasons.get(reason, 0) + 1
            continue

        # ── Block / Lot ───────────────────────────────────────────────────────
        blk_str = str(blk_raw).strip()
        lot_str = str(lot_raw).strip()

        try:
            block = int(float(blk_str)) if blk_str and blk_str not in ('', ' ') else 0
        except:
            block = 0

        lot_text_override = None
        lot_suffix = ''

        # Check for explicit letter suffix first: "6-A", "7-B"
        sm = _LOT_SUFFIX.match(lot_str)
        if sm:
            lot = int(sm.group(1))
            lot_suffix = sm.group(2).upper()
            lot_text_override = lot_str   # keep original for address display
        else:
            try:
                lot = int(float(lot_str)) if lot_str and lot_str not in ('', ' ') else 0
            except:
                # Mixed strings like "3 & 4", "EXTRA"
                m = _LOT_NUM.match(lot_str)
                if m:
                    lot = int(m.group(1))
                    lot_text_override = lot_str
                else:
                    lot = 0
                    lot_text_override = lot_str

        # For fully special (no numeric block or lot), store text in address field
        is_special = (block == 0 and lot == 0)
        if is_special:
            special_address = f"{blk_str} {lot_str}".strip()
            # Assign sequential lot within this village for CIC uniqueness
            sk = (village_code, 0)
            special_lot_counter[sk] = special_lot_counter.get(sk, 0) + 1
            lot = special_lot_counter[sk] + 9000  # offset to avoid collisions with real lots
        elif lot_text_override:
            special_address = f"Blk {blk_str} Lot {lot_text_override}"
        else:
            special_address = ''

        # ── CIC generation ────────────────────────────────────────────────────
        ck = (village_code, block, lot, lot_suffix)
        if ck not in ordinal_counter:
            ordinal_counter[ck] = 1
        ordinal = ordinal_counter[ck]
        ordinal_counter[ck] += 1
        cic = f"{village_code}-{block:02d}{lot:02d}{lot_suffix}-{ordinal:03d}"

        # ── Name ─────────────────────────────────────────────────────────────
        lastname, firstname, middlename = split_name(name_raw)

        # ── Status ───────────────────────────────────────────────────────────
        conn_status, disc_type, special_status = STATUS_MAP.get(
            status_raw, ('inactive', None, None)
        )

        # ── Rate class ───────────────────────────────────────────────────────
        rate_class = RATE_MAP.get(category, 'RES')

        # ── Contract ─────────────────────────────────────────────────────────
        hc = 1 if has_contract.lower() in ('yes', 'y', '1') else 0

        # ── Siphoning ────────────────────────────────────────────────────────
        has_siph = 1 if (siphoning and siphoning.lower() not in ('no', 'n', '0', '')) else 0

        # ── Hardware booleans ─────────────────────────────────────────────────
        nipple_installed     = 1 if non_empty(nipple_1) else 0
        gv_installed         = 1 if non_empty(gate_valve) else 0
        elbow_installed      = installed_bool(gi_elbow)
        cap_installed        = installed_bool(gi_cap)
        tp_bef_installed     = installed_bool(tp_before)
        tp_aft_installed     = installed_bool(tp_after)
        plug_installed       = installed_bool(gi_plug)
        elbow_red_installed  = installed_bool(gi_elbow_red)

        # Gate valve type: use gate_valve text; brass_ball_valve maps to same
        gate_val_type = gate_valve if non_empty(gate_valve) else None

        # Nipple size: first nipple (before meter)
        nipple_size = nipple_1 if non_empty(nipple_1) else (nipple_2 if non_empty(nipple_2) else None)

        # ── Meter location cleanup ────────────────────────────────────────────
        meter_location = meter_loc if meter_loc.lower() in ('inside', 'outside', 'extra') else None

        # ── Test report # — remove trailing ".0" from numeric values ──────────
        if test_report.endswith('.0'):
            try:
                test_report = str(int(float(test_report)))
            except:
                pass

        # ── Address field ─────────────────────────────────────────────────────
        address_field = special_address if special_address else None

        # ── Remarks, meter photo path, contract scan path — stored separately ───
        full_remarks       = remarks_raw if remarks_raw else None
        meter_photo_path   = normalize_photo_path(meter_pic)
        contract_scan_path = scan_contract.replace('\\', '/').replace('Scanned Contract/', 'scanned contract/', 1) if non_empty(scan_contract) else None

        # ── SQL column names list (same order every time) ────────────────────
        # NOTE: ordinal_counter is Python state; ordinal goes into ordinal column
        cols = [
            'cic', 'village_code', 'block', 'lot', 'lot_suffix', 'ordinal',
            'lastname', 'firstname', 'middlename',
            'rate_class', 'connection_status', 'status',
            'cut_status', 'special_status',
            'disconnection_type',
            'has_contract', 'contract_signed_by', 'contract_date',
            'new_service_connection_date', 'move_in_date',
            'meter_location', 'meter_serial_no', 'meter_brand',
            'current_reading', 'initial_reading', 'reading_date',
            'meter_date_installed',
            'last_meter_test_date', 'test_certificate_no',
            'has_siphoning', 'installation_type',
            'gi_nipple_size', 'gi_nipple_installed',
            'gate_valve_type', 'brass_ball_valve', 'brass_ball_valve_installed',
            'gi_st_elbow_installed',
            'gi_cap_installed',
            'tail_piece_installed', 'tail_piece_after_installed',
            'gi_plug_installed',
            'gi_elbow_reducer_installed',
            'remarks', 'meter_photo_path', 'contract_scan_path', 'address',
            'senior_citizen', 'is_senior_citizen', 'advance_payment',
        ]

        vals = [
            esc(cic),
            esc(village_code),
            str(block),
            str(lot),
            esc(lot_suffix),
            str(ordinal),
            esc(lastname),
            esc(firstname),
            esc(middlename),
            esc(rate_class),
            esc(conn_status),
            esc(conn_status),
            esc(cut_status if cut_status else None),
            esc(special_status),
            esc(disc_type),
            str(hc),
            esc(signed_by if signed_by else None),
            sql_date(date_signed, wb.datemode),
            sql_date(new_conn, wb.datemode),
            sql_date(move_in, wb.datemode),
            esc(meter_location),
            esc(meter_serial if meter_serial else None),
            esc(meter_brand if meter_brand else None),
            '0',  # current_reading — start at 0; partner enters actual readings at go-live
            '0',  # initial_reading
            'NULL',  # reading_date
            sql_date(date_install, wb.datemode),
            sql_date(last_test, wb.datemode),
            esc(test_report if test_report else None),
            str(has_siph),
            esc(install_type if install_type else None),
            esc(nipple_size),
            str(nipple_installed),
            esc(gate_val_type),
            esc(gate_val_type),
            str(gv_installed),
            elbow_installed,
            cap_installed,
            tp_bef_installed,
            tp_aft_installed,
            plug_installed,
            elbow_red_installed,
            esc(full_remarks),
            esc(meter_photo_path),
            esc(contract_scan_path),
            esc(address_field),
            '0', '0',
            '0.00',
        ]

        col_str = ', '.join(f'`{c}`' for c in cols)
        val_str = ', '.join(vals)
        lines.append(f"INSERT INTO `customers` ({col_str}) VALUES ({val_str});")
        rows_inserted += 1

    # ── CIC counters ──────────────────────────────────────────────────────────
    lines.append("")
    lines.append("-- ── CIC counters (next available ordinal per address) ──────")
    lines.append("")
    for (vc, blk, lot_v, sfx), next_ord in sorted(ordinal_counter.items()):
        lines.append(
            f"INSERT INTO `cic_counters` (`village_code`, `block`, `lot`, `lot_suffix`, `next_ordinal`) "
            f"VALUES ({esc(vc)}, {blk}, {lot_v}, {esc(sfx)}, {next_ord});"
        )

    lines.append("")
    lines.append("SET FOREIGN_KEY_CHECKS = 1;")
    lines.append("")
    lines.append(f"-- Import complete: {rows_inserted} customers inserted, {rows_skipped} skipped")

    # ── Write output ──────────────────────────────────────────────────────────
    with open(OUT_FILE, 'w', encoding='utf-8') as f:
        f.write('\n'.join(lines))

    print(f"\nDone.")
    print(f"  Inserted : {rows_inserted}")
    print(f"  Skipped  : {rows_skipped}")
    if skipped_reasons:
        print("  Skip reasons:")
        for k, v in sorted(skipped_reasons.items(), key=lambda x: -x[1]):
            print(f"    {k}: {v}")
    print(f"\nOutput: {OUT_FILE}")


if __name__ == '__main__':
    main()
