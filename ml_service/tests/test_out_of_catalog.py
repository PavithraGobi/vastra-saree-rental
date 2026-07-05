"""
tests/test_out_of_catalog.py
============================================================================
Two distinct out-of-catalog scenarios, kept separate on purpose:

  1. An occasion string that isn't in the known vocabulary at all
     (e.g. "Birthday") — rejected by Pydantic before main.recommend() ever
     runs. Tested at the schema layer.

  2. A *valid* occasion for which the current catalog happens to have zero
     matching/adjacent sarees — passes validation, but content_scorer's
     hard filter legitimately returns nothing. main.py must respond with
     HTTP 200 + empty results + a clear message, never a 500.
============================================================================
"""

import sys
from pathlib import Path
from unittest.mock import patch

import pytest
from pydantic import ValidationError

sys.path.insert(0, str(Path(__file__).parent.parent))

from schemas import SareeRow, RecommendRequest


def test_unknown_occasion_string_rejected_by_schema():
    with pytest.raises(ValidationError):
        RecommendRequest(context_occasion="Birthday")  # not in VALID_OCCASIONS


def test_valid_occasion_with_zero_catalog_matches_returns_clean_empty():
    """Catalog only has Casual sarees; context asks for Pooja, which has
    no adjacency to Casual at all (per occasion_adjacency.json). Must be
    a clean empty response, not an exception."""
    catalog = [
        SareeRow(id=1, name="Casual Cotton", occasion="Casual", fabric="Cotton",
                 color="Blue", price_per_day=299, deposit_amount=1000,
                 badge=None, avg_rating=0.0, wishlist_count=0),
    ]
    with patch("main.get_catalog_with_signals", return_value=catalog):
        import main
        req = RecommendRequest(context_occasion="Pooja")
        resp = main.recommend(req)

        assert resp.results == []
        assert resp.message is not None
        assert resp.served_layers == "content_only"


def test_exclude_saree_id_removing_only_catalog_item_returns_empty():
    """exclude_saree_id removes the one and only saree that would have
    matched — must degrade to empty, not error."""
    catalog = [
        SareeRow(id=1, name="Only Wedding Saree", occasion="Wedding", fabric="Silk",
                 color="Red", price_per_day=999, deposit_amount=5000,
                 badge=None, avg_rating=0.0, wishlist_count=0),
    ]
    with patch("main.get_catalog_with_signals", return_value=catalog):
        import main
        req = RecommendRequest(context_occasion="Wedding", exclude_saree_id=1)
        resp = main.recommend(req)

        assert resp.results == []
