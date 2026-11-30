<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/**
 * Project detail page: /project.php?slug=my-project
 *
 * Linked from index.php and projects.php. Uses the helpers that already
 * exist in functions.php (getProjectBySlug, getProjectEngagementCounts,
 * hasLikedProject, getVisitorIpHash) and the CSS classes that already
 * exist in style.css (.project-detail*, .engagement-bar*, .like-button*).
 */

/**
 * Only allow http(s) links. Admin-entered URLs are escaped by h(), but
 * escaping does not stop a "javascript:" URL from running when clicked.
 */
$safeUrl = static function (?string $url): ?string {
    $url = trim((string) $url);
    if ($url === '') {
        return null;
    }
    return preg_match('#^https?://#i', $url) === 1 ? $url : null;
};

$slug    = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';
$project = $slug !== '' ? getProjectBySlug($pdo, $slug) : null;

/* ---------- 404: unknown, unpublished or missing slug ---------- */
if ($project === null) {
    http_response_code(404);
    $pageTitle = 'Project not found';
    require __DIR__ . '/header.php';
    ?>
    <section class="page-head wrap">
        <p class="hero__kicker">404</p>
        <h1 class="page-head__title">Project not found</h1>
        <p class="page-head__lede">
            That project doesn't exist or hasn't been published yet.
        </p>
        <a href="<?= BASE_URL ?>/projects.php" class="btn btn--outline">&larr; Back to all projects</a>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

/* ---------- Normal page ---------- */
$projectId = (int) $project['id'];
$counts    = getProjectEngagementCounts($pdo, $projectId);
$viewCount = (int) ($counts['view'] ?? 0);
$likeCount = (int) ($counts['like'] ?? 0);
$hasLiked  = hasLikedProject($pdo, $projectId, getVisitorIpHash());

$liveUrl = $safeUrl($project['live_url'] ?? null);
$repoUrl = $safeUrl($project['repo_url'] ?? null);

$pageTitle = (string) $project['title'];

require __DIR__ . '/header.php';
?>

<article class="project-detail wrap">
    <p class="hero__kicker">
        <a href="<?= BASE_URL ?>/projects.php">&larr; All projects</a>
    </p>

    <h1 class="page-head__title"><?= h($project['title']) ?></h1>

    <?php if (!empty($project['tech_stack'])): ?>
        <p class="project-detail__stack"><?= h($project['tech_stack']) ?></p>
    <?php endif; ?>

    <?php if (!empty($project['image_path'])): ?>
        <img
            src="<?= h($project['image_path']) ?>"
            alt="Screenshot of <?= h($project['title']) ?>"
            class="project-detail__image"
        >
    <?php endif; ?>

    <p class="project-detail__desc"><?= nl2br(h($project['description'])) ?></p>

    <?php if ($liveUrl !== null || $repoUrl !== null): ?>
        <div class="project-detail__links">
            <?php if ($liveUrl !== null): ?>
                <a href="<?= h($liveUrl) ?>" class="btn btn--primary" target="_blank" rel="noopener noreferrer">View live site</a>
            <?php endif; ?>
            <?php if ($repoUrl !== null): ?>
                <a href="<?= h($repoUrl) ?>" class="btn btn--outline" target="_blank" rel="noopener noreferrer">View source code</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="engagement-bar">
        <button
            type="button"
            id="like-button"
            class="like-button<?= $hasLiked ? ' like-button--liked' : '' ?>"
            <?= $hasLiked ? 'disabled' : '' ?>
            aria-live="polite"
        >
            <span class="like-button__icon" aria-hidden="true"><?= $hasLiked ? '&#9829;' : '&#9825;' ?></span>
            <span id="like-label"><?= $hasLiked ? 'Liked' : 'Like' ?></span>
            <span id="like-count"><?= $likeCount ?></span>
        </button>
        <span class="engagement-bar__views">
            <?= $viewCount ?> view<?= $viewCount === 1 ? '' : 's' ?>
        </span>
    </div>
</article>

<script>
(function () {
    var base      = <?= json_encode(BASE_URL) ?>;
    var projectId = <?= $projectId ?>;

    /* ---- Log one view per browser session (refreshing won't inflate it) ---- */
    var viewKey = 'pf_viewed_' + projectId;
    var alreadyViewed = false;
    try { alreadyViewed = sessionStorage.getItem(viewKey) === '1'; } catch (e) {}

    if (!alreadyViewed) {
        // Fire-and-forget: runs after the page has rendered, never blocks it.
        fetch(base + '/track_view.php?id=' + projectId, { method: 'POST' }).catch(function () {});
        try { sessionStorage.setItem(viewKey, '1'); } catch (e) {}
    }

    /* ---- Like button ---- */
    var button = document.getElementById('like-button');
    if (!button || button.disabled) { return; }

    button.addEventListener('click', function () {
        button.disabled = true; // stop double-clicks while the request runs

        fetch(base + '/track_like.php?id=' + projectId, { method: 'POST' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.success) { throw new Error('like failed'); }

                button.classList.add('like-button--liked');
                button.querySelector('.like-button__icon').innerHTML = '&#9829;';
                document.getElementById('like-label').textContent = 'Liked';
                document.getElementById('like-count').textContent = data.likeCount;
            })
            .catch(function () {
                button.disabled = false; // let the visitor try again
            });
    });
})();
</script>

<?php require __DIR__ . '/footer.php'; ?>
