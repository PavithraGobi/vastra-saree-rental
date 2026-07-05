"""
main.py
============================================================================
FastAPI service for VASTRA-Vision.

Two endpoints:
  GET  /health      — liveness + model status, polled by ml-insights.php
                       and used by ml_recommender.php to decide whether to
                       even attempt a call (optional optimization).
  POST /recommend    — the real endpoint. Validates input via schemas.py,
                       hard-filters by occasion, scores with content_scorer
                       (Layer A) always, blends in reranker (Layer B) only
                       if the model is loaded, attaches explanations, and
                       returns a ranked list.

Design intent, mirrored from the implementation checklist:
  - Pydantic validation is the first defense against bad input — invalid
    occasion strings, negative budgets, etc. are rejected with 422 before
    any business logic runs (test_bad_input.py).
  - Out-of-catalog / empty-result cases return HTTP 200 with an empty
    `results` list and a `message`, never a 500 (test_out_of_catalog.py).
  - If model_v1.pkl is missing, the service still works — content-only
    scoring — and `served_layers` tells the caller which path was used.
  - Reads MySQL directly (read-only) to fetch the catalog + joined
    rating/wishlist signal. ml_recommender.php on the PHP side handles
    network failure / timeout against *this* service; this file's job is
    just to never crash on a request it does receive.
============================================================================
"""

from __future__ import annotations
import time
from typing import Optional

from fastapi import FastAPI, HTTPException
from fastapi.responses import JSONResponse
from pydantic import ValidationError

from schemas import (
    RecommendRequest,
    RecommendResponse,
    RecommendationItem,
    HealthResponse,
    SareeRow,
)
from model import content_scorer
from model import semantic_search
from model.reranker import reranker
from model.explain import build_reasons
from config import get_catalog_with_signals  # read-only MySQL fetch, see config.py

app = FastAPI(title="VASTRA-Vision ML Service", version="1.0")


@app.get("/health", response_model=HealthResponse)
def health() -> HealthResponse:
    return HealthResponse(
        status="ok",
        model_version=reranker.version,
        model_loaded=reranker.is_available(),
    )


@app.get("/semantic-search")
def semantic_search_endpoint(q: str, top_n: int = 5):
    if not q or not q.strip():
        return JSONResponse(status_code=422, content={"detail": "query cannot be empty"})
    if not semantic_search.is_available():
        return JSONResponse(
            status_code=200,
            content={"results": [], "message": "semantic search unavailable", "served_by": "fallback"},
        )
    try:
        results = semantic_search.search(q, top_n=top_n)
        return {
            "results": [{"saree_id": sid, "score": score} for sid, score in results],
            "message": None,
            "served_by": "semantic",
        }
    except Exception as e:
        return JSONResponse(status_code=200, content={"results": [], "message": str(e), "served_by": "fallback"})


@app.post("/recommend", response_model=RecommendResponse)
def recommend(payload: RecommendRequest) -> RecommendResponse:
    """
    NOTE: FastAPI + Pydantic already validates `payload` against
    RecommendRequest before this function body runs — an unknown occasion
    string or a negative budget never reaches this code; it's rejected as
    a 422 automatically. The try/except below guards against everything
    that ISN'T a request-shape problem (empty catalog, DB hiccup, etc.).
    """
    try:
        sarees: list[SareeRow] = get_catalog_with_signals()
    except Exception:
        # DB read failed — this is exactly the case ml_recommender.php's
        # fallback path exists for. Returning empty results (not raising)
        # lets the PHP side's existing timeout/non-200 check trigger fallback
        # cleanly rather than hanging on a stack trace.
        return RecommendResponse(results=[], message="catalog unavailable", served_layers="content_only")

    if not sarees:
        return RecommendResponse(results=[], message="no sarees in catalog", served_layers="content_only")

    # Exclude the saree currently being viewed, if given (product.php's
    # "related products" use case).
    if payload.exclude_saree_id is not None:
        sarees = [s for s in sarees if s.id != payload.exclude_saree_id]

    # ── Layer A: hard occasion filter, then content scoring ──
    candidates = content_scorer.filter_by_occasion(sarees, payload.context_occasion)

    if not candidates:
        # Occasion was valid (passed Pydantic) but nothing in the current
        # catalog matches its adjacency set — genuinely possible with only
        # 18 sarees. Honest empty response, not a forced fallback guess.
        return RecommendResponse(
            results=[],
            message="no strong match in current catalog for this occasion",
            served_layers="content_only",
        )

    content_scores = {
        s.id: content_scorer.score_content(s, payload.context_occasion, payload.budget_max)
        for s in candidates
    }

    # ── Layer B: blend in reranker only if it's actually loaded ──
    use_model = reranker.is_available()
    w_model = reranker.real_data_ratio() if use_model else 0.0  # trust scales with real-label share

    scored: list[tuple[SareeRow, float, Optional[float], list[tuple[str, float]]]] = []
    for s in candidates:
        c_score = content_scores[s.id]
        m_score: Optional[float] = None
        top_features: list[tuple[str, float]] = []

        if use_model:
            try:
                m_score, top_features = reranker.predict(s, occasion_score=_occasion_component(content_scores, s, payload))
            except Exception:
                m_score = None  # one bad prediction shouldn't take down the whole request

        final = (1 - w_model) * c_score + w_model * m_score if m_score is not None else c_score
        scored.append((s, final, m_score, top_features))

    scored.sort(key=lambda t: -t[1])
    top = scored[: payload.top_n]

    results = []
    for saree, final_score, model_score, top_features in top:
        confidence = "behavioral" if (model_score is not None and saree.avg_rating > 0) else "bootstrapped"
        reasons = build_reasons(
            saree=saree,
            context_occasion=payload.context_occasion,
            content_score=content_scores[saree.id],
            model_score=model_score,
            top_features=top_features,
        )
        results.append(RecommendationItem(
            saree_id=saree.id,
            score=round(final_score, 4),
            confidence=confidence,
            reasons=reasons,
            model_version=reranker.version if model_score is not None else None,
        ))

    return RecommendResponse(
        results=results,
        message=None,
        served_layers="content+model" if use_model else "content_only",
    )


def _occasion_component(content_scores: dict, saree: SareeRow, payload: RecommendRequest) -> float:
    """
    Re-derive the occasion_match component for the reranker's feature
    vector. content_scorer.score_content() folds occasion into a blended
    score, but reranker.predict() needs the raw occasion_match signal as
    its own feature column — this small helper recomputes just that part
    rather than threading an extra return value through score_content().
    """
    if payload.context_occasion is None:
        return 0.5
    if saree.occasion == payload.context_occasion:
        return 1.0
    if saree.occasion in content_scorer.get_adjacency(payload.context_occasion):
        return 0.6
    return 0.0


@app.exception_handler(ValidationError)
def handle_validation_error(request, exc: ValidationError):
    # Belt-and-suspenders: FastAPI already returns 422 for Pydantic errors
    # raised during request parsing, but field_validator-raised ValueErrors
    # (e.g. unknown occasion) are surfaced the same clean way here too.
    return JSONResponse(status_code=422, content={"detail": str(exc)})