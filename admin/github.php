<?php
declare(strict_types=1);

require_once __DIR__ . '/../session.php';

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/auth_check.php';

$pageTitle = 'GitHub Sync';
$activeNav = 'github';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'sync') {
    verifyCsrfOrDie();
    $username = trim((string) ($_POST['username'] ?? ''));
    // Be forgiving: accept "@name", "github.com/name" or a pasted profile link.
    $username = preg_replace('#^(?:https?://)?(?:www\.)?github\.com/#i', '', $username);
    $username = preg_replace('/[?#].*$/', '', $username);
    $username = explode('/', trim($username, " \t\n\r\0\x0B/@"))[0];
    $token    = trim((string) ($_POST['token'] ?? ''));

    if ($username === '') {
        $_SESSION['github_flash'] = ['type' => 'error', 'message' => 'Enter a GitHub username first.'];
    } else {
        try {
            $stats = fetchGithubStats($username, $token);
            saveGithubCache($pdo, $stats['repoCount'], $stats['commitCount'], $stats['languages']);
            $_SESSION['github_flash'] = ['type' => 'success', 'message' => 'Synced successfully.'];
        } catch (Throwable $e) {
            // Deliberately does NOT touch the existing cache on failure —
            // the dashboard/homepage keep showing the last good sync.
            $_SESSION['github_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        }
    }

    header('Location: ' . BASE_URL . '/admin/github.php');
    exit;
}

$flash = $_SESSION['github_flash'] ?? null;
unset($_SESSION['github_flash']);

$githubStats  = getGithubCache($pdo);
$topLanguages = [];
if ($githubStats !== null && !empty($githubStats['top_languages'])) {
    $decoded = json_decode($githubStats['top_languages'], true);
    if (is_array($decoded)) {
        arsort($decoded);
        $topLanguages = $decoded;
    }
}

require __DIR__ . '/admin_header.php';
?>

<div class="admin-page-head">
    <h1>GitHub Sync</h1>
</div>

<?php if ($flash !== null): ?>
    <div class="alert <?= $flash['type'] === 'success' ? 'alert--success' : 'alert--error' ?>" role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>">
        <?= h($flash['message']) ?>
    </div>
<?php endif; ?>

<section class="admin-section">
    <div class="admin-section__head">
        <h2>Current cache</h2>
    </div>

    <?php if ($githubStats === null): ?>
        <p class="empty-state">Not synced yet.</p>
    <?php else: ?>
        <div class="admin-stat-grid">
            <div class="admin-stat-card">
                <span class="admin-stat-card__value"><?= (int) $githubStats['public_repo_count'] ?></span>
                <span class="admin-stat-card__label">public repos</span>
            </div>
            <div class="admin-stat-card">
                <span class="admin-stat-card__value"><?= (int) $githubStats['total_commit_count'] ?></span>
                <span class="admin-stat-card__label">commits tracked</span>
            </div>
            <div class="admin-stat-card admin-stat-card--wide">
                <span class="admin-stat-card__value admin-stat-card__value--small">
                    <?= h(implode(', ', array_slice(array_keys($topLanguages), 0, 4))) ?>
                </span>
                <span class="admin-stat-card__label">top languages</span>
            </div>
        </div>
        <p class="admin-section__note">Last synced <?= h(timeAgo($githubStats['last_synced_at'])) ?>.</p>
    <?php endif; ?>
</section>

<section class="admin-section">
    <div class="admin-section__head">
        <h2>Refresh from GitHub</h2>
    </div>

    <form method="post" action="<?= BASE_URL ?>/admin/github.php" class="admin-form"><?= csrfField() ?>
        <input type="hidden" name="action" value="sync">
        <div class="form-field">
            <label for="username">GitHub username</label>
            <input type="text" id="username" name="username" placeholder="e.g. octocat" required>
        </div>
        <div class="form-field">
            <label for="token">Personal access token <span class="form-field__hint">(optional — raises the rate limit from 60 to 5,000 requests/hour)</span></label>
            <input type="password" id="token" name="token" autocomplete="off">
        </div>
        <button type="submit" class="btn btn--primary">Refresh now</button>
    </form>

    <p class="admin-section__note">
        Fetches your public, non-fork repositories and estimates total commits across the first 15. This calls GitHub's live API, so it may take a few seconds — and if it fails, your existing cached stats stay untouched.
    </p>
</section>

<?php require __DIR__ . '/admin_footer.php'; ?>
