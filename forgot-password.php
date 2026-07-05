<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
require_once 'includes/rate_limit.php';
requireGuest();

$step = 'request'; // request | verify | reset | success
$error = '';
$success = '';
$email = '';
$code = '';
$new_password = '';
$confirm_password = '';

// ── STEP 1: Request Reset Code ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request') {
    csrfVerify();
    
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Rate limit: prevents email enumeration / OTP-spam abuse.
        // See PERFORMANCE.md 4.1.
        $resetLimiter = new RateLimiter($pdo, 'password_reset_attempts', 5, 15);
        try {
            $resetLimiter->check($email);
        } catch (Exception $e) {
            $error = $e->getMessage();
        }

        if (empty($error)) {
        $resetLimiter->recordFailed($email);

        // Check if user exists
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate 6-digit code
            $reset_code = sprintf("%06d", random_int(100000, 999999));
            $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            // Store in database
            $stmt = $pdo->prepare("
                INSERT INTO password_resets (user_id, email, code, expires_at, created_at) 
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                    code = VALUES(code), 
                    expires_at = VALUES(expires_at),
                    created_at = NOW()
            ");
            $stmt->execute([$user['id'], $email, $reset_code, $expires_at]);
            
            // In production, send email here
            // For demo, show code on screen
            $step = 'verify';
            $success = "A verification code has been sent to <strong>" . htmlspecialchars($email) . "</strong>";
            
            // Store email in session for verification
            $_SESSION['reset_email'] = $email;
            
        } else {
            // Don't reveal if email exists or not (security)
            $step = 'verify';
            $success = "If your email is registered, you'll receive a verification code.";
            $_SESSION['reset_email'] = $email;
        }
        }
    }
}

// ── STEP 2: Verify Code ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify') {
    csrfVerify();
    
    $code = trim($_POST['code'] ?? '');
    $email = $_SESSION['reset_email'] ?? '';
    
    if (empty($code)) {
        $error = 'Please enter the verification code.';
    } elseif (strlen($code) !== 6 || !ctype_digit($code)) {
        $error = 'Please enter a valid 6-digit code.';
    } elseif (empty($email)) {
        $error = 'Session expired. Please try again.';
        $step = 'request';
    } else {
        // Verify code
        $stmt = $pdo->prepare("
            SELECT id, user_id, expires_at 
            FROM password_resets 
            WHERE email = ? AND code = ? AND used = 0
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$email, $code]);
        $reset = $stmt->fetch();
        
        if (!$reset) {
            $error = 'Invalid verification code. Please try again.';
        } elseif (strtotime($reset['expires_at']) < time()) {
            $error = 'Verification code has expired. Please request a new one.';
            $step = 'request';
        } else {
            // Code verified - proceed to reset
            $_SESSION['reset_user_id'] = $reset['user_id'];
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_code'] = $code;
            $step = 'reset';
        }
    }
}

// ── STEP 3: Reset Password ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset') {
    csrfVerify();
    
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $user_id = $_SESSION['reset_user_id'] ?? 0;
    $email = $_SESSION['reset_email'] ?? '';
    $code = $_SESSION['reset_code'] ?? '';
    
    if (empty($new_password)) {
        $error = 'Please enter a new password.';
    } elseif (strlen($new_password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (!$user_id || !$email || !$code) {
        $error = 'Session expired. Please try again.';
        $step = 'request';
    } else {
        // Verify code still valid
        $stmt = $pdo->prepare("
            SELECT id FROM password_resets 
            WHERE email = ? AND code = ? AND used = 0 AND expires_at > NOW()
        ");
        $stmt->execute([$email, $code]);
        $reset = $stmt->fetch();
        
        if (!$reset) {
            $error = 'Invalid or expired reset request. Please try again.';
            $step = 'request';
        } else {
            // Update password
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $user_id]);
            
            // Mark code as used
            $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
            $stmt->execute([$reset['id']]);
            
            // Clear session
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_code']);
            
            $step = 'success';
        }
    }
}

