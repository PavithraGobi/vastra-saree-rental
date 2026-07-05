"""
config.py
============================================================================
Read-only DB access for the ML service. Uses a dedicated MySQL user
(`ml_reader`) with SELECT-only grants on vastra_db — the service never
writes to sarees/rentals/reviews/wishlist. Logging of recommendations
happens PHP-side, into ml_recommendation_log (see ml_recommender.php),
so this file has no INSERT statements at all.

Credentials are read from environment variables, matching the same
settings.env pattern config/db.php already uses on the PHP side — set
these in ml_service's own .env or process environment:
    ML_DB_HOST, ML_DB_USER, ML_DB_PASS, ML_DB_NAME
============================================================================
"""

from __future__ import annotations
import os
import mysql.connector
from schemas import SareeRow

DB_HOST = os.getenv("ML_DB_HOST", "localhost")
DB_USER = os.getenv("ML_DB_USER", "ml_reader")
DB_PASS = os.getenv("ML_DB_PASS", "")
DB_NAME = os.getenv("ML_DB_NAME", "vastra_db")


def _get_connection():
    return mysql.connector.connect(
        host=DB_HOST, user=DB_USER, password=DB_PASS, database=DB_NAME,
    )


def get_catalog_with_signals() -> list[SareeRow]:
    """
    Fetches every available saree, left-joined with average rating
    (from reviews) and wishlist count — both real signals where they
    exist, defaulting to 0 where they don't (most of the 18-saree catalog,
    realistically). Read-only: a single SELECT, no writes.
    """
    conn = _get_connection()
    try:
        cur = conn.cursor(dictionary=True)
        cur.execute("""
            SELECT
                s.id, s.name, s.occasion, s.fabric, s.color,
                s.price_per_day, s.deposit_amount, s.badge,
                COALESCE(r.avg_rating, 0) AS avg_rating,
                COALESCE(w.wishlist_count, 0) AS wishlist_count
            FROM sarees s
            LEFT JOIN (
                SELECT saree_id, AVG(rating) AS avg_rating
                FROM reviews GROUP BY saree_id
            ) r ON r.saree_id = s.id
            LEFT JOIN (
                SELECT saree_id, COUNT(*) AS wishlist_count
                FROM wishlist GROUP BY saree_id
            ) w ON w.saree_id = s.id
            WHERE s.available = 1
        """)
        rows = cur.fetchall()
        return [SareeRow(**row) for row in rows]
    finally:
        conn.close()
