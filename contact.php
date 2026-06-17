<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify(); // dies with 403 if token missing/invalid — must run before reading $_POST

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // IMPORTANT: Get user_id if logged in
    $user_id = null;
    if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }

    if (!$name || !$email || !$subject || !$message) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            // Save to database with user_id
            $stmt = $pdo->prepare("
                INSERT INTO contact_messages (user_id, name, email, subject, message) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $name, $email, $subject, $message]);
            
            $success = 'Thank you! We will get back to you within 24 hours.';
            
            // Send email notification to admin
            $to = "support@vastra.com";
            $email_subject = "New Contact Message: $subject";
            $email_message = "Name: $name\nEmail: $email\nUser ID: " . ($user_id ?? 'Guest') . "\n\nMessage:\n$message";
            $headers = "From: $email\r\nReply-To: $email\r\n";
            @mail($to, $email_subject, $email_message, $headers);
            
            // Clear form after successful submission
            $_POST = [];
            
        } catch (PDOException $e) {
            $error = 'Something went wrong. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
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
        
        .contact-wrap {
            max-width: 1000px;
            margin: 0 auto;
            padding: 48px 5%;
        }
        .contact-layout {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 48px;
        }
        
        .contact-info-panel h2 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 500;
            color: #1A1A1A;
            margin-bottom: 12px;
        }
        .contact-info-panel > p {
            color: #666;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 32px;
        }
        .contact-detail {
            display: flex;
            gap: 14px;
            margin-bottom: 20px;
        }
        .cd-icon {
            font-size: 20px;
            width: 40px;
        }
        .cd-label {
            font-size: 10px;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .cd-value {
            font-size: 14px;
            font-weight: 500;
            color: #1A1A1A;
        }
        
        .contact-form-panel {
            background: #fff;
            padding: 28px;
            border: 1px solid #EAEAEA;
            border-radius: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: #333;
            margin-bottom: 6px;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #EAEAEA;
            border-radius: 12px;
            font-size: 13px;
            outline: none;
            font-family: 'DM Sans', sans-serif;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #C9A84C;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .btn-primary {
            background: #C9A84C;
            color: #1A1A1A;
            width: 100%;
            padding: 12px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 13px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: #D4B85C;
            transform: translateY(-1px);
        }
        
        .alert-success {
            background: #E8F5E9;
            color: #2E7D32;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        .alert-error {
            background: #FFEBEE;
            color: #C62828;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        
        .login-suggestion {
            background: #FDF9F5;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #E8DCCC;
        }
        .login-suggestion p {
            font-size: 12px;
            color: #7A5C4A;
        }
        .login-suggestion a {
            color: #6B1F2A;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .contact-layout {
                grid-template-columns: 1fr;
                gap: 32px;
            }
            .form-row {
                grid-template-columns: 1fr;
                gap: 16px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>Contact Us</h1>
    <p>We'd love to hear from you</p>
</div>

<div class="contact-wrap">
    <div class="contact-layout">

        <!-- Left: Info -->
        <div class="contact-info-panel">
            <h2>Get In Touch</h2>
            <p>Have questions about rentals? Need help choosing a saree? We're here to help!</p>

            <div class="contact-detail">
                <div class="cd-icon">📧</div>
                <div>
                    <div class="cd-label">Email</div>
                    <div class="cd-value">support@vastra.com</div>
                </div>
            </div>
            <div class="contact-detail">
                <div class="cd-icon">📱</div>
                <div>
                    <div class="cd-label">Phone</div>
                    <div class="cd-value">+91 98765 43210</div>
                </div>
            </div>
            <div class="contact-detail">
                <div class="cd-icon">📍</div>
                <div>
                    <div class="cd-label">Location</div>
                    <div class="cd-value">Puducherry, India</div>
                </div>
            </div>
            <div class="contact-detail">
                <div class="cd-icon">🕐</div>
                <div>
                    <div class="cd-label">Hours</div>
                    <div class="cd-value">Mon–Sat: 9AM – 6PM</div>
                </div>
            </div>
        </div>

        <!-- Right: Form -->
        <div class="contact-form-panel">
            
            <?php if (!isset($_SESSION['user_id'])): ?>
            <div class="login-suggestion">
                <p>🔐 <a href="/vastra/login.php">Login</a> to track your messages and get faster responses!</p>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert-success">✅ <?= $success ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert-error">❌ <?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <?php csrfField(); ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" placeholder="Full name" value="<?= htmlspecialchars($_POST['name'] ?? $_SESSION['name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? $_SESSION['email'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Subject</label>
                    <select name="subject" required>
                        <option value="">Select Subject</option>
                        <option value="Rental Query" <?= ($_POST['subject'] ?? '') == 'Rental Query' ? 'selected' : '' ?>>Rental Query</option>
                        <option value="Booking Issue" <?= ($_POST['subject'] ?? '') == 'Booking Issue' ? 'selected' : '' ?>>Booking Issue</option>
                        <option value="Return & Deposit" <?= ($_POST['subject'] ?? '') == 'Return & Deposit' ? 'selected' : '' ?>>Return & Deposit</option>
                        <option value="Other" <?= ($_POST['subject'] ?? '') == 'Other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea name="message" rows="4" placeholder="Tell us how we can help..." required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn-primary">Send Message →</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>