// ── STEP 4: Resend Code ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resend') {
    csrfVerify();
    
    $email = $_SESSION['reset_email'] ?? '';
    
    if (empty($email)) {
        $step = 'request';
    } else {
        // Same rate limit bucket as the initial request — resend abuse is
        // the same DB-load/spam risk. See PERFORMANCE.md 4.1.
        $resendLimiter = new RateLimiter($pdo, 'password_reset_attempts', 5, 15);
        try {
            $resendLimiter->check($email);
        } catch (Exception $e) {
            $error = $e->getMessage();
            $step  = 'verify';
        }

        if (empty($error)) {
        $resendLimiter->recordFailed($email);

        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            $reset_code = sprintf("%06d", random_int(100000, 999999));
            $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            $stmt = $pdo->prepare("
                UPDATE password_resets 
                SET code = ?, expires_at = ?, created_at = NOW(), used = 0
                WHERE user_id = ?
            ");
            $stmt->execute([$reset_code, $expires_at, $user['id']]);
            
            $success = "A new verification code has been sent to your email.";
        } else {
            $error = "Something went wrong. Please try again.";
            $step = 'request';
        }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            height: 100%;
            font-family: 'DM Sans', sans-serif;
            background: #FAF8F5;
        }
        
        .auth-container {
            display: flex;
            min-height: 100vh;
            width: 100%;
            background: #FFFFFF;
        }
        
        /* ── LEFT SIDE - SAREE BACKGROUND ── */
        .auth-hero {
            flex: 1;
            position: relative;
            background: #2C1215;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        
        .auth-hero-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.6;
        }
        
        .auth-hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                135deg,
                rgba(44, 18, 21, 0.92) 0%,
                rgba(44, 18, 21, 0.60) 50%,
                rgba(44, 18, 21, 0.20) 100%
            );
            z-index: 1;
        }
        
        .auth-hero-content {
            position: relative;
            z-index: 2;
            padding: 48px;
            max-width: 420px;
            text-align: center;
        }
        
        .auth-hero-logo {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            font-weight: 700;
            color: #C9A84C;
            letter-spacing: 4px;
            display: block;
            margin-bottom: 16px;
        }
        
        .auth-hero-logo sup {
            font-size: 0.5em;
            vertical-align: super;
        }
        
        .auth-hero-quote {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 400;
            font-style: italic;
            color: rgba(255, 255, 255, 0.85);
            line-height: 1.5;
            margin-bottom: 12px;
        }
        
        .auth-hero-sub {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.5);
            line-height: 1.7;
        }
        
        /* ── RIGHT SIDE - FORM ── */
        .auth-form-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 32px;
            background: #FFFFFF;
            min-height: 100vh;
        }
        
        .auth-form-card {
            width: 100%;
            max-width: 400px;
        }
        
        .auth-form-header {
            text-align: center;
            margin-bottom: 28px;
        }
        
        .auth-form-header .brand {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: #3E1F1F;
            letter-spacing: 2px;
            display: block;
        }
        
        .auth-form-header .brand sup {
            font-size: 0.5em;
            vertical-align: super;
            color: #C9A84C;
        }
        
        .auth-form-header .icon {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 8px;
        }
        
        .auth-form-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: #1A1A1A;
            margin-top: 4px;
            margin-bottom: 2px;
        }
        
        .auth-form-header p {
            color: #8A7A6A;
            font-size: 0.85rem;
            line-height: 1.6;
        }
        
        /* ── BACK LINK ── */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #6B1F2A;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 16px;
        }
        
        .back-link:hover {
            color: #C9A84C;
        }
        
        /* ── ALERTS ── */
        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: #DC2626;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 0.85rem;
            margin-bottom: 16px;
        }
        
        .alert-success {
            background: #F0FDF4;
            border: 1px solid #86EFAC;
            color: #166534;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 0.85rem;
            margin-bottom: 16px;
        }
        
        .alert-info {
            background: #EFF6FF;
            border: 1px solid #93C5FD;
            color: #1D4ED8;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 0.85rem;
            margin-bottom: 16px;
        }
        
        /* ── FORM ELEMENTS ── */
        .form-group {
            margin-bottom: 18px;
        }
        
        .form-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #4A3A2A;
            margin-bottom: 4px;
        }
        
        .form-group input {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #D8D0C8;
            border-radius: 6px;
            font-size: 0.9rem;
            font-family: 'DM Sans', sans-serif;
            transition: all 0.2s;
            background: #FAF8F5;
            color: #1A1A1A;
            text-align: center;
            letter-spacing: 2px;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #C9A84C;
            background: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(201, 168, 76, 0.1);
        }
        
        .form-group input::placeholder {
            color: #B0947A;
            letter-spacing: 0;
        }
        
        .form-group .hint {
            font-size: 0.7rem;
            color: #B0947A;
            margin-top: 4px;
            text-align: center;
        }
        
        .field-msg {
            font-size: 0.75rem;
            margin-top: 4px;
            color: #DC2626;
            min-height: 20px;
        }
        
        /* ── CODE INPUT - 6 DIGITS ── */
        .code-input-group {
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        
        .code-input-group input {
            width: 48px;
            height: 56px;
            text-align: center;
            font-size: 1.4rem;
            font-weight: 700;
            padding: 0;
            border-radius: 8px;
        }
        
        .code-input-group input:focus {
            border-color: #C9A84C;
        }
        
        /* ── SUBMIT ── */
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #3E1F1F;
            color: #C9A84C;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 12px;
        }
        
        .btn-submit:hover {
            background: #2A1212;
            transform: translateY(-1px);
        }
        
        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .btn-submit-secondary {
            width: 100%;
            padding: 10px;
            background: transparent;
            color: #8A7A6A;
            border: 1px solid #D8D0C8;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-submit-secondary:hover {
            border-color: #6B1F2A;
            color: #6B1F2A;
        }
        
        /* ── RESEND ── */
        .resend-section {
            text-align: center;
            margin-top: 12px;
        }
        
        .resend-section .timer {
            font-size: 0.8rem;
            color: #8A7A6A;
        }
        
        .resend-section .timer strong {
            color: #6B1F2A;
        }
        
        .resend-btn {
            background: none;
            border: none;
            color: #6B1F2A;
            font-weight: 600;
            font-size: 0.8rem;
            cursor: pointer;
            font-family: 'DM Sans', sans-serif;
            text-decoration: underline;
        }
        
        .resend-btn:hover {
            color: #C9A84C;
        }
        
        .resend-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* ── SUCCESS ── */
        .success-icon {
            font-size: 3.5rem;
            display: block;
            text-align: center;
            margin-bottom: 12px;
        }
        
        .success-message {
            text-align: center;
        }
        
        .success-message h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            color: #1A1A1A;
            margin-bottom: 4px;
        }
        
        .success-message p {
            color: #8A7A6A;
            font-size: 0.85rem;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .auth-container {
                flex-direction: column;
                min-height: auto;
            }
            
            .auth-hero {
                min-height: 200px;
                padding: 24px;
            }
            
            .auth-hero-bg {
                opacity: 0.4;
            }
            
            .auth-hero-content {
                padding: 0;
                max-width: 100%;
            }
            
            .auth-hero-logo {
                font-size: 2rem;
            }
            
            .auth-hero-quote {
                font-size: 1.1rem;
            }
            
            .auth-form-wrapper {
                padding: 32px 20px;
                min-height: auto;
            }
            
            .auth-form-card {
                max-width: 100%;
            }
            
            .code-input-group input {
                width: 40px;
                height: 48px;
                font-size: 1.2rem;
            }
        }
        
        @media (max-width: 480px) {
            .auth-hero {
                min-height: 160px;
                padding: 16px;
            }
            
            .auth-hero-logo {
                font-size: 1.6rem;
            }
            
            .auth-hero-quote {
                font-size: 0.9rem;
            }
            
            .auth-hero-sub {
                font-size: 0.7rem;
            }
            
            .auth-form-wrapper {
                padding: 24px 16px;
            }
            
            .auth-form-header h1 {
                font-size: 1.3rem;
            }
            
            .code-input-group input {
                width: 36px;
                height: 42px;
                font-size: 1rem;
            }
            
            .code-input-group {
                gap: 6px;
            }
        }
    </style>
