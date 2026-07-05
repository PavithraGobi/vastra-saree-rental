<?php
// ─── START SESSION BEFORE ANY OUTPUT ───
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
require_once 'includes/rate_limit.php';
require_once 'includes/remember.php';
requireGuest();

// ─── PROCESS LOGIN ───
$error = '';
$info_message = '';

// Check for login-required redirect
if (!empty($_GET['redirect']) && $_GET['redirect'] === 'required') {
    $info_message = 'Please log in to continue.';
} elseif (!empty($_GET['redirect']) && $_GET['redirect'] === 'session') {
    $info_message = 'Your session has expired. Please log in again.';
}

// Check if we have stored return URL from session
$return_url = $_SESSION['return_url'] ?? '';
unset($_SESSION['return_url']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email      = trim($_POST['email'] ?? '');
        $password   = $_POST['password'] ?? '';
        $rememberMe = !empty($_POST['remember_me']);
        
        if (empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            $limiter = new RateLimiter($pdo);
            try {
                $limiter->check($email);
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
            
            if (empty($error)) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    csrfRegenerate();
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name']    = $user['name'];
                    $_SESSION['role']    = $user['role'];
                    $_SESSION['phone']   = $user['phone'] ?? '';
                    
                    $limiter->clear($email);
                    
                    if ($rememberMe) {
                        issueRememberToken($pdo, (int)$user['id']);
                    }
                    
                    if (!empty($return_url)) {
                        header('Location: ' . $return_url);
                    } elseif ($user['role'] === 'admin') {
                        header('Location: ' . url('admin/dashboard.php'));
                    } else {
                        header('Location: ' . url('index.php'));
                    }
                    exit;
                } else {
                    $limiter->recordFailed($email);
                    $error = 'Invalid email or password.';
                }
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
    <title>Login — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <link rel="stylesheet" href="<?= url('css/auth.css') ?>">
</head>
<body>

<div class="auth-container">
    
    <!-- ─── LEFT: HERO ─── -->
    <div class="auth-hero">
        <img src="<?= asset("hero-banner.jpg") ?>" alt="Premium saree collection" class="auth-hero-bg" loading="lazy">
        <div class="auth-hero-overlay"></div>
        <div class="auth-hero-content">
            <span class="auth-hero-logo">VASTRA<sup>™</sup></span>
            <p class="auth-hero-quote">"Draped in heritage,<br>styled for the moment."</p>
            <div class="auth-hero-mark"><span></span></div>
        </div>
    </div>
    
    <!-- ─── RIGHT: LOGIN FORM ─── -->
    <div class="auth-form-wrapper">
        <div class="auth-form-card">
            
            <!-- Header -->
            <div class="auth-form-header">
                <span class="brand">VASTRA<sup>™</sup></span>
                <h1>Welcome Back</h1>
                <p>Login to your account</p>
            </div>
            
            <!-- Tabs -->
            <div class="auth-tabs">
                <a href="login.php" class="auth-tab active">Login</a>
                <a href="register.php" class="auth-tab">Register</a>
            </div>
            
            <?php if ($info_message): ?>
                <div class="alert-info">
                    <span class="alert-icon">⟡</span>
                    <?= htmlspecialchars($info_message) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if (!empty($_GET['reset']) && $_GET['reset'] === 'success'): ?>
                <div class="alert-success">Your password has been reset. Please login with your new password.</div>
            <?php endif; ?>
            
            <?php if (!empty($_GET['registered']) && $_GET['registered'] === 'success'): ?>
                <div class="alert-success">Account created successfully! Please login.</div>
            <?php endif; ?>
            
            <!-- Form -->
            <form method="POST" novalidate>
                <?php csrfField(); ?>
                <?php if (!empty($return_url)): ?>
                    <input type="hidden" name="return_url" value="<?= htmlspecialchars($return_url) ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email"
                           placeholder="you@example.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           required>
                    <div class="field-msg" id="email-msg"></div>
                </div>
                
                <div class="form-group password-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           placeholder="Your password" required>
                    <button type="button" class="password-toggle" 
                            onclick="togglePassword('password', this)" 
                            aria-label="Show password">
                        <svg class="eye-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg class="eye-closed" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                    </button>
                    <div class="field-msg" id="password-msg"></div>
                </div>
                
                <div class="form-row">
                    <label class="form-check">
                        <input type="checkbox" name="remember_me" value="1">
                        <span>Remember me</span>
                    </label>
                    <a href="forgot-password.php" class="form-link">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn-submit">Sign In →</button>
            </form>
            
            <!-- Footer -->
            <div class="form-footer">
                Don't have an account?
                <a href="register.php">Register here</a>
            </div>
            
        </div>
    </div>
    
</div>

<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
<script>
function togglePassword(fieldId, btn) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    
    const isShowing = field.type === 'text';
    
    if (isShowing) {
        field.type = 'password';
        btn.classList.remove('showing');
        btn.setAttribute('aria-label', 'Show password');
    } else {
        field.type = 'text';
        btn.classList.add('showing');
        btn.setAttribute('aria-label', 'Hide password');
    }
}
</script>
</body>
</html>