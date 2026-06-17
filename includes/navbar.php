<?php 
if (session_status() === PHP_SESSION_NONE) session_start();

function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isUserAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Active nav-link detection — checks path + relevant query param
function isNavActive(string $path, ?string $param = null, ?string $value = null): bool {
    $currentPath = strtok($_SERVER['REQUEST_URI'], '?');
    if (!str_ends_with($currentPath, $path)) return false;
    if ($param === null) return true;
    return ($_GET[$param] ?? null) === $value;
}

$cartCount = 0;
$wishCount = 0;
$unreadCount = 0;

if (isUserLoggedIn() && isset($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $cartCount = $stmt->fetchColumn();
    } catch(Exception $e) { $cartCount = 0; }
    
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $wishCount = $stmt->fetchColumn();
    } catch(Exception $e) { $wishCount = 0; }
    
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $unreadCount = $stmt->fetchColumn();
    } catch(Exception $e) { $unreadCount = 0; }
}
?>

<style>
/* ============================================ */
/* PREMIUM NAVBAR - BROWN/MAROON THEME */
/* ============================================ */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* Top Bar - Maroon Premium */
.top-bar {
    background: #6B1F2A;
    padding: 8px 5%;
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    letter-spacing: 1px;
    flex-wrap: wrap;
    border-bottom: 1px solid #8B2F3F;
}
.top-bar a, .top-bar select {
    color: rgba(255,255,255,0.7);
    text-decoration: none;
    background: none;
    border: none;
    margin: 0 12px;
    cursor: pointer;
    font-weight: 300;
    transition: color 0.3s ease;
}
.top-bar a:hover {
    color: #C9A84C;
}
.top-bar select option {
    color: #333;
    background: #fff;
}

/* Main Header - White */
.main-header {
    background: #FFFFFF;
    padding: 16px 5%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    border-bottom: 1px solid #EAEAEA;
}

/* Logo */
.logo {
    text-decoration: none;
}
.logo h1 {
    font-family: 'Playfair Display', serif;
    font-size: 26px;
    font-weight: 600;
    color: #6B1F2A;
    margin: 0;
    letter-spacing: 1px;
}
.logo h1 sup {
    font-size: 10px;
    color: #C9A84C;
}
.logo p {
    font-size: 9px;
    color: #999;
    letter-spacing: 3px;
    margin-top: 2px;
    text-transform: uppercase;
}

/* ── Search Bar ── */
.search-container {
    flex: 1;
    max-width: 780px;
    min-width: 250px;
    margin: 0 28px;
}
.search-form {
    display: flex;
    align-items: center;
    border: 1.5px solid #E2D5C3;
    border-radius: 4px;
    background: #FFFFFF;
    transition: border-color 0.25s, box-shadow 0.25s;
    position: relative;
}
.search-form:focus-within {
    border-color: #6B1F2A;
    box-shadow: 0 0 0 3px rgba(107,31,42,0.07);
}

/* Custom category selector */
.search-cat-wrap {
    position: relative;
    flex-shrink: 0;
}
.search-cat-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 0 16px;
    height: 44px;
    background: #F9F3EC;
    border: none;
    border-right: 1.5px solid #E2D5C3;
    border-radius: 4px 0 0 4px;
    font-family: 'DM Sans', sans-serif;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: #6B1F2A;
    cursor: pointer;
    white-space: nowrap;
    transition: background 0.2s;
    min-width: 100px;
    justify-content: space-between;
}
.search-cat-btn:hover { background: #F3EAE0; }
.search-cat-btn svg {
    transition: transform 0.2s;
    flex-shrink: 0;
    color: #C9A84C;
}
.search-cat-wrap.open .search-cat-btn svg {
    transform: rotate(180deg);
}

/* Custom dropdown list */
.search-cat-list {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    min-width: 160px;
    background: #fff;
    border: 1px solid #E2D5C3;
    border-top: 2px solid #6B1F2A;
    box-shadow: 0 8px 24px rgba(0,0,0,0.1);
    z-index: 500;
    display: none;
    border-radius: 0 0 4px 4px;
    overflow: hidden;
}
.search-cat-wrap.open .search-cat-list { display: block; }
.search-cat-list li {
    list-style: none;
}
.search-cat-list li a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 16px;
    font-size: 12px;
    font-weight: 400;
    color: #4A3728;
    text-decoration: none;
    transition: background 0.15s, color 0.15s;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
}
.search-cat-list li a:hover,
.search-cat-list li a.active {
    background: #F9F3EC;
    color: #6B1F2A;
    font-weight: 500;
}
.search-cat-list li a .cat-dot {
    width: 7px; height: 7px;
    border-radius: 50%;
    background: #C9A84C;
    flex-shrink: 0;
    opacity: 0;
    transition: opacity 0.15s;
}
.search-cat-list li a:hover .cat-dot,
.search-cat-list li a.active .cat-dot { opacity: 1; }
/* hidden real select for form submission */
.search-cat-hidden { display: none; }

