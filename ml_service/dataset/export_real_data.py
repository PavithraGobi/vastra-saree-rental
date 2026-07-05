"""
dataset/export_real_data.py
============================================================================
Pulls every real row VASTRA-Vision can train on, using the same read-only
`ml_reader` MySQL user as config.py (SELECT-only grants, no writes ever).

Writes four CSVs:
  - sarees.csv      every saree, real columns from the `sarees` table.
  - rentals.csv     completed rentals only (status='completed') — this is
                    the strongest real positive signal: someone actually
                    paid for and received this saree.
  - reviews.csv     real ratings, FK-linked to a completed rental.
  - wishlist.csv    weak positive signal — intent without commitment.

This script does NOT label anything or compute features — it's a pure
extract step. bootstrap_rules.py and build_training_set.py handle labeling
and feature engineering downstream. Keeping extraction separate means you
can re-run this script any time without touching the labeling logic, and
inspect the raw exports directly to sanity-check row counts before trusting
anything built on top of them.

Run:
    python dataset/export_real_data.py
============================================================================
"""

from __future__ import annotations
import csv
import os
import sys
from pathlib import Path

import mysql.connector

# Reuse the same env-var convention as config.py, so this script and the
# live service always point at the same database without duplicating
# connection logic in two places.
DB_HOST = os.getenv("ML_DB_HOST", "localhost")
DB_USER = os.getenv("ML_DB_USER", "ml_reader")
DB_PASS = os.getenv("ML_DB_PASS", "")
DB_NAME = os.getenv("ML_DB_NAME", "vastra_db")

OUTPUT_DIR = Path(__file__).parent


def _connect():
    return mysql.connector.connect(
        host=DB_HOST, user=DB_USER, password=DB_PASS, database=DB_NAME,
    )


def _export_query(conn, query: str, out_path: Path) -> int:
    cur = conn.cursor(dictionary=True)
    cur.execute(query)
    rows = cur.fetchall()
    if not rows:
        # Write an empty file with no header rather than nothing at all,
        # so downstream scripts get a clear "0 rows" signal instead of a
        # missing-file error. An empty rentals.csv is an expected, honest
        # outcome for a small student project, not a bug.
        out_path.write_text("", encoding="utf-8")
        return 0

    with open(out_path, "w", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=list(rows[0].keys()))
        writer.writeheader()
        writer.writerows(rows)
    return len(rows)


def main() -> None:
    conn = _connect()
    try:
        counts = {}

        counts["sarees"] = _export_query(
            conn,
            """
            SELECT id, name, occasion, fabric, color, price_per_day,
                   deposit_amount, badge, available
            FROM sarees
            """,
            OUTPUT_DIR / "sarees.csv",
        )

        counts["rentals"] = _export_query(
            conn,
            """
            SELECT id, user_id, saree_id, status, total_amount, created_at
            FROM rentals
            WHERE status = 'completed'
            """,
            OUTPUT_DIR / "rentals.csv",
        )

        counts["reviews"] = _export_query(
            conn,
            """
            SELECT id, user_id, saree_id, rental_id, rating, created_at
            FROM reviews
            """,
            OUTPUT_DIR / "reviews.csv",
        )

        counts["wishlist"] = _export_query(
            conn,
            """
            SELECT id, user_id, saree_id, added_at
            FROM wishlist
            """,
            OUTPUT_DIR / "wishlist.csv",
        )
    finally:
        conn.close()

    # Printed summary doubles as the honest row-count disclosure this
    # whole project leans on — anyone running this script sees immediately
    # how much real behavioral data actually exists, before any labeling
    # or training happens downstream.
    print("Export complete:")
    for table, n in counts.items():
        print(f"  {table:10s}: {n} rows -> {table}.csv")

    if counts["rentals"] < 10 or counts["reviews"] < 10:
        print(
            "\nNOTE: real behavioral row counts are small (expected for a "
            "student project's catalog). build_training_set.py will "
            "supplement these with clearly-labeled `bootstrapped` rows — "
            "see dataset/bootstrap_rules.md for the documented rules used."
        )


if __name__ == "__main__":
    sys.exit(main() or 0)
