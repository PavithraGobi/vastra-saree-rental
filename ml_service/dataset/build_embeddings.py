"""
build_embeddings.py
============================================================================
One-time/rerunnable script: builds sentence embeddings for every saree in
the catalog and caches them to disk. Run this whenever the catalog
changes (new sarees added, descriptions edited).

Why brute-force cosine similarity instead of a vector DB:
  At 57 sarees, computing cosine similarity against all of them is
  microseconds — a vector index (FAISS, Pinecone, etc.) would add
  infrastructure with zero benefit at this scale. This is a deliberate,
  documented engineering decision, not a shortcut.

Usage:
    py dataset\build_embeddings.py
============================================================================
"""
from __future__ import annotations
import pickle
import sys
import os

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from sentence_transformers import SentenceTransformer
from config import _get_connection

MODEL_NAME = "all-MiniLM-L6-v2"
OUTPUT_PATH = os.path.join(os.path.dirname(__file__), "..", "model", "saree_embeddings.pkl")


def build_saree_text(row: dict) -> str:
    """
    Combine the fields a customer would actually describe a saree by —
    this is what gets embedded, not just the name alone.
    """
    parts = [
        row.get("name", ""),
        row.get("description", "") or "",
        row.get("occasion", ""),
        row.get("fabric", ""),
        row.get("color", ""),
    ]
    return " ".join(p for p in parts if p).strip()


def main():
    conn = _get_connection()
    try:
        cur = conn.cursor(dictionary=True)
        cur.execute("""
            SELECT id, name, description, occasion, fabric, color
            FROM sarees WHERE available = 1
        """)
        rows = cur.fetchall()
    finally:
        conn.close()

    if not rows:
        print("No sarees found — nothing to embed.")
        return

    print(f"Loading model '{MODEL_NAME}' (first run downloads ~80MB)...")
    model = SentenceTransformer(MODEL_NAME)

    texts = [build_saree_text(r) for r in rows]
    ids = [r["id"] for r in rows]

    print(f"Embedding {len(texts)} sarees...")
    embeddings = model.encode(texts, convert_to_numpy=True, show_progress_bar=True)

    with open(OUTPUT_PATH, "wb") as f:
        pickle.dump({"ids": ids, "embeddings": embeddings, "model_name": MODEL_NAME}, f)

    print(f"Saved {len(ids)} embeddings to {OUTPUT_PATH}")


if __name__ == "__main__":
    main()