/* Search input */
.search-input {
    flex: 1;
    border: none;
    padding: 0 14px;
    height: 44px;
    font-size: 13px;
    font-family: 'DM Sans', sans-serif;
    outline: none;
    background: transparent;
    color: #222;
}
.search-input::placeholder {
    color: #C5B9AE;
    font-weight: 300;
}

/* Search button */
.search-button {
    height: 44px;
    padding: 0 20px;
    background: #6B1F2A;
    border: none;
    border-radius: 0 3px 3px 0;
    cursor: pointer;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s;
    flex-shrink: 0;
}
.search-button:hover { background: #4A1520; }
.search-button svg { display: block; }

/* Icons */
.header-icons {
    display: flex;
    gap: 20px;
    align-items: center;
}
.icon {
    position: relative;
    text-decoration: none;
    font-size: 18px;
    color: #333;
    display: flex;
    align-items: center;
    transition: color 0.3s ease;
}
.icon:hover {
    color: #C9A84C;
}
.icon .badge {
    position: absolute;
    top: -8px;
    right: -10px;
    background: #C9A84C;
    color: #6B1F2A;
    font-size: 9px;
    font-weight: 600;
    padding: 2px 5px;
    border-radius: 10px;
}
.login-btn {
    background: transparent;
    border: 1px solid #DDD;
    color: #333;
    padding: 8px 20px;
    border-radius: 30px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 1px;
    transition: all 0.3s ease;
}
.login-btn:hover {
    border-color: #C9A84C;
    color: #C9A84C;
    background: transparent;
}
/* Account dropdown wrapper */
.account-dropdown {
    position: relative;
}
.account-icon-btn {
    position: relative;
    text-decoration: none;
    color: #333;
    display: flex;
    align-items: center;
    transition: color 0.2s;
    cursor: pointer;
    background: none;
    border: none;
    padding: 0;
}
.account-icon-btn:hover { color: #C9A84C; }

/* The dropdown panel */
.acct-panel {
    position: absolute;
    top: calc(100% + 14px);
    right: -10px;
    width: 220px;
    background: #fff;
    border: 1px solid #EAEAEA;
    box-shadow: 0 12px 40px rgba(0,0,0,0.1);
    border-top: 3px solid #C9A84C;
    z-index: 999;
    opacity: 0;
    pointer-events: none;
    transform: translateY(-6px);
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.account-dropdown.open .acct-panel {
    opacity: 1;
    pointer-events: all;
    transform: translateY(0);
}

/* Panel header */
.acct-panel-head {
    padding: 14px 18px 12px;
    border-bottom: 1px solid #F0F0F0;
    background: #FAFAFA;
}
.acct-panel-name {
    font-family: 'Playfair Display', serif;
    font-size: 15px;
    font-weight: 500;
    color: #1A1A1A;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.acct-panel-sub {
    font-size: 10px;
    color: #999;
    margin-top: 2px;
    letter-spacing: 0.3px;
}

/* Panel links */
.acct-panel-links {
    padding: 8px 0;
}
.acct-panel-links a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 18px;
    font-size: 12px;
    font-weight: 400;
    color: #444;
    text-decoration: none;
    transition: background 0.15s, color 0.15s;
}
.acct-panel-links a:hover {
    background: #FDF8EE;
    color: #6B1F2A;
}
.acct-panel-links a svg { flex-shrink: 0; opacity: 0.6; }
.acct-panel-links a:hover svg { opacity: 1; }
.acct-panel-divider {
    border: none;
    border-top: 1px solid #F0F0F0;
    margin: 4px 0;
}
.acct-panel-logout {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 18px;
    font-size: 12px;
    color: #C53030 !important;
    text-decoration: none;
    transition: background 0.15s;
}
.acct-panel-logout:hover {
    background: #FFF5F5 !important;
    color: #C53030 !important;
}

/* Bottom Navigation - Maroon Accents */
.bottom-nav {
    background: #FFFFFF;
    border-bottom: 1px solid #EAEAEA;
    padding: 0 5%;
}
.bottom-nav-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    max-width: 1400px;
    margin: 0 auto;
}
.category-links {
    display: flex;
    gap: 0;
}
.category-links > a {
    padding: 14px 18px;
    font-size: 12px;
    font-weight: 500;
    color: #4A3728;
    text-decoration: none;
    text-transform: uppercase;
    letter-spacing: 1px;
    transition: color 0.3s ease;
    position: relative;
}
.category-links > a:hover {
    color: #6B1F2A;
}
.category-links > a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 2px;
    background: #6B1F2A;
    transition: all 0.3s ease;
    transform: translateX(-50%);
}
.category-links > a:hover::after {
    width: 30px;
}
.category-links > a.active-nav {
    color: #6B1F2A;
    font-weight: 600;
}
.category-links > a.active-nav::after {
    width: 30px;
}

