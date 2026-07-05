"""
tests/test_explainability.py
============================================================================
Every recommendation returned by /recommend must carry a non-empty
`reasons` list and a `confidence` of exactly "behavioral" or "bootstrapped"
— this is the explainability guarantee the whole project is built around,
so it gets its own dedicated test rather than being an incidental
assertion buried in another test file.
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
                 price_per_day=999, deposit_amount=5000, badge="Premium", avg_rating=4.5, wishlist_count=2),
        SareeRow(id=2, name="B", occasion="Wedding", fabric="Silk", color="Red",
                 price_per_day=649, deposit_amount=3000, badge=None, avg_rating=0.0, wishlist_count=0),
    ]


def test_every_result_has_nonempty_reasons():
    with patch("main.get_catalog_with_signals", return_value=_sample_catalog()):
        import main
        req = RecommendRequest(context_occasion="Wedding")
        resp = main.recommend(req)

        assert len(resp.results) > 0
        for r in resp.results:
            assert isinstance(r.reasons, list)
            assert len(r.reasons) > 0
            assert all(isinstance(reason, str) and reason.strip() for reason in r.reasons)


def test_every_result_has_valid_confidence_label():
    with patch("main.get_catalog_with_signals", return_value=_sample_catalog()):
        import main
        req = RecommendRequest(context_occasion="Wedding")
        resp = main.recommend(req)

        for r in resp.results:
            assert r.confidence in ("behavioral", "bootstrapped")


def test_occasion_match_reason_present_when_context_given():
    with patch("main.get_catalog_with_signals", return_value=_sample_catalog()):
        import main
        req = RecommendRequest(context_occasion="Wedding")
        resp = main.recommend(req)

        top_result = resp.results[0]
        assert any("occasion" in reason.lower() for reason in top_result.reasons)


def test_badge_reason_present_for_badged_saree():
    with patch("main.get_catalog_with_signals", return_value=_sample_catalog()):
        import main
        req = RecommendRequest(context_occasion="Wedding")
        resp = main.recommend(req)

        result_for_badged_saree = next(r for r in resp.results if r.saree_id == 1)
        assert any("premium" in reason.lower() for reason in result_for_badged_saree.reasons)
