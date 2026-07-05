"""
model/reranker.py
============================================================================
Layer B — supervised re-ranker. A small GradientBoostingRegressor, trained
by train.py on training_data.csv (real `behavioral` labels from rentals/
reviews/wishlist, blended with documented `bootstrapped` labels from
dataset/bootstrap_rules.md — see that file for exactly which rows are which).

This module does NOT train anything — it only loads a saved model and
scores candidates. Training lives in train.py, kept separate so this file
(loaded on every API request) stays fast and has no sklearn-fitting
side effects.

Critical design point: if model_v1.pkl is missing, corrupted, or fails to
load, this module must degrade to "unavailable" rather than crash — main.py
checks is_available() and falls back to content_scorer-only scoring. A
missing model file should never take down the service.
============================================================================
"""

from __future__ import annotations
import json
from pathlib import Path
from typing import Optional

import joblib
import numpy as np

from schemas import SareeRow

_MODEL_PATH = Path(__file__).parent / "model_v1.pkl"
_METADATA_PATH = Path(__file__).parent.parent / "model_metadata.json"

# Feature order MUST match train.py's training matrix column order exactly.
# Centralized here as the single source of truth both files import from.
FEATURE_NAMES = [
    "occasion_match",      # 1.0 exact, 0.6 adjacent, 0.0 unrelated, 0.5 if no context
    "price_tier_num",      # 0=budget, 1=mid, 2=premium
    "deposit_ratio",       # deposit_amount / price_per_day
    "badge_score",         # Premium=1.0, Popular=0.8, New=0.6, none=0.3
    "avg_rating_norm",     # avg_rating / 5.0
    "wishlist_count_norm", # wishlist_count, capped+normalized
]


class Reranker:
    """
    Wraps a loaded sklearn model + its metadata. Instantiated once at
    service startup (see main.py's lifespan/startup hook) and reused across
    requests — re-loading a pickle on every call would be wasteful and
    pointless since the file doesn't change between requests.
    """

    def __init__(self):
        self.model = None
        self.metadata: dict = {}
        self._load()

    def _load(self) -> None:
        try:
            if _MODEL_PATH.exists():
                self.model = joblib.load(_MODEL_PATH)
            if _METADATA_PATH.exists():
                with open(_METADATA_PATH, "r", encoding="utf-8") as f:
                    self.metadata = json.load(f)
        except Exception:
            # Any failure (corrupt pickle, sklearn version mismatch, etc.)
            # leaves self.model as None — is_available() reports False and
            # main.py routes around this layer entirely. Never raise here.
            self.model = None

    def is_available(self) -> bool:
        return self.model is not None

    @property
    def version(self) -> Optional[str]:
        return self.metadata.get("version")

    def real_data_ratio(self) -> float:
        """
        Fraction of training labels that were real `behavioral` signal vs
        `bootstrapped`. Used by main.py to set the blend weight w_B — the
        model is trusted in proportion to how much real data backed it.
        Returns 0.0 (i.e. don't trust the model at all) if metadata is
        missing, which is the safe default.
        """
        real = self.metadata.get("real_label_count", 0)
        boot = self.metadata.get("bootstrap_label_count", 0)
        total = real + boot
        return (real / total) if total > 0 else 0.0

    def _build_feature_vector(self, saree: SareeRow, occasion_score: float) -> np.ndarray:
        price = saree.price_per_day
        price_tier_num = 0 if price < 500 else (1 if price < 900 else 2)
        deposit_ratio = (saree.deposit_amount / price) if price > 0 else 0.0
        badge_weights = {"Premium": 1.0, "Popular": 0.8, "New": 0.6}
        badge_score = badge_weights.get(saree.badge or "", 0.3)
        avg_rating_norm = min(saree.avg_rating / 5.0, 1.0)
        wishlist_count_norm = min(saree.wishlist_count / 10.0, 1.0)  # 10+ wishlists treated as max signal

        return np.array([[
            occasion_score,
            price_tier_num,
            deposit_ratio,
            badge_score,
            avg_rating_norm,
            wishlist_count_norm,
        ]])

    def predict(self, saree: SareeRow, occasion_score: float) -> tuple[float, list[tuple[str, float]]]:
        """
        Returns (score, top_features). score is the raw model output,
        clipped to [0, 1]. top_features is the 2 highest-magnitude
        (feature_name, importance_weight) pairs from the model's global
        feature_importances_ — used by explain.py for the model-trace
        reason. This is a global importance, not a true per-prediction
        SHAP value; that's a deliberate, disclosed simplification (see
        VASTRA-Vision plan: "manual feature contribution, not SHAP" — not
        justifiable to add a SHAP dependency for an 18-row catalog).
        """
        if not self.is_available():
            raise RuntimeError("Reranker model not loaded — check is_available() before calling predict().")

        x = self._build_feature_vector(saree, occasion_score)
        raw_score = float(self.model.predict(x)[0])
        score = max(0.0, min(1.0, raw_score))

        importances = getattr(self.model, "feature_importances_", None)
        if importances is not None:
            paired = sorted(zip(FEATURE_NAMES, importances), key=lambda p: -p[1])
            top_features = [(name, round(float(weight), 4)) for name, weight in paired[:2]]
        else:
            top_features = []

        return score, top_features


# Module-level singleton — imported and reused by main.py, matching the
# "load once at startup" intent described above.
reranker = Reranker()