/* Main Nav - 3rd NAVBAR (Bottom Navigation) - NO Messages, NO Cart, NO Wishlist */
.main-nav {
    display: flex;
    gap: 24px;
}
.main-nav a {
    padding: 14px 0;
    font-size: 12px;
    font-weight: 500;
    color: #4A3728;
    text-decoration: none;
    text-transform: uppercase;
    letter-spacing: 1px;
    transition: color 0.3s ease;
    position: relative;
}
.main-nav a:hover {
    color: #6B1F2A;
}
.main-nav a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 2px;
    background: #6B1F2A;
    transition: all 0.3s ease;
    transform: translateX(-50%);
}
.main-nav a:hover::after {
    width: 20px;
}

/* Dropdown */
.dropdown {
    position: relative;
}

/* Shop by Category Button - Maroon Premium */
.shop-category-btn {
    background: transparent !important;
    color: #6B1F2A !important;
    padding: 14px 18px !important;
    font-weight: 600 !important;
    font-size: 12px !important;
    letter-spacing: 1px !important;
    text-transform: uppercase !important;
}

.shop-category-btn:hover {
    color: #6B1F2A !important;
    background: transparent !important;
}

/* Dropdown Arrow */
.dropdown > a::after {
    content: '▼';
    font-size: 8px;
    margin-left: 6px;
    color: #999;
    display: inline-block;
    transition: transform 0.3s ease;
}

.dropdown:hover > a::after {
    transform: rotate(180deg);
}

/* Mega Menu - Premium */
.luxury-menu {
    position: absolute;
    top: 100%;
    left: 0;
    background: #FFFFFF;
    box-shadow: 0 20px 50px rgba(0,0,0,0.08);
    width: 780px;
    padding: 30px;
    z-index: 1000;
    border-radius: 0;
    border: none;
    border-top: 3px solid #C9A84C;
    margin-top: 0;
    display: none;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.dropdown:hover .luxury-menu {
    display: block;
    opacity: 1;
    animation: slideDown 0.25s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.luxury-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
}

.luxury-col-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #F0F0F0;
}

.luxury-icon {
    font-size: 16px;
    color: #C9A84C;
}

.luxury-col-header h4 {
    font-size: 11px;
    font-weight: 600;
    color: #6B1F2A;
    margin: 0;
    letter-spacing: 1.5px;
    text-transform: uppercase;
}

