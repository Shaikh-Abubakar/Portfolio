<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';

// Already logged in? Skip straight to the dashboard.
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrDie();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $admin = verifyAdminLogin($pdo, $username, $password);

    if ($admin !== null) {
        // Regenerate the session id on login to prevent session fixation.
        session_regenerate_id(true);
        $_SESSION['admin_id']       = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];

        header('Location: ' . BASE_URL . '/admin/index.php');
        exit;
    }

    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — PortfolioForge</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
</head>
<body class="admin-auth-body">
    <main class="admin-auth">
        <div class="admin-auth__card">
            <p class="hero__kicker">PortfolioForge</p>
            <h1 class="admin-auth__title">Admin Login</h1>

            <?php if ($error !== null): ?>
                <div class="alert alert--error" role="alert"><?= h($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/admin/login.php" class="admin-auth__form"><?= csrfField() ?>
                <div class="form-field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" autocomplete="username" required autofocus>
                </div>
                <div class="form-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn--primary admin-auth__submit">Log in</button>
            </form>

            <a href="<?= BASE_URL ?>/" class="admin-auth__back">&larr; Back to site</a>
        </div>
    </main>
</body>
</html>
