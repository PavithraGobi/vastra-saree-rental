<?php 
if (session_status() === PHP_SESSION_NONE) session_start();

function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isUserAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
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

/* Search Bar */
.search-container {
    flex: 1;
    max-width: 800px;
    min-width: 250px;
}
.search-form {
    display: flex;
    align-items: center;
    border: none;
    border-bottom: 1px solid #E0E0E0;
    background: transparent;
    transition: border-color 0.3s ease;
}
.search-form:hover {
    border-bottom-color: #C9A84C;
}
.search-form:focus-within {
    border-bottom-color: #6B1F2A;
}

/* IMPROVED CATEGORY DROPDOWN - Premium Theme Matched */
.search-category {
    background: #FDF9F5;
    border: 1px solid #E8DCCC;
    border-radius: 0px;
    padding: 8px 28px 8px 14px;
    font-size: 11px;
    font-weight: 500;
    font-family: 'Poppins', 'Urbanist', 'Playfair Display', sans-serif;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    color: #4A3728;
    cursor: pointer;
    margin-right: 12px;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 24 24' fill='none' stroke='%236B1F2A' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    transition: all 0.25s ease;
}
.search-category:hover {
    background: #FDF9F5;
    border-color: #E8DCCC;
    color: #4A3728;
}
.search-category:focus {
    outline: none;
    border-color: #C9A84C;
}
.search-category option {
    font-family: 'Poppins', 'Urbanist', sans-serif;
    font-size: 11px;
    font-weight: 400;
    text-transform: none;
    background: white;
    color: #4A3728;
    padding: 10px;
}