</head>
<body>

<div class="auth-container">
    
    <!-- ─── LEFT: SAREE BACKGROUND ─── -->
    <div class="auth-hero">
        <img src="<?= asset("hero-banner.jpg") ?>" alt="Premium saree collection" class="auth-hero-bg" loading="lazy">
        <div class="auth-hero-overlay"></div>
        <div class="auth-hero-content">
            <span class="auth-hero-logo">VASTRA<sup>™</sup></span>
            <p class="auth-hero-quote">"Draped in heritage,<br>styled for the moment."</p>
            <p class="auth-hero-sub">India's premium saree rental platform. Experience luxury without the price tag.</p>
        </div>
    </div>
    
    <!-- ─── RIGHT: FORM ─── -->
    <div class="auth-form-wrapper">
        <div class="auth-form-card">
            
            <!-- Back Link -->
            <a href="login.php" class="back-link">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                Back to Login
            </a>
            
            <!-- Header -->
            <div class="auth-form-header">
                <span class="icon">
                    <?php if ($step === 'success'): ?>🎉<?php else: ?>🔐<?php endif; ?>
                </span>
                <span class="brand">VASTRA<sup>™</sup></span>
                <h1>
                    <?php if ($step === 'request'): ?>Forgot Password<?php endif; ?>
                    <?php if ($step === 'verify'): ?>Verify Code<?php endif; ?>
                    <?php if ($step === 'reset'): ?>Reset Password<?php endif; ?>
                    <?php if ($step === 'success'): ?>Password Reset!<?php endif; ?>
                </h1>
                <p>
                    <?php if ($step === 'request'): ?>Enter your email and we'll send you a verification code.<?php endif; ?>
                    <?php if ($step === 'verify'): ?>Enter the 6-digit code sent to your email.<?php endif; ?>
                    <?php if ($step === 'reset'): ?>Create a new password for your account.<?php endif; ?>
                    <?php if ($step === 'success'): ?>Your password has been reset successfully.<?php endif; ?>
                </p>
            </div>
            
            <!-- ── STEP 1: REQUEST ── -->
            <?php if ($step === 'request'): ?>
                
                <?php if ($error): ?>
                    <div class="alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="request">
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" 
                               placeholder="you@example.com" 
                               value="<?= htmlspecialchars($email) ?>" 
                               required autofocus>
                        <div class="field-msg" id="email-msg"></div>
                    </div>
                    
                    <button type="submit" class="btn-submit">Send Verification Code →</button>
                </form>
                
                <div style="text-align:center; font-size:0.75rem; color:#B0947A;">
                    <p>We'll send a 6-digit code to your email.</p>
                </div>
                
            <?php endif; ?>
            
            <!-- ── STEP 2: VERIFY ── -->
            <?php if ($step === 'verify'): ?>
                
                <?php if ($error): ?>
                    <div class="alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <form method="POST" id="verifyForm">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="verify">
                    
                    <div class="form-group">
                        <label for="code">Verification Code</label>
                        <div class="code-input-group">
                            <input type="text" id="code1" name="code[]" maxlength="1" autofocus required>
                            <input type="text" id="code2" name="code[]" maxlength="1" required>
                            <input type="text" id="code3" name="code[]" maxlength="1" required>
                            <input type="text" id="code4" name="code[]" maxlength="1" required>
                            <input type="text" id="code5" name="code[]" maxlength="1" required>
                            <input type="text" id="code6" name="code[]" maxlength="1" required>
                        </div>
                        <div class="field-msg" id="code-msg"></div>
                        <div class="hint">Enter the 6-digit code from your email</div>
                    </div>
                    
                    <button type="submit" class="btn-submit">Verify Code →</button>
                </form>
                
                <div class="resend-section">
                    <p class="timer">Didn't receive the code? <strong id="resendTimer">60</strong>s</p>
                    <form method="POST" id="resendForm">
                        <?php csrfField(); ?>
                        <input type="hidden" name="action" value="resend">
                        <button type="submit" class="resend-btn" id="resendBtn" disabled>Resend Code</button>
                    </form>
                </div>
                
            <?php endif; ?>
            
            <!-- ── STEP 3: RESET ── -->
            <?php if ($step === 'reset'): ?>
                
                <?php if ($error): ?>
                    <div class="alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="reset">
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" 
                               placeholder="Minimum 8 characters" required>
                        <div class="field-msg" id="new_password-msg"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               placeholder="Re-enter your password" required>
                        <div class="field-msg" id="confirm_password-msg"></div>
                    </div>
                    
                    <button type="submit" class="btn-submit">Reset Password →</button>
                </form>
                
            <?php endif; ?>
            
            <!-- ── STEP 4: SUCCESS ── -->
            <?php if ($step === 'success'): ?>
                
                <div class="success-message">
                    <span class="success-icon">✅</span>
                    <h2>Password Reset Complete!</h2>
                    <p>Your password has been successfully reset. You can now login with your new password.</p>
                    <a href="login.php" class="btn-submit" style="display:block; text-align:center; text-decoration:none;">
                        Login Now →
                    </a>
                </div>
                
            <?php endif; ?>
            
        </div>
    </div>
    
