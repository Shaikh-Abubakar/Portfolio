<?php
declare(strict_types=1);

require_once __DIR__ . '/../session.php';

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/auth_check.php';

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';

$recentMessages = getRecentContactMessages($pdo, 5);
$projectCounts  = countProjects($pdo);
$skillCount     = countSkills($pdo);
$newMessageCount = countNewMessages($pdo);
$githubStats    = getGithubCache($pdo);

require __DIR__ . '/admin_header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Dashboard</h1>
        <p>Welcome back, <?= h($_SESSION['admin_username']) ?>.</p>
    </div>
</div>

<div class="admin-stat-grid">
    <div class="admin-stat-card">
        <span class="admin-stat-card__value"><?= (int) $projectCounts['total'] ?></span>
        <span class="admin-stat-card__label">projects &middot; <?= (int) $projectCounts['published'] ?> published</span>
    </div>
    <div class="admin-stat-card">
        <span class="admin-stat-card__value"><?= (int) $skillCount ?></span>
        <span class="admin-stat-card__label">skills listed</span>
    </div>
    <div class="admin-stat-card">
        <span class="admin-stat-card__value"><?= $newMessageCount ?></span>
        <span class="admin-stat-card__label">new contact messages</span>
    </div>
</div>

<section class="admin-section">
    <div class="admin-section__head">
        <h2>Recent contact messages</h2>
    </div>
    <?php if (empty($recentMessages)): ?>
        <p class="empty-state">No new messages.</p>
    <?php else: ?>
        <ul class="admin-message-list">
            <?php foreach ($recentMessages as $msg): ?>
                <li class="admin-message-list__item">
                    <div>
                        <strong><?= h($msg['name']) ?></strong>
                        <span class="admin-message-list__meta"><?= h($msg['email']) ?> &middot; <?= h(timeAgo($msg['created_at'])) ?></span>
                    </div>
                    <p><?= h(truncate($msg['message'], 140)) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="admin-section">
    <div class="admin-section__head">
        <h2>GitHub cache status</h2>
    </div>
    <?php if ($githubStats === null): ?>
        <p class="empty-state">Not synced yet.</p>
    <?php else: ?>
        <p class="admin-section__note">
            Last synced <?= h(timeAgo($githubStats['last_synced_at'])) ?> —
            <?= (int) $githubStats['public_repo_count'] ?> repos,
            <?= (int) $githubStats['total_commit_count'] ?> commits tracked.
        </p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/admin_footer.php'; ?>
