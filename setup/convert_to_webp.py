"""
convert_to_webp.py — Converts all JPG/PNG meter photos to WebP and updates the DB.

Run from project root:
    python setup/convert_to_webp.py

Optional flags:
    --quality=80     WebP quality 1-100 (default 80)
    --dry-run        Preview only, no changes made

Requires: pip install Pillow mysql-connector-python
"""

import os
import sys
import re
import argparse
from pathlib import Path

try:
    from PIL import Image
except ImportError:
    print("ERROR: Pillow not installed. Run: pip install Pillow")
    sys.exit(1)

try:
    import mysql.connector
except ImportError:
    print("ERROR: mysql-connector-python not installed. Run: pip install mysql-connector-python")
    sys.exit(1)

# ── Config ────────────────────────────────────────────────────────────────────
ROOT       = Path(__file__).resolve().parent.parent
UPLOAD_DIR = ROOT / 'uploads' / 'customers' / 'meter picture'
DB_CONFIG  = dict(host='127.0.0.1', user='root', password='', database='firststreamline_water')

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--quality', type=int, default=80, help='WebP quality 1-100 (default 80)')
    parser.add_argument('--dry-run', action='store_true', help='Preview only, no changes')
    args = parser.parse_args()

    quality = max(1, min(100, args.quality))
    dry_run = args.dry_run

    if not UPLOAD_DIR.exists():
        print(f"ERROR: Upload directory not found:\n  {UPLOAD_DIR}")
        sys.exit(1)

    # ── Collect all JPG/PNG files ──────────────────────────────────────────────
    exts = {'.jpg', '.jpeg', '.png'}
    files = [p for p in UPLOAD_DIR.rglob('*') if p.suffix.lower() in exts]
    total = len(files)

    print(f"Found {total} image(s) to convert  (quality={quality}" +
          ("  DRY RUN" if dry_run else "") + ")\n")

    if total == 0:
        print("Nothing to do.")
        return

    # ── DB connection ──────────────────────────────────────────────────────────
    conn   = None if dry_run else mysql.connector.connect(**DB_CONFIG)
    cursor = None if dry_run else conn.cursor()

    converted = skipped = failed = 0
    base = ROOT / 'uploads' / 'customers'

    for src in files:
        webp = src.with_suffix('.webp')
        rel_src  = src.relative_to(base).as_posix()
        rel_webp = webp.relative_to(base).as_posix()

        if webp.exists():
            print(f"  SKIP    {rel_src}  (webp exists)")
            skipped += 1
            continue

        if dry_run:
            print(f"  WOULD   {rel_src}  ->  {rel_webp}")
            converted += 1
            continue

        try:
            img = Image.open(src).convert('RGB')
            img.save(webp, 'WEBP', quality=quality, method=4)
            img.close()

            # Update DB
            cursor.execute(
                "UPDATE customers SET meter_photo_path = %s WHERE meter_photo_path = %s",
                (rel_webp, rel_src)
            )
            rows = cursor.rowcount
            conn.commit()

            src.unlink()  # delete original
            size_kb = webp.stat().st_size // 1024
            print(f"  OK      {rel_src}  ->  {rel_webp}  ({size_kb} KB, DB:{rows})")
            converted += 1

        except Exception as e:
            print(f"  ERROR   {rel_src}  —  {e}")
            failed += 1

    if conn:
        cursor.close()
        conn.close()

    print(f"\nDone.  Converted: {converted}  Skipped: {skipped}  Failed: {failed}")

if __name__ == '__main__':
    main()
