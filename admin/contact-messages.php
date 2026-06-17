<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();

// Mark as read
if (isset($_GET['read'])) {
    csrfVerifyGet(); // dies with 403 if token missing/invalid

    $id = (int)$_GET['read'];
    $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?")->execute([$id]);
    header('Location: contact-messages.php');
    exit;
}

// Delete message
if (isset($_GET['delete'])) {
    csrfVerifyGet(); // dies with 403 if token missing/invalid

    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$id]);
    header('Location: contact-messages.php?deleted=1');
    exit;
}

// Send reply
if (isset($_POST['send_reply'])) {
    csrfVerify(); // dies with 403 if token missing/invalid

    $message_id = (int)$_POST['message_id'];
    $reply_text = trim($_POST['reply_text']);
    $user_email = trim($_POST['user_email']);
    $user_name = trim($_POST['user_name']);
    
    if ($reply_text) {
        $stmt = $pdo->prepare("SELECT * FROM contact_messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $message = $stmt->fetch();
        
        if ($message) {
            $pdo->prepare("UPDATE contact_messages SET is_read = 1, is_replied = 1, reply_text = ?, reply_sent_at = NOW() WHERE id = ?")->execute([$reply_text, $message_id]);
            
            $to = $user_email;
            $subject = "Re: " . $message['subject'];
            $email_message = "
Dear $user_name,

Thank you for contacting VASTRA.

Here's our response to your query:
----------------------------------------
$reply_text
----------------------------------------

For further assistance, please reply to this email or call us at +91 98765 43210.

Regards,
VASTRA Support Team
🪔 Rent the Tradition
www.vastra.com
";
            $headers = "From: support@vastra.com\r\nReply-To: support@vastra.com\r\n";
            @mail($to, $subject, $email_message, $headers);
            
            header('Location: contact-messages.php?replied=1');
            exit;
        }
    }
}

// Add columns if not exists
try {
    $pdo->exec("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS is_replied TINYINT(1) DEFAULT 0");
    $pdo->exec("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS reply_text TEXT DEFAULT NULL");
    $pdo->exec("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS reply_sent_at DATETIME DEFAULT NULL");
} catch (PDOException $e) {
    // Columns might already exist
}

$messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();
$unreadCount = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
$totalCount = count($messages);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Messages - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        .stats-row {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        .stat-card {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 20px 30px;
            text-align: center;
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #6B1F2A;
        }
        .message-card {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .message-card.unread {
            border-left: 4px solid #6B1F2A;
            background: #FDF9F5;
        }
        .message-card.replied {
            background: #F0FFF4;
            border-left: 4px solid #2E7D32;
        }
        .message-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        .message-sender {
            font-weight: 600;
            color: #4A3728;
        }
        .message-email {
            color: #7A5C4A;
            font-size: 13px;
        }
        .message-date {
            font-size: 12px;
            color: #999;
        }
        .message-subject {
            font-weight: 600;
            color: #6B1F2A;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid #E8DCCC;
        }
        .message-text {
            color: #4A3728;
            line-height: 1.6;
            margin-bottom: 15px;
            background: #FDF9F5;
            padding: 12px;
            border-radius: 8px;
        }
        .reply-box {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #E8DCCC;
            display: none;
        }
        .reply-box.show {
            display: block;
        }
        .reply-textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #E8DCCC;
            border-radius: 8px;
            margin-bottom: 10px;
            font-family: inherit;
            resize: vertical;
        }
        .sent-reply {
            background: #E8F5E9;
            padding: 12px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 13px;
            color: #2E7D32;
        }
        .message-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-sm {
            padding: 5px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            cursor: pointer;
            border: none;
        }
        .btn-read {
            background: #6B1F2A;
            color: white;
        }
        .btn-reply {
            background: #C9A84C;
            color: #1A1A1A;
        }
        .btn-delete {
            background: #FFEBEE;
            color: #C62828;
            border: none;
            cursor: pointer;
        }
        .btn-send {
            background: #2E7D32;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        .reply-badge {
            display: inline-block;
            background: #2E7D32;
            color: white;
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 20px;
            margin-left: 10px;
        }
    </style>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a href="/vastra/admin/dashboard.php">📊 Dashboard</a>
        <a href="/vastra/admin/contact-messages.php" class="active">✉️ Messages</a>
        <a href="/vastra/admin/manage-products.php">🥻 Sarees</a>
        <a href="/vastra/admin/add-product.php">➕ Add Saree</a>
        <a href="/vastra/admin/orders.php">📦 Orders</a>
        <a href="/vastra/admin/users.php">👥 Users</a>
        <a href="/vastra/admin/calendar-view.php">📅 Calendar</a>
        <a href="/vastra/admin/return-management.php">🔄 Returns</a>
        <a href="/vastra/admin/rental-reports.php">📋 Reports</a>
        <a href="/vastra/admin/coupons.php">🎟️ Coupons</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">✉️ Contact Messages</h1>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert-success">✅ Message deleted successfully.</div>
        <?php endif; ?>
        <?php if (isset($_GET['replied'])): ?>
            <div class="alert-success">✅ Reply sent successfully to customer email!</div>
        <?php endif; ?>

        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number"><?= $totalCount ?></div>
                <div>Total Messages</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $unreadCount ?></div>
                <div>Unread</div>
            </div>
        </div>

        <?php if (empty($messages)): ?>
            <div class="admin-card" style="text-align:center; padding:60px;">
                ✉️ No messages yet.
            </div>
        <?php else: ?>
            <?php foreach ($messages as $msg): ?>
                <div class="message-card <?= $msg['is_read'] ? '' : 'unread' ?> <?= ($msg['is_replied'] ?? 0) ? 'replied' : '' ?>">
                    <div class="message-header">
                        <div>
                            <span class="message-sender"><?= htmlspecialchars($msg['name']) ?></span>
                            <span class="message-email">(<?= htmlspecialchars($msg['email']) ?>)</span>
                            <?php if ($msg['is_replied'] ?? 0): ?>
                                <span class="reply-badge">✓ Replied</span>
                            <?php endif; ?>
                        </div>
                        <div class="message-date"><?= date('d M Y, h:i A', strtotime($msg['created_at'])) ?></div>
                    </div>
                    <div class="message-subject">📧 Subject: <?= htmlspecialchars($msg['subject']) ?></div>
                    <div class="message-text"><?= nl2br(htmlspecialchars($msg['message'])) ?></div>
                    
                    <?php if (!empty($msg['reply_text'])): ?>
                        <div class="sent-reply">
                            <strong>📨 Your Reply (sent on <?= date('d M Y, h:i A', strtotime($msg['reply_sent_at'])) ?>):</strong><br>
                            <?= nl2br(htmlspecialchars($msg['reply_text'])) ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="reply-box" id="replyBox-<?= $msg['id'] ?>">
                        <form method="POST">
                            <?php csrfField(); ?>
                            <input type="hidden" name="message_id" value="<?= $msg['id'] ?>">
                            <input type="hidden" name="user_email" value="<?= htmlspecialchars($msg['email']) ?>">
                            <input type="hidden" name="user_name" value="<?= htmlspecialchars($msg['name']) ?>">
                            <textarea name="reply_text" class="reply-textarea" rows="4" placeholder="Type your reply here..."></textarea>
                            <button type="submit" name="send_reply" class="btn-send">✉️ Send Reply via Email</button>
                        </form>
                    </div>
                    
                    <div class="message-actions">
                        <?php if (!$msg['is_read']): ?>
                            <a href="?read=<?= $msg['id'] ?>&<?= csrfTokenQS() ?>" class="btn-sm btn-read">✓ Mark as Read</a>
                        <?php endif; ?>
                        <button onclick="toggleReply(<?= $msg['id'] ?>)" class="btn-sm btn-reply">✉️ Reply</button>
                        <a href="?delete=<?= $msg['id'] ?>&<?= csrfTokenQS() ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this message?')">🗑️ Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</div>

<script>
function toggleReply(id) {
    const replyBox = document.getElementById('replyBox-' + id);
    replyBox.classList.toggle('show');
}
</script>
</body>
</html>