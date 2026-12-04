<?php
declare(strict_types=1);

require_once __DIR__ . '/../session.php';

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/auth_check.php';

$pageTitle = 'Skills';
$activeNav = 'skills';

$errors = [];
$old = ['name' => '', 'category' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrDie();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $old['name']     = trim((string) ($_POST['name'] ?? ''));
        $old['category'] = trim((string) ($_POST['category'] ?? ''));
        $featured        = isset($_POST['featured']) ? 1 : 0;

        $errors = validateSkillInput($old['name'], $old['category']);

        if (empty($errors) && skillNameExists($pdo, $old['name'])) {
            $errors['name'] = 'A skill with this name already exists.';
        }

        if (empty($errors)) {
            createSkill($pdo, $old['name'], $old['category'], $featured);
            header('Location: ' . BASE_URL . '/admin/skills.php');
            exit;
        }
    } elseif ($action === 'toggle_featured' && isset($_POST['id'])) {
        toggleSkillFeatured($pdo, (int) $_POST['id']);
        header('Location: ' . BASE_URL . '/admin/skills.php');
        exit;
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        deleteSkill($pdo, (int) $_POST['id']);
        header('Location: ' . BASE_URL . '/admin/skills.php');
        exit;
    }
}

$skills = getAllSkillsForAdmin($pdo);

require __DIR__ . '/admin_header.php';
?>

<div class="admin-page-head">
    <h1>Skills</h1>
    <a href="<?= BASE_URL ?>/admin/skill-form.php" class="btn btn--primary">+ New skill</a>
</div>

<section class="admin-section">
    <div class="admin-section__head">
        <h2>Quick add</h2>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert--error" role="alert">
            <strong>Please fix the following:</strong> check the highlighted field below.
        </div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/admin/skills.php" class="admin-form admin-form--inline"><?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-field<?= isset($errors['name']) ? ' form-field--error' : '' ?>">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="<?= h($old['name']) ?>" maxlength="100" required>
            <?php if (isset($errors['name'])): ?>
                <span class="form-field__error"><?= h($errors['name']) ?></span>
            <?php endif; ?>
        </div>
        <div class="form-field<?= isset($errors['category']) ? ' form-field--error' : '' ?>">
            <label for="category">Category</label>
            <input type="text" id="category" name="category" value="<?= h($old['category']) ?>" maxlength="50" placeholder="Language, Tool, Framework…">
            <?php if (isset($errors['category'])): ?>
                <span class="form-field__error"><?= h($errors['category']) ?></span>
            <?php endif; ?>
        </div>
        <div class="form-field form-field--checkbox">
            <label class="admin-toggle">
                <input type="checkbox" name="featured" value="1">
                <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
                <span>Featured</span>
            </label>
        </div>
        <button type="submit" class="btn btn--primary">Add skill</button>
    </form>
</section>

<section class="admin-section">
    <div class="admin-section__head">
        <h2>All skills</h2>
    </div>

    <?php if (empty($skills)): ?>
        <p class="empty-state">No skills yet.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Featured</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($skills as $skill): ?>
                        <tr>
                            <td><span class="admin-table__title"><?= h($skill['name']) ?></span></td>
                            <td><?= h($skill['category'] ?? '—') ?></td>
                            <td>
                                <form method="post" action="<?= BASE_URL ?>/admin/skills.php" class="admin-inline-form"><?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_featured">
                                    <input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">
                                    <button
                                        type="submit"
                                        class="status-badge status-badge--button <?= $skill['featured'] ? 'status-badge--published' : 'status-badge--draft' ?>"
                                    >
                                        <?= $skill['featured'] ? 'Featured' : 'Not featured' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="admin-table__actions">
                                <a href="<?= BASE_URL ?>/admin/skill-form.php?id=<?= (int) $skill['id'] ?>" class="admin-table__link">Edit</a>
                                <form
                                    method="post"
                                    action="<?= BASE_URL ?>/admin/skills.php"
                                    class="admin-inline-form"
                                    onsubmit="return confirm('Delete this skill?');"
                                ><?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">
                                    <button type="submit" class="admin-table__link admin-table__link--danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/admin_footer.php'; ?>