.search-input {
    flex: 1;
    border: none;
    padding: 8px 0;
    font-size: 12px;
    font-family: 'Poppins', 'Urbanist', sans-serif;
    outline: none;
    background: transparent;
}
.search-input::placeholder {
    color: #BBB;
    font-weight: 300;
    font-family: 'Poppins', 'Urbanist', sans-serif;
}
.search-button {
    background: transparent;
    border: none;
    padding: 0 0 0 8px;
    cursor: pointer;
    color: #6B1F2A;
    font-size: 14px;
    transition: color 0.3s ease;
}
.search-button:hover {
    color: #C9A84C;
}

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
.user-info {
    display: flex;
    align-items: center;
    gap: 8px;
}
.user-name {
    font-size: 12px;
    font-weight: 500;
    color: #6B1F2A;
}
.logout-link {
    font-size: 11px;
    color: #999;
    text-decoration: none;
}
.logout-link:hover {
    color: #C53030;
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

.luxury-links a span {
    font-size: 13px;
    opacity: 0.7;
}

.luxury-links a:hover {
    color: #6B1F2A;
    padding-left: 5px;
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
    .main-nav {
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
        <form action="/vastra/browse.php" method="GET" class="search-form">
            <select name="category" class="search-category">
                <option value="">All</option>
                <option value="Wedding">Wedding</option>
                <option value="Festival">Festival</option>
                <option value="Party">Party</option>
                <option value="Reception">Reception</option>
            </select>
            <input type="text" name="search" class="search-input" placeholder="Search for sarees...">
            <button type="submit" class="search-button">🔍</button>
        </form>
    </div>

    <div class="header-icons">
        <?php if (isUserLoggedIn()): ?>
            <a href="/vastra/wishlist.php" class="icon">
                ♡ <?php if($wishCount > 0): ?><span class="badge"><?= $wishCount ?></span><?php endif; ?>
            </a>
            <a href="/vastra/cart.php" class="icon">
                🛒 <?php if($cartCount > 0): ?><span class="badge"><?= $cartCount ?></span><?php endif; ?>
            </a>
            <!-- 📬 MESSAGES ICON - Only in 2nd Navbar -->
            <a href="/vastra/my-messages.php" class="icon">
                📬 <?php if($unreadCount > 0): ?><span class="badge"><?= $unreadCount ?></span><?php endif; ?>
            </a>
            <div class="user-info">
                <span class="user-name">Hi, <?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></span>
                <a href="/vastra/logout.php" class="logout-link">Logout</a>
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
                                <span class="luxury-icon">🎯</span>
                                <h4>Occasion</h4>
                            </div>
                            <div class="luxury-links">
                                <a href="/vastra/browse.php?occasion=Wedding"><span>💍</span> Wedding</a>
                                <a href="/vastra/browse.php?occasion=Festival"><span>🎉</span> Festival</a>
                                <a href="/vastra/browse.php?occasion=Party"><span>🎭</span> Party</a>
                                <a href="/vastra/browse.php?occasion=Reception"><span>🥂</span> Reception</a>
                                <a href="/vastra/browse.php?occasion=Sangeet"><span>💃</span> Sangeet</a>
                                <a href="/vastra/browse.php?occasion=Casual"><span>👗</span> Casual</a>
                            </div>
                        </div>
                        <div class="luxury-col">
                            <div class="luxury-col-header">
                                <span class="luxury-icon">🧵</span>
                                <h4>Fabric</h4>
                            </div>
                            <div class="luxury-links">
                                <a href="/vastra/browse.php?fabric=Silk"><span>✨</span> Silk</a>
                                <a href="/vastra/browse.php?fabric=Cotton"><span>🌾</span> Cotton</a>
                                <a href="/vastra/browse.php?fabric=Georgette"><span>💨</span> Georgette</a>
                                <a href="/vastra/browse.php?fabric=Chanderi"><span>🏺</span> Chanderi</a>
                                <a href="/vastra/browse.php?fabric=Banarasi"><span>🕌</span> Banarasi</a>
                                <a href="/vastra/browse.php?fabric=Kanjivaram"><span>👑</span> Kanjivaram</a>
                            </div>
                        </div>
                        <div class="luxury-col">
                            <div class="luxury-col-header">
                                <span class="luxury-icon">💰</span>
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
                                <span class="luxury-icon">⭐</span>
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
            <a href="/vastra/browse.php?occasion=Wedding">Wedding</a>
            <a href="/vastra/browse.php?occasion=Festival">Festival</a>
            <a href="/vastra/browse.php?occasion=Party">Party</a>
            <a href="/vastra/browse.php?fabric=Silk">Silk</a>
            <a href="/vastra/browse.php?badge=New" style="color:#C53030;">New</a>
        </div>
        
        <!-- 3rd NAVBAR LINKS - Only basic navigation (NO My Rentals, NO Wishlist, NO Cart, NO Messages) -->
        <div class="main-nav">
            <a href="/vastra/index.php">Home</a>
            <a href="/vastra/browse.php">Shop</a>
            <a href="/vastra/how-it-works.php">How it Works</a>
            <a href="/vastra/faq.php">FAQ</a>
            <a href="/vastra/contact.php">Contact</a>
            <?php if(isUserAdmin()): ?>
                <a href="/vastra/admin/dashboard.php">👑 Admin</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Mobile Drawer - Messages kept here for mobile users -->
<div class="mobile-drawer" id="mobileDrawer">
    <a href="/vastra/index.php">Home</a>
    <a href="/vastra/browse.php">Browse</a>
    <a href="/vastra/browse.php?occasion=Wedding">Wedding</a>
    <a href="/vastra/browse.php?occasion=Festival">Festival</a>
    <a href="/vastra/browse.php?occasion=Party">Party</a>
    <a href="/vastra/browse.php?fabric=Silk">Silk</a>
    <?php if(isUserLoggedIn()): ?>
        <a href="/vastra/my-rentals.php">My Rentals</a>
        <a href="/vastra/wishlist.php">Wishlist</a>
        <a href="/vastra/cart.php">Cart</a>
        <a href="/vastra/my-messages.php">My Messages</a>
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
const hamburger = document.getElementById('hamburger');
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