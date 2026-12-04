<?php
declare(strict_types=1);

require_once __DIR__ . '/../session.php';

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/auth_check.php';

$pageTitle = 'Projects';
$activeNav = 'projects';

// Publish-toggle and delete are POST-only actions, so a stray link
// click, crawler, or page prefetch can never trigger them by accident.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    verifyCsrfOrDie();
    $id = (int) $_POST['id'];

    if ($_POST['action'] === 'toggle_published') {
        toggleProjectPublished($pdo, $id);
    } elseif ($_POST['action'] === 'toggle_featured') {
        toggleProjectFeatured($pdo, $id);
    } elseif ($_POST['action'] === 'delete') {
        deleteProject($pdo, $id);
    }

    header('Location: ' . BASE_URL . '/admin/projects.php');
    exit;
}

$projects = getAllProjectsForAdmin($pdo);

require __DIR__ . '/admin_header.php';
?>

<div class="admin-page-head">
    <h1>Projects</h1>
    <a href="<?= BASE_URL ?>/admin/project-form.php" class="btn btn--primary">+ New project</a>
</div>

<?php if (empty($projects)): ?>
    <p class="empty-state">No projects yet. Create your first one.</p>
<?php else: ?>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Status</th>
                    <th>Featured</th>
                    <th>Updated</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $project): ?>
                    <tr>
                        <td>
                            <span class="admin-table__title"><?= h($project['title']) ?></span>
                            <span class="admin-table__sub"><?= h($project['slug']) ?></span>
                        </td>
                        <td>
                            <form method="post" action="<?= BASE_URL ?>/admin/projects.php" class="admin-inline-form"><?= csrfField() ?>
                                <input type="hidden" name="action" value="toggle_published">
                                <input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
                                <button
                                    type="submit"
                                    class="status-badge status-badge--button <?= $project['published'] ? 'status-badge--published' : 'status-badge--draft' ?>"
                                >
                                    <?= $project['published'] ? 'Published' : 'Draft' ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="<?= BASE_URL ?>/admin/projects.php" class="admin-inline-form"><?= csrfField() ?>
                                <input type="hidden" name="action" value="toggle_featured">
                                <input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
                                <button
                                    type="submit"
                                    class="status-badge status-badge--button <?= $project['featured'] ? 'status-badge--published' : 'status-badge--draft' ?>"
                                >
                                    <?= $project['featured'] ? 'Featured' : 'Not featured' ?>
                                </button>
                            </form>
                        </td>
                        <td><?= h(timeAgo($project['updated_at'])) ?></td>
                        <td class="admin-table__actions">
                            <a href="<?= BASE_URL ?>/admin/project-form.php?id=<?= (int) $project['id'] ?>" class="admin-table__link">Edit</a>
                            <form
                                method="post"
                                action="<?= BASE_URL ?>/admin/projects.php"
                                class="admin-inline-form"
                                onsubmit="return confirm('Delete this project? This also removes its view/like history.');"
                            ><?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
                                <button type="submit" class="admin-table__link admin-table__link--danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/admin_footer.php'; ?>
