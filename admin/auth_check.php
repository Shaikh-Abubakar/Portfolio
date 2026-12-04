<?php
declare(strict_types=1);

/**
 * Must be required by EVERY admin-only page, after db.php/functions.php
 * are loaded. This protects the route itself (not just the nav links) —
 * visiting an admin URL directly without going through login.php will
 * redirect here regardless of how the page was reached.
 */
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../session.php';
}

if (empty($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/admin/login.php');
    exit;
}
