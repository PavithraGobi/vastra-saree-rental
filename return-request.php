<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
require_once 'includes/validation.php';
requireLogin();

$user_id = (int)$_SESSION['user_id'];
$success = '';
$error   = '';

$stmt = $pdo->prepare("
    SELECT r.*, s.name, s.image, s.fabric, s.occasion
    FROM rentals r
    JOIN sarees s ON r.saree_id = s.id
    WHERE r.user_id = ? AND r.status = 'active'
    ORDER BY r.rental_to ASC
");
$stmt->execute([$user_id]);
$activeRentals = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $rental_id     = (int)($_POST['rental_id'] ?? 0);
    $return_reason = trim($_POST['return_reason'] ?? '');

    if (!$rental_id) {
        $error = 'Invalid rental selected.';
    } elseif ($return_reason === '') {
        $error = 'Please provide a return reason.';
    } elseif (strlen($return_reason) > 1000) {
        $error = 'Return reason is too long.';
    } else {
        // 'rentals' is a read-only view; writes go to the real 'bookings' table.
        $update = $pdo->prepare("
            UPDATE bookings
            SET status = 'return_requested',
                return_reason = ?,
                return_requested_at = NOW()
            WHERE id = ? AND user_id = ? AND status = 'active'
        ");
        $update->execute([$return_reason, $rental_id, $user_id]);

        if ($update->rowCount() > 0) {
            $success = "Return request submitted successfully! We'll process your deposit refund within 48 hours after inspection.";
        } else {
            $error = 'This rental cannot be returned. It may no longer be active.';
        }
    }
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Request — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #F4F2EF;
            font-family: 'DM Sans', sans-serif;
            color: #1A1A1A;
        }

        .return-page {
            max-width: 1100px;
            margin: 0 auto;
            padding: 24px 24px 60px;
        }

        .breadcrumb {
            font-size: 13px;
            color: #8A7A6A;
            margin-bottom: 20px;
        }
        .breadcrumb a {
            color: #6B1F2A;
            text-decoration: none;
        }
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        .breadcrumb span {
            margin: 0 6px;
            color: #C9A84C;
        }

        .page-header {
            margin-bottom: 28px;
        }
        .page-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            color: #1A1A1A;
        }
        .page-header p {
            color: #8A7A6A;
            font-size: 14px;
            margin-top: 4px;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-success {
            background: #F0FDF4;
            border: 1px solid #86EFAC;
            color: #166534;
        }
        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: #DC2626;
        }

        .empty {
            text-align: center;
            padding: 60px 20px;
            background: #fff;
            border-radius: 4px;
            border: 1px solid #E8E2DA;
        }
        .empty .icon {
            font-size: 40px;
            margin-bottom: 12px;
            display: block;
        }
        .empty h3 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            color: #1A1A1A;
        }
        .empty p {
            color: #8A7A6A;
            font-size: 14px;
            margin: 4px auto 16px;
            max-width: 380px;
            line-height: 1.6;
        }
        .btn-large {
            display: inline-block;
            padding: 10px 28px;
            background: #3E1F1F;
            color: #C9A84C;
            border-radius: 3px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-large:hover {
            background: #2A1212;
        }

        .rental-card {
            background: #fff;
            border-radius: 4px;
            margin-bottom: 16px;
            border: 1px solid #E8E2DA;
            overflow: hidden;
            display: flex;
            align-items: stretch;
            transition: box-shadow 0.2s;
        }
        .rental-card:hover {
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        }

        .rental-card .image {
            width: 120px;
            flex-shrink: 0;
            overflow: hidden;
            background: #F0EBE4;
        }
        .rental-card .image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .rental-card .info {
            flex: 1;
            padding: 16px 20px;
            min-width: 0;
        }
        .rental-card .info .name {
            font-family: 'Playfair Display', serif;
            font-size: 17px;
            font-weight: 600;
            color: #1A1A1A;
        }
        .rental-card .info .meta {
            font-size: 13px;
            color: #6A5A4A;
            margin: 4px 0 8px;
        }
        .rental-card .info .meta span {
            margin-right: 12px;
        }
        .rental-card .info .meta .dot {
            color: #C9A84C;
        }
        .rental-card .info .dates {
            font-size: 13px;
            color: #4A3A2A;
        }
        .rental-card .info .dates .lbl {
            font-size: 10px;
            text-transform: uppercase;
            color: #8A7A6A;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        .rental-card .info .status {
            display: inline-block;
            padding: 2px 12px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 600;
            background: #EFF6FF;
            color: #1D4ED8;
            margin-top: 6px;
        }

        .rental-card .actions {
            display: flex;
            align-items: center;
            padding: 16px 20px;
            flex-shrink: 0;
        }

        .btn-return {
            padding: 8px 24px;
            background: #3E1F1F;
            color: #C9A84C;
            border: none;
            border-radius: 3px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .btn-return:hover {
            background: #2A1212;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.4);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(2px);
        }
        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: #fff;
            border-radius: 4px;
            max-width: 440px;
            width: 90%;
            padding: 28px 32px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.15);
        }
        .modal h3 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            color: #1A1A1A;
            margin-bottom: 4px;
        }
        .modal .sub {
            font-size: 14px;
            color: #8A7A6A;
            margin-bottom: 16px;
        }
        .modal textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #D8D0C8;
            border-radius: 3px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            resize: vertical;
            min-height: 100px;
            transition: border-color 0.2s;
        }
        .modal textarea:focus {
            outline: none;
            border-color: #C9A84C;
        }
        .modal .char-count {
            font-size: 12px;
            color: #8A7A6A;
            text-align: right;
            margin-top: 4px;
        }

        .modal .buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: flex-end;
        }
        .modal .btn-cancel {
            padding: 8px 20px;
            background: transparent;
            border: 1px solid #D8D0C8;
            border-radius: 3px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            color: #4A3A2A;
            cursor: pointer;
            transition: all 0.2s;
        }
        .modal .btn-cancel:hover {
            border-color: #8A7A6A;
            background: #F5F0EA;
        }
        .modal .btn-submit {
            padding: 8px 24px;
            background: #3E1F1F;
            color: #C9A84C;
            border: none;
            border-radius: 3px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .modal .btn-submit:hover {
            background: #2A1212;
        }

        .info-box {
            background: #FAF8F5;
            border: 1px solid #E8E2DA;
            border-radius: 4px;
            padding: 20px 24px;
            margin-top: 28px;
        }
        .info-box h4 {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            color: #1A1A1A;
            margin-bottom: 8px;
        }
        .info-box ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .info-box ul li {
            color: #6A5A4A;
            font-size: 14px;
            padding: 4px 0;
            padding-left: 24px;
            position: relative;
            line-height: 1.6;
        }
        .info-box ul li::before {
            content: '•';
            position: absolute;
            left: 4px;
            color: #C9A84C;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .return-page {
                padding: 16px 16px 40px;
            }
            .page-header h1 {
                font-size: 22px;
            }
            
            .rental-card {
                flex-direction: column;
            }
            .rental-card .image {
                width: 100%;
                height: 160px;
            }
            .rental-card .actions {
                padding: 12px 20px 16px;
                justify-content: stretch;
            }
            .btn-return {
                width: 100%;
                text-align: center;
                padding: 10px;
            }
            .modal {
                padding: 20px 24px;
            }
        }

        @media (max-width: 480px) {
            .return-page {
                padding: 12px 12px 32px;
            }
            .breadcrumb {
                font-size: 12px;
                margin-bottom: 14px;
            }
            .page-header h1 {
                font-size: 20px;
            }
            .page-header p {
                font-size: 13px;
            }
            
            .rental-card .info {
                padding: 14px 16px;
            }
            .rental-card .info .name {
                font-size: 15px;
            }
            .rental-card .info .meta {
                font-size: 12px;
            }
            .rental-card .image {
                height: 140px;
            }
            
            .modal {
                padding: 16px 18px;
            }
            .modal h3 {
                font-size: 18px;
            }
            .modal .buttons {
                flex-direction: column;
            }
            .modal .btn-cancel,
            .modal .btn-submit {
                width: 100%;
                justify-content: center;
                text-align: center;
                padding: 10px;
            }
            
            .info-box {
                padding: 16px 18px;
            }
            .info-box ul li {
                font-size: 13px;
            }
        }

        @media print {
            .btn-return,
            .btn-large,
            .modal-overlay {
                display: none !important;
            }
            .rental-card {
                break-inside: avoid;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="return-page">

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="<?= url("dashboard.php") ?>">Home</a>
        <span>›</span>
        <a href="<?= url("my-rentals.php") ?>">My Rentals</a>
        <span>›</span>
        <span>Return Request</span>
    </div>

    <!-- Header -->
    <div class="page-header">
        <h1>Return Request</h1>
        <p>Initiate a return for your active rental</p>
    </div>

    <!-- Alerts -->
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Content -->
    <?php if (empty($activeRentals)): ?>
        <div class="empty">
            <span class="icon">📦</span>
            <h3>No active rentals</h3>
            <p>You don't have any active rentals to return at this time.</p>
            <a href="<?= url("index.php") ?>" class="btn-large">Browse Collection</a>
        </div>
    <?php else: ?>
        
        <?php foreach ($activeRentals as $rental): 
            $img = $rental['image'] ?? '';
            $src = str_starts_with($img, 'http') ? $img : url('uploads/sarees/') . $img;
            $fallback = 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=200&h=250&fit=crop';
        ?>
        <div class="rental-card">
            <div class="image">
                <img src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($rental['name'], ENT_QUOTES, 'UTF-8') ?>"
                     loading="lazy"
                     onerror="this.onerror=null;this.src='<?= $fallback ?>'">
            </div>
            <div class="info">
                <div class="name"><?= htmlspecialchars($rental['name']) ?></div>
                <div class="meta">
                    <span><?= htmlspecialchars($rental['occasion']) ?></span>
                    <span class="dot">•</span>
                    <span><?= htmlspecialchars($rental['fabric']) ?></span>
                </div>
                <div class="dates">
                    <span class="lbl">From</span> <?= formatDate($rental['rental_from']) ?>
                    <span style="margin:0 6px;color:#C9A84C;">→</span>
                    <span class="lbl">To</span> <?= formatDate($rental['rental_to']) ?>
                </div>
                <span class="status">Active</span>
            </div>
            <div class="actions">
                <button onclick="openReturnModal(<?= (int)$rental['id'] ?>)" class="btn-return">Request Return</button>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Return Instructions -->
        <div class="info-box">
            <h4>Return Instructions</h4>
            <ul>
                <li>Pack the saree in its original packaging</li>
                <li>We'll arrange pickup within 24 hours</li>
                <li>Deposit refunded within 48 hours after inspection</li>
                <li>Minor wear is acceptable; major damage may deduct from deposit</li>
            </ul>
        </div>

        <!-- Modal -->
        <div id="returnModal" class="modal-overlay">
            <div class="modal">
                <h3>Return this saree?</h3>
                <p class="sub">Please tell us why you're returning this item.</p>
                <form method="POST" id="returnForm">
                    <?php csrfField(); ?>
                    <input type="hidden" name="rental_id" id="rental_id">
                    <textarea name="return_reason" id="return_reason" rows="4" placeholder="e.g., Didn't fit, Changed my mind, Quality issue, etc." required maxlength="1000"></textarea>
                    <div class="char-count"><span id="charCount">0</span> / 1000</div>
                    <div class="buttons">
                        <button type="button" onclick="closeModal()" class="btn-cancel">Cancel</button>
                        <button type="submit" class="btn-submit">Submit Return</button>
                    </div>
                </form>
            </div>
        </div>

    <?php endif; ?>
</div>

<script>
function openReturnModal(rentalId) {
    document.getElementById('rental_id').value = rentalId;
    document.getElementById('returnModal').classList.add('active');
    document.getElementById('return_reason').focus();
}

function closeModal() {
    document.getElementById('returnModal').classList.remove('active');
    document.getElementById('returnForm').reset();
    document.getElementById('charCount').textContent = '0';
}

// Close on overlay click
document.getElementById('returnModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// Character counter
document.getElementById('return_reason')?.addEventListener('input', function() {
    document.getElementById('charCount').textContent = this.value.length;
});

// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>