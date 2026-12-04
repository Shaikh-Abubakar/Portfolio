<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';

require_once __DIR__ . '/../session.php';

// Locked down: the original file let ANYONE reset the admin password.
// It now only works before the first admin account exists, unless an
// already-authenticated admin explicitly opens it to rotate credentials.
$adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
if ($adminCount > 0 && empty($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Admin setup is locked because an admin account already exists. Log in first to change the password.');
}

$message = null;
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrDie();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $message = 'Username and password are both required.';
    } elseif (mb_strlen($password) < 8) {
        $message = 'Password must be at least 8 characters.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Update the seeded 'admin' row if it exists, otherwise insert a new one.
        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = :username LIMIT 1");
        $stmt->bindValue(':username', $username, PDO::PARAM_STR);
        $stmt->execute();
        $existing = $stmt->fetch();

        if ($existing) {
            $update = $pdo->prepare("UPDATE admin_users SET password_hash = :hash WHERE id = :id");
            $update->bindValue(':hash', $hash, PDO::PARAM_STR);
            $update->bindValue(':id', $existing['id'], PDO::PARAM_INT);
            $update->execute();
        } else {
            $insert = $pdo->prepare("INSERT INTO admin_users (username, password_hash, created_at) VALUES (:username, :hash, NOW())");
            $insert->bindValue(':username', $username, PDO::PARAM_STR);
            $insert->bindValue(':hash', $hash, PDO::PARAM_STR);
            $insert->execute();
        }

        $success = true;
        $message = 'Admin account saved. DELETE THIS FILE NOW, then log in at /admin/login.php.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>One-time admin setup</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css?v=aurora-20261204">
</head>
<body class="admin-auth-body">
    <div class="bg-blobs" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
    <main class="admin-auth">
        <div class="admin-auth__card">
            <div class="alert alert--warning" role="alert">
                <strong>Temporary setup script.</strong> Delete this file immediately after use —
                leaving it live lets anyone reset your admin password.
            </div>
            <h1 class="admin-auth__title">Create / reset admin account</h1>

            <?php if ($message !== null): ?>
                <div class="alert <?= $success ? 'alert--success' : 'alert--error' ?>" role="alert">
                    <?= h($message) ?>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
                <form method="post" action="<?= BASE_URL ?>/admin/create_admin.php" class="admin-auth__form"><?= csrfField() ?>
                    <div class="form-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="admin" required>
                    </div>
                    <div class="form-field">
                        <label for="password">Password <span class="form-field__hint">(min 8 characters)</span></label>
                        <input type="password" id="password" name="password" required minlength="8">
                    </div>
                    <button type="submit" class="btn btn--primary admin-auth__submit">Save admin account</button>
                </form>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
