"""
model/explain.py
============================================================================
Builds the human-readable "why recommended" reason strings. Two traces,
per the VASTRA-Vision plan:

  1. Rule-trace  — which content signal mattered (occasion match, price fit,
     badge, rating) — always available since content_scorer always runs.
  2. Model-trace — the reranker's top contributing feature(s), only present
     when the model was actually used for this candidate (top_features is
     non-empty).

Deliberately template-based strings, not free-text generation — consistent
with the project's existing pattern (includes/ai_helper.php's
aiGenerateDescriptionDrafts is template-based too, no LLM call).
============================================================================
"""

from __future__ import annotations
from schemas import SareeRow

_FEATURE_LABELS = {
    "occasion_match": "Strong occasion match",
    "price_tier_num": "Price tier fits your range",
    "deposit_ratio": "Deposit-to-price ratio favorable",
    "badge_score": "Curated badge (Premium/Popular/New)",
    "avg_rating_norm": "Highly rated by past renters",
    "wishlist_count_norm": "Frequently wishlisted",
}


def build_reasons(
    saree: SareeRow,
    context_occasion: str | None,
    content_score: float,
    model_score: float | None,
    top_features: list[tuple[str, float]],
) -> list[str]:
    reasons: list[str] = []

    # Rule-trace
    if context_occasion is not None:
        if saree.occasion == context_occasion:
            reasons.append(f"Matches occasion: {context_occasion}")
        else:
            reasons.append(f"Related occasion to {context_occasion} ({saree.occasion})")

    if saree.badge:
        reasons.append(f"Tagged {saree.badge} by our team")

    if saree.avg_rating >= 4.0:
        reasons.append(f"Highly rated ({saree.avg_rating:.1f}\u2605)")

    # Model-trace — only if the reranker actually contributed to this score
    if model_score is not None and top_features:
        for name, weight in top_features:
            label = _FEATURE_LABELS.get(name, name)
            reasons.append(f"{label} (model weight {weight:.2f})")

    if not reasons:
        # Always return something — an empty reasons list would defeat the
        # entire explainability requirement.
        reasons.append("Matches your general browsing preferences")

    return reasons
