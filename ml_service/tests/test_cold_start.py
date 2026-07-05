"""
tests/test_cold_start.py
============================================================================
Cold-start: a context with no real interaction history at all (unknown
user, no saree_id to relate to, possibly even before model_v1.pkl has been
trained). Layer A (content_scorer) must always produce valid, non-empty,
ranked results on its own — that's the entire point of having a
content-based baseline that needs no training data.
============================================================================
"""

import sys
from pathlib import Path
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).parent.parent))

from schemas import SareeRow, RecommendRequest


def _sample_catalog() -> list[SareeRow]:
    return [
        SareeRow(id=1, name="A", occasion="Wedding", fabric="Banarasi", color="Red",
                 price_per_day=999, deposit_amount=5000, badge="Premium", avg_rating=0.0, wishlist_count=0),
        SareeRow(id=2, name="B", occasion="Festival", fabric="Silk", color="Green",
                 price_per_day=449, deposit_amount=2200, badge=None, avg_rating=0.0, wishlist_count=0),
    ]


def test_no_context_returns_full_catalog_ranked():
    """No occasion, no budget, no exclude_saree_id — the absolute coldest
    possible start. Must still return ranked, non-empty results."""
    with patch("main.get_catalog_with_signals", return_value=_sample_catalog()):
        import main
        req = RecommendRequest()  # everything defaults to None
        resp = main.recommend(req)

        assert len(resp.results) > 0
        assert all(r.score >= 0 for r in resp.results)
        # Results sorted descending by score
        scores = [r.score for r in resp.results]
        assert scores == sorted(scores, reverse=True)


def test_unknown_user_with_occasion_still_scores():
    """A brand-new visitor with zero rental/review/wishlist history, but a
    stated occasion preference, should still get occasion-relevant results
    from Layer A alone."""
    with patch("main.get_catalog_with_signals", return_value=_sample_catalog()):
        import main
        req = RecommendRequest(context_occasion="Wedding")
        resp = main.recommend(req)

        assert len(resp.results) > 0
        assert resp.results[0].saree_id == 1  # the only Wedding-tagged saree


def test_empty_catalog_returns_empty_not_error():
    """Degenerate case: catalog fetch succeeds but returns zero rows
    (e.g. nothing currently available). Must not raise."""
    with patch("main.get_catalog_with_signals", return_value=[]):
        import main
        req = RecommendRequest()
        resp = main.recommend(req)

        assert resp.results == []
        assert resp.message is not None


def test_model_unavailable_falls_back_to_content_only():
    """If the reranker hasn't been trained yet (model_v1.pkl missing),
    served_layers must report 'content_only', and results must still be
    returned — this IS the intended cold-start path, not a failure."""
    with patch("main.get_catalog_with_signals", return_value=_sample_catalog()):
        with patch("main.reranker") as mock_reranker:
            mock_reranker.is_available.return_value = False
            import main
            req = RecommendRequest(context_occasion="Festival")
            resp = main.recommend(req)

            assert resp.served_layers == "content_only"
            assert len(resp.results) > 0
