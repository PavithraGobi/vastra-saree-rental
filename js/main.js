// ── Hamburger menu ──
const hamburger = document.getElementById('hamburger');
const navLinks = document.getElementById('navLinks');
if (hamburger) {
    hamburger.addEventListener('click', () => {
        navLinks.classList.toggle('open');
    });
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
    fetch('/vastra/ajax/cart-count.php')
        .then(r => r.json())
        .then(data => {
            const el = document.getElementById('cartCount');
            if (el) el.textContent = data.count || 0;
        })
        .catch(() => {});
}

document.addEventListener('DOMContentLoaded', updateCartCount);