"""
link_missing_photos.py
Scans meter picture folder on disk, matches files to customers with NULL
meter_photo_path based on village folder + block + lot, and updates the DB.

Run from project root:
    python setup/link_missing_photos.py

Optional:
    --dry-run    Preview only, no DB changes
"""

import sys
import re
import argparse
from pathlib import Path

try:
    import mysql.connector
except ImportError:
    print("ERROR: pip install mysql-connector-python")
    sys.exit(1)

ROOT       = Path(__file__).resolve().parent.parent
METER_DIR  = ROOT / 'uploads' / 'customers' / 'meter picture'
DB_CONFIG  = dict(host='127.0.0.1', user='root', password='', database='firststreamline_water')

# Matches standard filenames: B5-L6.webp  B5-L6 A.webp  B5-L6A.webp
# and variants without hyphen: B5L6.webp  B5 L6.webp
_FNAME = re.compile(r'^B(\d+)[-\s]?L(\d+)\s?([A-Za-z])?\.', re.IGNORECASE)

def parse_filename(name):
    """Return (block, lot, suffix) or None if not a standard meter photo name."""
    m = _FNAME.match(name)
    if not m:
        return None
    return int(m.group(1)), int(m.group(2)), (m.group(3) or '').upper()

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--dry-run', action='store_true')
    args = parser.parse_args()

    if not METER_DIR.exists():
        print(f"ERROR: {METER_DIR} not found")
        sys.exit(1)

    conn   = mysql.connector.connect(**DB_CONFIG)
    cursor = conn.cursor(dictionary=True)

    # Build folder_name → village_code map from existing DB records
    cursor.execute("""
        SELECT DISTINCT
            SUBSTRING_INDEX(SUBSTRING_INDEX(meter_photo_path, '/', 2), '/', -1) AS folder,
            village_code
        FROM customers
        WHERE meter_photo_path IS NOT NULL
    """)
    folder_map = {}
    for row in cursor.fetchall():
        folder_map[row['folder']] = row['village_code']

    print(f"Village folder map ({len(folder_map)} entries):")
    for f, vc in sorted(folder_map.items()):
        print(f"  {f!r} -> {vc}")
    print()

    # Scan all files on disk
    updated = skipped = no_match = ambiguous = 0

    for fpath in sorted(METER_DIR.rglob('*')):
        if not fpath.is_file():
            continue

        parts = fpath.relative_to(METER_DIR).parts
        # Expected: (village_folder, 'Blk N', filename)
        if len(parts) < 3:
            continue

        village_folder = parts[0]
        filename       = parts[-1]

        village_code = folder_map.get(village_folder)
        if not village_code:
            continue  # unknown folder, skip

        parsed = parse_filename(filename)
        if not parsed:
            continue  # non-standard filename, skip

        block, lot, suffix = parsed

        # Check if a customer at this address already has a photo
        # Always use .webp extension — DB paths are all .webp (converter running/complete)
        webp_name = fpath.with_suffix('.webp').name
        rel_path = 'meter picture/' + '/'.join(parts[:-1]) + '/' + webp_name

        # Find customers at this address with NULL photo
        cursor.execute("""
            SELECT id, cic, connection_status, meter_photo_path
            FROM customers
            WHERE village_code = %s AND block = %s AND lot = %s AND lot_suffix = %s
              AND meter_photo_path IS NULL
        """, (village_code, block, lot, suffix))
        candidates = cursor.fetchall()

        if not candidates:
            skipped += 1
            continue

        if len(candidates) > 1:
            # Pick the active account; if none active, pick the highest ordinal (most recent)
            active = [r for r in candidates if r['connection_status'] == 'active']
            pick = active[0] if len(active) == 1 else sorted(candidates, key=lambda r: r['cic'])[-1]
            remaining = [r for r in candidates if r['id'] != pick['id']]
            others = ', '.join(r['cic'] for r in remaining)
            if args.dry_run:
                print(f"  WOULD LINK (ambiguous->active)  {pick['cic']}  <-  {rel_path}  (skipping: {others})")
            else:
                cursor.execute(
                    "UPDATE customers SET meter_photo_path = %s WHERE id = %s",
                    (rel_path, pick['id'])
                )
                conn.commit()
                print(f"  LINKED (ambiguous->active)  {pick['cic']}  <-  {rel_path}  (skipped: {others})")
            updated += 1
            ambiguous += 1
            continue

        customer = candidates[0]
        if args.dry_run:
            print(f"  WOULD LINK  {customer['cic']}  <-  {rel_path}")
        else:
            cursor.execute(
                "UPDATE customers SET meter_photo_path = %s WHERE id = %s",
                (rel_path, customer['id'])
            )
            conn.commit()
            print(f"  LINKED  {customer['cic']}  <-  {rel_path}")
        updated += 1

    cursor.close()
    conn.close()

    label = "Would link" if args.dry_run else "Linked"
    print(f"\nDone.  {label}: {updated}  Already had photo: {skipped}  Ambiguous: {ambiguous}  Unknown folder: {no_match}")

if __name__ == '__main__':
    main()
