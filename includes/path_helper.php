<?php
/**
 * Path helpers — build absolute URLs from SITE_URL (config/app.php) instead
 * of hardcoding /vastra/ everywhere. Change SITE_URL once and every link,
 * redirect, and form action follows automatically.
 *
 * Note: uses rtrim/ltrim on both sides so it works whether or not SITE_URL
 * has a trailing slash (config/app.php currently has none).
 */

if (!function_exists('url')) {
    function url(string $path = ''): string {
        return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path = ''): string {
        return rtrim(SITE_URL, '/') . '/assets/' . ltrim($path, '/');
    }
}
