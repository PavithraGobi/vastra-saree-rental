# VASTRA — AI Feature Pass (Changelog)

Scope decided with the project owner: **rule-based saree search chat widget**
+ **admin description draft helper**. Content moderation, embeddings/semantic
search, and a product summarizer were evaluated and explicitly skipped (see
rationale below) — nothing was built for those.

No external AI/LLM API key is used anywhere. Both features are deterministic,
local, rule-based/template logic, per the "mock before integrating a real
API" instruction. `settings.env` / `config/app.php` are untouched — no new
config keys needed.

## New files

1. **`includes/ai_helper.php`**
   Pure functions, no top-level executable code, no DB access:
   - `aiParseSearchQuery(string $text): array` — extracts occasion / fabric /
     color / max_price / keywords from a free-text query using the same
     vocabulary already used in `browse.php` and `admin/add-product.php`.
   - `aiGenerateDescriptionDrafts($name, $occasion, $fabric, $color, $price): array` —
     returns 2-3 template-based draft descriptions.

2. **`ajax/ai-chat-search.php`**
   New AJAX endpoint. POST `{ message: string }` → JSON
   `{ success, reply, products[] }`. CSRF-checked via `csrfVerifyAjax()`.
   Open to guests (matches `browse.php`'s existing guest-browsing policy).
   Read-only: `SELECT` against the existing `sarees` table only, via prepared
   statements. No writes, no new tables.

3. **`ajax/ai-draft-description.php`**
   New AJAX endpoint, **admin-only** (`requireAdmin()`), CSRF-checked. POST
   `{ name, occasion, fabric, color, price_per_day }` → JSON
   `{ success, drafts[] }`. Does not touch the database at all.

4. **`includes/ai_chat_widget.php`**
   Renders the floating "Saree Search Assistant" chat bubble (HTML + scoped
   CSS under `.ai-chat-*` class names + a `<script>` tag pulling in
   `js/ai-chat-widget.js`). Included once from the very end of
   `includes/footer.php`, wrapped in `file_exists()` so a missing file can
   never break the footer for the rest of the site.

5. **`js/ai-chat-widget.js`**
   Client-side behavior for the widget above: open/close, send message,
   render bot reply + matching product cards. Talks only to
   `ajax/ai-chat-search.php`. Fully self-contained — does not modify or rely
   on `js/main.js`.

## Modified files (additive only — see diffs below)

1. **`includes/footer.php`**
   Added a single block at the very end (after the existing closing
   `</style>` tag): conditionally includes `includes/ai_chat_widget.php`.
   No existing line changed or removed.

2. **`admin/add-product.php`**
   Added a "✨ Suggest description" button, status line, and draft-picker
   directly after the existing description `<textarea>` (inside the same
   `form-group` div, right before its closing `</div>`), plus a scoped
   `<style>` block and a `<script>` block. No existing input, label, form
   field, validation, or POST-handling code was changed. The new script
   reads the existing `name`/`occasion`/`fabric`/`color`/`price_per_day`
   fields by their existing `name` attributes — no `id` attributes were
   added to any existing field.

## SQL / schema changes

**None.** Both features are stateless relative to the database: the chat
search only runs `SELECT` queries against the existing `sarees` table using
columns that already exist, and the draft helper does not touch the database
at all. No new tables, no new columns, no `ALTER TABLE`.

## Features evaluated and skipped (with reasons)

- **Product description summarizer** — skipped. Descriptions are already a
  single short admin-written paragraph; summarizing a short paragraph adds
  no value.
- **Semantic search with embeddings** — skipped. The catalog is small
  (a few dozen sarees), and `browse.php` already has working `LIKE` +
  structured filters (occasion/fabric/color/price/sort). Embeddings would
  need a vector store, an embeddings API, and ongoing cost to solve a search
  problem that doesn't currently exist.
- **Content moderation / guardrails** — skipped per explicit instruction from
  the project owner during scoping (no reported spam/abuse problem on the
  contact form today).

## How to verify locally

1. Open any customer-facing page (e.g. `index.php`, `browse.php`,
   `product.php`) — a gold-bordered "🥻 Find a saree" bubble should appear in
   the bottom-right corner. Click it, type e.g. *"red silk saree under 1500
   for wedding"*, and confirm it returns matching products (or a friendly
   "no match" message) without a page reload.
2. Log in as an admin and open `admin/add-product.php`. Fill in Occasion and
   Fabric (Color/Price optional), click **✨ Suggest description**, and
   confirm 2-3 draft descriptions appear; clicking one fills the textarea.
   Submitting the form afterward still works exactly as before — the new
   button does not interfere with the existing save flow.
3. Confirm no other page's behavior changed (login, cart, checkout, wishlist,
   reviews, coupons, admin orders/returns/users — all untouched).
