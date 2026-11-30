<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$pageTitle = 'Home';

$trendingProjects = getTrendingProjects($pdo, 3);
$trendingSkills   = getTrendingSkills($pdo, 10);
$githubStats      = getGithubCache($pdo);

$topLanguages = [];
if ($githubStats !== null && !empty($githubStats['top_languages'])) {
    $decoded = json_decode($githubStats['top_languages'], true);
    if (is_array($decoded)) {
        arsort($decoded);
        $topLanguages = $decoded;
    }
}

require __DIR__ . '/header.php';
?>

<section class="hero wrap">
    <p class="hero__kicker">Portfolio &amp; project log</p>
    <h1 class="hero__title">I build things, then measure whether anyone noticed.</h1>
    <p class="hero__lede">
        A running record of what I've shipped, what visitors are actually
        looking at right now, and what's happening on GitHub — not a
        static resume.
    </p>
    <?php if (resumeFileExists()): ?>
        <a href="<?= BASE_URL ?>/resume.php" class="btn btn--outline hero__resume-link">View résumé</a>
    <?php endif; ?>
</section>

<section class="section wrap" aria-labelledby="projects-heading">
    <div class="section__head">
        <h2 id="projects-heading">Trending projects</h2>
        <a href="<?= BASE_URL ?>/projects.php" class="section__link">View all projects</a>
    </div>

    <?php if (empty($trendingProjects)): ?>
        <p class="empty-state">No published projects yet. Check back soon.</p>
    <?php else: ?>
        <div class="project-list">
            <?php foreach ($trendingProjects as $project): ?>
                <article class="project-row">
                    <?php if (!empty($project['image_path'])): ?>
                        <img
                            src="<?= h($project['image_path']) ?>"
                            alt=""
                            class="project-row__image"
                            loading="lazy"
                        >
                    <?php endif; ?>
                    <div class="project-row__body">
                        <h3>
                            <a href="<?= BASE_URL ?>/project.php?slug=<?= urlencode($project['slug']) ?>">
                                <?= h($project['title']) ?>
                            </a>
                        </h3>
                        <p><?= h($project['description']) ?></p>
                        <?php if (!empty($project['tech_stack'])): ?>
                            <p class="project-row__stack"><?= h($project['tech_stack']) ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section wrap" aria-labelledby="skills-heading">
    <div class="section__head">
        <h2 id="skills-heading">Trending skills</h2>
        <a href="<?= BASE_URL ?>/skills.php" class="section__link">View all skills</a>
    </div>

    <?php if (empty($trendingSkills)): ?>
        <p class="empty-state">No skills listed yet.</p>
    <?php else: ?>
        <ul class="skill-tags">
            <?php foreach ($trendingSkills as $skill): ?>
                <li class="skill-tags__item<?= $skill['featured'] ? ' skill-tags__item--featured' : '' ?>">
                    <?= h($skill['name']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="section wrap" aria-labelledby="github-heading">
    <div class="section__head">
        <h2 id="github-heading">GitHub activity</h2>
    </div>

    <?php if ($githubStats === null): ?>
        <p class="empty-state">GitHub stats haven't been synced yet.</p>
    <?php else: ?>
        <div class="stat-row">
            <div class="stat-row__item">
                <span class="stat-row__value"><?= (int) $githubStats['public_repo_count'] ?></span>
                <span class="stat-row__label">public repos</span>
            </div>
            <div class="stat-row__item">
                <span class="stat-row__value"><?= (int) $githubStats['total_commit_count'] ?></span>
                <span class="stat-row__label">commits tracked</span>
            </div>
            <?php if (!empty($topLanguages)): ?>
                <div class="stat-row__item stat-row__item--wide">
                    <span class="stat-row__label">top languages</span>
                    <span class="stat-row__value stat-row__value--small">
                        <?= h(implode(', ', array_slice(array_keys($topLanguages), 0, 4))) ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>
        <p class="cache-note">Last synced <?= h(timeAgo($githubStats['last_synced_at'])) ?>.</p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
