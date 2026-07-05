"""
dataset/build_training_set.py
============================================================================
Builds training_data.csv from the CSVs export_real_data.py produced,
combining real `behavioral` labels (from completed rentals/reviews/
wishlist) with `bootstrapped` labels (from bootstrap_rules.py) wherever
real signal doesn't exist for a given (occasion, saree) pair.

CRITICAL CONSISTENCY POINT: the feature columns written here, in this
exact order, must match model/reranker.py's FEATURE_NAMES exactly —
that list is the single source of truth this script imports from, so the
two files cannot silently drift apart.

Row generation strategy:
  For every occasion in OCCASION_FABRIC_AFFINITY and every saree in the
  catalog, generate one training row:
    - If a real rental/review/wishlist signal exists linking that saree to
      that occasion context (saree.occasion == context, or a real rental/
      review exists for that saree at all), use it to set `label` and tag
      confidence='behavioral'.
    - Otherwise, call bootstrap_rules.bootstrap_label() and tag
      confidence='bootstrapped'.

This produces a small but honestly-labeled dataset sized to the real
catalog (18 sarees x 7 occasions = 126 rows before filtering), not an
artificially inflated one.

Run (after export_real_data.py):
    python dataset/build_training_set.py
============================================================================
"""

from __future__ import annotations
import csv
import sys
from pathlib import Path

# Make the package importable when running this script directly via
# `python dataset/build_training_set.py` from the ml_service/ root.
sys.path.insert(0, str(Path(__file__).parent.parent))

from dataset.bootstrap_rules import bootstrap_label, OCCASION_FABRIC_AFFINITY
from model.reranker import FEATURE_NAMES  # single source of truth for column order

DATASET_DIR = Path(__file__).parent

BADGE_WEIGHTS = {"Premium": 1.0, "Popular": 0.8, "New": 0.6}


def _price_tier_num(price_per_day: float) -> int:
    if price_per_day < 500:
        return 0  # budget
    if price_per_day < 900:
        return 1  # mid
    return 2  # premium


def _occasion_match_score(saree_occasion: str, context_occasion: str) -> float:
    if saree_occasion == context_occasion:
        return 1.0
    # Reuse the adjacency table for consistency with the live scorer's logic
    from model.content_scorer import get_adjacency
    if saree_occasion in get_adjacency(context_occasion):
        return 0.6
    return 0.0


def _read_csv(path: Path) -> list[dict]:
    if not path.exists() or path.stat().st_size == 0:
        return []
    with open(path, "r", encoding="utf-8") as f:
        return list(csv.DictReader(f))


def _build_real_signal_index(rentals: list[dict], reviews: list[dict], wishlist: list[dict]) -> dict[int, dict]:
    """
    Returns {saree_id: {'rented': bool, 'avg_rating': float, 'wishlist_count': int}}
    — the real behavioral facts available per saree, used to decide both
    whether a row counts as 'behavioral' and what its label value should be.
    """
    index: dict[int, dict] = {}

    for r in rentals:
        sid = int(r["saree_id"])
        index.setdefault(sid, {"rented": False, "ratings": [], "wishlist_count": 0})
        index[sid]["rented"] = True

    for rv in reviews:
        sid = int(rv["saree_id"])
        index.setdefault(sid, {"rented": False, "ratings": [], "wishlist_count": 0})
        index[sid]["ratings"].append(float(rv["rating"]))

    for w in wishlist:
        sid = int(w["saree_id"])
        index.setdefault(sid, {"rented": False, "ratings": [], "wishlist_count": 0})
        index[sid]["wishlist_count"] += 1

    # collapse ratings list to avg_rating
    for sid, facts in index.items():
        ratings = facts.pop("ratings")
        facts["avg_rating"] = (sum(ratings) / len(ratings)) if ratings else 0.0

    return index


