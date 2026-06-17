<?php
// /vastra/includes/csrf.php
// Drop this into any page that has a <form>. Works with PHP sessions.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Call this where you build the form (top of the PHP file is fine).
 * Generates a token once per session and reuses it.
 */
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Echo this inside every <form> you want protected:
 * <?php csrfField(); ?>
 */
function csrfField() {
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

/**
 * Call this at the very top of the form-handling code (before touching $_POST data).
 * Stops execution with a 403 if the token is missing or wrong.
 */
function csrfVerify() {
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';

    if (empty($submitted) || empty($expected) || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        die('Invalid request. Please refresh the page and try again.');
    }
}

/**
 * Same check as csrfVerify() but for token-protected links (GET requests),
 * e.g. delete links: <a href="?delete=5&csrf_token=...">
 * Use csrfTokenQS() below to build the link.
 */
function csrfVerifyGet() {
    $submitted = $_GET['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';

    if (empty($submitted) || empty($expected) || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        die('Invalid request. Please refresh the page and try again.');
    }
}

/**
 * Returns "csrf_token=xxxx" for appending to a link's query string.
 * Usage: <a href="?delete=5&<?= csrfTokenQS() ?>">Delete</a>
 */
function csrfTokenQS() {
    return 'csrf_token=' . urlencode(csrfToken());
}

/**
 * Alias of csrfTokenQS() — same output, kept for files that call this name.
 */
function csrfQueryParam() {
    return csrfTokenQS();
}