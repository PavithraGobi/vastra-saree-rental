// ── CSRF-aware fetch helper ──
function csrfHeaders(extra = {}) {
    const headers = { ...extra };
    if (window.CSRF_TOKEN) {
        headers['X-CSRF-Token'] = window.CSRF_TOKEN;
    }
    return headers;
}

function ajaxFetch(url, options = {}) {
    const headers = csrfHeaders(options.headers || {});
    if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
    }
    return fetch(url, { ...options, headers });
}

function togglePassword(targetId) {
    const input = document.getElementById(targetId);
    const button = document.querySelector('.password-toggle[data-target="' + targetId + '"]');
    if (!input || !button) return;
    if (input.type === 'password') {
        input.type = 'text';
        button.textContent = 'Hide';
        button.classList.add('active');
    } else {
        input.type = 'password';
        button.textContent = 'Show';
        button.classList.remove('active');
    }
}

function setLoadingState(button, loading) {
    if (!button) return;
    if (loading) {
        button.classList.add('loading');
        button.disabled = true;
    } else {
        button.classList.remove('loading');
        button.disabled = false;
    }
}

function initSpinners() {
    const spinnerContainers = document.querySelectorAll('[data-spinner]');
    spinnerContainers.forEach(el => {
        if (!el.querySelector('.spinner')) {
            const spinner = document.createElement('span');
            spinner.className = 'spinner';
            el.appendChild(spinner);
        }
    });
}

function openLightbox() {
    const overlay = document.getElementById('lightboxOverlay');
    if (!overlay) return;
    overlay.classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    const overlay = document.getElementById('lightboxOverlay');
    if (!overlay) return;
    overlay.classList.remove('show');
    document.body.style.overflow = '';
}

function toggleLightboxZoom(event) {
    const frame = event.currentTarget;
    if (!frame) return;
    frame.classList.toggle('zoomed');
}

function initRelatedCarousel() {
    const track = document.getElementById('relatedTrack');
    if (!track) return;

    document.querySelectorAll('.carousel-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const offset = track.clientWidth * 0.7;
            if (this.classList.contains('next')) {
                track.scrollBy({ left: offset, behavior: 'smooth' });
            } else {
                track.scrollBy({ left: -offset, behavior: 'smooth' });
            }
        });
    });
}

function printReceipt() {
    window.print();
}

function downloadReceipt() {
    const receiptRoot = document.querySelector('.receipt-wrap');
    if (!receiptRoot) {
        window.print();
        return;
    }

    const printWindow = window.open('', '_blank', 'width=900,height=700');
    if (!printWindow) {
        window.print();
        return;
    }

    const receiptHtml = `
        <html>
        <head>
            <title>VASTRA Receipt</title>
            <style>
                body { font-family: 'DM Sans', sans-serif; background: #f8f4ec; margin: 0; padding: 24px; color: #2c2c2c; }
                .receipt-wrap { max-width: 900px; margin: 0 auto; }
                .receipt-card { background: #fff; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.12); overflow: hidden; border: 1px solid #e6dbcb; }
                .receipt-header { padding: 28px 32px; background: linear-gradient(135deg, #2f1f1f, #6b1f2a); color: #fff; }
                .receipt-header h1 { font-family: 'Playfair Display', serif; font-size: 1.8rem; margin: 0; }
                .receipt-body { padding: 28px 32px; }
                .receipt-row { display: flex; justify-content: space-between; margin-bottom: 12px; }
                .receipt-label { color: #666; font-size: 0.92rem; }
                .receipt-value { font-weight: 700; }
                .receipt-total { margin-top: 24px; background: rgba(233,209,135,0.16); border-radius: 14px; padding: 18px 20px; display: flex; justify-content: space-between; }
                .receipt-footer { padding: 18px 20px; text-align: center; font-size: 0.9rem; color: #6b1f2a; }
            </style>
        </head>
        <body>${receiptRoot.outerHTML}</body>
        </html>`;

    printWindow.document.write(receiptHtml);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
}

function validateEmailValue(value) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
}

function initAuthForm() {
    const form = document.getElementById('authForm');
    if (!form) return;

    const authType = form.dataset.authType || 'login';
    const email = form.querySelector('input[name="email"]');
    const password = form.querySelector('input[name="password"]');
    const confirm = form.querySelector('input[name="confirm"], input[name="confirm_password"]');
    const name = form.querySelector('input[name="name"]');

    const getMessageElement = (field) => {
        if (!field) return null;
        return document.getElementById(field.id + '-msg');
    };

    const clearMessage = (field) => {
        const msgEl = getMessageElement(field);
        if (msgEl) msgEl.textContent = '';
    };

    if (email) {
        email.addEventListener('input', () => clearMessage(email));
    }
    if (password) {
        password.addEventListener('input', () => clearMessage(password));
    }
    if (confirm) {
        confirm.addEventListener('input', () => clearMessage(confirm));
    }
    if (name) {
        name.addEventListener('input', () => clearMessage(name));
    }

    form.addEventListener('submit', function(event) {
        let valid = true;

        if (email && !validateEmailValue(email.value.trim())) {
            const msgEl = getMessageElement(email);
            if (msgEl) setMsg(msgEl, 'Enter a valid email address.', true);
            valid = false;
        }

        if (password && password.value.trim().length < 8) {
            const msgEl = getMessageElement(password);
            if (msgEl) setMsg(msgEl, 'Password must be at least 8 characters.', true);
            valid = false;
        }

        if (authType === 'register') {
            if (name && name.value.trim() === '') {
                const msgEl = getMessageElement(name);
                if (msgEl) setMsg(msgEl, 'Your name is required.', true);
                valid = false;
            }

            if (confirm && password && confirm.value !== password.value) {
                const msgEl = getMessageElement(confirm);
                if (msgEl) setMsg(msgEl, 'Passwords do not match.', true);
                valid = false;
            }
        }

        if (!valid) {
            event.preventDefault();
            return;
        }

        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            setLoadingState(submitButton, true);
        }
    });
}

// ── Safe message display (no innerHTML with user/API content) ──
function setMsg(el, text, isError) {
    if (!el) return;
    el.textContent = '';
    const span = document.createElement('span');
    span.style.color = isError ? '#e53e3e' : '#276749';
    span.textContent = (isError ? '⚠️ ' : '') + text;
    el.appendChild(span);
}

// ── Toast notification ──
function showToast(msg, duration = 3000) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), duration);
}

// ── Update cart count in navbar ──
function updateCartCount() {
    ajaxFetch((typeof SITE_URL !== 'undefined' ? SITE_URL : '') + '/ajax/cart-count.php')
        .then(r => r.json())
        .then(data => {
            const el = document.getElementById('cartCount');
            if (el) {
                const count = data.count || 0;
                el.textContent = count;
                el.style.display = count > 0 ? '' : 'none';
            }
        })
        .catch(() => {});
}

document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    initAuthForm();
    initSpinners();
    initRelatedCarousel();
});
