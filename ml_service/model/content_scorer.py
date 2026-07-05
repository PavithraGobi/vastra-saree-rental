"""
model/content_scorer.py
============================================================================
Layer A — content-based scorer. Always available, zero cold-start problem,
because it only needs the real `sarees` table columns that exist for every
row from day one: occasion, fabric, color, price_per_day, deposit_amount,
badge.

Two responsibilities, kept separate on purpose:

  1. filter_by_occasion()  — HARD filter. Business rule, not a learned
     signal. If a context occasion is given, candidates outside its
     adjacency set are removed *before* any scoring happens. This is what
     guarantees a Wedding search never surfaces a pure-Casual saree near
     the top just because some price/fabric feature happened to score high.

  2. score_content()       — SOFT scoring over whatever survives the hard
     filter (or the whole catalog, if no occasion was given at all — e.g.
     browse.php's general "Recommended for You").

No model file, no training step, no joblib — this module has zero
dependency on reranker.py and must keep working even if model_v1.pkl is
missing or fails to load (see main.py's fallback-to-content-only branch).
============================================================================
"""

from __future__ import annotations
import json
from pathlib import Path
from schemas import SareeRow

_ADJACENCY_PATH = Path(__file__).parent / "occasion_adjacency.json"


def _load_adjacency() -> dict[str, list[str]]:
    with open(_ADJACENCY_PATH, "r", encoding="utf-8") as f:
        return json.load(f)


# Loaded once at import time — this file is small and static, no need to
# re-read it per request.
_ADJACENCY: dict[str, list[str]] = _load_adjacency()


def filter_by_occasion(sarees: list[SareeRow], context_occasion: str | None) -> list[SareeRow]:
    """
    Hard filter. If context_occasion is None, every saree is a candidate
    (no occasion was specified — e.g. a homepage "Recommended for You" with
    no search context yet). If it's set, only sarees whose `occasion` is in
    that context's adjacency list survive.

    Unknown occasion strings are rejected upstream by schemas.py's validator,
    so by the time this function runs, context_occasion is either None or a
    key that's guaranteed to exist in occasion_adjacency.json.
    """
    if context_occasion is None:
        return sarees

    allowed = set(_ADJACENCY.get(context_occasion, [context_occasion]))
    return [s for s in sarees if s.occasion in allowed]


def _price_tier(price_per_day: float) -> str:
    """Three buckets, thresholds chosen from the real catalog's price spread
    (₹349–₹1299/day across the 18 seeded sarees) — not arbitrary."""
    if price_per_day < 500:
        return "budget"
    if price_per_day < 900:
        return "mid"
    return "premium"


def score_content(saree: SareeRow, context_occasion: str | None, budget_max: float | None) -> float:
    """
    Returns a score in [0, 1]. Weighted sum of four signals, all derived
    from real `sarees` columns — no interaction data needed:

      - occasion_match   (0.40): exact occasion match scores higher than a
                          merely-adjacent one (e.g. Sangeet candidate under
                          a Wedding context still ranks below an actual
                          Wedding-tagged saree).
      - price_fit        (0.25): how close price_per_day is to budget_max,
                          if a budget was given; neutral 0.5 if not.
      - badge_boost       (0.20): Premium/Popular/New badges nudge ranking,
                          since these are curated signals an admin already
                          set deliberately.
      - rating_signal     (0.15): avg_rating, normalized — real reviews data
                          where it exists, 0 contribution if a saree has no
                          reviews yet (handled by SareeRow's default of 0.0).
    """
    # occasion_match
    if context_occasion is None:
        occasion_score = 0.5  # neutral — no occasion specified to match against
    elif saree.occasion == context_occasion:
        occasion_score = 1.0
    elif saree.occasion in _ADJACENCY.get(context_occasion, []):
        occasion_score = 0.6  # adjacent occasion (e.g. Sangeet under Wedding context)
    else:
        occasion_score = 0.0  # shouldn't normally appear post-filter, but scored safely anyway

    # price_fit
    if budget_max is None:
        price_score = 0.5
    else:
        distance = abs(saree.price_per_day - budget_max) / max(budget_max, 1.0)
        price_score = max(0.0, 1.0 - distance)

    # badge_boost
    badge_weights = {"Premium": 1.0, "Popular": 0.8, "New": 0.6}
    badge_score = badge_weights.get(saree.badge or "", 0.3)

    # rating_signal — avg_rating is 0..5
    rating_score = min(saree.avg_rating / 5.0, 1.0)

    final = (
        0.40 * occasion_score
        + 0.25 * price_score
        + 0.20 * badge_score
        + 0.15 * rating_score
    )
    return round(final, 4)


def score_all_content(
    sarees: list[SareeRow],
    context_occasion: str | None,
    budget_max: float | None,
) -> dict[int, float]:
    """Convenience wrapper: hard-filters then scores, returns {saree_id: score}."""
    candidates = filter_by_occasion(sarees, context_occasion)
    return {s.id: score_content(s, context_occasion, budget_max) for s in candidates}


def get_adjacency(context_occasion: str) -> list[str]:
    """
    Public accessor for the occasion adjacency table, used by main.py to
    recompute the raw occasion_match component for the reranker's feature
    vector (see main.py's _occasion_component helper). Keeps _ADJACENCY
    itself module-private rather than having callers reach into it directly.
    """
    return _ADJACENCY.get(context_occasion, [])
