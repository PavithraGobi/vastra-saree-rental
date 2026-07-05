<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';

function isUserLoggedIn() {
    return isLoggedIn();
}

function isUserAdmin() {
    return isAdmin();
}

function isNavActive(string $path, ?string $param = null, ?string $value = null): bool {
    $currentPath = strtok($_SERVER['REQUEST_URI'], '?');
    if (!str_ends_with($currentPath, $path)) return false;
    if ($param === null) return true;
    return ($_GET[$param] ?? null) === $value;
}

$cartCount = 0;
$wishCount = 0;

if (isUserLoggedIn() && isset($pdo)) {
    try {
        $uid  = (int)$_SESSION['user_id'];
        $stmt = $pdo->prepare("
            SELECT
                (SELECT SUM(quantity) FROM cart WHERE user_id = ?) AS cart_count,
                (SELECT COUNT(*) FROM wishlist WHERE user_id = ?) AS wish_count
        ");
        $stmt->execute([$uid, $uid]);
        $counts = $stmt->fetch();
        $cartCount = (int)($counts['cart_count'] ?? 0);
        $wishCount = (int)($counts['wish_count'] ?? 0);
    } catch (Exception $e) {
        $cartCount = $wishCount = 0;
    }
}
csrfScriptVar();
?>

<style>
/* ═══════════════════════════════════════════════════
   VASTRA — FLOATING PREMIUM NAVBAR
   Floating glass bar · editorial · cinematic
   ═══════════════════════════════════════════════════ */

*, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

/* ── ANNOUNCEMENT BAR ── */
.vastra-announce {
    background: #1A1A1A;
    color: rgba(201,168,76,0.9);
    font-size: 10px;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    text-align: center;
    padding: 9px 5%;
    font-family: 'DM Sans', sans-serif;
    font-weight: 400;
    position: relative;
    z-index: 1001;
    border-bottom: 1px solid rgba(201,168,76,0.08);
}
.vastra-announce a {
    color: #C9A84C;
    text-decoration: none;
    border-bottom: 1px solid rgba(201,168,76,0.3);
    padding-bottom: 1px;
    transition: border-color 0.2s;
}
.vastra-announce a:hover { border-color: #C9A84C; }

/* ── FLOATING NAVBAR SHELL ── */
.vastra-nav-shell {
    position: sticky;
    top: 0;
    z-index: 1000;
}

/* The actual floating bar */
.vastra-bar {
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(20px) saturate(1.8);
    -webkit-backdrop-filter: blur(20px) saturate(1.8);
    border-bottom: 1px solid rgba(107, 31, 42, 0.07);
    box-shadow: 0 1px 0 rgba(0,0,0,0.04), 0 8px 32px rgba(0,0,0,0.04);
    transition: background 0.3s ease, box-shadow 0.3s ease;
    padding: 0 5%;
    display: grid;
    grid-template-columns: auto 1fr auto;
    align-items: center;
    gap: 32px;
    height: 64px;
}

/* Scrolled state — slightly more opaque */
.vastra-nav-shell.scrolled .vastra-bar {
    background: rgba(255, 255, 255, 0.99);
    box-shadow: 0 1px 0 rgba(0,0,0,0.06), 0 12px 40px rgba(0,0,0,0.07);
}

/* ── LOGO ── */
.vastra-logo {
    text-decoration: none;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    flex-shrink: 0;
    line-height: 1;
}
.vastra-logo-wordmark {
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    font-weight: 600;
    color: #1A1A1A;
    letter-spacing: 4px;
    text-transform: uppercase;
    line-height: 1;
}
.vastra-logo-wordmark sup {
    font-size: 8px;
    color: #C9A84C;
    letter-spacing: 0;
    vertical-align: super;
    margin-left: 1px;
}
.vastra-logo-sub {
    font-size: 7.5px;
    color: #C9A84C;
    letter-spacing: 3.5px;
    text-transform: uppercase;
    margin-top: 4px;
    font-weight: 400;
    font-family: 'DM Sans', sans-serif;
}

/* ── CENTER NAV LINKS ── */
.vastra-nav-links {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 2px;
}
.vastra-nav-links > a,
.vastra-nav-links > .vn-dropdown > button {
    font-family: 'DM Sans', sans-serif;
    font-size: 10.5px;
    font-weight: 500;
    letter-spacing: 1.8px;
    text-transform: uppercase;
    color: #3A2A24;
    text-decoration: none;
    padding: 8px 14px;
    border: none;
    background: none;
    cursor: pointer;
    position: relative;
    transition: color 0.2s ease;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 5px;
}
.vastra-nav-links > a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 1px;
    background: #C9A84C;
    transition: width 0.25s ease, left 0.25s ease;
}
.vastra-nav-links > a:hover { color: #6B1F2A; }
.vastra-nav-links > a:hover::after { width: calc(100% - 28px); left: 14px; }
.vastra-nav-links > a.vn-active { color: #6B1F2A; }
.vastra-nav-links > a.vn-active::after { width: calc(100% - 28px); left: 14px; }

.vn-new-tag {
    color: #C53030 !important;
    font-weight: 600 !important;
}

/* dropdown trigger chevron */
.vn-chev {
    width: 8px;
    height: 8px;
    transition: transform 0.2s;
    color: #C9A84C;
    flex-shrink: 0;
}
.vn-dropdown:hover .vn-chev { transform: rotate(180deg); }

/* ── MEGA DROPDOWN ── */
.vn-dropdown {
    position: relative;
}
.vn-dropdown > button {
    font-family: 'DM Sans', sans-serif;
    font-size: 10.5px;
    font-weight: 500;
    letter-spacing: 1.8px;
    text-transform: uppercase;
    color: #3A2A24;
    border: none;
    background: none;
    cursor: pointer;
    padding: 8px 14px;
    position: relative;
    transition: color 0.2s;
    display: flex;
    align-items: center;
    gap: 5px;
    white-space: nowrap;
}
.vn-dropdown > button::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 1px;
    background: #C9A84C;
    transition: width 0.25s ease, left 0.25s ease;
}
.vn-dropdown:hover > button { color: #6B1F2A; }
.vn-dropdown:hover > button::after { width: calc(100% - 28px); left: 14px; }

.vn-mega {
    position: absolute;
    top: calc(100% + 16px);
    left: 50%;
    transform: translateX(-50%);
    width: 720px;
    background: #fff;
    border: 1px solid rgba(107,31,42,0.06);
    border-top: 2px solid #C9A84C;
    box-shadow: 0 24px 80px rgba(0,0,0,0.10);
    padding: 32px;
    display: none;
    opacity: 0;
    transform: translateX(-50%) translateY(-8px);
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.vn-dropdown:hover .vn-mega {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 28px;
    opacity: 1;
    transform: translateX(-50%) translateY(0);
    animation: vnMegaIn 0.18s ease forwards;
}
@keyframes vnMegaIn {
    from { opacity: 0; transform: translateX(-50%) translateY(-8px); }
    to   { opacity: 1; transform: translateX(-50%) translateY(0); }
}
.vn-mega-col-head {
    font-family: 'DM Sans', sans-serif;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: #C9A84C;
    margin-bottom: 14px;
    padding-bottom: 10px;
    border-bottom: 1px solid #F0EAE3;
}
.vn-mega-links {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.vn-mega-links a {
    font-size: 12px;
    color: #5A4A40;
    text-decoration: none;
    padding: 6px 0;
    transition: color 0.15s, padding-left 0.15s;
    border-bottom: 1px solid transparent;
}
.vn-mega-links a:hover { color: #6B1F2A; padding-left: 6px; }
.vn-mega-footer {
    grid-column: 1 / -1;
    margin-top: 4px;
    padding-top: 20px;
    border-top: 1px solid #F0EAE3;
}
.vn-mega-offer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #1A1A1A;
    padding: 14px 22px;
    text-decoration: none;
    transition: background 0.2s;
}
.vn-mega-offer:hover { background: #6B1F2A; }
.vn-mega-offer-label {
    font-size: 10px;
    letter-spacing: 2px;
    font-weight: 600;
    color: #C9A84C;
    text-transform: uppercase;
}
.vn-mega-offer-sub {
    font-size: 11px;
    color: rgba(255,255,255,0.55);
}

/* ── RIGHT ACTIONS ── */
.vastra-nav-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}

/* Search toggle */
.vna-search-btn {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: none;
    cursor: pointer;
    color: #3A2A24;
    border-radius: 50%;
    transition: color 0.2s, background 0.2s;
}
.vna-search-btn:hover { color: #6B1F2A; background: rgba(107,31,42,0.05); }

/* Icon links */
.vna-icon {
    position: relative;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    text-decoration: none;
    color: #3A2A24;
    transition: color 0.2s, background 0.2s;
}
.vna-icon:hover { color: #6B1F2A; background: rgba(107,31,42,0.05); }
.vna-badge {
    position: absolute;
    top: 2px;
    right: 2px;
    width: 16px;
    height: 16px;
    background: #C9A84C;
    color: #1A1A1A;
    font-size: 8px;
    font-weight: 700;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'DM Sans', sans-serif;
    border: 1.5px solid #fff;
}

/* Divider between icons and account */
.vna-divider {
    width: 1px;
    height: 20px;
    background: rgba(107,31,42,0.12);
    margin: 0 4px;
}

/* Account dropdown */
.vna-account {
    position: relative;
}
.vna-acct-btn {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: none;
    cursor: pointer;
    color: #3A2A24;
    border-radius: 50%;
    transition: color 0.2s, background 0.2s;
}
.vna-acct-btn:hover { color: #6B1F2A; background: rgba(107,31,42,0.05); }

.vna-acct-panel {
    position: absolute;
    top: calc(100% + 14px);
    right: -8px;
    width: 210px;
    background: #fff;
    border: 1px solid rgba(107,31,42,0.07);
    border-top: 2px solid #C9A84C;
    box-shadow: 0 20px 60px rgba(0,0,0,0.1);
    opacity: 0;
    visibility: hidden;
    transform: translateY(-6px);
    transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s;
    z-index: 999;
}
.vna-account.open .vna-acct-panel {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}
.vna-acct-head {
    padding: 14px 16px 12px;
    border-bottom: 1px solid #F5F0EB;
    background: #FAFAF9;
}
.vna-acct-name {
    font-family: 'Playfair Display', serif;
    font-size: 14px;
    font-weight: 500;
    color: #1A1A1A;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.vna-acct-sub { font-size: 10px; color: #AAA; margin-top: 2px; letter-spacing: 0.3px; }
.vna-acct-links { padding: 8px 0; }
.vna-acct-links a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 16px;
    font-size: 12px;
    color: #444;
    text-decoration: none;
    transition: background 0.15s, color 0.15s;
    font-family: 'DM Sans', sans-serif;
}
.vna-acct-links a:hover { background: #FDF8EE; color: #6B1F2A; }
.vna-acct-links hr {
    border: none;
    border-top: 1px solid #F0F0F0;
    margin: 4px 0;
}
.vna-acct-links .logout {
    color: #C53030 !important;
}
.vna-acct-links .logout:hover { background: #FFF5F5 !important; color: #C53030 !important; }
.vna-count {
    margin-left: auto;
    background: #6B1F2A;
    color: #fff;
    font-size: 9px;
    padding: 1px 6px;
    border-radius: 10px;
}

/* Auth buttons */
.vna-login {
    font-family: 'DM Sans', sans-serif;
    font-size: 10.5px;
    font-weight: 500;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #3A2A24;
    text-decoration: none;
    padding: 7px 14px;
    transition: color 0.2s;
}
.vna-login:hover { color: #6B1F2A; }
.vna-register {
    font-family: 'DM Sans', sans-serif;
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #fff;
    background: #6B1F2A;
    text-decoration: none;
    padding: 8px 18px;
    border-radius: 2px;
    transition: background 0.2s;
}
.vna-register:hover { background: #4A1520; }

/* Hamburger */
.vna-hamburger {
    display: none;
    flex-direction: column;
    gap: 5px;
    background: none;
    border: none;
    cursor: pointer;
    padding: 6px;
    width: 36px;
    height: 36px;
    align-items: center;
    justify-content: center;
}
.vna-hamburger span {
    display: block;
    width: 20px;
    height: 1.5px;
    background: #3A2A24;
    transition: all 0.3s ease;
    transform-origin: center;
}
.vna-hamburger.open span:nth-child(1) { transform: translateY(6.5px) rotate(45deg); }
.vna-hamburger.open span:nth-child(2) { opacity: 0; transform: scaleX(0); }
.vna-hamburger.open span:nth-child(3) { transform: translateY(-6.5px) rotate(-45deg); }

/* ── SEARCH OVERLAY ── */
.vastra-search-overlay {
    position: fixed;
    inset: 0;
    background: rgba(26,16,12,0.75);
    backdrop-filter: blur(8px);
    z-index: 2000;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    padding-top: 120px;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.25s ease, visibility 0.25s;
}
.vastra-search-overlay.open {
    opacity: 1;
    visibility: visible;
}
.vso-inner {
    width: min(680px, 90vw);
    position: relative;
}
.vso-label {
    font-family: 'DM Sans', sans-serif;
    font-size: 9px;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: rgba(201,168,76,0.6);
    margin-bottom: 20px;
    display: block;
}
.vso-form {
    display: flex;
    align-items: center;
    border-bottom: 1.5px solid rgba(201,168,76,0.4);
    padding-bottom: 10px;
}
.vso-input {
    flex: 1;
    background: none;
    border: none;
    outline: none;
    font-family: 'Playfair Display', serif;
    font-size: clamp(1.6rem, 4vw, 2.5rem);
    font-style: italic;
    color: #fff;
    caret-color: #C9A84C;
}
.vso-input::placeholder { color: rgba(255,255,255,0.2); }
.vso-submit {
    background: none;
    border: none;
    cursor: pointer;
    color: #C9A84C;
    padding: 0 0 0 16px;
    transition: transform 0.2s;
}
.vso-submit:hover { transform: translateX(4px); }
.vso-close {
    position: absolute;
    top: -60px;
    right: 0;
    background: none;
    border: none;
    color: rgba(255,255,255,0.5);
    font-size: 24px;
    cursor: pointer;
    transition: color 0.2s;
    line-height: 1;
}
.vso-close:hover { color: #fff; }
.vso-hint {
    font-size: 10px;
    color: rgba(255,255,255,0.25);
    margin-top: 16px;
    letter-spacing: 1px;
    display: block;
}

/* ── MOBILE DRAWER ── */
.vastra-mobile-drawer {
    position: fixed;
    top: 0;
    right: 0;
    width: min(320px, 88vw);
    height: 100dvh;
    background: #fff;
    box-shadow: -24px 0 80px rgba(0,0,0,0.14);
    z-index: 1500;
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
    overflow-y: auto;
}
.vastra-mobile-drawer.open { transform: translateX(0); }
.vastra-drawer-overlay {
    position: fixed;
    inset: 0;
    background: rgba(26,16,12,0.5);
    backdrop-filter: blur(4px);
    z-index: 1499;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s, visibility 0.3s;
}
.vastra-drawer-overlay.open { opacity: 1; visibility: visible; }
.vmd-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    border-bottom: 1px solid #F5F0EB;
    flex-shrink: 0;
}
.vmd-close {
    background: none;
    border: none;
    cursor: pointer;
    color: #3A2A24;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: background 0.2s;
}
.vmd-close:hover { background: #F5F0EB; }
.vmd-search-row {
    padding: 16px 24px;
    border-bottom: 1px solid #F5F0EB;
    flex-shrink: 0;
}
.vmd-search-form {
    display: flex;
    align-items: center;
    border: 1px solid #E2D5C3;
    border-radius: 2px;
    overflow: hidden;
}
.vmd-search-input {
    flex: 1;
    border: none;
    outline: none;
    background: none;
    padding: 10px 14px;
    font-size: 13px;
    font-family: 'DM Sans', sans-serif;
    color: #1A1A1A;
}
.vmd-search-input::placeholder { color: #C5B9AE; }
.vmd-search-btn {
    background: #6B1F2A;
    border: none;
    padding: 10px 14px;
    cursor: pointer;
    color: #fff;
}
.vmd-body {
    flex: 1;
    padding: 8px 0 24px;
    overflow-y: auto;
}
.vmd-label {
    font-size: 9px;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    color: #C9A84C;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    padding: 16px 24px 8px;
    display: block;
}
.vmd-body a {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 24px;
    font-size: 13px;
    color: #3A2A24;
    text-decoration: none;
    font-family: 'DM Sans', sans-serif;
    font-weight: 400;
    border-bottom: 1px solid #F9F5F0;
    transition: background 0.15s, color 0.15s, padding-left 0.15s;
}
.vmd-body a:hover { background: #FDF8EE; color: #6B1F2A; padding-left: 30px; }
.vmd-body hr {
    border: none;
    border-top: 1px solid #F0EAE3;
    margin: 8px 24px;
}
.vmd-body .logout-link { color: #C53030 !important; }
.vmd-body .logout-link:hover { background: #FFF5F5 !important; color: #C53030 !important; }
.vmd-badge-inline {
    background: #6B1F2A;
    color: #fff;
    font-size: 9px;
    padding: 1px 7px;
    border-radius: 10px;
}

/* ── RESPONSIVE ── */
@media (max-width: 1100px) {
    .vastra-nav-links { gap: 0; }
    .vastra-nav-links > a,
    .vn-dropdown > button { padding: 8px 10px; font-size: 9.5px; }
    .vn-mega { width: 640px; }
}
@media (max-width: 900px) {
    .vastra-bar {
        grid-template-columns: auto auto;
        justify-content: space-between;
    }
    .vastra-nav-links { display: none; }
    .vna-divider { display: none; }
    .vna-hamburger { display: flex; }
    .vna-search-btn { display: none; }
}
@media (max-width: 768px) {
    /* Hide top-bar icons on mobile — bottom nav handles them */
    .vna-icon { display: none; }
    .vna-acct-btn { display: none; }
    .vna-account { display: none; }
    .vna-login { display: none; }
    .vna-register { display: none; }
    /* .vna-hamburger stays visible (display:flex, set at 900px above) —
       it's the ONLY way to reach the drawer's FAQ/Contact/About/Pickup
       Points/category-quicklinks on real phone widths. Those pages
       aren't in the bottom nav or footer, so hiding this would make
       them completely unreachable on mobile. */
    /* Add bottom padding so content doesn't hide behind bottom nav */
    body { padding-bottom: 64px; }
}
@media (max-width: 600px) {
    .vastra-bar { padding: 0 4%; height: 54px; gap: 16px; }
    .vastra-logo-wordmark { font-size: 19px; letter-spacing: 3px; }
    .vastra-logo-sub { display: none; }
    .vastra-announce { font-size: 9px; letter-spacing: 1.5px; padding: 7px 4%; }
}
@media (max-width: 400px) {
    .vastra-bar { padding: 0 16px; height: 54px; }
    .vastra-logo-wordmark { font-size: 17px; }
}

/* ── BOTTOM NAVIGATION BAR (mobile only) ── */
.vastra-bottom-nav {
    display: none;
}
@media (max-width: 768px) {
    .vastra-bottom-nav {
        display: flex;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        height: 64px;
        background: #fff;
        border-top: 1px solid rgba(107,31,42,0.10);
        box-shadow: 0 -4px 20px rgba(0,0,0,0.08);
        z-index: 1200;
        align-items: stretch;
    }
    .vbn-item {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        text-decoration: none;
        color: #9A8A7A;
        font-family: 'DM Sans', sans-serif;
        font-size: 10px;
        font-weight: 500;
        letter-spacing: 0.3px;
        transition: color 0.2s;
        position: relative;
        border: none;
        background: none;
        cursor: pointer;
        padding: 0;
    }
    .vbn-item:hover,
    .vbn-item.active {
        color: #6B1F2A;
    }
    .vbn-item svg {
        width: 22px;
        height: 22px;
        stroke-width: 1.6;
    }
    .vbn-item.active svg {
        stroke-width: 2.2;
    }
    .vbn-badge {
        position: absolute;
        top: 8px;
        left: 50%;
        margin-left: 6px;
        width: 16px;
        height: 16px;
        background: #C9A84C;
        color: #1A1A1A;
        font-size: 8px;
        font-weight: 700;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid #fff;
    }
    /* Active indicator dot */
    .vbn-item.active::after {
        content: '';
        position: absolute;
        bottom: 6px;
        left: 50%;
        transform: translateX(-50%);
        width: 4px;
        height: 4px;
        background: #6B1F2A;
        border-radius: 50%;
    }
    /* Browse button — gold highlight */
    .vbn-item.vbn-browse {
        color: #6B1F2A;
    }
    .vbn-item.vbn-browse svg {
        color: #6B1F2A;
    }
}
</style>

<!-- SEARCH OVERLAY -->
<div class="vastra-search-overlay" id="vastraSearchOverlay">
    <div class="vso-inner">
        <button class="vso-close" id="vsoClose" aria-label="Close search">✕</button>
        <span class="vso-label">Search VASTRA</span>
        <form action="<?= url("browse.php") ?>" method="GET" class="vso-form">
            <input type="text" name="search" class="vso-input" id="vsoInput" placeholder="Kanjivaram, Wedding, Silk…" autocomplete="off">
            <button type="submit" class="vso-submit" aria-label="Search">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </button>
        </form>
        <span class="vso-hint">Wedding · Festival · Kanjivaram · Banarasi · Silk · Cotton</span>
    </div>
</div>

<!-- DRAWER OVERLAY -->
<div class="vastra-drawer-overlay" id="vastraDrawerOverlay"></div>

<!-- MOBILE DRAWER -->
<div class="vastra-mobile-drawer" id="vastraMobileDrawer">
    <div class="vmd-head">
        <a href="<?= url("index.php") ?>" class="vastra-logo" style="text-decoration:none;">
            <span class="vastra-logo-wordmark">VASTRA<sup>™</sup></span>
            <span class="vastra-logo-sub">Rent the Tradition</span>
        </a>
        <button class="vmd-close" id="vmdClose" aria-label="Close menu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>
    <div class="vmd-search-row">
        <form action="<?= url("browse.php") ?>" method="GET" class="vmd-search-form">
            <input type="text" name="search" class="vmd-search-input" placeholder="Search sarees…">
            <button type="submit" class="vmd-search-btn" aria-label="Search">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
            </button>
        </form>
    </div>
    <div class="vmd-body">
        <span class="vmd-label">Collections</span>
        <a href="<?= url("browse.php") ?>">Browse All Sarees</a>
        <a href="<?= url("browse.php?occasion=Wedding") ?>">Wedding</a>
        <a href="<?= url("browse.php?occasion=Festival") ?>">Festival</a>
        <a href="<?= url("browse.php?occasion=Sangeet") ?>">Sangeet</a>
        <a href="<?= url("browse.php?occasion=Reception") ?>">Reception</a>
        <a href="<?= url("browse.php?fabric=Silk") ?>">Silk Collection</a>
        <a href="<?= url("browse.php?badge=New") ?>" style="color:#C53030;">New Arrivals</a>
        <a href="<?= url("browse.php?badge=Premium") ?>" style="color:#C9A84C;">Premium</a>
        <hr>
        <?php if(isUserLoggedIn()): ?>
        <span class="vmd-label">My Account</span>
        <a href="<?= url("my-rentals.php") ?>">My Rentals</a>
        <a href="<?= url("wishlist.php") ?>">
            Wishlist
            <?php if($wishCount > 0): ?><span class="vmd-badge-inline"><?= $wishCount ?></span><?php endif; ?>
        </a>
        <a href="<?= url("cart.php") ?>">
            My Bag
            <?php if($cartCount > 0): ?><span class="vmd-badge-inline"><?= $cartCount ?></span><?php endif; ?>
        </a>
        <a href="<?= url("my-account.php") ?>">Settings</a>
        <?php if(isUserAdmin()): ?>
            <a href="<?= url("admin/dashboard.php") ?>" style="color:#C9A84C;">Admin Dashboard</a>
        <?php endif; ?>
        <hr>
        <a href="<?= url("logout.php") ?>" class="logout-link">Logout</a>
        <?php else: ?>
        <span class="vmd-label">Account</span>
        <a href="<?= url("login.php") ?>">Login</a>
        <a href="<?= url("register.php") ?>" style="color:#6B1F2A; font-weight:600;">Create Account</a>
        <?php endif; ?>
        <hr>
        <span class="vmd-label">Explore</span>
        <a href="<?= url("index.php") ?>">Home</a>
        <a href="<?= url("faq.php") ?>">FAQ</a>
        <a href="<?= url("showrooms.php") ?>">Pickup Points</a>
        <a href="<?= url("contact.php") ?>">Contact</a>
        <a href="<?= url("about.php") ?>">About VASTRA</a>
    </div>
</div>

<!-- ── NAVBAR ── -->
<div class="vastra-nav-shell" id="vastraNavShell">

    <!-- Announcement -->
    <div class="vastra-announce">
        Free doorstep delivery on rentals above ₹999 — <a href="<?= url("browse.php?badge=New") ?>">Explore New Arrivals</a>
    </div>

    <!-- Main Bar -->
    <nav class="vastra-bar" role="navigation" aria-label="Main navigation">

        <!-- Logo -->
        <a href="<?= url("index.php") ?>" class="vastra-logo" aria-label="VASTRA Home">
            <span class="vastra-logo-wordmark">VASTRA<sup>™</sup></span>
            <span class="vastra-logo-sub">Rent the Tradition</span>
        </a>

        <!-- Center Nav -->
        <div class="vastra-nav-links">

            <!-- Dropdown: Collections -->
            <div class="vn-dropdown">
                <button aria-haspopup="true" aria-expanded="false">
                    Collections
                    <svg class="vn-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="vn-mega">
                    <div class="vn-mega-col">
                        <div class="vn-mega-col-head">Occasion</div>
                        <div class="vn-mega-links">
                            <a href="<?= url("browse.php?occasion=Wedding") ?>">Wedding</a>
                            <a href="<?= url("browse.php?occasion=Festival") ?>">Festival</a>
                            <a href="<?= url("browse.php?occasion=Sangeet") ?>">Sangeet</a>
                            <a href="<?= url("browse.php?occasion=Reception") ?>">Reception</a>
                            <a href="<?= url("browse.php?occasion=Party") ?>">Party</a>
                            <a href="<?= url("browse.php?occasion=Casual") ?>">Casual</a>
                        </div>
                    </div>
                    <div class="vn-mega-col">
                        <div class="vn-mega-col-head">Fabric</div>
                        <div class="vn-mega-links">
                            <a href="<?= url("browse.php?fabric=Silk") ?>">Silk</a>
                            <a href="<?= url("browse.php?fabric=Cotton") ?>">Cotton</a>
                            <a href="<?= url("browse.php?fabric=Georgette") ?>">Georgette</a>
                            <a href="<?= url("browse.php?fabric=Chanderi") ?>">Chanderi</a>
                            <a href="<?= url("browse.php?fabric=Banarasi") ?>">Banarasi</a>
                            <a href="<?= url("browse.php?fabric=Kanjivaram") ?>">Kanjivaram</a>
                        </div>
                    </div>
                    <div class="vn-mega-col">
                        <div class="vn-mega-col-head">Budget / Day</div>
                        <div class="vn-mega-links">
                            <a href="<?= url("browse.php?min_price=0&max_price=500") ?>">Under ₹500</a>
                            <a href="<?= url("browse.php?min_price=500&max_price=1000") ?>">₹500 – ₹1000</a>
                            <a href="<?= url("browse.php?min_price=1000&max_price=2000") ?>">₹1000 – ₹2000</a>
                            <a href="<?= url("browse.php?min_price=2000&max_price=4000") ?>">₹2000 – ₹4000</a>
                            <a href="<?= url("browse.php?min_price=4000") ?>">Above ₹4000</a>
                        </div>
                    </div>
                    <div class="vn-mega-col">
                        <div class="vn-mega-col-head">Curated</div>
                        <div class="vn-mega-links">
                            <a href="<?= url("browse.php?badge=Premium") ?>">Premium</a>
                            <a href="<?= url("browse.php?badge=Popular") ?>">Most Popular</a>
                            <a href="<?= url("browse.php?badge=New") ?>">New Arrivals</a>
                            <a href="<?= url("browse.php?occasion=Wedding&badge=Premium") ?>">Bridal Edit</a>
                            <a href="<?= url("browse.php?occasion=Festival") ?>">Festival Special</a>
                        </div>
                    </div>
                    <div class="vn-mega-footer">
                        <a href="<?= url("browse.php?badge=New") ?>" class="vn-mega-offer">
                            <span class="vn-mega-offer-label">New Arrivals · Explore the Latest</span>
                            <span class="vn-mega-offer-sub">View all →</span>
                        </a>
                    </div>
                </div>
            </div>

            <a href="<?= url("browse.php?occasion=Wedding") ?>" class="<?= isNavActive('browse.php','occasion','Wedding') ? 'vn-active' : '' ?>">Wedding</a>
            <a href="<?= url("browse.php?occasion=Festival") ?>" class="<?= isNavActive('browse.php','occasion','Festival') ? 'vn-active' : '' ?>">Festival</a>
            <a href="<?= url("browse.php?fabric=Silk") ?>" class="<?= isNavActive('browse.php','fabric','Silk') ? 'vn-active' : '' ?>">Silk</a>
            <a href="<?= url("index.php") ?>" class="<?= isNavActive('index.php') ? 'vn-active' : '' ?>">Home</a>
            <a href="<?= url("browse.php?badge=New") ?>" class="vn-new-tag <?= isNavActive('browse.php','badge','New') ? 'vn-active' : '' ?>">New</a>
            <?php if(isUserAdmin()): ?>
                <a href="<?= url("admin/dashboard.php") ?>" style="color:#C9A84C; font-weight:600;">Admin</a>
            <?php endif; ?>
        </div>

        <!-- Right Actions -->
        <div class="vastra-nav-actions">
            <!-- Search -->
            <button class="vna-search-btn" id="vnaSearchBtn" aria-label="Open search">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
            </button>

            <?php if (isUserLoggedIn()): ?>
                <!-- Wishlist -->
                <a href="<?= url("wishlist.php") ?>" class="vna-icon" aria-label="Wishlist">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
                    <?php if ($wishCount > 0): ?>
                        <span class="vna-badge"><?= $wishCount ?></span>
                    <?php endif; ?>
                </a>
                <!-- Cart -->
                <a href="<?= url("cart.php") ?>" class="vna-icon" aria-label="My Bag">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 01-8 0"/></svg>
                    <?php if ($cartCount > 0): ?>
                        <span class="vna-badge"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>

                <div class="vna-divider"></div>

                <!-- Account -->
                <div class="vna-account" id="vnaAccount">
                    <button class="vna-acct-btn" aria-label="My Account" aria-haspopup="true" aria-expanded="false">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </button>
                    <div class="vna-acct-panel">
                        <div class="vna-acct-head">
                            <div class="vna-acct-name"><?= htmlspecialchars($_SESSION['name'] ?? 'My Account') ?></div>
                            <div class="vna-acct-sub">Manage your rentals</div>
                        </div>
                        <div class="vna-acct-links">
                            <a href="<?= url("my-account.php") ?>">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                My Account
                            </a>
                            <a href="<?= url("my-rentals.php") ?>">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                                My Rentals
                            </a>
                            <a href="<?= url("wishlist.php") ?>">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
                                Wishlist
                                <?php if ($wishCount > 0): ?><span class="vna-count"><?= $wishCount ?></span><?php endif; ?>
                            </a>
                            <a href="<?= url("cart.php") ?>">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 01-8 0"/></svg>
                                My Bag
                                <?php if ($cartCount > 0): ?><span class="vna-count"><?= $cartCount ?></span><?php endif; ?>
                            </a>
                            <?php if (isUserAdmin()): ?>
                                <a href="<?= url("admin/dashboard.php") ?>" style="color:#C9A84C;">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#C9A84C" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                    Admin Panel
                                </a>
                            <?php endif; ?>
                            <hr>
                            <a href="<?= url("logout.php") ?>" class="logout">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#C53030" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                Logout
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= url("login.php") ?>" class="vna-login">Login</a>
                <a href="<?= url("register.php") ?>" class="vna-register">Register</a>
            <?php endif; ?>

            <!-- Hamburger -->
            <button class="vna-hamburger" id="vnaHamburger" aria-label="Open menu">
                <span></span><span></span><span></span>
            </button>
        </div>

    </nav>
</div>

<!-- ── MOBILE BOTTOM NAVIGATION ── -->
<nav class="vastra-bottom-nav" aria-label="Mobile navigation">

    <!-- Home -->
    <a href="<?= url('index.php') ?>" class="vbn-item <?= isNavActive('index.php') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        Home
    </a>

    <!-- Browse -->
    <a href="<?= url('browse.php') ?>" class="vbn-item vbn-browse <?= isNavActive('browse.php') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        Browse
    </a>

    <?php if (isUserLoggedIn()): ?>

    <!-- Cart -->
    <a href="<?= url('cart.php') ?>" class="vbn-item <?= isNavActive('cart.php') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 01-8 0"/></svg>
        <?php if ($cartCount > 0): ?><span class="vbn-badge"><?= $cartCount ?></span><?php endif; ?>
        Bag
    </a>

    <!-- Wishlist -->
    <a href="<?= url('wishlist.php') ?>" class="vbn-item <?= isNavActive('wishlist.php') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
        <?php if ($wishCount > 0): ?><span class="vbn-badge"><?= $wishCount ?></span><?php endif; ?>
        Wishlist
    </a>

    <!-- Account -->
    <a href="<?= url('my-account.php') ?>" class="vbn-item <?= isNavActive('my-account.php') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Account
    </a>

    <?php else: ?>

    <!-- Login -->
    <a href="<?= url('login.php') ?>" class="vbn-item <?= isNavActive('login.php') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
        Login
    </a>

    <!-- Register -->
    <a href="<?= url('register.php') ?>" class="vbn-item <?= isNavActive('register.php') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        Register
    </a>

    <?php endif; ?>

</nav>

<script>
(function () {
    'use strict';

    // Scroll effect on navbar
    const shell = document.getElementById('vastraNavShell');
    if (shell) {
        const onScroll = () => {
            shell.classList.toggle('scrolled', window.scrollY > 20);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // ── SEARCH OVERLAY ──
    const searchOverlay = document.getElementById('vastraSearchOverlay');
    const searchBtn     = document.getElementById('vnaSearchBtn');
    const vsoClose      = document.getElementById('vsoClose');
    const vsoInput      = document.getElementById('vsoInput');

    function openSearch() {
        if (!searchOverlay) return;
        searchOverlay.classList.add('open');
        document.body.style.overflow = 'hidden';
        setTimeout(() => vsoInput && vsoInput.focus(), 100);
    }
    function closeSearch() {
        if (!searchOverlay) return;
        searchOverlay.classList.remove('open');
        document.body.style.overflow = '';
    }

    searchBtn  && searchBtn.addEventListener('click', openSearch);
    vsoClose   && vsoClose.addEventListener('click', closeSearch);
    searchOverlay && searchOverlay.addEventListener('click', function(e) {
        if (e.target === this) closeSearch();
    });

    // ── ACCOUNT DROPDOWN ──
    const acctWrap = document.getElementById('vnaAccount');
    const acctBtn  = acctWrap && acctWrap.querySelector('.vna-acct-btn');

    if (acctWrap && acctBtn) {
        acctBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = acctWrap.classList.toggle('open');
            this.setAttribute('aria-expanded', isOpen);
        });
        acctWrap.addEventListener('click', e => e.stopPropagation());
        document.addEventListener('click', () => {
            acctWrap.classList.remove('open');
            acctBtn.setAttribute('aria-expanded', 'false');
        });
    }

    // ── MOBILE DRAWER ──
    const hamburger     = document.getElementById('vnaHamburger');
    const drawer        = document.getElementById('vastraMobileDrawer');
    const drawerOverlay = document.getElementById('vastraDrawerOverlay');
    const drawerClose   = document.getElementById('vmdClose');

    function openDrawer() {
        drawer        && drawer.classList.add('open');
        drawerOverlay && drawerOverlay.classList.add('open');
        hamburger     && hamburger.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeDrawer() {
        drawer        && drawer.classList.remove('open');
        drawerOverlay && drawerOverlay.classList.remove('open');
        hamburger     && hamburger.classList.remove('open');
        document.body.style.overflow = '';
    }

    hamburger     && hamburger.addEventListener('click', openDrawer);
    drawerClose   && drawerClose.addEventListener('click', closeDrawer);
    drawerOverlay && drawerOverlay.addEventListener('click', closeDrawer);
    if (drawer) {
        drawer.querySelectorAll('a').forEach(a => a.addEventListener('click', closeDrawer));
    }

    // ── ESCAPE KEY ──
    document.addEventListener('keydown', function(e) {
        if (e.key !== 'Escape') return;
        closeSearch();
        closeDrawer();
        if (acctWrap) {
            acctWrap.classList.remove('open');
            acctBtn && acctBtn.setAttribute('aria-expanded', 'false');
        }
    });
})();
</script>