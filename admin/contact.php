<?php
declare(strict_types=1);

require_once __DIR__ . '/../session.php';

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/auth_check.php';

$pageTitle = 'Contact Messages';
$activeNav = 'contact';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    verifyCsrfOrDie();
    $id = (int) $_POST['id'];

    if (in_array($_POST['action'], ['mark_read', 'mark_archived'], true)) {
        updateContactStatus($pdo, $id, $_POST['action'] === 'mark_read' ? 'read' : 'archived');
    }

    $redirectStatus = isset($_GET['status']) ? '?status=' . urlencode((string) $_GET['status']) : '';
    header('Location: ' . BASE_URL . '/admin/contact.php' . $redirectStatus);
    exit;
}

$statusFilter = $_GET['status'] ?? null;
$validStatuses = ['new', 'read', 'archived'];
if ($statusFilter !== null && !in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = null;
}

$messages = getAllContactSubmissions($pdo, $statusFilter);

require __DIR__ . '/admin_header.php';
?>

<div class="admin-page-head">
    <h1>Contact messages</h1>
</div>

<nav class="tag-filter">
    <a href="<?= BASE_URL ?>/admin/contact.php" class="tag-filter__item<?= $statusFilter === null ? ' tag-filter__item--active' : '' ?>">All</a>
    <a href="<?= BASE_URL ?>/admin/contact.php?status=new" class="tag-filter__item<?= $statusFilter === 'new' ? ' tag-filter__item--active' : '' ?>">New</a>
    <a href="<?= BASE_URL ?>/admin/contact.php?status=read" class="tag-filter__item<?= $statusFilter === 'read' ? ' tag-filter__item--active' : '' ?>">Read</a>
    <a href="<?= BASE_URL ?>/admin/contact.php?status=archived" class="tag-filter__item<?= $statusFilter === 'archived' ? ' tag-filter__item--active' : '' ?>">Archived</a>
</nav>

<?php if (empty($messages)): ?>
    <p class="empty-state">No messages<?= $statusFilter !== null ? ' with this status' : '' ?>.</p>
<?php else: ?>
    <ul class="admin-message-list">
        <?php foreach ($messages as $msg): ?>
            <?php $attempts = countRateLimitAttemptsForIp($pdo, $msg['ip_hash']); ?>
            <li class="admin-message-list__item">
                <div class="admin-message-list__head">
                    <div>
                        <strong><?= h($msg['name']) ?></strong>
                        <span class="admin-message-list__meta"><?= h($msg['email']) ?> &middot; <?= h(timeAgo($msg['created_at'])) ?></span>
                    </div>
                    <span class="status-badge <?= $msg['status'] === 'new' ? 'status-badge--draft' : 'status-badge--published' ?>">
                        <?= h(ucfirst($msg['status'])) ?>
                    </span>
                </div>

                <p><?= nl2br(h($msg['message'])) ?></p>

                <p class="admin-message-list__signal">
                    <?= $attempts ?> submission attempt<?= $attempts === 1 ? '' : 's' ?> logged from this sender's IP.
                    <?php if ($attempts > 3): ?>
                        <span class="admin-message-list__flag">Frequent sender — review before responding.</span>
                    <?php endif; ?>
                </p>

                <div class="admin-message-list__actions">
                    <a class="admin-table__link" href="mailto:<?= h($msg['email']) ?>?subject=<?= h(rawurlencode('Re: your message to ' . SITE_NAME)) ?>">Reply by email</a>
                    <?php if ($msg['status'] !== 'read'): ?>
                        <form
                            method="post"
                            action="<?= BASE_URL . '/admin/contact.php' . ($statusFilter !== null ? '?status=' . urlencode($statusFilter) : '') ?>"
                            class="admin-inline-form"
                        ><?= csrfField() ?>
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                            <button type="submit" class="admin-table__link">Mark read</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($msg['status'] !== 'archived'): ?>
                        <form
                            method="post"
                            action="<?= BASE_URL . '/admin/contact.php' . ($statusFilter !== null ? '?status=' . urlencode($statusFilter) : '') ?>"
                            class="admin-inline-form"
                        ><?= csrfField() ?>
                            <input type="hidden" name="action" value="mark_archived">
                            <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                            <button type="submit" class="admin-table__link">Archive</button>
                        </form>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require __DIR__ . '/admin_footer.php'; ?>
