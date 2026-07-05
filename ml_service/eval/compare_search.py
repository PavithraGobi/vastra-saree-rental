"""
compare_search.py
============================================================================
Honest before/after comparison: semantic search vs. the existing keyword
search, run against the same realistic queries on the real 57-saree
catalog. Outputs precision@5 for both, based on manually labeled
"relevant" saree IDs per query — labeled by inspecting the actual catalog
content, not guessed.

Usage:
    py eval\compare_search.py
============================================================================
"""
from __future__ import annotations
import sys
import os

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from config import _get_connection
from model import semantic_search

# Each query has a manually curated set of "relevant" saree IDs — chosen
# by reading the actual sarees.name/description/occasion/fabric/color for
# this catalog. This is what makes the comparison honest: relevance isn't
# guessed after the fact, it's defined before scoring either method.
TEST_QUERIES = [
    {"query": "lightweight silk for summer wedding", "relevant_ids": [12, 18, 81, 110]},
    {"query": "maroon and gold saree for reception", "relevant_ids": [109, 10]},
    {"query": "something traditional for pooja", "relevant_ids": [4, 68, 120]},
    {"query": "green silk saree for festival", "relevant_ids": [6, 9, 15]},
    {"query": "elegant black saree for wedding", "relevant_ids": [110]},
    {"query": "blue saree for wedding", "relevant_ids": [46]},
    {"query": "budget casual cotton saree", "relevant_ids": [45, 85, 118]},
    {"query": "pink saree for sangeet", "relevant_ids": [2, 52, 99]},
    {"query": "white saree for reception", "relevant_ids": [114]},
    {"query": "orange saree for festival", "relevant_ids": [32, 83]},
]


def keyword_search(conn, query: str, top_n: int = 5) -> list[int]:
    """
    Mirrors what a typical PHP LIKE-based keyword search would do:
    match the query string (or its individual words) against name,
    description, occasion, fabric, color.
    """
    words = [w.strip() for w in query.lower().split() if len(w.strip()) > 2]
    if not words:
        return []

    cur = conn.cursor(dictionary=True)
    conditions = []
    params = []
    for w in words:
        conditions.append("""(
            LOWER(name) LIKE %s OR LOWER(description) LIKE %s OR
            LOWER(occasion) LIKE %s OR LOWER(fabric) LIKE %s OR LOWER(color) LIKE %s
        )""")
        like = f"%{w}%"
        params.extend([like, like, like, like, like])

    sql = f"""
        SELECT id,
            ({' + '.join(f"({c})" for c in conditions)}) AS match_count
        FROM sarees
        WHERE available = 1 AND ({' OR '.join(conditions)})
        ORDER BY match_count DESC
        LIMIT {top_n}
    """
    cur.execute(sql, params * 2)  # params used twice: once in SELECT, once in WHERE
    rows = cur.fetchall()
    return [r["id"] for r in rows]


def precision_at_k(retrieved: list[int], relevant: set[int], k: int = 5) -> float:
    top_k = retrieved[:k]
    if not top_k:
        return 0.0
    hits = sum(1 for sid in top_k if sid in relevant)
    return hits / len(top_k)


def main():
    conn = _get_connection()

    kw_scores = []
    sem_scores = []

    print(f"{'Query':<45} {'Keyword P@5':<14} {'Semantic P@5':<14}")
    print("-" * 73)

    for case in TEST_QUERIES:
        query = case["query"]
        relevant = set(case["relevant_ids"])

        kw_results = keyword_search(conn, query, top_n=5)
        kw_p5 = precision_at_k(kw_results, relevant)
        kw_scores.append(kw_p5)

        if semantic_search.is_available():
            sem_raw = semantic_search.search(query, top_n=5)
            sem_results = [sid for sid, _ in sem_raw]
        else:
            sem_results = []
        sem_p5 = precision_at_k(sem_results, relevant)
        sem_scores.append(sem_p5)

        print(f"{query:<45} {kw_p5:<14.2f} {sem_p5:<14.2f}")

    conn.close()

    avg_kw = sum(kw_scores) / len(kw_scores)
    avg_sem = sum(sem_scores) / len(sem_scores)

    print("-" * 73)
    print(f"{'AVERAGE':<45} {avg_kw:<14.2f} {avg_sem:<14.2f}")
    print()
    print(f"Keyword search avg precision@5:  {avg_kw:.4f}")
    print(f"Semantic search avg precision@5: {avg_sem:.4f}")
    print(f"Difference: {avg_sem - avg_kw:+.4f}")


if __name__ == "__main__":
    main()