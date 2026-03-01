<?php
/**
 * VOCMS - Database configuration and PDO connection
 * Reads from .env when present; falls back to defaults for backward compatibility.
 * Uses prepared statements only; error mode: exceptions.
 */

declare(strict_types=1);

// Optional: load .env (no-op if env.php not loaded yet; bootstrap loads it first)
if (function_exists('env')) {
    $dbHost = env('DB_HOST', 'localhost');
    $dbName = env('DB_NAME', 'vocms');
    $dbUser = env('DB_USER', 'root');
    $dbPass = env('DB_PASS', '');
} else {
    $dbHost = getenv('DB_HOST') ?: 'localhost';
    $dbName = getenv('DB_NAME') ?: 'vocms';
    $dbUser = getenv('DB_USER') ?: 'root';
    $dbPass = getenv('DB_PASS') ?: '';
}

define('DB_HOST', $dbHost);
define('DB_NAME', $dbName);
define('DB_USER', $dbUser);
define('DB_PASS', $dbPass);
define('DB_CHARSET', 'utf8mb4');

/**
 * Get PDO instance (singleton-style for request lifecycle)
 */
function getDb(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}