</div>

<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
<script>
// ── Code Input Auto-Advance ──
document.querySelectorAll('.code-input-group input').forEach((input, index, inputs) => {
    input.addEventListener('input', function() {
        if (this.value.length === 1 && index < inputs.length - 1) {
            inputs[index + 1].focus();
        }
    });
    
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && this.value.length === 0 && index > 0) {
            inputs[index - 1].focus();
        }
    });
    
    input.addEventListener('paste', function(e) {
        e.preventDefault();
        const paste = (e.clipboardData || window.clipboardData).getData('text');
        const digits = paste.replace(/\D/g, '').slice(0, inputs.length);
        digits.split('').forEach((digit, i) => {
            if (inputs[i]) inputs[i].value = digit;
        });
        const nextIndex = Math.min(digits.length, inputs.length - 1);
        inputs[nextIndex].focus();
    });
});

// ── Resend Timer ──
<?php if ($step === 'verify'): ?>
let timer = 60;
const timerEl = document.getElementById('resendTimer');
const resendBtn = document.getElementById('resendBtn');

const countdown = setInterval(() => {
    timer--;
    if (timerEl) timerEl.textContent = timer;
    if (timer <= 0) {
        clearInterval(countdown);
        if (resendBtn) {
            resendBtn.disabled = false;
            resendBtn.textContent = 'Resend Code';
        }
        if (timerEl) timerEl.textContent = 'now';
    }
}, 1000);
<?php endif; ?>

// ── Form Validation ──
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const password = document.getElementById('new_password');
        const confirm = document.getElementById('confirm_password');
        
        if (password && confirm) {
            if (password.value.length < 8) {
                e.preventDefault();
                document.getElementById('new_password-msg').textContent = 'Password must be at least 8 characters.';
                password.focus();
                return;
            }
            if (password.value !== confirm.value) {
                e.preventDefault();
                document.getElementById('confirm_password-msg').textContent = 'Passwords do not match.';
                confirm.focus();
                return;
            }
        }
    });
});
</script>
</body>
</html>