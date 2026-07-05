"""
tests/test_occasion_filter.py
============================================================================
Verifies the hard occasion filter (content_scorer.filter_by_occasion) does
what the architecture promises: a Wedding context never lets a pure-Casual
saree through, regardless of how attractive its other features might look
to a scoring function. This is a business-rule guarantee, tested
independently of the GBM reranker (which only re-ranks survivors of this
filter, never overrides it).
============================================================================
"""

import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parent.parent))

from schemas import SareeRow
from model import content_scorer


def _make(id_, occasion, **kwargs):
    defaults = dict(name="x", fabric="Silk", color="Red", price_per_day=500,
                     deposit_amount=2000, badge=None, avg_rating=0.0, wishlist_count=0)
    defaults.update(kwargs)
    return SareeRow(id=id_, occasion=occasion, **defaults)


def test_wedding_context_excludes_unrelated_casual():
    sarees = [
        _make(1, "Wedding"),
        _make(2, "Casual"),
    ]
    filtered = content_scorer.filter_by_occasion(sarees, "Wedding")
    ids = [s.id for s in filtered]
    assert 1 in ids
    assert 2 not in ids


def test_wedding_context_includes_documented_adjacent_occasions():
    """Sangeet and Reception are explicitly adjacent to Wedding in
    occasion_adjacency.json — they should survive the filter."""
    sarees = [_make(1, "Wedding"), _make(2, "Sangeet"), _make(3, "Reception"), _make(4, "Pooja")]
    filtered = content_scorer.filter_by_occasion(sarees, "Wedding")
    ids = {s.id for s in filtered}
    assert ids == {1, 2, 3}  # Pooja (id=4) is not in Wedding's adjacency list


def test_no_occasion_context_returns_everything():
    sarees = [_make(1, "Wedding"), _make(2, "Casual"), _make(3, "Pooja")]
    filtered = content_scorer.filter_by_occasion(sarees, None)
    assert len(filtered) == 3


def test_exact_match_scores_higher_than_adjacent_match():
    """Even when both survive the hard filter, an exact occasion match
    should score strictly higher than an adjacent one — the soft-scoring
    layer must still respect the rule's intent."""
    exact = _make(1, "Wedding")
    adjacent = _make(2, "Sangeet")

    exact_score = content_scorer.score_content(exact, "Wedding", budget_max=None)
    adjacent_score = content_scorer.score_content(adjacent, "Wedding", budget_max=None)

    assert exact_score > adjacent_score


def test_get_adjacency_returns_documented_list():
    assert "Sangeet" in content_scorer.get_adjacency("Wedding")
    assert "Casual" not in content_scorer.get_adjacency("Wedding")
