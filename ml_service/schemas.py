"""
schemas.py
============================================================================
Pydantic models for the VASTRA-Vision ML service.

Three groups:
  1. Request models   — what FastAPI validates on the way in.
  2. Internal models   — what flows between content_scorer / reranker / explain.
  3. Response models   — what FastAPI returns on the way out.

Validation here is the first line of defense against bad input (test_bad_input.py
checks these constraints), separate from the occasion hard-filter (which is a
business rule, not a type/range check, and lives in content_scorer.py).
============================================================================
"""

from __future__ import annotations
from typing import Literal, Optional
from pydantic import BaseModel, Field, field_validator

# Vocabulary kept in sync with includes/ai_helper.php and the `sarees` table's
# real column values. If you add an occasion/fabric in admin/add-product.php,
# add it here too — content_scorer.py and occasion_adjacency.json both depend
# on this list being accurate.
VALID_OCCASIONS = {
    "Wedding", "Festival", "Party", "Casual", "Reception", "Sangeet", "Pooja",
}
VALID_FABRICS = {
    "Silk", "Cotton", "Cotton Silk", "Georgette", "Chanderi", "Chiffon",
    "Banarasi", "Kanjivaram", "Patola", "Organza", "Net", "Crepe", "Tissue",
}


# ────────────────────────────────────────────────────────────────────────
# 1. Request models
# ────────────────────────────────────────────────────────────────────────

class RecommendRequest(BaseModel):
    """
    POST /recommend body.

    context_occasion: optional — if given, must be a known occasion. Unknown
    strings are rejected with 422 rather than silently ignored, so a typo in
    the PHP caller fails loudly in dev instead of quietly returning generic
    results.

    exclude_saree_id: the saree currently being viewed (product.php "related"
    use case) — excluded from its own recommendations. None for browse.php's
    general "Recommended for You" use case.

    budget_max: optional ceiling on price_per_day. Must be positive if given.

    top_n: how many results to return, capped to keep responses small and
    predictable (catalog only has 18 items, so 10 is already more than half).
    """
    context_occasion: Optional[str] = None
    exclude_saree_id: Optional[int] = Field(default=None, gt=0)
    budget_max: Optional[float] = Field(default=None, gt=0)
    top_n: int = Field(default=4, ge=1, le=10)

    @field_validator("context_occasion")
    @classmethod
    def occasion_must_be_known_or_none(cls, v: Optional[str]) -> Optional[str]:
        if v is None or v == "":
            return None
        if v not in VALID_OCCASIONS:
            # Out-of-catalog occasion string: rejected here, not silently
            # passed through. main.py turns this ValueError into a clean
            # "no strong match" response rather than a 500 — see
            # test_out_of_catalog.py.
            raise ValueError(f"Unknown occasion '{v}'. Must be one of {sorted(VALID_OCCASIONS)}")
        return v


# ────────────────────────────────────────────────────────────────────────
# 2. Internal models (used between content_scorer / reranker / explain)
# ────────────────────────────────────────────────────────────────────────

class SareeRow(BaseModel):
    """
    Mirrors the real `sarees` table columns we actually use. This is what
    content_scorer.py and reranker.py operate on — built from a plain MySQL
    SELECT * FROM sarees result row.
    """
    id: int
    name: str
    occasion: str
    fabric: str
    color: str
    price_per_day: float
    deposit_amount: float
    badge: Optional[str] = None
    avg_rating: float = 0.0       # joined in from reviews, defaults to 0 if none
    wishlist_count: int = 0       # joined in from wishlist, defaults to 0 if none


class ScoredCandidate(BaseModel):
    """
    One saree after scoring, before explanation text is attached.
    confidence is set here: 'behavioral' if the model/feature path used real
    interaction signal for this saree, 'bootstrapped' if it leaned on the
    documented rule-based labels (see dataset/bootstrap_rules.md). This is
    decided per-candidate, not globally, because some sarees in the catalog
    may individually have real rentals/reviews while others don't.
    """
    saree_id: int
    content_score: float
    model_score: Optional[float] = None      # None if reranker unavailable (model_v1.pkl missing)
    final_score: float
    confidence: Literal["behavioral", "bootstrapped"]
    top_features: list[tuple[str, float]] = Field(default_factory=list)


# ────────────────────────────────────────────────────────────────────────
# 3. Response models
# ────────────────────────────────────────────────────────────────────────

class RecommendationItem(BaseModel):
    saree_id: int
    score: float
    confidence: Literal["behavioral", "bootstrapped"]
    reasons: list[str]
    model_version: Optional[str] = None


class RecommendResponse(BaseModel):
    results: list[RecommendationItem]
    message: Optional[str] = None     # e.g. "no strong match" for out-of-catalog/empty cases
    served_layers: Literal["content_only", "content+model"]


class HealthResponse(BaseModel):
    status: Literal["ok"]
    model_version: Optional[str] = None
    model_loaded: bool
