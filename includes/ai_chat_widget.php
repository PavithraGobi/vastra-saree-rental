<?php
/**
 * includes/ai_chat_widget.php
 * ============================================================================
 * NEW FILE — added as part of the VASTRA AI feature pass.
 *
 * Renders the floating "Saree Search Assistant" chat bubble that appears in
 * the corner of every customer-facing page. This file is included once,
 * at the very end of includes/footer.php (after all existing footer markup),
 * so it never affects existing layout/markup — it just adds a new fixed-
 * position widget that sits on top of the page.
 *
 * Behavior:
 *   - Pure UI + fetch() calls to ajax/ai-chat-search.php (new file).
 *   - Talks to no other endpoint, reads no other table.
 *   - Needs a CSRF token for that endpoint. includes/footer.php does not run
 *     on every page with includes/csrf.php already loaded, so this file
 *     requires it directly. require_once is safe to call even if a given
 *     page already loaded csrf.php earlier (PHP dedupes by resolved path),
 *     so this cannot cause a "function already defined" fatal.
 *   - Styled with the cream/brown/gold palette requested for new VASTRA
 *     AI features, kept self-contained under .ai-chat-* class names so it
 *     can't accidentally collide with existing CSS in css/style.css.
 * ============================================================================
 */

require_once __DIR__ . '/csrf.php';
$aiChatCsrfToken = csrfToken();
?>
<div id="aiChatWidget" class="ai-chat-widget">
    <button type="button" id="aiChatToggle" class="ai-chat-toggle" aria-label="Open saree search assistant" aria-expanded="false">
        <span class="ai-chat-toggle-icon">🥻</span>
        <span class="ai-chat-toggle-label">Find a saree</span>
    </button>

    <div id="aiChatPanel" class="ai-chat-panel" hidden>
        <div class="ai-chat-header">
            <div>
                <div class="ai-chat-title">Saree Search Assistant</div>
                <div class="ai-chat-subtitle">Tell me what you're looking for</div>
            </div>
            <button type="button" id="aiChatClose" class="ai-chat-close" aria-label="Close">&times;</button>
        </div>

        <div id="aiChatMessages" class="ai-chat-messages">
            <div class="ai-chat-msg ai-chat-msg-bot">
                Hi! Try something like <em>"red silk saree under 1500 for wedding"</em> and I'll search our catalog for you.
            </div>
        </div>

        <form id="aiChatForm" class="ai-chat-form" autocomplete="off">
            <input type="text" id="aiChatInput" class="ai-chat-input" placeholder="e.g. green silk saree for festival" maxlength="300" required>
            <button type="submit" class="ai-chat-send" aria-label="Send">➤</button>
        </form>
    </div>
</div>

<script>
window.AI_CHAT_CSRF_TOKEN = <?= json_encode($aiChatCsrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.AI_CHAT_SEARCH_URL = <?= json_encode(url('ajax/ai-chat-search.php')) ?>;
</script>
<script src="<?= htmlspecialchars(url('js/ai-chat-widget.js')) ?>" defer></script>

<style>
/* ── AI Chat Widget — scoped, additive, does not touch existing CSS ── */
.ai-chat-widget {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 10500;
    font-family: 'DM Sans', sans-serif;
}

.ai-chat-toggle {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #2C1810;
    color: #F5F0EA;
    border: 1px solid #C9A84C;
    border-radius: 999px;
    padding: 12px 18px;
    box-shadow: 0 8px 24px rgba(44,24,16,0.28);
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 600;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.ai-chat-toggle:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(44,24,16,0.35);
}
.ai-chat-toggle-icon {
    font-size: 1.1rem;
}

.ai-chat-panel {
    position: absolute;
    bottom: 64px;
    right: 0;
    width: 340px;
    max-width: calc(100vw - 32px);
    background: #FDFBF9;
    border: 1px solid #E8DDD2;
    border-radius: 16px;
    box-shadow: 0 20px 50px rgba(44,24,16,0.25);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.ai-chat-panel[hidden] {
    display: none;
}

.ai-chat-header {
    background: #2C1810;
    color: #F5F0EA;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.ai-chat-title {
    font-family: 'Playfair Display', serif;
    font-size: 1rem;
    font-weight: 700;
    color: #C9A84C;
}
.ai-chat-subtitle {
    font-size: 0.7rem;
    opacity: 0.7;
    margin-top: 2px;
}
.ai-chat-close {
    background: none;
    border: none;
    color: #F5F0EA;
    font-size: 1.3rem;
    line-height: 1;
    cursor: pointer;
    padding: 0 4px;
}

.ai-chat-messages {
    padding: 14px 16px;
    max-height: 320px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: #F5F0EA;
}

.ai-chat-msg {
    font-size: 0.82rem;
    line-height: 1.5;
    padding: 9px 12px;
    border-radius: 10px;
    max-width: 90%;
}
.ai-chat-msg-bot {
    background: #FDFBF9;
    border: 1px solid #E8DDD2;
    color: #2C1810;
    align-self: flex-start;
}
.ai-chat-msg-user {
    background: #2C1810;
    color: #F5F0EA;
    align-self: flex-end;
}

.ai-chat-results {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 4px;
}
.ai-chat-result-card {
    display: flex;
    gap: 10px;
    align-items: center;
    background: #FDFBF9;
    border: 1px solid #E8DDD2;
    border-radius: 10px;
    padding: 8px;
    text-decoration: none;
    color: #2C1810;
    transition: border-color 0.15s ease;
}
.ai-chat-result-card:hover {
    border-color: #C9A84C;
}
.ai-chat-result-thumb {
    width: 44px;
    height: 44px;
    border-radius: 8px;
    object-fit: cover;
    background: #E8DDD2;
    flex-shrink: 0;
}
.ai-chat-result-info {
    min-width: 0;
}
.ai-chat-result-name {
    font-size: 0.78rem;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ai-chat-result-price {
    font-size: 0.74rem;
    color: #C9A84C;
    font-weight: 700;
}

.ai-chat-form {
    display: flex;
    gap: 8px;
    padding: 10px 12px;
    border-top: 1px solid #E8DDD2;
    background: #FDFBF9;
}
.ai-chat-input {
    flex: 1;
    border: 1px solid #E8DDD2;
    border-radius: 999px;
    padding: 9px 14px;
    font-size: 0.8rem;
    font-family: inherit;
    outline: none;
    background: #F5F0EA;
    color: #2C1810;
}
.ai-chat-input:focus {
    border-color: #C9A84C;
}
.ai-chat-send {
    background: #C9A84C;
    color: #2C1810;
    border: none;
    border-radius: 999px;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    cursor: pointer;
    font-size: 0.95rem;
    transition: background 0.15s ease;
}
.ai-chat-send:hover {
    background: #d9bb63;
}
.ai-chat-send:disabled {
    opacity: 0.6;
    cursor: default;
}

@media (max-width: 768px) {
    .ai-chat-widget {
        bottom: 76px; /* 64px bottom nav + 12px gap */
        right: 16px;
        left: auto;
    }
    /* Circle button on mobile — hide label, show only saree emoji */
    .ai-chat-toggle {
        width: 54px;
        height: 54px;
        border-radius: 50%;
        padding: 0;
        justify-content: center;
        gap: 0;
        box-shadow: 0 6px 20px rgba(44,24,16,0.35);
    }
    .ai-chat-toggle-label {
        display: none;
    }
    .ai-chat-toggle-icon {
        font-size: 1.5rem;
    }
    .ai-chat-panel {
        right: 0;
        left: auto;
        width: calc(100vw - 32px);
        max-width: 340px;
    }
}
</style>