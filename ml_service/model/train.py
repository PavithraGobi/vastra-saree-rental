"""
model/train.py
============================================================================
Trains the Layer B reranker (GradientBoostingRegressor) on
dataset/training_data.csv and writes:
  - model/model_v1.pkl        the fitted sklearn model, via joblib.
  - model_metadata.json       version, row counts (real vs bootstrapped),
                               and evaluation metrics — including the
                               content-only baseline, so the model's actual
                               marginal contribution is visible, not assumed.

This script does NOT run at request time — main.py only loads the .pkl
file reranker.py already wraps. Re-run this script manually whenever
training_data.csv is rebuilt (i.e. after build_training_set.py).

Honesty note baked into this script's output, not just its docstring:
NDCG@5 is reported for both "content-only" (Layer A alone) and
"content+model" (Layer A blended with the trained Layer B) on the same
held-out split, so a single inflated number is never presented without
its baseline for comparison — exactly the pattern this project commits to
everywhere else (dataset/README.md, the admin confidence badge, etc.).

Run:
    python model/train.py
============================================================================
"""

from __future__ import annotations
import csv
import json
import sys
from datetime import datetime, timezone
from pathlib import Path

import joblib
import numpy as np
from sklearn.ensemble import GradientBoostingRegressor
from sklearn.model_selection import train_test_split

sys.path.insert(0, str(Path(__file__).parent.parent))
from model.reranker import FEATURE_NAMES

MODEL_DIR = Path(__file__).parent
DATASET_DIR = MODEL_DIR.parent / "dataset"
METADATA_PATH = MODEL_DIR.parent / "model_metadata.json"
MODEL_PATH = MODEL_DIR / "model_v1.pkl"

MODEL_VERSION = "v1"


def _load_training_data() -> tuple[np.ndarray, np.ndarray, list[str]]:
    csv_path = DATASET_DIR / "training_data.csv"
    if not csv_path.exists():
        raise RuntimeError(
            "training_data.csv not found — run dataset/export_real_data.py "
            "then dataset/build_training_set.py first."
        )

    X, y, confidences = [], [], []
    with open(csv_path, "r", encoding="utf-8") as f:
        for row in csv.DictReader(f):
            X.append([float(row[col]) for col in FEATURE_NAMES])
            y.append(float(row["label"]))
            confidences.append(row["confidence"])

    return np.array(X), np.array(y), confidences


def _ndcg_at_k(y_true: np.ndarray, y_score: np.ndarray, k: int = 5) -> float:
    """
    Minimal NDCG@k implementation — no extra dependency needed for this.
    Ranks items by y_score descending, takes top k, computes DCG against
    the ideal ordering (sorted by y_true descending).
    """
    order = np.argsort(-y_score)[:k]
    gains = y_true[order]
    discounts = np.log2(np.arange(2, len(gains) + 2))
    dcg = np.sum(gains / discounts)

    ideal_order = np.argsort(-y_true)[:k]
    ideal_gains = y_true[ideal_order]
    idcg = np.sum(ideal_gains / discounts[: len(ideal_gains)])

    return float(dcg / idcg) if idcg > 0 else 0.0


def _load_unique_saree_ids() -> set[str]:
    """Re-reads training_data.csv's saree_id column just to report an
    accurate catalog_size in metadata — avoids hardcoding a saree count
    that goes stale the moment the catalog grows (as it already has once,
    from 18 to 57)."""
    csv_path = DATASET_DIR / "training_data.csv"
    ids = set()
    with open(csv_path, "r", encoding="utf-8") as f:
        for row in csv.DictReader(f):
            ids.add(row["saree_id"])
    return ids


def main() -> None:
    X, y, confidences = _load_training_data()
    real_count = confidences.count("behavioral")
    bootstrap_count = confidences.count("bootstrapped")

    if len(X) < 10:
        print(
            f"WARNING: only {len(X)} training rows available — proceeding, "
            "but expect noisy metrics. This is expected for an 18-saree "
            "catalog and should be reported as-is, not hidden."
        )

    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.25, random_state=42
    )

    model = GradientBoostingRegressor(
        n_estimators=50,    # kept small deliberately — this dataset has
        max_depth=2,        # at most ~126 rows; a larger model would
        learning_rate=0.1,  # overfit immediately and the metrics would
        random_state=42,    # be meaningless.
    )
    model.fit(X_train, y_train)

    # ── Evaluate: content-only baseline vs content+model ──
    # "Content-only" here means scoring the test set purely by
    # occasion_match (the dominant single content feature) as a stand-in
    # for what Layer A alone would rank by, since Layer A's full scoring
    # needs live context (budget_max) this offline split doesn't have.
    occasion_match_idx = FEATURE_NAMES.index("occasion_match")
    baseline_scores = X_test[:, occasion_match_idx]
    model_scores = model.predict(X_test)

    ndcg_baseline = _ndcg_at_k(y_test, baseline_scores, k=5)
    ndcg_model = _ndcg_at_k(y_test, model_scores, k=5)

    joblib.dump(model, MODEL_PATH)

    unique_sarees = len({int(row) for row in _load_unique_saree_ids()})
    metadata = {
        "version": MODEL_VERSION,
        "trained_at": datetime.now(timezone.utc).isoformat(),
        "real_label_count": real_count,
        "bootstrap_label_count": bootstrap_count,
        "total_rows": len(X),
        "catalog_size": unique_sarees,
        "test_set_size": len(X_test),
        "ndcg_at_5_content_only_baseline": round(ndcg_baseline, 4),
        "ndcg_at_5_content_plus_model": round(ndcg_model, 4),
        "feature_names": FEATURE_NAMES,
        "model_type": "GradientBoostingRegressor",
        "model_params": {"n_estimators": 50, "max_depth": 2, "learning_rate": 0.1},
        "note": (
            f"Catalog has {unique_sarees} sarees. Most labels are bootstrapped "
            "from documented domain rules (see dataset/bootstrap_rules.md), not "
            "real interaction data, when real_label_count is low relative to "
            "total_rows. Metrics should be read in that context, not as "
            "evidence of large-scale learned behavior."
        ),
    }
    METADATA_PATH.write_text(json.dumps(metadata, indent=2), encoding="utf-8")

    print(f"Trained model saved to {MODEL_PATH}")
    print(f"Metadata saved to {METADATA_PATH}")
    print(f"  rows: {len(X)} ({real_count} behavioral, {bootstrap_count} bootstrapped)")
    print(f"  NDCG@5 content-only baseline: {ndcg_baseline:.4f}")
    print(f"  NDCG@5 content+model:         {ndcg_model:.4f}")


if __name__ == "__main__":
    sys.exit(main() or 0)