.luxury-links {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.luxury-links a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 0;
    font-size: 12px;
    font-weight: 400;
    color: #666;
    text-decoration: none;
    transition: all 0.2s ease;
}

.luxury-links a:hover {
    color: #6B1F2A;
    padding-left: 5px;
}

.admin-link {
    display: inline-flex !important;
    align-items: center;
    gap: 6px;
    color: #6B1F2A !important;
    font-weight: 600 !important;
}

.luxury-footer {
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #F0F0F0;
}

.luxury-offer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #6B1F2A;
    padding: 12px 20px;
    border-radius: 0;
    text-decoration: none;
    transition: all 0.3s ease;
}

.luxury-offer span:first-child {
    font-size: 12px;
    font-weight: 600;
    color: #C9A84C;
    letter-spacing: 1px;
}

.luxury-offer span:last-child {
    font-size: 11px;
    color: rgba(255,255,255,0.7);
}

.luxury-offer:hover {
    background: #4A1520;
}

.luxury-offer:hover span:first-child,
.luxury-offer:hover span:last-child {
    color: #C9A84C;
}

/* Mobile */
.hamburger {
    display: none;
    flex-direction: column;
    gap: 4px;
    cursor: pointer;
    background: none;
    border: none;
    padding: 8px;
}
.hamburger span {
    width: 20px;
    height: 2px;
    background: #6B1F2A;
    border-radius: 2px;
    transition: all 0.3s ease;
}
.mobile-drawer {
    display: none;
    background: white;
    padding: 20px 5%;
    border-top: 1px solid #eee;
}
.mobile-drawer.open {
    display: flex;
    flex-direction: column;
}
.mobile-drawer-search {
    display: flex;
    align-items: center;
    border: 1px solid #EAEAEA;
    border-radius: 30px;
    overflow: hidden;
    margin-bottom: 12px;
}
.mobile-drawer-search input {
    flex: 1;
    border: none;
    outline: none;
    background: none;
    padding: 10px 16px;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
}
.mobile-drawer-search button {
    background: transparent;
    border: none;
    padding: 10px 16px;
    color: #6B1F2A;
    cursor: pointer;
}
.mobile-drawer a {
    padding: 12px 0;
    text-decoration: none;
    color: #4A3728;
    border-bottom: 1px solid #f0f0f0;
    font-size: 14px;
    font-weight: 500;
}
.mobile-drawer a:last-child {
    border-bottom: none;
}

/* Responsive */
@media (max-width: 950px) {
    .search-container {
        display: none;
    }
    .category-links > a:not(.dropdown) {
        display: none;
    }
    .hamburger {
        display: flex;
    }
}

@media (max-width: 600px) {
    .top-bar-left a:not(.currency-selector) {
        display: none;
    }
    .logo h1 {
        font-size: 20px;
    }
    .logo p {
        font-size: 7px;
        letter-spacing: 2px;
    }
}
</style>

<!-- 1st NAVBAR: Top Bar - Maroon -->
<div class="top-bar">
    <div class="top-bar-left">
        <select class="currency-selector">
            <option>INR</option>
            <option>USD</option>
        </select>
        <a href="/vastra/showrooms.php">Pickup Points</a>
        <a href="/vastra/about.php">About Us</a>
    </div>
    <div class="top-bar-right">
        <a href="tel:+919876543210">+91 98765 43210</a>
        <a href="/vastra/contact.php">Contact</a>
    </div>
</div>

