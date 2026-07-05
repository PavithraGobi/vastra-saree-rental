<?php
require_once __DIR__ . '/../config/app.php';

// ─── SESSION INITIALIZATION ───
if (session_status() === PHP_SESSION_NONE) {
    if (ini_get('session.use_strict_mode') !== '1') {
        ini_set('session.use_strict_mode', '1');
    }
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ─── CORE AUTH FUNCTIONS ───

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function refreshSessionUser(PDO $pdo): bool {
    if (!isLoggedIn()) {
        return false;
    }
    $stmt = $pdo->prepare("SELECT id, name, role, phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        return false;
    }
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['name']    = $user['name'];
    $_SESSION['role']    = $user['role'];
    $_SESSION['phone']   = $user['phone'] ?? '';
    return true;
}

/**
 * Check if the current request is AJAX/JSON
 */
function isAjaxRequest(): bool {
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    
    $is_json = isset($_SERVER['CONTENT_TYPE']) && 
               strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false;
    
    $accepts_json = isset($_SERVER['HTTP_ACCEPT']) && 
                    strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
    
    return $is_ajax || $is_json || $accepts_json;
}

/**
 * Require login - redirects to login page or returns JSON for AJAX
 */
function requireLogin(): void {
    global $pdo;
    
    // Check if user is logged in
    if (!isLoggedIn()) {
        // Store the return URL
        $current_url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        $_SESSION['return_url'] = $current_url;
        
        // Check if it's an AJAX/API request
        if (isAjaxRequest()) {
            // Return JSON response for AJAX requests
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'requires_login' => true,
                'message' => 'Please log in to continue.',
                'redirect' => url('login.php?redirect=required')
            ]);
            exit;
        }
        
        // Regular page redirect
        header('Location: ' . url('login.php?redirect=required'));
        exit;
    }
    
    // Refresh session user data
    if (isset($pdo) && !refreshSessionUser($pdo)) {
        // Session invalid - user was deleted
        $_SESSION = [];
        session_destroy();
        
        if (isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'requires_login' => true,
                'message' => 'Your session has expired. Please log in again.',
                'redirect' => url('login.php?redirect=session')
            ]);
            exit;
        }
        
        header('Location: ' . url('login.php?redirect=session'));
        exit;
    }
}

/**
 * Require admin role
 */
function requireAdmin(): void {
    global $pdo;
    
    if (!isLoggedIn()) {
        // Store return URL
        $_SESSION['return_url'] = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        header('Location: ' . url('login.php?redirect=required'));
        exit;
    }
    
    if (isset($pdo) && !refreshSessionUser($pdo)) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . url('login.php?redirect=session'));
        exit;
    }
    
    if (!isAdmin()) {
        header('Location: ' . url('index.php'));
        exit;
    }
}

/**
 * Require guest (not logged in)
 */
function requireGuest(): void {
    if (isLoggedIn()) {
        header('Location: ' . url('index.php'));
        exit;
    }
}

/**
 * Get current user ID
 */
function getCurrentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 */
function getCurrentUser(PDO $pdo): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    
    $stmt = $pdo->prepare("SELECT id, name, email, phone, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Get user by ID (for admin purposes)
 */
function getUserById(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare("SELECT id, name, email, phone, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/**
 * Update last active timestamp
 */
function updateUserActivity(PDO $pdo): void {
    if (!isLoggedIn()) {
        return;
    }
    
    $stmt = $pdo->prepare("UPDATE users SET last_active = NOW() WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
}

/**
 * Logout user
 */
function logoutUser(): void {
    $_SESSION = [];
    
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    session_destroy();
}

/**
 * Check if user has a specific permission
 */
function hasPermission(PDO $pdo, string $permission): bool {
    if (!isLoggedIn()) {
        return false;
    }
    
    // Admins have all permissions
    if (isAdmin()) {
        return true;
    }
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM user_permissions up
        JOIN permissions p ON up.permission_id = p.id
        WHERE up.user_id = ? AND p.name = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $permission]);
    return (bool)$stmt->fetchColumn();
}