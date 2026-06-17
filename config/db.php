<?php
// /vastra/config/db.php

// Load variables from settings.env if it exists (simple loader, no Composer needed).
// This keeps real credentials OUT of code that gets committed to git.
$envPath = __DIR__ . '/../settings.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue; // skip blanks/comments
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: ''); // ⚠️ set a real DB_PASS in .env before going live
define('DB_NAME', getenv('DB_NAME') ?: 'vastra_db');

// Keep APP_DEBUG=true only on localhost. Set APP_DEBUG=false in .env on the live server
// so raw PDO exception messages (which can reveal table/column names) never reach visitors.
define('APP_DEBUG', getenv('APP_DEBUG') === 'true');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('DB Connection failed: ' . $e->getMessage());
    $errorMsg = APP_DEBUG ? $e->getMessage() : 'Something went wrong. Please try again later.';
    die(json_encode(['error' => $errorMsg]));
}
?>