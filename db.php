<?php
declare(strict_types=1);

/**
 * Database and deployment configuration.
 *
 * Environment variables take priority. For a local XAMPP/WAMP setup,
 * copy config.local.example.php to config.local.php and edit that file.
 * BASE_URL must match the folder where the app is mounted. Keep it unchanged
 * when using the included database because image_path values store this prefix.
 */
$localConfigPath = __DIR__ . '/config.local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
if (!is_array($localConfig)) {
    $localConfig = [];
}

$configValue = static function (string $environmentName, string $configKey, string $default) use ($localConfig): string {
    $environmentValue = getenv($environmentName);
    if ($environmentValue !== false) {
        return (string) $environmentValue;
    }
    return (string) ($localConfig[$configKey] ?? $default);
};

$baseUrl = $configValue('PORTFOLIO_BASE_URL', 'base_url', 'auto');
if ($baseUrl === 'auto') {
    // Work out the folder the site is mounted in from the filesystem, so the
    // CSS, JS and links work whatever the folder is called (or at the domain root).
    $baseUrl = '';
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(__DIR__);
    if ($docRoot !== false && $appRoot !== false && strpos($appRoot, $docRoot) === 0) {
        $relative = trim(str_replace('\\', '/', substr($appRoot, strlen($docRoot))), '/');
        if ($relative !== '') {
            $baseUrl = '/' . implode('/', array_map('rawurlencode', explode('/', $relative)));
        }
    }
}
$baseUrl = rtrim($baseUrl, '/');
define('BASE_URL', $baseUrl);

// Public-facing identity. Override in config.local.php or with SITE_* environment variables.
define('SITE_NAME', $configValue('SITE_NAME', 'site_name', 'PortfolioForge'));
define('SITE_OWNER', $configValue('SITE_OWNER', 'owner_name', ''));
define('SITE_TAGLINE', $configValue('SITE_TAGLINE', 'tagline', 'A living collection of projects, tools I work with, and the small details that turn a working idea into something people enjoy using.'));
define('SITE_GITHUB_URL', $configValue('SITE_GITHUB_URL', 'github_url', ''));
define('SITE_LINKEDIN_URL', $configValue('SITE_LINKEDIN_URL', 'linkedin_url', ''));
define('SITE_EMAIL', $configValue('SITE_EMAIL', 'email', ''));

$DB_HOST = $configValue('DB_HOST', 'db_host', 'localhost');
$DB_PORT = $configValue('DB_PORT', 'db_port', '3306');
$DB_NAME = $configValue('DB_NAME', 'db_name', 'portfolio');
$DB_USER = $configValue('DB_USER', 'db_user', 'root');
$DB_PASS = $configValue('DB_PASS', 'db_pass', '');

// Basic browser hardening shared by public and admin PHP routes.
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Keep MySQL's NOW() and PHP's clock on the same offset so "5 minutes ago",
    // the contact rate limiter and trending decay never drift when the two
    // servers are configured with different time zones (common on XAMPP).
    $pdo->exec("SET time_zone = '" . (new DateTime('now'))->format('P') . "'");
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);

    $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    die($isLocal
        ? 'Database connection failed. Check your database settings and confirm that MySQL is running.'
        : 'Something went wrong. Please try again later.');
}
