<?php
/**
 * ONE-TIME SETUP — Create the first admin account.
 *
 * registration (register.php) always creates role='user', and there was no
 * other way to get an admin account into a fresh database. Run this once,
 * then delete this file (or it will refuse to run again automatically
 * once an admin already exists).
 *
 *   1. Open http://localhost/vastra/setup-admin.php in your browser
 *   2. Fill in name / email / phone / password
 *   3. Submit -> creates a user with role='admin'
 *   4. Log in at /vastra/login.php
 *   5. Delete this file (recommended before submitting/deploying)
 */

require_once 'config/db.php';
require_once 'config/app.php';

// Refuse to run if an admin already exists — prevents this page from being
// used to create extra admin accounts after initial setup.
$existingAdmin = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

$error = '';
$success = '';

if ((int)$existingAdmin > 0) {
    $error = 'An admin account already exists. For security, this setup page will not create another one. Delete setup-admin.php, or create additional admins from the Admin → Users panel instead.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $phone === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'That email is already registered. Use a different email, or promote the existing account to admin from the database.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'admin')"
            );
            $stmt->execute([$name, $email, $phone, $hashed]);
            $success = 'Admin account created! You can now log in at login.php. Please delete setup-admin.php now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>VASTRA — First-time Admin Setup</title>
<meta name="robots" content="noindex, nofollow">
<style>
    body { font-family: -apple-system, Segoe UI, sans-serif; background:#FAF7F2; color:#3E1F1F; max-width:480px; margin:60px auto; padding:0 20px; }
    .card { background:#fff; border:1px solid #E8DFD3; border-radius:12px; padding:32px; }
    h1 { font-size:1.4rem; margin-top:0; }
    .warn { background:#FFFBEB; border:1px solid #FDE68A; color:#92400E; padding:12px 16px; border-radius:8px; font-size:0.9rem; margin-bottom:20px; }
    .error { background:#FEF2F2; border:1px solid #FCA5A5; color:#991B1B; padding:12px 16px; border-radius:8px; margin-bottom:20px; }
    .success { background:#F0FDF4; border:1px solid #86EFAC; color:#166534; padding:12px 16px; border-radius:8px; margin-bottom:20px; }
    label { display:block; font-size:0.85rem; font-weight:600; margin:14px 0 6px; }
    input { width:100%; padding:10px 12px; border:1px solid #D6CCBF; border-radius:8px; box-sizing:border-box; font-size:1rem; }
    button { margin-top:20px; width:100%; padding:12px; background:#3E1F1F; color:#fff; border:none; border-radius:8px; font-size:1rem; cursor:pointer; }
    button:hover { background:#5a2f2f; }
    a { color:#8B4513; }
</style>
</head>
<body>
<div class="card">
    <h1>🛠️ First-time Admin Setup</h1>
    <p class="warn">⚠️ This page creates the very first admin account. Delete this file after use — do not leave it on a live/submitted server.</p>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($success): ?>
        <p class="success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
        <p><a href="login.php">Go to Login →</a></p>
    <?php endif; ?>

    <?php if (!$success && (int)$existingAdmin === 0): ?>
    <form method="POST">
        <label for="name">Full name</label>
        <input type="text" id="name" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <label for="password">Password (min 8 characters)</label>
        <input type="password" id="password" name="password" required minlength="8">

        <button type="submit">Create Admin Account</button>
    </form>
    <?php endif; ?>
</div>
</body>
</html>
