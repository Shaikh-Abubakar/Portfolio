<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$pageTitle = 'Projects';
$pageDescription = 'Every published project, ranked by recent engagement, with technology filters.';

$allTags = getAllTechTags($pdo);

// Validate the requested tag against the real list of tags in the
// database, rather than passing the raw query-string value straight
// into a LIKE query.
$activeTag = isset($_GET['tech']) ? trim((string) $_GET['tech']) : '';
if ($activeTag !== '' && !in_array($activeTag, $allTags, true)) {
    $activeTag = '';
}

$projects = getPublishedProjects($pdo, $activeTag !== '' ? $activeTag : null);

require __DIR__ . '/header.php';
?>

<section class="page-head wrap">
    <p class="hero__kicker">All work</p>
    <h1 class="page-head__title">Projects</h1>
    <p class="page-head__lede">
        Every published project, ranked by recent engagement rather than just publish date.
    </p>
</section>

<section class="section wrap section--flush-top">

    <?php if (!empty($allTags)): ?>
        <nav class="tag-filter" aria-label="Filter projects by technology">
            <a
                href="<?= BASE_URL ?>/projects.php"
                class="tag-filter__item<?= $activeTag === '' ? ' tag-filter__item--active' : '' ?>"
            >
                All
            </a>
            <?php foreach ($allTags as $tag): ?>
                <a
                    href="<?= BASE_URL ?>/projects.php?tech=<?= urlencode($tag) ?>"
                    class="tag-filter__item<?= $activeTag === $tag ? ' tag-filter__item--active' : '' ?>"
                >
                    <?= h($tag) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if (empty($projects)): ?>
        <p class="empty-state">
            <?php if ($activeTag !== ''): ?>
                No published projects use <?= h($activeTag) ?> yet.
            <?php else: ?>
                No published projects yet. Check back soon.
            <?php endif; ?>
        </p>
    <?php else: ?>
        <div class="project-grid">
            <?php foreach ($projects as $project): ?>
                <article class="project-card">
                    <a
                        href="<?= BASE_URL ?>/project.php?slug=<?= urlencode($project['slug']) ?>"
                        class="project-card__link"
                    >
                        <?php if (!empty($project['image_path'])): ?>
                            <img
                                src="<?= h($project['image_path']) ?>"
                                alt=""
                                class="project-card__image"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <div class="project-card__image project-card__image--placeholder" aria-hidden="true" data-letter="<?= h(initialOf($project['title'])) ?>"></div>
                        <?php endif; ?>
                        <div class="project-card__body">
                            <h2 class="project-card__title"><?= h($project['title']) ?><i class="project-card__go" aria-hidden="true">↗</i></h2>
                            <p class="project-card__desc"><?= h(truncate($project['description'])) ?></p>
                            <?= techChips($project['tech_stack'], 'chips project-card__stack') ?>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
