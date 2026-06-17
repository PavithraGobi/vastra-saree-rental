<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$sareeId = (int)($_GET['id'] ?? 0);
if (!$sareeId) {
    header('Location: /vastra/browse.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM sarees WHERE id = ? AND available = 1");
$stmt->execute([$sareeId]);
$saree = $stmt->fetch();

if (!$saree) {
    header('Location: /vastra/browse.php');
    exit;
}

$stmt = $pdo->prepare("SELECT rental_from, rental_to FROM rentals WHERE saree_id = ? AND status NOT IN ('cancelled','returned')");
$stmt->execute([$sareeId]);
$bookings = $stmt->fetchAll();

$bookedRanges = [];
foreach ($bookings as $b) {
    $bookedRanges[] = ['from' => $b['rental_from'], 'to' => $b['rental_to']];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Availability — <?= htmlspecialchars($saree['name']) ?> — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #F5F0EB; color: #1a1a1a; }
        
        /* Banner */
        .page-banner {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            padding: 48px 5%;
            text-align: center;
        }
        .page-banner h1 { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 500; color: #fff; margin-bottom: 8px; }
        .page-banner p { color: rgba(255,255,255,0.6); font-size: 14px; }
        
        /* Main Container */
        .avail-wrap { max-width: 900px; margin: 0 auto; padding: 48px 5%; }
        
        /* Header */
        .avail-header {
            display: flex;
            gap: 20px;
            align-items: center;
            background: #fff;
            border-radius: 16px;
            border: 1px solid #E8D5C0;
            padding: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .avail-saree-img { width: 70px; height: 85px; object-fit: cover; border-radius: 12px; }
        .avail-saree-name { font-family: 'Playfair Display', serif; font-size: 1.2rem; font-weight: 600; color: #6B1F2A; margin-bottom: 4px; }
        .avail-saree-sub { font-size: 0.75rem; color: #7A6A5A; margin-bottom: 8px; }
        .avail-price { font-size: 1rem; font-weight: 700; color: #6B1F2A; }
        .btn-back { background: transparent; border: 1px solid #E8D5C0; padding: 8px 16px; border-radius: 30px; font-size: 0.7rem; text-decoration: none; color: #666; }
        .btn-back:hover { border-color: #C9A84C; color: #6B1F2A; }
        
        /* Legend */
        .calendar-legend {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 20px;
            padding: 12px 20px;
            background: #fff;
            border-radius: 12px;
            border: 1px solid #E8D5C0;
        }
        .legend-item { display: flex; align-items: center; gap: 6px; font-size: 0.75rem; color: #4A3728; }
        .legend-dot { width: 12px; height: 12px; border-radius: 50%; }
        .dot-available { background: #38a169; }
        .dot-booked { background: #e53e3e; }
        .dot-today { background: #C9A84C; }
        .dot-selected { background: #6B1F2A; }
        
        /* Calendar Section - With Background Color */
        .calendar-section {
            background: #FDF8F2;
            border-radius: 16px;
            border: 1px solid #E8D5C0;
            overflow: hidden;
            margin-bottom: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .calendar-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 20px;
            background: #6B1F2A;
        }
        .cal-nav-btn {
            background: rgba(201,168,76,0.2);
            border: none;
            color: #C9A84C;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.2s;
        }
        .cal-nav-btn:hover { background: #C9A84C; color: #1a1a1a; }
        .cal-month-title { font-family: 'Playfair Display', serif; font-size: 1rem; color: #C9A84C; font-weight: 500; }
        
        .calendar-grid-wrap { padding: 20px; }
        .calendar-days-header { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; margin-bottom: 8px; }
        .cal-day-name { text-align: center; font-size: 0.65rem; font-weight: 600; color: #6B1F2A; padding: 6px 0; }
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
        .cal-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 0.75rem;
            cursor: pointer;
            border: 1px solid transparent;
            background: #fff;
            transition: all 0.2s;
        }
        .cal-day.past { color: #ccc; background: #F5F0EB; cursor: not-allowed; }
        .cal-day.today { border-color: #C9A84C; color: #C9A84C; font-weight: 600; background: #fff; }
        .cal-day.booked { background: #FEE2E2; color: #C53030; cursor: not-allowed; border-radius: 8px; border-color: #FEE2E2; }
        .cal-day.available { background: #fff; color: #1a1a1a; }
        .cal-day.available:hover { background: #F0FFF4; border-color: #38a169; transform: scale(1.05); }
        .cal-day.selected-start, .cal-day.selected-end { background: #6B1F2A !important; color: #fff !important; border-color: #6B1F2A !important; }
        .cal-day.in-range { background: #F5EDE0 !important; color: #6B1F2A; border-radius: 0; }
        
        /* Selected Info */
        .selected-info {
            background: #fff;
            border: 1px solid #E8D5C0;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
            display: none;
        }
        .selected-info.show { display: block; }
        .selected-info-title { font-weight: 600; color: #6B1F2A; margin-bottom: 10px; }
        .selected-info-row { display: flex; justify-content: space-between; font-size: 0.8rem; padding: 5px 0; color: #666; }
        .selected-info-row strong { color: #6B1F2A; }
        .total-row { border-top: 1px solid #E8D5C0; margin-top: 8px; padding-top: 8px; }
        .total-row strong { font-size: 1rem; }
        
        /* Book Section */
        .book-now-section {
            background: #fff;
            border-radius: 16px;
            border: 1px solid #E8D5C0;
            padding: 20px;
        }
        .book-now-section h3 { font-size: 1rem; margin-bottom: 12px; color: #1a1a1a; }
        .book-action-btns { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn { padding: 10px 20px; border-radius: 40px; font-weight: 600; font-size: 0.75rem; border: none; cursor: pointer; transition: all 0.2s; }
        .btn-primary { background: #C9A84C; color: #1a1a1a; }
        .btn-primary:hover:not(:disabled) { background: #d4b85c; transform: translateY(-2px); }
        .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-outline { background: transparent; border: 1px solid #E8D5C0; color: #666; }
        .btn-outline:hover { border-color: #C9A84C; color: #6B1F2A; }
        .hint-text { font-size: 0.7rem; color: #888; margin-top: 12px; }
        
        /* Booked List */
        .booked-list { margin-top: 24px; background: #fff; border-radius: 16px; border: 1px solid #E8D5C0; overflow: hidden; }
        .booked-list-header { padding: 12px 16px; background: #FEE2E2; color: #C53030; font-weight: 600; font-size: 0.75rem; }
        .booked-list-item { padding: 10px 16px; border-bottom: 1px solid #F0E8E0; font-size: 0.75rem; color: #666; }
        .booked-list-item:last-child { border-bottom: none; }
        
        @media (max-width: 600px) {
            .calendar-grid-wrap { padding: 12px; }
            .cal-day { font-size: 0.7rem; }
            .hss-item { padding: 4px 20px; }
            .hss-sep { display: none; }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>🗓️ Availability Calendar</h1>
    <p>Check available dates and book instantly</p>
</div>

<div class="avail-wrap">

    <!-- Saree Header -->
    <div class="avail-header">
        <?php $src = str_starts_with($saree['image'], 'http') ? $saree['image'] : '/vastra/uploads/sarees/' . $saree['image']; ?>
        <img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($saree['name']) ?>" class="avail-saree-img" onerror="this.src='https://placehold.co/200x250/6B1F2A/C9A84C?text=VASTRA'">
        <div class="avail-saree-info">
            <div class="avail-saree-name"><?= htmlspecialchars($saree['name']) ?></div>
            <div class="avail-saree-sub"><?= $saree['occasion'] ?> • <?= $saree['fabric'] ?> • <?= $saree['color'] ?></div>
            <div class="avail-price">₹<?= number_format($saree['price_per_day']) ?>/day + ₹<?= number_format($saree['deposit_amount']) ?> deposit</div>
        </div>
        <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="btn-back">← Back</a>
    </div>

    <!-- Legend -->
    <div class="calendar-legend">
        <div class="legend-item"><div class="legend-dot dot-available"></div>Available</div>
        <div class="legend-item"><div class="legend-dot dot-booked"></div>Booked</div>
        <div class="legend-item"><div class="legend-dot dot-today"></div>Today</div>
        <div class="legend-item"><div class="legend-dot dot-selected"></div>Your Selection</div>
    </div>

    <!-- Calendar -->
    <div class="calendar-section">
        <div class="calendar-nav">
            <button class="cal-nav-btn" onclick="prevMonth()">‹</button>
            <div class="cal-month-title" id="monthTitle"></div>
            <button class="cal-nav-btn" onclick="nextMonth()">›</button>
        </div>
        <div class="calendar-grid-wrap">
            <div class="calendar-days-header">
                <?php foreach (['S','M','T','W','T','F','S'] as $d): ?>
                    <div class="cal-day-name"><?= $d ?></div>
                <?php endforeach; ?>
            </div>
            <div class="calendar-grid" id="calendarGrid"></div>
        </div>
    </div>

    <!-- Selected Range Info -->
    <div class="selected-info" id="selectedInfo">
        <div class="selected-info-title">📅 Your Selected Dates</div>
        <div class="selected-info-row"><span>From</span><strong id="infoFrom">—</strong></div>
        <div class="selected-info-row"><span>To</span><strong id="infoTo">—</strong></div>
        <div class="selected-info-row"><span>Days</span><strong id="infoDays">—</strong></div>
        <div class="selected-info-row"><span>Rental</span><strong id="infoRental">—</strong></div>
        <div class="selected-info-row"><span>Deposit</span><strong id="infoDeposit">₹<?= number_format($saree['deposit_amount']) ?></strong></div>
        <div class="selected-info-row total-row"><span>Total Payable</span><strong id="infoTotal" style="color:#6B1F2A;">—</strong></div>
    </div>

    <!-- Book Section -->
    <div class="book-now-section">
        <h3>Ready to Book?</h3>
        <div class="book-action-btns">
            <button class="btn btn-primary" id="bookNowBtn" onclick="proceedToBook()" disabled>⚡ Book Selected Dates</button>
            <button class="btn btn-outline" id="addCartBtn" onclick="addToCartFromCalendar()" disabled>🛒 Add to Cart</button>
            <button class="btn btn-outline" onclick="clearSelection()">✕ Clear</button>
        </div>
        <p class="hint-text">💡 Click a start date, then click an end date to select your rental period.</p>
    </div>

    <!-- Booked Dates List -->
    <?php if (!empty($bookings)): ?>
        <div class="booked-list">
            <div class="booked-list-header">🔴 Already Booked Dates</div>
            <?php foreach ($bookings as $b): ?>
                <div class="booked-list-item"><?= date('d M Y', strtotime($b['rental_from'])) ?> → <?= date('d M Y', strtotime($b['rental_to'])) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
<script>
const SAREE_ID = <?= $saree['id'] ?>;
const PRICE_PER_DAY = <?= $saree['price_per_day'] ?>;
const DEPOSIT = <?= $saree['deposit_amount'] ?>;
const BOOKED_RANGES = <?= json_encode($bookedRanges) ?>;

let currentYear = new Date().getFullYear();
let currentMonth = new Date().getMonth();
let selectedStart = null, selectedEnd = null, pickingEnd = false;
const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

function getBookedDates() {
    const booked = new Set();
    BOOKED_RANGES.forEach(range => {
        let d = new Date(range.from + 'T00:00:00');
        const end = new Date(range.to + 'T00:00:00');
        while (d <= end) { booked.add(d.toISOString().slice(0,10)); d.setDate(d.getDate() + 1); }
    });
    return booked;
}

function renderCalendar() {
    const grid = document.getElementById('calendarGrid');
    document.getElementById('monthTitle').textContent = MONTHS[currentMonth] + ' ' + currentYear;
    grid.innerHTML = '';
    
    const today = new Date(); today.setHours(0,0,0,0);
    const booked = getBookedDates();
    const firstDay = new Date(currentYear, currentMonth, 1).getDay();
    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

    for (let i = 0; i < firstDay; i++) { let d = document.createElement('div'); d.className = 'cal-day empty'; d.style.background = '#F5F0EB'; grid.appendChild(d); }
    
    for (let d = 1; d <= daysInMonth; d++) {
        const dateObj = new Date(currentYear, currentMonth, d);
        const dateStr = dateObj.toISOString().slice(0,10);
        const div = document.createElement('div');
        div.textContent = d;
        div.className = 'cal-day';
        
        if (dateObj < today) { div.classList.add('past'); }
        else if (booked.has(dateStr)) { div.classList.add('booked'); }
        else {
            div.classList.add('available');
            div.onclick = () => selectDate(dateStr);
            if (selectedStart && dateStr === selectedStart) div.classList.add('selected-start');
            else if (selectedEnd && dateStr === selectedEnd) div.classList.add('selected-end');
            else if (selectedStart && selectedEnd && dateStr > selectedStart && dateStr < selectedEnd) div.classList.add('in-range');
        }
        if (dateObj.toDateString() === today.toDateString()) div.classList.add('today');
        grid.appendChild(div);
    }
}

function selectDate(dateStr) {
    const booked = getBookedDates();
    if (!pickingEnd || !selectedStart) {
        selectedStart = dateStr;
        selectedEnd = null;
        pickingEnd = true;
        showToast('Now select your return date');
    } else {
        if (dateStr <= selectedStart) { showToast('Return date must be after pickup date!'); return; }
        let d = new Date(selectedStart + 'T00:00:00');
        d.setDate(d.getDate() + 1);
        const end = new Date(dateStr + 'T00:00:00');
        while (d < end) { if (booked.has(d.toISOString().slice(0,10))) { showToast('Selected range has booked dates!'); return; } d.setDate(d.getDate() + 1); }
        selectedEnd = dateStr;
        pickingEnd = false;
        updateSelectedInfo();
    }
    renderCalendar();
}

function updateSelectedInfo() {
    if (!selectedStart || !selectedEnd) return;
    const from = new Date(selectedStart), to = new Date(selectedEnd);
    const days = Math.ceil((to - from) / (1000 * 60 * 60 * 24));
    const rental = days * PRICE_PER_DAY;
    document.getElementById('infoFrom').textContent = from.toLocaleDateString('en-IN', {day:'numeric', month:'short'});
    document.getElementById('infoTo').textContent = to.toLocaleDateString('en-IN', {day:'numeric', month:'short'});
    document.getElementById('infoDays').textContent = days + ' day' + (days > 1 ? 's' : '');
    document.getElementById('infoRental').textContent = '₹' + rental;
    document.getElementById('infoTotal').textContent = '₹' + (rental + DEPOSIT);
    document.getElementById('selectedInfo').classList.add('show');
    document.getElementById('bookNowBtn').disabled = false;
    document.getElementById('addCartBtn').disabled = false;
}

function prevMonth() { currentMonth--; if (currentMonth < 0) { currentMonth = 11; currentYear--; } renderCalendar(); }
function nextMonth() { currentMonth++; if (currentMonth > 11) { currentMonth = 0; currentYear++; } renderCalendar(); }
function clearSelection() { selectedStart = null; selectedEnd = null; pickingEnd = false; document.getElementById('selectedInfo').classList.remove('show'); document.getElementById('bookNowBtn').disabled = true; document.getElementById('addCartBtn').disabled = true; renderCalendar(); }
function proceedToBook() { if (selectedStart && selectedEnd) window.location.href = `/vastra/checkout.php?saree_id=${SAREE_ID}&from=${selectedStart}&to=${selectedEnd}`; }
function addToCartFromCalendar() {
    if (!selectedStart || !selectedEnd) return;
    fetch('/vastra/ajax/add-to-cart.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ saree_id: SAREE_ID, from: selectedStart, to: selectedEnd }) })
    .then(r => r.json()).then(data => { if (data.success) { showToast('Added to cart!'); updateCartCount(); } else showToast(data.message || 'Failed'); });
}
renderCalendar();
</script>
</body>
</html>