<!-- 2nd NAVBAR: Main Header with Search, Icons, Messages -->
<div class="main-header">
    <a href="/vastra/index.php" class="logo">
        <h1>VASTRA<sup>™</sup></h1>
        <p>RENT THE TRADITION</p>
    </a>

    <div class="search-container">
        <form action="/vastra/browse.php" method="GET" class="search-form" id="searchForm">

            <!-- Custom category dropdown -->
            <div class="search-cat-wrap" id="searchCatWrap">
                <button type="button" class="search-cat-btn" id="searchCatBtn">
                    <span id="searchCatLabel">All</span>
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <ul class="search-cat-list" id="searchCatList">
                    <li><a href="#" data-val="" class="active"><span class="cat-dot"></span>All Sarees</a></li>
                    <li><a href="#" data-val="Wedding"><span class="cat-dot"></span>Wedding</a></li>
                    <li><a href="#" data-val="Festival"><span class="cat-dot"></span>Festival</a></li>
                    <li><a href="#" data-val="Party"><span class="cat-dot"></span>Party</a></li>
                    <li><a href="#" data-val="Reception"><span class="cat-dot"></span>Reception</a></li>
                    <li><a href="#" data-val="Sangeet"><span class="cat-dot"></span>Sangeet</a></li>
                    <li><a href="#" data-val="Casual"><span class="cat-dot"></span>Casual</a></li>
                </ul>
                <input type="hidden" name="occasion" class="search-cat-hidden" id="searchCatHidden" value="">
            </div>

            <input type="text" name="search" class="search-input" placeholder="Search for sarees, fabrics, occasions...">
            <button type="submit" class="search-button" aria-label="Search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
            </button>
        </form>
    </div>

    <div class="header-icons">
        <?php if (isUserLoggedIn()): ?>
            <a href="/vastra/wishlist.php" class="icon" aria-label="Wishlist">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
                <?php if($wishCount > 0): ?><span class="badge"><?= $wishCount ?></span><?php endif; ?>
            </a>
            <a href="/vastra/cart.php" class="icon" aria-label="Cart">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
                <?php if($cartCount > 0): ?><span class="badge"><?= $cartCount ?></span><?php endif; ?>
            </a>

            <!-- Account dropdown -->
            <div class="account-dropdown">
                <a href="/vastra/my-account.php" class="account-icon-btn icon" aria-label="My Account">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </a>
                <div class="acct-panel">
                    <div class="acct-panel-head">
                        <div class="acct-panel-name">
                            <?= htmlspecialchars($_SESSION['name'] ?? 'My Account') ?>
                        </div>
                        <div class="acct-panel-sub">Manage your account</div>
                    </div>
                    <div class="acct-panel-links">
                        <a href="/vastra/my-account.php">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            My Account
                        </a>
                        <a href="/vastra/my-rentals.php">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                            My Orders
                        </a>
                        <a href="/vastra/wishlist.php">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
                            Wishlist<?php if($wishCount > 0): ?> <span style="margin-left:auto;background:#6B1F2A;color:#fff;font-size:9px;padding:1px 6px;border-radius:10px;"><?= $wishCount ?></span><?php endif; ?>
                        </a>
                        <a href="/vastra/cart.php">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
                            My Bag<?php if($cartCount > 0): ?> <span style="margin-left:auto;background:#6B1F2A;color:#fff;font-size:9px;padding:1px 6px;border-radius:10px;"><?= $cartCount ?></span><?php endif; ?>
                        </a>
                        <?php if(isUserAdmin()): ?>
                        <a href="/vastra/admin/dashboard.php" style="color:#C9A84C;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#C9A84C" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            Admin Panel
                        </a>
                        <?php endif; ?>
                        <hr class="acct-panel-divider">
                        <a href="/vastra/logout.php" class="acct-panel-logout">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#C53030" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            Logout
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <a href="/vastra/login.php" class="login-btn">Login</a>
        <?php endif; ?>
        <button class="hamburger" id="hamburger">
            <span></span><span></span><span></span>
        </button>
    </div>
</div>

