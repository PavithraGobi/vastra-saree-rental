<?php
// ─── START SESSION BEFORE ANY OUTPUT ───
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
require_once 'includes/validation.php';
requireGuest();

// ─── PROCESS REGISTRATION ───
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm'] ?? '';
        $terms    = isset($_POST['terms']);

        if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($name) > 100) {
            $error = 'Name is too long.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (!$terms) {
            $error = 'Please agree to the Terms & Conditions.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $error = 'This email is already registered.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, phone, password, role)
                     VALUES (?, ?, ?, ?, 'user')"
                );
                $stmt->execute([$name, $email, $phone, $hashed]);
                
                $success = 'Account created successfully!';
                header('Location: ' . url('login.php?registered=success'));
                exit;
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
    <title>Register — VASTRA™</title>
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
    
    <!-- ─── RIGHT: REGISTER FORM ─── -->
    <div class="auth-form-wrapper">
        <div class="auth-form-card is-wide">
            
            <!-- Header -->
            <div class="auth-form-header">
                <span class="brand">VASTRA<sup>™</sup></span>
                <h1>Create Account</h1>
                <p>Join the VASTRA™ family</p>
            </div>
            
            <!-- Tabs -->
            <div class="auth-tabs">
                <a href="login.php" class="auth-tab">Login</a>
                <a href="register.php" class="auth-tab active">Register</a>
            </div>
            
            <?php if ($error): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success && !isset($_GET['registered'])): ?>
                <div class="alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['registered']) && $_GET['registered'] === 'success'): ?>
                <div class="alert-success">Account created successfully! Please login.</div>
            <?php endif; ?>
            
            <!-- Form -->
            <form id="registerForm" method="POST" novalidate>
                <?php csrfField(); ?>
                
                <div class="form-group">
                    <label for="name">Full Name <span class="required">*</span></label>
                    <input type="text" id="name" name="name"
                           placeholder="Your full name"
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                           required autofocus>
                    <div class="field-msg" id="name-msg"></div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email"
                           placeholder="you@example.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           required>
                    <div class="field-msg" id="email-msg"></div>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone"
                           placeholder="10-digit mobile number"
                           value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                           pattern="[0-9]{10}">
                    <div class="field-msg" id="phone-msg"></div>
                </div>
                
                <div class="form-group password-field">
                    <label for="password">Password <span class="required">*</span></label>
                    <input type="password" id="password" name="password"
                           placeholder="Min 8 characters" required>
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
                    
                    <!-- Password Strength - Hidden by default, shows on input -->
                    <div class="password-strength-wrapper" id="passwordStrengthWrapper" style="display: none;">
                        <div class="password-strength">
                            <div class="bar" data-index="0"></div>
                            <div class="bar" data-index="1"></div>
                            <div class="bar" data-index="2"></div>
                            <div class="bar" data-index="3"></div>
                        </div>
                        <div class="password-strength-text" id="passwordStrengthText">Weak</div>
                    </div>
                </div>
                
                <div class="form-group password-field">
                    <label for="confirm">Confirm Password <span class="required">*</span></label>
                    <input type="password" id="confirm" name="confirm"
                           placeholder="Re-enter your password" required>
                    <button type="button" class="password-toggle" 
                            onclick="togglePassword('confirm', this)" 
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
                    <div class="field-msg" id="confirm-msg"></div>
                </div>
                
                <!-- Terms -->
                <div class="terms-group">
                    <label class="terms-check">
                        <input type="checkbox" name="terms" value="1" required>
                        <span>
                            I agree to the 
                            <a href="<?= url("terms.php") ?>" target="_blank">Terms &amp; Conditions</a>
                            and
                            <a href="<?= url("privacy-policy.php") ?>" target="_blank">Privacy Policy</a>
                        </span>
                    </label>
                    <div class="field-msg" id="terms-msg"></div>
                </div>
                
                <button type="submit" class="btn-submit">Create Account →</button>
            </form>
            
            <!-- Footer -->
            <div class="form-footer">
                Already have an account?
                <a href="login.php">Login here</a>
            </div>
            
        </div>
    </div>
    
</div>

<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
<script>
// ── PASSWORD TOGGLE ──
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

// ── PASSWORD STRENGTH ──
const passwordInput = document.getElementById('password');
const strengthWrapper = document.getElementById('passwordStrengthWrapper');

if (passwordInput && strengthWrapper) {
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        const bars = document.querySelectorAll('.password-strength .bar');
        const text = document.getElementById('passwordStrengthText');
        
        // Show strength indicator only when user types
        if (password.length > 0) {
            strengthWrapper.style.display = 'block';
            
            // Calculate strength
            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            if (/\d/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;
            
            const labels = ['Weak', 'Fair', 'Good', 'Strong'];
            const classes = ['weak', 'fair', 'good', 'strong'];
            
            bars.forEach((bar, index) => {
                bar.className = 'bar';
                if (index < strength) {
                    bar.classList.add(classes[strength - 1]);
                }
            });
            
            text.textContent = labels[strength - 1] || 'Weak';
            
            // Color based on strength
            if (strength <= 1) {
                text.style.color = '#C2B6A8';
            } else if (strength === 2) {
                text.style.color = '#C9A84C';
            } else {
                text.style.color = '#2C1215';
            }
        } else {
            strengthWrapper.style.display = 'none';
        }
    });
}

// ── FORM VALIDATION ──
document.getElementById('registerForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('password');
    const confirm = document.getElementById('confirm');
    const terms = document.querySelector('input[name="terms"]');
    let valid = true;
    
    // Reset messages
    document.getElementById('confirm-msg').textContent = '';
    document.getElementById('password-msg').textContent = '';
    document.getElementById('terms-msg').textContent = '';
    
    if (password.value !== confirm.value) {
        document.getElementById('confirm-msg').textContent = 'Passwords do not match';
        document.getElementById('confirm-msg').className = 'field-msg error';
        valid = false;
    }
    
    if (password.value.length < 8) {
        document.getElementById('password-msg').textContent = 'Password must be at least 8 characters';
        document.getElementById('password-msg').className = 'field-msg error';
        valid = false;
    }
    
    if (!terms.checked) {
        document.getElementById('terms-msg').textContent = 'Please agree to the Terms & Conditions';
        document.getElementById('terms-msg').className = 'field-msg error';
        valid = false;
    }
    
    if (!valid) e.preventDefault();
});
</script>
</body>
</html>