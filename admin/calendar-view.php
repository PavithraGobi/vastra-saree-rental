<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$month = max(1, min(12, (int)($_GET['month'] ?? date('n'))));
$year  = max(2020, (int)($_GET['year'] ?? date('Y')));

$rangeStart = sprintf('%04d-%02d-01', $year, $month);
$rangeEnd   = date('Y-m-d', strtotime($rangeStart . ' +1 month'));

$stmt = $pdo->prepare("
    SELECT r.*, s.name as saree_name, u.name as user_name
    FROM rentals r
    JOIN sarees s ON r.saree_id = s.id
    JOIN users u ON r.user_id = u.id
    WHERE r.rental_from < ? AND r.rental_to >= ?
    ORDER BY r.rental_from DESC
");
$stmt->execute([$rangeEnd, $rangeStart]);
$bookings = $stmt->fetchAll();

// Group bookings by date
$bookingsByDate = [];
foreach ($bookings as $b) {
    $from = date('Y-m-d', strtotime($b['rental_from']));
    $to = date('Y-m-d', strtotime($b['rental_to']));
    $bookingsByDate[$from][] = $b;
    if ($from != $to) {
        $bookingsByDate[$to][] = $b;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Calendar View - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            margin-top: 20px;
        }
        .calendar-day {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 8px;
            padding: 10px;
            min-height: 120px;
        }
        .calendar-day-header {
            font-weight: bold;
            color: #6B1F2A;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #E8DCCC;
        }
        .calendar-event {
            background: #FFF3E0;
            border-radius: 4px;
            padding: 4px 6px;
            margin-bottom: 4px;
            font-size: 11px;
            cursor: pointer;
        }
        .calendar-event:hover {
            background: #FFE0B2;
        }
        .empty-day {
            background: #FDF9F5;
            color: #999;
            text-align: center;
            padding-top: 40px;
        }
        .weekday {
            text-align: center;
            padding: 10px;
            font-weight: 600;
            color: #4A3728;
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a href="<?= url("admin/dashboard.php") ?>">📊 Dashboard</a>
        <a href="<?= url("admin/contact-messages.php") ?>">✉️ Messages</a>
        <a href="<?= url("admin/manage-products.php") ?>">🥻 Sarees</a>
        <a href="<?= url("admin/add-product.php") ?>">➕ Add Saree</a>
        <a href="<?= url("admin/orders.php") ?>">📦 Orders</a>
        <a href="<?= url("admin/users.php") ?>">👥 Users</a>
            <a href="<?= url("admin/calendar-view.php") ?>">📅 Calendar</a>
        <a href="<?= url("admin/return-management.php") ?>">🔄 Returns</a>
        <a href="<?= url("admin/rental-reports.php") ?>">📋 Reports</a>
        <a href="<?= url("admin/coupons.php") ?>">🎟️ Coupons</a>
        <a href="<?= url("admin/calendar-view.php") ?>" class="active">📅 Calendar</a>
        <a href="<?= url("index.php") ?>">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">📅 Booking Calendar</h1>

        <div class="admin-card">
            <div class="weekday" style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 10px;">
                <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
            </div>
            <div class="calendar-grid" id="calendarGrid"></div>
        </div>
    </main>
</div>

<script>
const bookings = <?= json_encode($bookingsByDate, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const currentMonth = <?= (int)$month - 1 ?>;
const currentYear = <?= (int)$year ?>;

function getDaysInMonth(year, month) {
    return new Date(year, month + 1, 0).getDate();
}

function renderCalendar() {
    const firstDay = new Date(currentYear, currentMonth, 1).getDay();
    const daysInMonth = getDaysInMonth(currentYear, currentMonth);
    const calendarGrid = document.getElementById('calendarGrid');
    calendarGrid.replaceChildren();

    for (let i = 0; i < firstDay; i++) {
        const emptyCell = document.createElement('div');
        emptyCell.className = 'calendar-day empty-day';
        calendarGrid.appendChild(emptyCell);
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const dayCell = document.createElement('div');
        dayCell.className = 'calendar-day';

        const header = document.createElement('div');
        header.className = 'calendar-day-header';
        header.textContent = String(day);
        dayCell.appendChild(header);

        if (bookings[dateStr]) {
            bookings[dateStr].forEach(booking => {
                const ev = document.createElement('div');
                ev.className = 'calendar-event';
                ev.title = 'Customer: ' + booking.user_name;

                const sareeLine = document.createElement('div');
                sareeLine.textContent = booking.saree_name;
                ev.appendChild(sareeLine);

                const userLine = document.createElement('small');
                userLine.textContent = booking.user_name;
                ev.appendChild(userLine);

                dayCell.appendChild(ev);
            });
        }

        calendarGrid.appendChild(dayCell);
    }
}

renderCalendar();
</script>

</body>
</html>