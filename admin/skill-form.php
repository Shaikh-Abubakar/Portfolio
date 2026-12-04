<?php
declare(strict_types=1);

require_once __DIR__ . '/../session.php';

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/auth_check.php';

$id    = isset($_GET['id']) ? (int) $_GET['id'] : null;
$skill = $id !== null ? getSkillById($pdo, $id) : null;

if ($id !== null && $skill === null) {
    http_response_code(404);
    die('Skill not found.');
}

$pageTitle = $skill !== null ? 'Edit Skill' : 'New Skill';
$activeNav = 'skills';

$errors = [];
$old = $skill !== null ? $skill : ['name' => '', 'category' => '', 'featured' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrDie();
    $old = [
        'name'     => trim((string) ($_POST['name'] ?? '')),
        'category' => trim((string) ($_POST['category'] ?? '')),
        'featured' => isset($_POST['featured']) ? 1 : 0,
    ];

    $errors = validateSkillInput($old['name'], $old['category']);

    // excludeId lets the skill keep its own name while being edited,
    // without falsely flagging it as a duplicate of itself.
    if (empty($errors) && skillNameExists($pdo, $old['name'], $id)) {
        $errors['name'] = 'A skill with this name already exists.';
    }

    if (empty($errors)) {
        if ($id !== null) {
            updateSkill($pdo, $id, $old['name'], $old['category'], $old['featured']);
        } else {
            createSkill($pdo, $old['name'], $old['category'], $old['featured']);
        }

        header('Location: ' . BASE_URL . '/admin/skills.php');
        exit;
    }
}

require __DIR__ . '/admin_header.php';
?>

<div class="admin-page-head">
    <h1><?= $skill !== null ? 'Edit skill' : 'New skill' ?></h1>
    <a href="<?= BASE_URL ?>/admin/skills.php" class="admin-page-head__back">&larr; Back to skills</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert--error" role="alert">
        <strong>Please fix the following:</strong> check the highlighted field below.
    </div>
<?php endif; ?>

<form
    method="post"
    action="<?= BASE_URL . '/admin/skill-form.php' . ($id !== null ? '?id=' . $id : '') ?>"
    class="admin-form"
><?= csrfField() ?>
    <div class="form-field<?= isset($errors['name']) ? ' form-field--error' : '' ?>">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="<?= h($old['name']) ?>" maxlength="100" required>
        <?php if (isset($errors['name'])): ?>
            <span class="form-field__error"><?= h($errors['name']) ?></span>
        <?php endif; ?>
    </div>

    <div class="form-field<?= isset($errors['category']) ? ' form-field--error' : '' ?>">
        <label for="category">Category</label>
        <input
            type="text"
            id="category"
            name="category"
            value="<?= h($old['category'] ?? '') ?>"
            maxlength="50"
            placeholder="Language, Tool, Framework…"
        >
        <?php if (isset($errors['category'])): ?>
            <span class="form-field__error"><?= h($errors['category']) ?></span>
        <?php endif; ?>
    </div>

    <div class="form-field form-field--checkbox">
        <label class="admin-toggle">
            <input type="checkbox" name="featured" value="1" <?= $old['featured'] ? 'checked' : '' ?>>
            <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
            <span>Featured</span>
        </label>
    </div>

    <button type="submit" class="btn btn--primary"><?= $skill !== null ? 'Save changes' : 'Create skill' ?></button>
</form>

<?php require __DIR__ . '/admin_footer.php'; ?>
