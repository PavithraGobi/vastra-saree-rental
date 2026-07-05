/**
 * js/ai-chat-widget.js
 * ============================================================================
 * NEW FILE — added as part of the VASTRA AI feature pass.
 *
 * Client-side behavior for the floating "Saree Search Assistant" widget
 * (markup + CSS rendered by includes/ai_chat_widget.php, included from
 * includes/footer.php on every customer-facing page).
 *
 * Talks only to ajax/ai-chat-search.php (new file, read-only, CSRF-checked).
 * Does not modify, depend on, or override anything in js/main.js — this file
 * is fully self-contained and uses its own CSRF token
 * (window.AI_CHAT_CSRF_TOKEN) set inline by includes/ai_chat_widget.php,
 * rather than relying on window.CSRF_TOKEN (which no existing page
 * currently sets).
 * ============================================================================
 */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }

    ready(function () {
        var toggleBtn = document.getElementById('aiChatToggle');
        var closeBtn  = document.getElementById('aiChatClose');
        var panel     = document.getElementById('aiChatPanel');
        var form      = document.getElementById('aiChatForm');
        var input     = document.getElementById('aiChatInput');
        var messages  = document.getElementById('aiChatMessages');

        if (!toggleBtn || !panel || !form || !input || !messages) {
            return; // Widget markup not present — nothing to wire up.
        }

        function openPanel() {
            panel.hidden = false;
            toggleBtn.setAttribute('aria-expanded', 'true');
            input.focus();
        }

        function closePanel() {
            panel.hidden = true;
            toggleBtn.setAttribute('aria-expanded', 'false');
        }

        toggleBtn.addEventListener('click', function () {
            if (panel.hidden) openPanel();
            else closePanel();
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', closePanel);
        }

        function escapeHtml(str) {
            var div = document.createElement('div');
            div.textContent = String(str == null ? '' : str);
            return div.innerHTML;
        }

        function addBotMessage(text) {
            var div = document.createElement('div');
            div.className = 'ai-chat-msg ai-chat-msg-bot';
            div.textContent = text;
            messages.appendChild(div);
            return div;
        }

        function addUserMessage(text) {
            var div = document.createElement('div');
            div.className = 'ai-chat-msg ai-chat-msg-user';
            div.textContent = text;
            messages.appendChild(div);
        }

        function renderResults(products) {
            if (!products || !products.length) return;
            var wrap = document.createElement('div');
            wrap.className = 'ai-chat-results';

            products.forEach(function (p) {
                var a = document.createElement('a');
                a.className = 'ai-chat-result-card';
                a.href = p.url || '#';

                var img = document.createElement('img');
                img.className = 'ai-chat-result-thumb';
                img.alt = p.name || '';
                img.loading = 'lazy';
                img.src = p.image || '';
                img.onerror = function () { this.style.visibility = 'hidden'; };

                var info = document.createElement('div');
                info.className = 'ai-chat-result-info';

                var name = document.createElement('div');
                name.className = 'ai-chat-result-name';
                name.textContent = p.name || '';

                var price = document.createElement('div');
                price.className = 'ai-chat-result-price';
                var priceVal = Number(p.price || 0);
                price.textContent = '\u20B9' + priceVal.toLocaleString('en-IN') + '/day';

                info.appendChild(name);
                info.appendChild(price);
                a.appendChild(img);
                a.appendChild(info);
                wrap.appendChild(a);
            });

            messages.appendChild(wrap);
        }

        function scrollToBottom() {
            messages.scrollTop = messages.scrollHeight;
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var text = input.value.trim();
            if (!text) return;

            addUserMessage(text);
            input.value = '';
            scrollToBottom();

            var sendBtn = form.querySelector('.ai-chat-send');
            if (sendBtn) sendBtn.disabled = true;

            var thinking = addBotMessage('Searching…');
            scrollToBottom();

            var headers = { 'Content-Type': 'application/json' };
            if (window.AI_CHAT_CSRF_TOKEN) {
                headers['X-CSRF-Token'] = window.AI_CHAT_CSRF_TOKEN;
            }

            fetch(window.AI_CHAT_SEARCH_URL, {
                method: 'POST',
                headers: headers,
                body: JSON.stringify({ message: text })
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    thinking.textContent = data && data.reply
                        ? data.reply
                        : 'Sorry, something went wrong. Please try again.';
                    if (data && data.success && data.products) {
                        renderResults(data.products);
                    }
                    scrollToBottom();
                })
                .catch(function () {
                    thinking.textContent = 'Sorry, something went wrong. Please try again.';
                    scrollToBottom();
                })
                .finally(function () {
                    if (sendBtn) sendBtn.disabled = false;
                });
        });
    });
})();
