<?php
declare(strict_types=1);

require_once __DIR__ . '/../session.php';

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/auth_check.php';

$id      = isset($_GET['id']) ? (int) $_GET['id'] : null;
$project = $id !== null ? getProjectByIdAdmin($pdo, $id) : null;

if ($id !== null && $project === null) {
    http_response_code(404);
    die('Project not found.');
}

$pageTitle = $project !== null ? 'Edit Project' : 'New Project';
$activeNav = 'projects';

$errors = [];
$old = $project !== null
    ? $project
    : ['title' => '', 'slug' => '', 'description' => '', 'tech_stack' => '', 'live_url' => '', 'repo_url' => '', 'image_path' => '', 'published' => 0, 'featured' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrDie();
    $old = [
        'title'       => trim((string) ($_POST['title'] ?? '')),
        'slug'        => trim((string) ($_POST['slug'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'tech_stack'  => trim((string) ($_POST['tech_stack'] ?? '')),
        'live_url'    => trim((string) ($_POST['live_url'] ?? '')),
        'repo_url'    => trim((string) ($_POST['repo_url'] ?? '')),
        'image_path'  => $project['image_path'] ?? null, // kept unless a new file is uploaded below
        'published'   => isset($_POST['published']) ? 1 : 0,
        'featured'    => isset($_POST['featured']) ? 1 : 0,
    ];

    // Auto-generate the slug from the title if the admin left it blank.
    if ($old['slug'] === '' && $old['title'] !== '') {
        $old['slug'] = generateSlug($old['title']);
    }

    $errors = validateProjectInput($old['title'], $old['slug'], $old['description'], $old['live_url'], $old['repo_url']);

    if (empty($errors['slug']) && slugExists($pdo, $old['slug'], $id)) {
        $errors['slug'] = 'This slug is already used by another project.';
    }

    // Image is optional — only process it if a file was actually chosen.
    if (empty($errors) && !empty($_FILES['image']['name'])) {
        $uploadResult = handleProjectImageUpload($_FILES['image']);
        if ($uploadResult['error'] !== null) {
            $errors['image'] = $uploadResult['error'];
        } else {
            $replacedImage = $old['image_path'];
            $old['image_path'] = $uploadResult['path'];
        }
    }

    if (empty($errors)) {
        if ($id !== null) {
            updateProject($pdo, $id, $old);
            if (!empty($replacedImage)) {
                deleteProjectImageFile($replacedImage); // remove the superseded upload
            }
        } else {
            $id = createProject($pdo, $old);
        }

        header('Location: ' . BASE_URL . '/admin/projects.php');
        exit;
    }
}

require __DIR__ . '/admin_header.php';
?>

<div class="admin-page-head">
    <h1><?= $project !== null ? 'Edit project' : 'New project' ?></h1>
    <a href="<?= BASE_URL ?>/admin/projects.php" class="admin-page-head__back">&larr; Back to projects</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert--error" role="alert">
        <strong>Please fix the following:</strong> check the highlighted fields below.
    </div>
<?php endif; ?>

<form
    method="post"
    action="<?= BASE_URL . '/admin/project-form.php' . ($id !== null ? '?id=' . $id : '') ?>"
    enctype="multipart/form-data"
    class="admin-form"
><?= csrfField() ?>
    <div class="form-field<?= isset($errors['title']) ? ' form-field--error' : '' ?>">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" value="<?= h($old['title']) ?>" maxlength="150" required>
        <?php if (isset($errors['title'])): ?>
            <span class="form-field__error"><?= h($errors['title']) ?></span>
        <?php endif; ?>
    </div>

    <div class="form-field<?= isset($errors['slug']) ? ' form-field--error' : '' ?>">
        <label for="slug">Slug <span class="form-field__hint">(URL-friendly — leave blank to auto-generate)</span></label>
        <input type="text" id="slug" name="slug" value="<?= h($old['slug']) ?>" maxlength="160">
        <?php if (isset($errors['slug'])): ?>
            <span class="form-field__error"><?= h($errors['slug']) ?></span>
        <?php endif; ?>
    </div>

    <div class="form-field<?= isset($errors['description']) ? ' form-field--error' : '' ?>">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="6" required><?= h($old['description']) ?></textarea>
        <?php if (isset($errors['description'])): ?>
            <span class="form-field__error"><?= h($errors['description']) ?></span>
        <?php endif; ?>
    </div>

    <div class="form-field">
        <label for="tech_stack">Tech stack <span class="form-field__hint">(comma-separated, e.g. PHP, MySQL, JavaScript)</span></label>
        <input type="text" id="tech_stack" name="tech_stack" value="<?= h($old['tech_stack']) ?>" maxlength="255">
    </div>

    <div class="admin-form__row">
        <div class="form-field<?= isset($errors['live_url']) ? ' form-field--error' : '' ?>">
            <label for="live_url">Live URL</label>
            <input type="url" id="live_url" name="live_url" value="<?= h($old['live_url']) ?>" maxlength="255" placeholder="https://">
            <?php if (isset($errors['live_url'])): ?>
                <span class="form-field__error"><?= h($errors['live_url']) ?></span>
            <?php endif; ?>
        </div>
        <div class="form-field<?= isset($errors['repo_url']) ? ' form-field--error' : '' ?>">
            <label for="repo_url">Repo URL</label>
            <input type="url" id="repo_url" name="repo_url" value="<?= h($old['repo_url']) ?>" maxlength="255" placeholder="https://">
            <?php if (isset($errors['repo_url'])): ?>
                <span class="form-field__error"><?= h($errors['repo_url']) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-field<?= isset($errors['image']) ? ' form-field--error' : '' ?>">
        <label for="image">Image</label>
        <?php if (!empty($old['image_path'])): ?>
            <img src="<?= h($old['image_path']) ?>" alt="" class="admin-form__preview">
        <?php endif; ?>
        <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp">
        <span class="form-field__hint">PNG, JPG, or WEBP, up to 2MB. Leave blank to keep the current image.</span>
        <?php if (isset($errors['image'])): ?>
            <span class="form-field__error"><?= h($errors['image']) ?></span>
        <?php endif; ?>
    </div>

    <div class="form-field form-field--checkbox">
        <label class="admin-toggle">
            <input type="checkbox" name="published" value="1" <?= $old['published'] ? 'checked' : '' ?>>
            <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
            <span>Published</span>
        </label>
    </div>

    <div class="form-field form-field--checkbox">
        <label class="admin-toggle">
            <input type="checkbox" name="featured" value="1" <?= $old['featured'] ? 'checked' : '' ?>>
            <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
            <span>Featured <span class="form-field__hint">(pins this project to the top, regardless of trending score)</span></span>
        </label>
    </div>

    <button type="submit" class="btn btn--primary"><?= $project !== null ? 'Save changes' : 'Create project' ?></button>
</form>

<?php require __DIR__ . '/admin_footer.php'; ?>
