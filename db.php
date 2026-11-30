<?php
declare(strict_types=1);

/**
 * Base URL path this app is deployed under.
 *
 * If your site lives at yourdomain.com/portfolio/, set this to
 * '/portfolio'. If it lives at the domain root, set it to '' (empty
 * string). Every link and asset path in the templates uses this
 * constant instead of a hardcoded '/', so moving folders later only
 * requires changing this one line.
 *
 * NOTE: uploaded project images are saved in the database WITH this
 * prefix. If you ever change it, update projects.image_path to match.
 */
define('BASE_URL', '/portfolio website');

/**
 * Database connection (unchanged settings).
 */
$DB_HOST = 'localhost';
$DB_NAME = 'portfolio';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // use real prepared statements
        ]
    );
} catch (PDOException $e) {
    // Always log the real reason; only show it to someone on this machine.
    // Visitors on the live site get a generic message, so credentials and
    // server details never leak.
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);

    $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    die($isLocal
        ? 'Database error: ' . $e->getMessage()
        : 'Something went wrong. Please try again later.');
}
