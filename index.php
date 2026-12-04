<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$pageTitle = 'Home';
$pageDescription = 'Explore selected projects, practical skills, and recent GitHub activity.';

$trendingProjects = getTrendingProjects($pdo, 3);
$trendingSkills   = getTrendingSkills($pdo, 14);
$githubStats      = getGithubCache($pdo);
$projectCounts    = countProjects($pdo);
$skillTotal       = countSkills($pdo);

$topLanguages = [];
if ($githubStats !== null && !empty($githubStats['top_languages'])) {
    $decoded = json_decode($githubStats['top_languages'], true);
    if (is_array($decoded)) {
        arsort($decoded);
        $topLanguages = array_slice($decoded, 0, 4, true);
    }
}
$languageTotal = array_sum($topLanguages);

require __DIR__ . '/header.php';
?>

<section class="hero wrap">
    <div class="hero__copy">
        <p class="hero__kicker">
            <span class="hero__pulse" aria-hidden="true"></span>
            <?= SITE_OWNER !== '' ? 'Hi, I’m ' . h(SITE_OWNER) : 'Portfolio / Selected work' ?>
        </p>
        <h1 class="hero__title">
            I build for the
            <span class="hero__rotator" data-words="web,interfaces,products,details">
                <span class="hero__rotator-word">web</span>
            </span>.
            <em>I care about the details.</em>
        </h1>
        <p class="hero__lede"><?= h(SITE_TAGLINE) ?></p>
        <div class="hero__actions">
            <a href="<?= BASE_URL ?>/projects.php" class="btn btn--primary"><span>Explore projects</span><i class="btn__arrow" aria-hidden="true">→</i></a>
            <?php if (resumeFileExists()): ?>
                <a href="<?= BASE_URL ?>/resume.php" class="btn btn--outline hero__resume-link">View résumé</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero__visual" aria-hidden="true">
        <div class="orb">
            <span class="orb__ring orb__ring--one"></span>
            <span class="orb__ring orb__ring--two"></span>
            <span class="orb__core"></span>
        </div>
        <div class="float-card float-card--a">
            <strong data-count="<?= (int) $projectCounts['published'] ?>"><?= (int) $projectCounts['published'] ?></strong>
            <span>projects shipped</span>
        </div>
        <div class="float-card float-card--b">
            <strong data-count="<?= (int) $skillTotal ?>"><?= (int) $skillTotal ?></strong>
            <span>skills &amp; tools</span>
        </div>
        <?php if ($githubStats !== null): ?>
            <div class="float-card float-card--c">
                <strong data-count="<?= (int) $githubStats['public_repo_count'] ?>"><?= (int) $githubStats['public_repo_count'] ?></strong>
                <span>public repos</span>
            </div>
        <?php endif; ?>
        <i class="sparkle sparkle--one"></i><i class="sparkle sparkle--two"></i><i class="sparkle sparkle--three"></i>
    </div>
</section>

<?php if (count($trendingSkills) >= 4): ?>
    <section class="marquee" aria-label="Skills and tools">
        <div class="marquee__track">
            <?php for ($copy = 0; $copy < 2; $copy++): ?>
                <ul class="marquee__group"<?= $copy === 1 ? ' aria-hidden="true"' : '' ?>>
                    <?php foreach ($trendingSkills as $skill): ?>
                        <li><?= h($skill['name']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endfor; ?>
        </div>
    </section>
<?php endif; ?>

<section class="section wrap" aria-labelledby="projects-heading">
    <div class="section__head">
        <div>
            <p class="section__eyebrow">A few things I've made</p>
            <h2 id="projects-heading">Projects in the spotlight</h2>
        </div>
        <a href="<?= BASE_URL ?>/projects.php" class="section__link">All projects <i aria-hidden="true">→</i></a>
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
                            alt="Preview of <?= h($project['title']) ?>"
                            class="project-row__image"
                            loading="lazy"
                        >
                    <?php else: ?>
                        <div class="project-row__image project-row__image--placeholder" aria-hidden="true" data-letter="<?= h(initialOf($project['title'])) ?>"></div>
                    <?php endif; ?>
                    <div class="project-row__body">
                        <?php if (!empty($project['featured'])): ?><span class="badge-featured">★ Featured</span><?php endif; ?>
                        <h3>
                            <a href="<?= BASE_URL ?>/project.php?slug=<?= rawurlencode($project['slug']) ?>">
                                <?= h($project['title']) ?>
                            </a>
                        </h3>
                        <p><?= h(truncate($project['description'])) ?></p>
                        <?= techChips($project['tech_stack'], 'chips project-row__stack') ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section wrap" aria-labelledby="github-heading">
    <div class="section__head">
        <div>
            <p class="section__eyebrow">Beyond the portfolio</p>
            <h2 id="github-heading">GitHub activity</h2>
        </div>
        <a href="<?= BASE_URL ?>/skills.php" class="section__link">All skills <i aria-hidden="true">→</i></a>
    </div>

    <?php if ($githubStats === null): ?>
        <p class="empty-state">GitHub stats haven't been synced yet.</p>
    <?php else: ?>
        <div class="stat-row">
            <div class="stat-row__item">
                <span class="stat-row__value" data-count="<?= (int) $githubStats['public_repo_count'] ?>"><?= (int) $githubStats['public_repo_count'] ?></span>
                <span class="stat-row__label">Public repositories</span>
            </div>
            <div class="stat-row__item">
                <span class="stat-row__value" data-count="<?= (int) $githubStats['total_commit_count'] ?>"><?= (int) $githubStats['total_commit_count'] ?></span>
                <span class="stat-row__label">Commits estimated</span>
            </div>
            <?php if (!empty($topLanguages) && $languageTotal > 0): ?>
                <div class="stat-row__item stat-row__item--wide">
                    <span class="stat-row__label">Languages in the mix</span>
                    <ul class="lang-bars">
                        <?php foreach ($topLanguages as $language => $count): ?>
                            <?php $percent = (int) round(((float) $count / $languageTotal) * 100); ?>
                            <li>
                                <span class="lang-bars__name"><?= h((string) $language) ?></span>
                                <span class="lang-bars__track"><span class="lang-bars__fill" style="--w: <?= $percent ?>%"></span></span>
                                <span class="lang-bars__pct"><?= $percent ?>%</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
        <p class="cache-note">Last synced <?= h(timeAgo($githubStats['last_synced_at'])) ?>. Commit totals are approximate.</p>
    <?php endif; ?>
</section>

<section class="cta wrap" aria-labelledby="cta-heading">
    <div class="cta__panel">
        <h2 id="cta-heading">Have an idea worth building?</h2>
        <p>Tell me what you're working on — I read every message.</p>
        <a href="<?= BASE_URL ?>/contact.php" class="btn btn--light"><span>Say hello</span><i class="btn__arrow" aria-hidden="true">→</i></a>
        <i class="cta__shape cta__shape--one" aria-hidden="true"></i>
        <i class="cta__shape cta__shape--two" aria-hidden="true"></i>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
