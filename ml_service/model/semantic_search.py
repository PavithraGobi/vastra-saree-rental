"""
semantic_search.py
============================================================================
Loads cached saree embeddings and answers semantic search queries via
brute-force cosine similarity. At 57 sarees this is sub-millisecond —
no ANN index needed (see build_embeddings.py for the reasoning).

If the embedding cache or model fails to load, is_available() returns
False and main.py's /semantic-search endpoint can respond accordingly
(same fallback philosophy as reranker.py for /recommend).
============================================================================
"""
from __future__ import annotations
import os
import pickle
from typing import Optional

import numpy as np

_CACHE_PATH = os.path.join(os.path.dirname(__file__), "saree_embeddings.pkl")

_model = None
_ids: Optional[list[int]] = None
_embeddings: Optional[np.ndarray] = None
_load_error: Optional[str] = None


def _ensure_loaded():
    global _model, _ids, _embeddings, _load_error
    if _model is not None or _load_error is not None:
        return
    try:
        from sentence_transformers import SentenceTransformer
        with open(_CACHE_PATH, "rb") as f:
            cache = pickle.load(f)
        _ids = cache["ids"]
        _embeddings = cache["embeddings"]
        _model = SentenceTransformer(cache["model_name"])
    except Exception as e:
        _load_error = str(e)


def is_available() -> bool:
    _ensure_loaded()
    return _model is not None and _load_error is None


def search(query: str, top_n: int = 5) -> list[tuple[int, float]]:
    """Returns [(saree_id, similarity_score), ...] sorted descending."""
    _ensure_loaded()
    if not is_available():
        raise RuntimeError(f"Semantic search unavailable: {_load_error}")

    query_vec = _model.encode([query], convert_to_numpy=True)[0]

    # Cosine similarity, brute-force — fine at this catalog size.
    norm_q = query_vec / (np.linalg.norm(query_vec) + 1e-10)
    norm_e = _embeddings / (np.linalg.norm(_embeddings, axis=1, keepdims=True) + 1e-10)
    sims = norm_e @ norm_q

    ranked = sorted(zip(_ids, sims), key=lambda t: -t[1])
    return [(sid, round(float(score), 4)) for sid, score in ranked[:top_n]]