def build_rows() -> tuple[list[dict], int, int]:
    sarees = _read_csv(DATASET_DIR / "sarees.csv")
    rentals = _read_csv(DATASET_DIR / "rentals.csv")
    reviews = _read_csv(DATASET_DIR / "reviews.csv")
    wishlist = _read_csv(DATASET_DIR / "wishlist.csv")

    if not sarees:
        raise RuntimeError(
            "sarees.csv is empty or missing — run dataset/export_real_data.py first."
        )

    real_signal = _build_real_signal_index(rentals, reviews, wishlist)

    rows: list[dict] = []
    real_count = 0
    bootstrap_count = 0

    for occasion in OCCASION_FABRIC_AFFINITY.keys():
        for s in sarees:
            sid = int(s["id"])
            price = float(s["price_per_day"])
            deposit = float(s["deposit_amount"])
            fabric = s["fabric"]
            badge = s.get("badge") or ""

            facts = real_signal.get(sid, {"rented": False, "avg_rating": 0.0, "wishlist_count": 0})
            has_real_signal = facts["rented"] or facts["avg_rating"] > 0 or facts["wishlist_count"] > 0

            occasion_match = _occasion_match_score(s["occasion"], occasion)

            if has_real_signal and s["occasion"] == occasion:
                # Real behavioral evidence exists for this saree, and this
                # row's occasion context matches the saree's actual tagged
                # occasion. Label is a WEIGHTED BLEND of real signals, not
                # a max() against occasion_match — using max() here was a
                # bug: since occasion_match is always 1.0 on this branch
                # (exact match by definition), max() simply returned 1.0
                # for every single behavioral row regardless of whether
                # the saree was rented once or five times, rated 3 stars
                # or 5. That collapsed all real signal into a constant,
                # which is what caused training to look suspiciously
                # perfect (NDCG@5 = 1.0) — a red flag, not a win, since it
                # meant the model had nothing real to discriminate on.
                #
                # Fixed: rental occurrence, rating, and wishlist count are
                # blended on their own terms, with occasion_match folded
                # in at a small weight rather than dominating via max().
                rented_component   = 0.75 if facts["rented"] else 0.0
                rating_component   = min(facts["avg_rating"] / 5.0, 1.0)
                wishlist_component = min(facts["wishlist_count"] / 5.0, 0.6)

                label = (
                    0.45 * rented_component
                    + 0.35 * rating_component
                    + 0.10 * wishlist_component
                    + 0.10 * occasion_match
                )
                confidence = "behavioral"
                real_count += 1
            else:
                label = bootstrap_label(occasion, fabric, price)
                confidence = "bootstrapped"
                bootstrap_count += 1

            row = {
                "context_occasion": occasion,
                "saree_id": sid,
                # Feature columns — order MUST match FEATURE_NAMES exactly.
                "occasion_match": occasion_match,
                "price_tier_num": _price_tier_num(price),
                "deposit_ratio": round(deposit / price, 4) if price > 0 else 0.0,
                "badge_score": BADGE_WEIGHTS.get(badge, 0.3),
                "avg_rating_norm": round(min(facts["avg_rating"] / 5.0, 1.0), 4),
                "wishlist_count_norm": round(min(facts["wishlist_count"] / 10.0, 1.0), 4),
                "label": round(label, 4),
                "confidence": confidence,
            }
            rows.append(row)

    return rows, real_count, bootstrap_count


def main() -> None:
    rows, real_count, bootstrap_count = build_rows()

    out_path = DATASET_DIR / "training_data.csv"
    fieldnames = ["context_occasion", "saree_id", *FEATURE_NAMES, "label", "confidence"]
    with open(out_path, "w", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        writer.writeheader()
        writer.writerows(rows)

    total = real_count + bootstrap_count
    readme_path = DATASET_DIR / "README.md"
    readme_path.write_text(
        f"""# VASTRA-Vision Training Dataset

Generated by `build_training_set.py`.

- Total rows: {total}
- Real (`behavioral`) rows: {real_count}
- Bootstrapped rows: {bootstrap_count}
- Real data share: {(real_count / total * 100) if total else 0:.1f}%

`behavioral` rows are backed by an actual completed rental, review rating,
or wishlist add for that saree (see export_real_data.py's exports).
`bootstrapped` rows are generated from the documented domain rules in
bootstrap_rules.md — they are NOT derived from real interaction data.

This ratio is also written into model_metadata.json after training and is
used at request time to set how much the reranker (Layer B) is trusted
relative to the always-available content scorer (Layer A) — see
model/reranker.py's real_data_ratio().
""",
        encoding="utf-8",
    )

    print(f"Wrote {total} rows to {out_path}")
    print(f"  behavioral:   {real_count}")
    print(f"  bootstrapped: {bootstrap_count}")
    print(f"Wrote dataset summary to {readme_path}")


if __name__ == "__main__":
    sys.exit(main() or 0)