<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT * FROM contact_messages 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Messages — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'DM Sans', sans-serif;
            background: #FAFAFA;
            color: #1A1A1A;
        }
        
        /* Banner */
        .page-banner {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            padding: 48px 5%;
            text-align: center;
        }
        .page-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 500;
            color: #fff;
            margin-bottom: 8px;
        }
        .page-banner p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }
        
        /* Container */
        .messages-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 48px 5%;
        }
        
        /* Message Card */
        .message-card {
            background: #fff;
            border-radius: 16px;
            margin-bottom: 20px;
            overflow: hidden;
            border: 1px solid #EAEAEA;
            transition: all 0.2s;
        }
        .message-card:hover {
            border-color: #C9A84C;
        }
        
        /* User Message */
        .user-message {
            border-left: 3px solid #6B1F2A;
        }
        
        /* Admin Reply */
        .admin-reply {
            background: #F8F8F8;
            border-left: 3px solid #C9A84C;
            margin-left: 40px;
            width: calc(100% - 40px);
        }
        
        /* Card Header */
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            background: #fff;
            border-bottom: 1px solid #F0F0F0;
            flex-wrap: wrap;
            gap: 10px;
        }
        .admin-reply .card-header {
            background: #F8F8F8;
        }
        
        .sender-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sender-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-user {
            background: #6B1F2A;
            color: #fff;
        }
        .badge-admin {
            background: #C9A84C;
            color: #1A1A1A;
        }
        .sender-name {
            font-size: 13px;
            font-weight: 500;
        }
        .message-date {
            font-size: 11px;
            color: #999;
        }
        
        /* Card Body */
        .card-body {
            padding: 20px;
        }
        .message-subject {
            font-size: 14px;
            font-weight: 600;
            color: #6B1F2A;
            margin-bottom: 12px;
        }
        .message-content {
            background: #FAFAFA;
            padding: 16px;
            border-radius: 12px;
            font-size: 13px;
            line-height: 1.6;
            color: #444;
        }
        .admin-reply .message-content {
            background: #F5F5F5;
        }
        
        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            margin-top: 12px;
        }
        .status-replied {
            background: #E8F5E9;
            color: #2E7D32;
        }
        .status-pending {
            background: #FFF8E1;
            color: #F57C00;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 40px;
            background: #fff;
            border-radius: 20px;
            border: 1px solid #EAEAEA;
        }
        .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 8px;
        }
        .empty-state p {
            color: #888;
            font-size: 13px;
            margin-bottom: 24px;
        }
        
        /* Buttons */
        .btn-primary {
            display: inline-block;
            background: #C9A84C;
            color: #1A1A1A;
            padding: 10px 24px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-primary:hover {
            background: #D4B85C;
            transform: translateY(-2px);
        }
        .btn-outline {
            display: inline-block;
            background: transparent;
            border: 1px solid #EAEAEA;
            color: #666;
            padding: 10px 24px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s;
        }
        .btn-outline:hover {
            border-color: #C9A84C;
            color: #6B1F2A;
        }
        
        .action-buttons {
            text-align: center;
            margin-top: 32px;
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        /* Responsive */
        @media (max-width: 600px) {
            .admin-reply {
                margin-left: 16px;
                width: calc(100% - 16px);
            }
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .message-content {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>📬 My Messages</h1>
    <p>View all your conversations with VASTRA support</p>
</div>

<div class="messages-container">
    
    <?php if (empty($messages)): ?>
        <div class="empty-state">
            <div class="empty-icon">✉️</div>
            <h3>No messages yet</h3>
            <p>Have a question about your rental? We're here to help!</p>
            <a href="/vastra/contact.php" class="btn-primary">+ Send New Message</a>
        </div>
    <?php else: ?>
        
        <?php foreach ($messages as $msg): ?>
            <!-- User Message -->
            <div class="message-card user-message">
                <div class="card-header">
                    <div class="sender-info">
                        <span class="sender-badge badge-user">You</span>
                        <span class="sender-name"><?= htmlspecialchars($msg['name']) ?></span>
                    </div>
                    <div class="message-date"><?= date('d M Y, h:i A', strtotime($msg['created_at'])) ?></div>
                </div>
                <div class="card-body">
                    <div class="message-subject">📧 <?= htmlspecialchars($msg['subject']) ?></div>
                    <div class="message-content">
                        <?= nl2br(htmlspecialchars($msg['message'])) ?>
                    </div>
                    <?php if ($msg['is_replied'] ?? 0): ?>
                        <span class="status-badge status-replied">✓ Replied</span>
                    <?php else: ?>
                        <span class="status-badge status-pending">⏳ Awaiting reply</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Admin Reply (if exists) -->
            <?php if (!empty($msg['reply_text'])): ?>
                <div class="message-card admin-reply">
                    <div class="card-header">
                        <div class="sender-info">
                            <span class="sender-badge badge-admin">Support</span>
                            <span class="sender-name">VASTRA Team</span>
                        </div>
                        <div class="message-date"><?= date('d M Y, h:i A', strtotime($msg['reply_sent_at'])) ?></div>
                    </div>
                    <div class="card-body">
                        <div class="message-subject">↳ Re: <?= htmlspecialchars($msg['subject']) ?></div>
                        <div class="message-content">
                            <?= nl2br(htmlspecialchars($msg['reply_text'])) ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
        <?php endforeach; ?>
        
        <div class="action-buttons">
            <a href="/vastra/contact.php" class="btn-primary">+ Ask New Question</a>
            <a href="/vastra/browse.php" class="btn-outline">Browse Sarees →</a>
        </div>
        
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>