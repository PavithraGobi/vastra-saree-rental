<?php
/**
 * Remember Me Functionality
 * Handles persistent login sessions
 */

function setRememberMeCookie($user_id) {
    $token = bin2hex(random_bytes(32));
    $expires = time() + (86400 * 30); // 30 days
    
    // Store token in database
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO user_tokens (user_id, token, expires_at) 
        VALUES (?, ?, FROM_UNIXTIME(?))
        ON DUPLICATE KEY UPDATE 
            token = VALUES(token), 
            expires_at = VALUES(expires_at)
    ");
    $stmt->execute([$user_id, $token, $expires]);
    
    // Set cookie
    setcookie('remember_token', $token, $expires, '/', '', false, true);
}

function checkRememberMe() {
    if (!isset($_COOKIE['remember_token'])) {
        return false;
    }
    
    global $pdo;
    $token = $_COOKIE['remember_token'];
    
    $stmt = $pdo->prepare("
        SELECT user_id, expires_at 
        FROM user_tokens 
        WHERE token = ? AND expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $tokenData = $stmt->fetch();
    
    if ($tokenData) {
        // Refresh token
        setRememberMeCookie($tokenData['user_id']);
        return (int)$tokenData['user_id'];
    }
    
    // Clear invalid cookie
    setcookie('remember_token', '', time() - 3600, '/');
    return false;
}

function clearRememberMe($user_id = null) {
    global $pdo;
    
    if ($user_id) {
        $stmt = $pdo->prepare("DELETE FROM user_tokens WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }
    
    // Clear cookie
    setcookie('remember_token', '', time() - 3600, '/');
}