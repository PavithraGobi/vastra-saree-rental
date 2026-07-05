<?php
// /vastra/includes/csrf.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate or retrieve CSRF token
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output CSRF hidden input field
 */
function csrfField(): void {
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify CSRF token from POST request - dies on failure
 */
function csrfVerify(): void {
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';

    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        die('Invalid request. Please refresh the page and try again.');
    }
}

/**
 * Verify CSRF token - returns true/false (for custom handling)
 */
function verifyCsrfToken($token): bool {
    $expected = $_SESSION['csrf_token'] ?? '';
    if ($token === '' || $expected === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

/**
 * Verify CSRF token from GET request - dies on failure
 */
function csrfVerifyGet(): void {
    $submitted = $_GET['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';

    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        die('Invalid request. Please refresh the page and try again.');
    }
}

/**
 * Verify CSRF token from AJAX header - dies on failure
 */
function csrfVerifyAjax(): void {
    $submitted = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';

    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        header('Content-Type: application/json');
        die(json_encode(['success' => false, 'message' => 'Invalid CSRF token. Please refresh the page.']));
    }
}

/**
 * Get CSRF token as query string parameter
 */
function csrfTokenQS(): string {
    return 'csrf_token=' . urlencode(csrfToken());
}

/**
 * Alias for csrfTokenQS()
 */
function csrfQueryParam(): string {
    return csrfTokenQS();
}

/**
 * Output CSRF token as JavaScript variable
 */
function csrfScriptVar(): void {
    echo '<script>window.CSRF_TOKEN=' . json_encode(csrfToken(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>';
}

/**
 * Get CSRF token for AJAX (returns as string)
 */
function csrfAjaxToken(): string {
    return csrfToken();
}

/**
 * Regenerate CSRF token (use after login, password change, etc.)
 */
function csrfRegenerate(): string {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
?>