<!-- 3rd NAVBAR: Bottom Navigation - NO Messages, NO Cart, NO Wishlist -->
<div class="bottom-nav">
    <div class="bottom-nav-inner">
        <div class="category-links">
            <div class="dropdown">
                <a href="#" class="shop-category-btn">Shop by Category</a>
                <div class="luxury-menu">
                    <div class="luxury-grid">
                        <div class="luxury-col">
                            <div class="luxury-col-header">
                                <span class="luxury-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/></svg></span>
                                <h4>Occasion</h4>
                            </div>
                            <div class="luxury-links">
                                <a href="/vastra/browse.php?occasion=Wedding">Wedding</a>
                                <a href="/vastra/browse.php?occasion=Festival">Festival</a>
                                <a href="/vastra/browse.php?occasion=Party">Party</a>
                                <a href="/vastra/browse.php?occasion=Reception">Reception</a>
                                <a href="/vastra/browse.php?occasion=Sangeet">Sangeet</a>
                                <a href="/vastra/browse.php?occasion=Casual">Casual</a>
                            </div>
                        </div>
                        <div class="luxury-col">
                            <div class="luxury-col-header">
                                <span class="luxury-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6a3 3 0 013-3h12a3 3 0 013 3v3a3 3 0 01-3 3H6a3 3 0 01-3-3V6z"/><path d="M3 15a3 3 0 013-3h3v6a3 3 0 01-3 3H6a3 3 0 01-3-3v-3z"/></svg></span>
                                <h4>Fabric</h4>
                            </div>
                            <div class="luxury-links">
                                <a href="/vastra/browse.php?fabric=Silk">Silk</a>
                                <a href="/vastra/browse.php?fabric=Cotton">Cotton</a>
                                <a href="/vastra/browse.php?fabric=Georgette">Georgette</a>
                                <a href="/vastra/browse.php?fabric=Chanderi">Chanderi</a>
                                <a href="/vastra/browse.php?fabric=Banarasi">Banarasi</a>
                                <a href="/vastra/browse.php?fabric=Kanjivaram">Kanjivaram</a>
                            </div>
                        </div>
                        <div class="luxury-col">
                            <div class="luxury-col-header">
                                <span class="luxury-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg></span>
                                <h4>Budget / Day</h4>
                            </div>
                            <div class="luxury-links">
                                <a href="/vastra/browse.php?min_price=0&max_price=500">Under ₹500</a>
                                <a href="/vastra/browse.php?min_price=500&max_price=1000">₹500 - ₹1000</a>
                                <a href="/vastra/browse.php?min_price=1000&max_price=2000">₹1000 - ₹2000</a>
                                <a href="/vastra/browse.php?min_price=2000&max_price=4000">₹2000 - ₹4000</a>
                                <a href="/vastra/browse.php?min_price=4000">Above ₹4000</a>
                            </div>
                        </div>
                        <div class="luxury-col">
                            <div class="luxury-col-header">
                                <span class="luxury-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l2.7 6.6L22 9.2l-5.2 4.6L18.5 21 12 17.1 5.5 21l1.7-7.2L2 9.2l7.3-.6z"/></svg></span>
                                <h4>Collections</h4>
                            </div>
                            <div class="luxury-links">
                                <a href="/vastra/browse.php?badge=Premium">Premium</a>
                                <a href="/vastra/browse.php?badge=Popular">Most Popular</a>
                                <a href="/vastra/browse.php?badge=New">New Arrivals</a>
                                <a href="/vastra/browse.php?occasion=Wedding&badge=Premium">Bridal</a>
                                <a href="/vastra/browse.php?occasion=Festival">Festival Special</a>
                            </div>
                        </div>
                    </div>
                    <div class="luxury-footer">
                        <a href="/vastra/browse.php?badge=New" class="luxury-offer">
                            <span>LIMITED TIME OFFER</span>
                            <span>Explore New Arrivals →</span>
                        </a>
                    </div>
                </div>
            </div>
            <a href="/vastra/index.php" class="<?= isNavActive('index.php') ? 'active-nav' : '' ?>">Home</a>
            <a href="/vastra/browse.php?occasion=Wedding" class="<?= isNavActive('browse.php','occasion','Wedding') ? 'active-nav' : '' ?>">Wedding</a>
            <a href="/vastra/browse.php?occasion=Festival" class="<?= isNavActive('browse.php','occasion','Festival') ? 'active-nav' : '' ?>">Festival</a>
            <a href="/vastra/browse.php?occasion=Sangeet" class="<?= isNavActive('browse.php','occasion','Sangeet') ? 'active-nav' : '' ?>">Sangeet</a>
            <a href="/vastra/browse.php?fabric=Silk" class="<?= isNavActive('browse.php','fabric','Silk') ? 'active-nav' : '' ?>">Silk Collection</a>
            <a href="/vastra/browse.php?badge=New" class="<?= isNavActive('browse.php','badge','New') ? 'active-nav' : '' ?>" style="color:#C53030;">New Arrivals</a>
            <?php if(isUserAdmin()): ?>
                <a href="/vastra/admin/dashboard.php" class="admin-link">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M5 16L3 6l5.5 4L12 4l3.5 6L21 6l-2 10H5zm0 2h14v2H5v-2z"/></svg>
                    Admin
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Mobile Drawer - Messages kept here for mobile users -->
<div class="mobile-drawer" id="mobileDrawer">
    <form action="/vastra/browse.php" method="GET" class="mobile-drawer-search">
        <input type="text" name="search" placeholder="Search for sarees...">
        <button type="submit" aria-label="Search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
        </button>
    </form>
    <a href="/vastra/index.php">Home</a>
    <a href="/vastra/browse.php">Browse</a>
    <a href="/vastra/browse.php?occasion=Wedding">Wedding</a>
    <a href="/vastra/browse.php?occasion=Festival">Festival</a>
    <a href="/vastra/browse.php?occasion=Sangeet">Sangeet</a>
    <a href="/vastra/browse.php?fabric=Silk">Silk Collection</a>
    <a href="/vastra/browse.php?badge=New">New Arrivals</a>
    <?php if(isUserLoggedIn()): ?>
        <a href="/vastra/my-rentals.php">My Rentals</a>
        <a href="/vastra/wishlist.php">Wishlist</a>
        <a href="/vastra/cart.php">Cart</a>
        <a href="/vastra/my-account.php">My Account</a>
        <?php if(isUserAdmin()): ?>
            <a href="/vastra/admin/dashboard.php" style="color:#C9A84C;">Admin Dashboard</a>
        <?php endif; ?>
        <a href="/vastra/logout.php" style="color:#C53030;">Logout</a>
    <?php else: ?>
        <a href="/vastra/login.php">Login</a>
        <a href="/vastra/register.php">Register</a>
    <?php endif; ?>
    <a href="/vastra/how-it-works.php">How it Works</a>
    <a href="/vastra/faq.php">FAQ</a>
    <a href="/vastra/contact.php">Contact</a>
