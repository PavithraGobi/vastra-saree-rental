<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch active rentals for return
$stmt = $pdo->prepare("
    SELECT r.*, s.name, s.image 
    FROM rentals r 
    JOIN sarees s ON r.saree_id = s.id 
    WHERE r.user_id = ? AND r.status = 'active'
    ORDER BY r.rental_to ASC
");
$stmt->execute([$user_id]);
$activeRentals = $stmt->fetchAll();

// Handle return request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rental_id = (int)$_POST['rental_id'];
    $return_reason = trim($_POST['return_reason'] ?? '');
    
    // Update with return_reason
    $update = $pdo->prepare("
        UPDATE rentals 
        SET status = 'return_requested', 
            return_reason = ?,
            return_requested_at = NOW()
        WHERE id = ? AND user_id = ?
    ");
    $update->execute([$return_reason, $rental_id, $user_id]);
    
    $success = "Return request submitted successfully! We'll process your deposit refund within 48 hours after inspection.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Request - VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        .return-card { background: #fff; border-radius: 16px; padding: 24px; margin-bottom: 20px; border: 1px solid #e8d5c0; display: flex; gap: 20px; align-items: center; flex-wrap: wrap; }
        .return-img { width: 100px; height: 120px; object-fit: cover; border-radius: 8px; }
        .return-info { flex: 1; }
        .return-status { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; }
        .status-active { background: #F0FFF4; color: #276749; }
        .btn-return { background: #6B1F2A; color: #fff; padding: 10px 24px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-return:hover { background: #4A1520; }
        .reason-textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #e8d5c0;
            border-radius: 8px;
            margin-top: 10px;
            font-family: inherit;
            resize: vertical;
        }
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: white;
            padding: 24px;
            border-radius: 16px;
            max-width: 400px;
            width: 90%;
        }
        .modal-content h3 {
            margin-bottom: 16px;
        }
        .modal-buttons {
            display: flex;
            gap: 12px;
            margin-top: 20px;
            justify-content: flex-end;
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>Return Request</h1>
    <p>Initiate return for your rented saree</p>
</div>

<div class="section" style="padding: 60px 5%;">
    <div class="section-center" style="max-width: 900px;">
        
        <?php if($success): ?>
            <div class="alert-success" style="background: #F0FFF4; border: 1px solid #9AE6B4; padding: 15px; border-radius: 8px; margin-bottom: 20px; color: #276749;">
                ✅ <?= $success ?>
            </div>
        <?php endif; ?>
        
        <?php if(empty($activeRentals)): ?>
            <div class="empty-state" style="text-align: center; padding: 60px;">
                <div class="empty-icon" style="font-size: 3rem;">📦</div>
                <p>No active rentals to return.</p>
                <a href="/vastra/browse.php" class="btn btn-primary" style="margin-top: 16px;">Browse Sarees</a>
            </div>
        <?php else: ?>
            <h2 style="font-family: 'Playfair Display', serif; margin-bottom: 24px;">Your Active Rentals</h2>
            
            <?php foreach($activeRentals as $rental): ?>
            <div class="return-card">
                <img src="/vastra/uploads/sarees/<?= htmlspecialchars($rental['image']) ?>" alt="<?= htmlspecialchars($rental['name']) ?>" class="return-img" onerror="this.src='/vastra/assets/placeholder.jpg'">
                <div class="return-info">
                    <h3 style="margin-bottom: 5px;"><?= htmlspecialchars($rental['name']) ?></h3>
                    <p style="color: #7A6A5A; font-size: 0.85rem;">Rental Period: <?= date('d M Y', strtotime($rental['rental_from'])) ?> - <?= date('d M Y', strtotime($rental['rental_to'])) ?></p>
                    <p><span class="return-status status-active">Currently Rented</span></p>
                </div>
                <button onclick="openReturnModal(<?= $rental['id'] ?>)" class="btn-return">Request Return</button>
            </div>
            <?php endforeach; ?>
            
            <!-- Return Reason Modal -->
            <div id="returnModal" class="modal-overlay">
                <div class="modal-content">
                    <h3>Why are you returning this saree?</h3>
                    <form method="POST" id="returnForm">
                        <input type="hidden" name="rental_id" id="rental_id">
                        <textarea name="return_reason" class="reason-textarea" rows="4" placeholder="Please tell us the reason for return (e.g., damaged product, wrong size, changed mind, etc.)" required></textarea>
                        <div class="modal-buttons">
                            <button type="button" onclick="closeModal()" style="background: #999; color: white; padding: 8px 20px; border: none; border-radius: 6px; cursor: pointer;">Cancel</button>
                            <button type="submit" class="btn-return">Submit Return</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="info-box" style="background: #fdf9f5; border: 1px solid #e8d5c0; border-radius: 12px; padding: 20px; margin-top: 30px;">
                <h4 style="margin-bottom: 10px;">📌 Return Instructions</h4>
                <ul style="color: #7A6A5A; line-height: 1.8; margin-left: 20px;">
                    <li>Pack the saree in the same packaging</li>
                    <li>We'll arrange pickup within 24 hours</li>
                    <li>Deposit refunded within 48 hours after inspection</li>
                    <li>Minor wear is acceptable, major damage may deduct from deposit</li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function openReturnModal(rentalId) {
    document.getElementById('rental_id').value = rentalId;
    document.getElementById('returnModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('returnModal').style.display = 'none';
    document.getElementById('returnForm').reset();
}

// Close modal when clicking outside
document.getElementById('returnModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>