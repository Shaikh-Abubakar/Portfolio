<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$pageTitle = 'Skills';
$pageDescription = 'Languages, frameworks and tools, grouped by category.';

$groupedSkills = getSkillsByCategory($pdo);

require __DIR__ . '/header.php';
?>

<section class="page-head wrap">
    <p class="hero__kicker">Toolbox</p>
    <h1 class="page-head__title">Skills</h1>
    <p class="page-head__lede">
        Grouped by category, ordered by recent relevance — featured skills
        are pinned to the front of their group.
    </p>
</section>

<section class="section wrap section--flush-top">
    <?php if (empty($groupedSkills)): ?>
        <p class="empty-state">No skills listed yet.</p>
    <?php else: ?>
        <?php foreach ($groupedSkills as $category => $skills): ?>
            <div class="skill-group">
                <h2 class="skill-group__title"><?= h($category) ?></h2>
                <ul class="skill-tags skill-tags--animated">
                    <?php foreach ($skills as $index => $skill): ?>
                        <li style="--i: <?= (int) $index ?>;">
                            <button
                                type="button"
                                class="skill-tags__item<?= $skill['featured'] ? ' skill-tags__item--featured' : '' ?>"
                                data-skill-id="<?= (int) $skill['id'] ?>"
                            >
                                <?= h($skill['name']) ?>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<script>
(function () {
    var base = <?= json_encode(BASE_URL, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    document.querySelectorAll('.skill-tags__item').forEach(function (button) {
        button.addEventListener('click', function () {
            var skillId = button.dataset.skillId;
            if (!skillId || button.classList.contains('skill-tags__item--seen')) {
                return;
            }

            // Fire-and-forget: clicking a skill logs a view, but never
            // blocks or delays anything visible to the visitor.
            fetch(base + '/track_skill_view.php?id=' + skillId, { method: 'POST' }).catch(function () {});

            button.classList.add('skill-tags__item--seen');
        });
    });
})();
</script>

<?php require __DIR__ . '/footer.php'; ?>
