<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
require_once 'includes/rate_limit.php';
requireGuest();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
</head>
<body>

<div class="auth-page">
    <div class="auth-card">

        <div class="auth-logo">
            <span class="logo-text">VASTRA<sup>™</sup></span>
            <h1>Welcome Back</h1>
            <p>Login to your account</p>
        </div>

        <div class="auth-tabs">
            <a href="login.php" class="auth-tab active">Login</a>
            <a href="register.php" class="auth-tab">Register</a>
        </div>

        <?php
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrfVerify(); // dies with 403 if token missing/invalid — must run before reading $_POST

            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($email) || empty($password)) {
                $error = 'Please fill in all fields.';
            } else {
                // ─── FIX: Rate limiting ───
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
                        // ─── FIX: Session regeneration ───
                        session_regenerate_id(true);
                        
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['name']    = $user['name'];
                        $_SESSION['role']    = $user['role'];
                        $_SESSION['phone']   = $user['phone'] ?? '';

                        // Clear failed attempts
                        $limiter->clear($email);

                        if ($user['role'] === 'admin') {
                            header('Location: /vastra/admin/dashboard.php');
                        } else {
                            header('Location: /vastra/index.php');
                        }
                        exit;
                    } else {
                        // Record failed attempt
                        $limiter->recordFailed($email);
                        $error = 'Invalid email or password.';
                    }
                }
            }
        }
        ?>

        <?php if ($error): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <?php csrfField(); ?>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       placeholder="you@example.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                <div class="field-msg" id="email-msg"></div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Your password">
                <div class="field-msg" id="password-msg"></div>
            </div>

            <button type="submit" class="auth-submit">Login &rarr;</button>
        </form>

        <div class="auth-footer-note">
            Don't have an account?
            <a href="register.php">Register here</a>
        </div>

    </div>
</div>

<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
</body>
</html>