<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../db.php';

$_SESSION = [];
session_destroy();

header('Location: ' . BASE_URL . '/admin/login.php');
exit;
