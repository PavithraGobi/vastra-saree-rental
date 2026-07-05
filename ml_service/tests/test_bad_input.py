"""
tests/test_bad_input.py
============================================================================
Confirms Pydantic validation in schemas.py rejects malformed input before
it ever reaches business logic in main.py. These are deliberately request-
shape problems, distinct from test_out_of_catalog.py's "valid shape, no
matching data" cases.
============================================================================
"""

import sys
from pathlib import Path

import pytest
from pydantic import ValidationError

sys.path.insert(0, str(Path(__file__).parent.parent))

from schemas import RecommendRequest


@pytest.mark.parametrize("budget_max", [-100, -1, 0])
def test_non_positive_budget_rejected(budget_max):
    with pytest.raises(ValidationError):
        RecommendRequest(budget_max=budget_max)


def test_non_numeric_budget_rejected():
    with pytest.raises(ValidationError):
        RecommendRequest(budget_max="abc")


@pytest.mark.parametrize("top_n", [0, -1, 11, 100])
def test_top_n_out_of_range_rejected(top_n):
    with pytest.raises(ValidationError):
        RecommendRequest(top_n=top_n)


@pytest.mark.parametrize("exclude_id", [-1, 0])
def test_non_positive_exclude_saree_id_rejected(exclude_id):
    with pytest.raises(ValidationError):
        RecommendRequest(exclude_saree_id=exclude_id)


def test_empty_string_occasion_treated_as_none():
    """An empty string (e.g. a form field submitted blank) should be
    normalized to None, not rejected — this matches how browse.php's own
    $_GET handling already treats empty filter values."""
    req = RecommendRequest(context_occasion="")
    assert req.context_occasion is None


def test_valid_request_passes():
    req = RecommendRequest(context_occasion="Wedding", budget_max=1000, top_n=4)
    assert req.context_occasion == "Wedding"
    assert req.budget_max == 1000
    assert req.top_n == 4


def test_defaults_are_sane():
    req = RecommendRequest()
    assert req.context_occasion is None
    assert req.exclude_saree_id is None
    assert req.budget_max is None
    assert req.top_n == 4