</div>

<script>
// Search category custom dropdown
const catWrap   = document.getElementById('searchCatWrap');
const catBtn    = document.getElementById('searchCatBtn');
const catLabel  = document.getElementById('searchCatLabel');
const catList   = document.getElementById('searchCatList');
const catHidden = document.getElementById('searchCatHidden');

if (catBtn && catList) {
    catBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        catWrap.classList.toggle('open');
    });
    catList.querySelectorAll('a').forEach(function(item) {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            catList.querySelectorAll('a').forEach(a => a.classList.remove('active'));
            this.classList.add('active');
            const val = this.dataset.val;
            catHidden.value = val;
            catLabel.textContent = val || 'All';
            catWrap.classList.remove('open');
        });
    });
    document.addEventListener('click', function(e) {
        if (!catWrap.contains(e.target)) catWrap.classList.remove('open');
    });
}

// Account dropdown — click to open/close
const acctDropdown = document.querySelector('.account-dropdown');
const acctIconBtn  = document.querySelector('.account-icon-btn');
if (acctDropdown && acctIconBtn) {
    acctIconBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        acctDropdown.classList.toggle('open');
    });
    // Click anywhere outside closes it
    document.addEventListener('click', function(e) {
        if (!acctDropdown.contains(e.target)) {
            acctDropdown.classList.remove('open');
        }
    });
    // Escape key closes it
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') acctDropdown.classList.remove('open');
    });
}

const drawer = document.getElementById('mobileDrawer');
if (hamburger && drawer) {
    hamburger.addEventListener('click', () => {
        drawer.classList.toggle('open');
        document.body.style.overflow = drawer.classList.contains('open') ? 'hidden' : '';
    });
}
document.querySelectorAll('.mobile-drawer a').forEach(link => {
    link.addEventListener('click', () => {
        drawer.classList.remove('open');
        document.body.style.overflow = '';
    });
});
</script>