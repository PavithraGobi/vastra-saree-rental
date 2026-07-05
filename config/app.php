<?php
/**
 * SITE_URL is auto-detected from the current request instead of being
 * hardcoded — this is what makes the project portable: rename the project
 * folder, move it to a different XAMPP port, or deploy it to a real host,
 * and every url()/asset() call (see includes/path_helper.php) still
 * resolves correctly with zero manual edits here.
 *
 * Detection logic:
 *   - scheme: https if HTTPS is on, else http
 *   - host:   $_SERVER['HTTP_HOST'] (includes port if non-standard, e.g. localhost:8080)
 *   - base path: derived from this file's own location relative to the
 *     document root, so it works whether the project folder is named
 *     "vastra", "vastra2", or anything else.
 *
 * A manual override is still supported via the SITE_URL environment
 * variable (e.g. for a fixed production domain) — set it and detection is
 * skipped entirely.
 */
function detectSiteUrl(): string {
    $envOverride = getenv('SITE_URL');
    if ($envOverride) {
        return rtrim($envOverride, '/');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Base path: this file lives at <project_root>/config/app.php, so the
    // project root is one level up from this file's directory. Compare
    // that against the document root to get the URL base path — this is
    // what correctly produces "/vastra" today and "/whatever-you-rename-it-to"
    // tomorrow, with no edit needed here.
    $projectRoot = realpath(__DIR__ . '/..');
    $docRoot     = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $basePath    = '';
    if ($docRoot && $projectRoot && str_starts_with($projectRoot, $docRoot)) {
        $basePath = str_replace('\\', '/', substr($projectRoot, strlen($docRoot)));
    }

    return $scheme . '://' . $host . $basePath;
}

define('SITE_NAME', 'VASTRA');
define('SITE_URL', detectSiteUrl());
define('SUPPORT_PHONE_DISPLAY', '+91 90000 00000');
define('SUPPORT_EMAIL', 'support@vastra.example');
define('ADMIN_WHATSAPP_NUMBER', '919000000000');

/**
 * APP_DEBUG controls whether raw PHP errors/warnings/stack traces are
 * printed to the browser. Defaults to true for local XAMPP development —
 * the same env-var override pattern as SITE_URL above lets you flip this
 * off for a live demo/viva or a real deployment without touching code:
 *
 *   Windows (PowerShell), before starting Apache/testing:
 *     $env:APP_DEBUG="false"
 *
 * When false: errors are still logged (error_log() calls throughout the
 * codebase keep working), they just aren't echoed to the page — so a
 * visitor or examiner never sees a raw file path or stack trace, but you
 * can still find out what went wrong via XAMPP's error log.
 */
if (!defined('APP_DEBUG')) {
    $appDebugEnv = getenv('APP_DEBUG');
    define('APP_DEBUG', $appDebugEnv === false ? true : filter_var($appDebugEnv, FILTER_VALIDATE_BOOLEAN));
}

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);       // still log everything internally
    ini_set('display_errors', '0'); // but never print it to the page
    ini_set('log_errors', '1');
}

require_once __DIR__ . '/../includes/path_helper.php';
require_once __DIR__ . '/../includes/mailer.php';