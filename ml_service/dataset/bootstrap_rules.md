# Bootstrap Labeling Rules

This document explains, in plain language, exactly how `bootstrap_rules.py`
assigns a relevance label to a `(context_occasion, saree)` pair when there
is no real `behavioral` signal (a completed rental, a review, a wishlist
add) to learn from for that pair.

**Why this exists at all:** the VASTRA catalog has only 18 sarees, and as a
self-built student project, real completed rentals/reviews/wishlist rows
are few. A supervised model trained on only those real rows would have too
little data to learn anything meaningful. Rather than hide that and present
the model as fully data-driven, every label that isn't backed by real
interaction data is generated from two documented rules below and tagged
`confidence = "bootstrapped"` everywhere it appears — in the training CSV,
in `model_metadata.json`'s row counts, and in every API response that
serves a recommendation based on it.

## Rule 1 — Occasion → Fabric affinity

Certain fabrics are conventionally favored for certain occasions in real
saree-rental businesses:

| Occasion  | Favored fabrics |
|---|---|
| Wedding   | Banarasi, Silk, Kanjivaram, Patola, Organza, Net |
| Sangeet   | Silk, Georgette, Chiffon, Tissue |
| Reception | Silk, Kanjivaram, Banarasi, Crepe, Georgette |
| Festival  | Silk, Cotton Silk, Chanderi, Georgette |
| Pooja     | Cotton Silk, Cotton, Chanderi, Chiffon |
| Party     | Georgette, Chiffon, Silk |
| Casual    | Cotton, Chanderi, Chiffon, Silk |

*(Updated after the catalog grew to 57 sarees — Organza, Net, Crepe, and
Tissue appeared as real fabric choices and were added to the table based
on how they were actually paired with occasions in the live catalog, not
guessed in the abstract.)*

A saree whose `fabric` column matches its context occasion's list gets a
bonus toward its bootstrap label.

## Rule 2 — Occasion → Price tier affinity

Formal/bridal occasions skew toward higher price tiers (more premium
fabric, more elaborate work); everyday occasions skew lower:

| Occasion | Expected price tier |
|---|---|
| Wedding, Reception | premium (₹900+/day) |
| Sangeet, Festival, Party | mid (₹500–899/day) |
| Pooja, Casual | budget (under ₹500/day) |

A saree priced in its context occasion's expected tier gets a second bonus.

## Scoring formula

```
score = 0.6                                   (base: occasion context alone)
      + 0.25  if fabric matches Rule 1's list for that occasion
      + 0.15  if price tier matches Rule 2's tier for that occasion
capped at 1.0
```

## What this is NOT

- Not a learned pattern from any dataset, real or synthetic interaction
  logs.
- Not an attempt to simulate "what users would probably like" beyond these
  two stated, inspectable rules.
- Not mixed into the same confidence bucket as real `rentals`/`reviews`/
  `wishlist` signal at any point in the pipeline — `build_training_set.py`
  always checks for a real label first and only calls this module when none
  exists.

## How to verify

Run `python dataset/bootstrap_rules.py` interactively, or check
`dataset/README.md` after running `build_training_set.py` — it states the
exact real-vs-bootstrapped row counts produced for the current catalog.
