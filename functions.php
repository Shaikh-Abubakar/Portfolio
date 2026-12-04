<?php
declare(strict_types=1);

/**
 * Escape a value for safe HTML output.
 */
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Return $url only if it is an absolute http(s) URL, otherwise null.
 * h() escapes HTML but does not stop a "javascript:" link from running.
 */
function safeHttpUrl(?string $url): ?string
{
    $url = trim((string) $url);
    if ($url === '' || preg_match('#^https?://[^\s]+$#i', $url) !== 1) {
        return null;
    }
    return $url;
}

/**
 * Render a comma-separated tech stack as a list of colourful chips.
 */
function techChips(?string $stack, string $class = 'chips'): string
{
    $items = '';
    foreach (explode(',', (string) $stack) as $tag) {
        $tag = trim($tag);
        if ($tag !== '') {
            $items .= '<li>' . h($tag) . '</li>';
        }
    }
    return $items === '' ? '' : '<ul class="' . h($class) . '">' . $items . '</ul>';
}

/** First letter of a title, used on image placeholders. */
function initialOf(string $text): string
{
    $text = trim($text);
    return $text === '' ? '•' : mb_strtoupper(mb_substr($text, 0, 1));
}

/* ============================================================
 * CSRF protection
 *
 * csrfField() prints a hidden token input inside every POST form;
 * verifyCsrfOrDie() checks it at the top of every POST handler. This
 * stops another website from submitting delete / publish / login
 * requests on behalf of a logged-in admin.
 * ============================================================ */

function csrfToken(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrfToken()) . '">';
}

function verifyCsrfOrDie(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $expected = (string) ($_SESSION['csrf_token'] ?? '');
    $sent     = (string) ($_POST['csrf_token'] ?? '');

    if ($expected === '' || !hash_equals($expected, $sent)) {
        http_response_code(403);
        exit('Your session expired or the form token was invalid. Go back, refresh the page and try again.');
    }
}

/**
 * Trending decay configuration. See schema.sql: events are stored as
 * raw timestamped rows, not a cached score, so this is computed live.
 */
const TRENDING_HALF_LIFE_HOURS = 168; // 7 days
const EVENT_WEIGHT_VIEW = 1;
const EVENT_WEIGHT_LIKE = 3;

/**
 * Published projects ordered by time-decayed trending score.
 */
function getTrendingProjects(PDO $pdo, int $limit = 3): array
{
    $sql = "
        SELECT
            p.id,
            p.title,
            p.slug,
            p.description,
            p.tech_stack,
            p.live_url,
            p.repo_url,
            p.image_path,
            p.featured,
            COALESCE(SUM(
                (CASE e.event_type WHEN 'like' THEN :like_weight ELSE :view_weight END)
                * POW(0.5, TIMESTAMPDIFF(SECOND, e.created_at, NOW()) / (:half_life * 3600))
            ), 0) AS trending_score
        FROM projects p
        LEFT JOIN project_engagement_events e ON e.project_id = p.id
        WHERE p.published = 1
        GROUP BY p.id
        ORDER BY p.featured DESC, trending_score DESC, p.created_at DESC
        LIMIT :limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':like_weight', EVENT_WEIGHT_LIKE, PDO::PARAM_INT);
    $stmt->bindValue(':view_weight', EVENT_WEIGHT_VIEW, PDO::PARAM_INT);
    $stmt->bindValue(':half_life', TRENDING_HALF_LIFE_HOURS, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Skills ordered by the same decay score, admin-"featured" pinned first.
 */
function getTrendingSkills(PDO $pdo, int $limit = 10): array
{
    $sql = "
        SELECT
            s.id,
            s.name,
            s.category,
            s.featured,
            COALESCE(SUM(
                (CASE e.event_type WHEN 'like' THEN :like_weight ELSE :view_weight END)
                * POW(0.5, TIMESTAMPDIFF(SECOND, e.created_at, NOW()) / (:half_life * 3600))
            ), 0) AS trending_score
        FROM skills s
        LEFT JOIN skill_engagement_events e ON e.skill_id = s.id
        GROUP BY s.id
        ORDER BY s.featured DESC, trending_score DESC, s.name ASC
        LIMIT :limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':like_weight', EVENT_WEIGHT_LIKE, PDO::PARAM_INT);
    $stmt->bindValue(':view_weight', EVENT_WEIGHT_VIEW, PDO::PARAM_INT);
    $stmt->bindValue(':half_life', TRENDING_HALF_LIFE_HOURS, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Most recent GitHub stats snapshot from the local cache table.
 *
 * NOTE: this matches the schema.sql column layout —
 * public_repo_count, total_commit_count, top_languages, last_synced_at
 * as direct columns on github_cache. If your actual table instead
 * uses a generic cache_key + data_json layout, tell me and I'll
 * switch this function (and the schema) to match instead.
 */
function getGithubCache(PDO $pdo): ?array
{
    $stmt = $pdo->query("
        SELECT public_repo_count, total_commit_count, top_languages, last_synced_at
        FROM github_cache
        ORDER BY last_synced_at DESC
        LIMIT 1
    ");
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * All published projects, ordered by the same trending decay score as
 * the homepage. Optionally filtered to only projects whose tech_stack
 * column contains a given tag (there's no separate tags table in the
 * schema, so tech_stack is treated as a comma-separated string and
 * matched with LIKE).
 */
function getPublishedProjects(PDO $pdo, ?string $techFilter = null): array
{
    $sql = "
        SELECT
            p.id,
            p.title,
            p.slug,
            p.description,
            p.tech_stack,
            p.image_path,
            p.featured,
            COALESCE(SUM(
                (CASE e.event_type WHEN 'like' THEN :like_weight ELSE :view_weight END)
                * POW(0.5, TIMESTAMPDIFF(SECOND, e.created_at, NOW()) / (:half_life * 3600))
            ), 0) AS trending_score
        FROM projects p
        LEFT JOIN project_engagement_events e ON e.project_id = p.id
        WHERE p.published = 1
    ";

    if ($techFilter !== null && $techFilter !== '') {
        $sql .= " AND FIND_IN_SET(:tech_filter, REPLACE(REPLACE(p.tech_stack, ' ,', ','), ', ', ',')) > 0";
    }

    $sql .= "
        GROUP BY p.id
        ORDER BY p.featured DESC, trending_score DESC, p.created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':like_weight', EVENT_WEIGHT_LIKE, PDO::PARAM_INT);
    $stmt->bindValue(':view_weight', EVENT_WEIGHT_VIEW, PDO::PARAM_INT);
    $stmt->bindValue(':half_life', TRENDING_HALF_LIFE_HOURS, PDO::PARAM_INT);
    if ($techFilter !== null && $techFilter !== '') {
        $stmt->bindValue(':tech_filter', $techFilter, PDO::PARAM_STR);
    }
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Distinct tech-stack tags across all published projects, derived by
 * splitting the comma-separated tech_stack column. Used to build the
 * filter menu on the Projects listing page. Values are validated
 * against this list before being used in a query, so an arbitrary
 * ?tech= value from the URL can never reach SQL unfiltered.
 */
function getAllTechTags(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT tech_stack FROM projects
        WHERE published = 1 AND tech_stack IS NOT NULL AND tech_stack <> ''
    ");

    $tags = [];
    foreach ($stmt->fetchAll() as $row) {
        foreach (explode(',', $row['tech_stack']) as $tag) {
            $tag = trim($tag);
            if ($tag !== '') {
                $tags[$tag] = true;
            }
        }
    }

    $tagList = array_keys($tags);
    sort($tagList, SORT_FLAG_CASE | SORT_STRING);

    return $tagList;
}

/**
 * Truncate text to roughly $length characters on a word boundary, for
 * consistent card heights in the project grid.
 */
function truncate(string $text, int $length = 140): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }

    $truncated = mb_substr($text, 0, $length);
    $lastSpace = mb_strrpos($truncated, ' ');
    if ($lastSpace !== false) {
        $truncated = mb_substr($truncated, 0, $lastSpace);
    }

    return rtrim($truncated) . '…';
}

/**
 * Human-readable relative time, used for cache freshness display.
 */
function timeAgo(string $datetime): string
{
    $then = new DateTime($datetime);
    $now  = new DateTime();
    $diff = $now->getTimestamp() - $then->getTimestamp();

    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        $mins = (int) floor($diff / 60);
        return $mins . ' minute' . ($mins === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 86400) {
        $hours = (int) floor($diff / 3600);
        return $hours . ' hour' . ($hours === 1 ? '' : 's') . ' ago';
    }
    $days = (int) floor($diff / 86400);
    return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
}

/**
 * Look up a single published project by its slug. Returns null if it
 * doesn't exist or isn't published, so the caller can render a 404
 * instead of leaking draft content.
 */
function getProjectBySlug(PDO $pdo, string $slug): ?array
{
    $stmt = $pdo->prepare("
        SELECT id, title, slug, description, tech_stack, live_url, repo_url, image_path, created_at
        FROM projects
        WHERE slug = :slug AND published = 1
        LIMIT 1
    ");
    $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
    $stmt->execute();

    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Raw (non-decayed) view/like totals for a project, for plain display
 * on the detail page ("42 views, 5 likes"). Separate from the
 * trending score, which is time-weighted rather than a raw count.
 */
function getProjectEngagementCounts(PDO $pdo, int $projectId): array
{
    $stmt = $pdo->prepare("
        SELECT event_type, COUNT(*) AS total
        FROM project_engagement_events
        WHERE project_id = :project_id
        GROUP BY event_type
    ");
    $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
    $stmt->execute();

    $counts = ['view' => 0, 'like' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $counts[$row['event_type']] = (int) $row['total'];
    }

    return $counts;
}

/**
 * Hash the visitor's IP the same way the seed data does (SHA-256), so
 * the raw IP is never stored in the database — only used to dedupe
 * likes per visitor.
 */
function getVisitorIpHash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return hash('sha256', $ip);
}

/**
 * Record a view event for a project. Called from track_view.php,
 * which is triggered by JS AFTER the page has already rendered, so
 * logging never delays or blocks the visitor's page load.
 */
function logProjectView(PDO $pdo, int $projectId, string $ipHash): void
{
    $stmt = $pdo->prepare("
        INSERT INTO project_engagement_events (project_id, event_type, ip_hash, created_at)
        VALUES (:project_id, 'view', :ip_hash, NOW())
    ");
    $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();
}

/**
 * Record a view event for a skill. Closes the flagged gap from the
 * page-structure plan: the schema always supported this, but no
 * visitor trigger was ever defined. Resolved here as click-to-log —
 * a skill pill counts as "viewed" when a visitor deliberately clicks
 * it (e.g. to see related projects), not on every page load, which
 * would flood the event table for every skill on every visit.
 */
function logSkillView(PDO $pdo, int $skillId, string $ipHash): void
{
    $stmt = $pdo->prepare("
        INSERT INTO skill_engagement_events (skill_id, event_type, ip_hash, created_at)
        VALUES (:skill_id, 'view', :ip_hash, NOW())
    ");
    $stmt->bindValue(':skill_id', $skillId, PDO::PARAM_INT);
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();
}

/**
 * Whether this visitor (identified by IP hash) has already liked this
 * project — used both to disable the button on load and to reject a
 * duplicate like server-side.
 */
function hasLikedProject(PDO $pdo, int $projectId, string $ipHash): bool
{
    $stmt = $pdo->prepare("
        SELECT 1 FROM project_engagement_events
        WHERE project_id = :project_id AND event_type = 'like' AND ip_hash = :ip_hash
        LIMIT 1
    ");
    $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();

    return (bool) $stmt->fetchColumn();
}

/**
 * Record a like event unless this visitor has already liked the
 * project. Returns true if a new like was recorded, false if it was
 * a duplicate — this is the actual anti-spam check for likes, since
 * the trending algorithm would otherwise be trivially gameable.
 */
function logProjectLike(PDO $pdo, int $projectId, string $ipHash): bool
{
    if (hasLikedProject($pdo, $projectId, $ipHash)) {
        return false;
    }

    $stmt = $pdo->prepare("
        INSERT INTO project_engagement_events (project_id, event_type, ip_hash, created_at)
        VALUES (:project_id, 'like', :ip_hash, NOW())
    ");
    $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();

    return true;
}

/**
 * All skills, ordered within each category by the same trending decay
 * score used elsewhere (admin-"featured" skills pinned first), then
 * grouped by category in PHP for easy display. Skills with no
 * category fall into an "Other" group rather than being dropped.
 */
function getSkillsByCategory(PDO $pdo): array
{
    $sql = "
        SELECT
            s.id,
            s.name,
            s.category,
            s.featured,
            COALESCE(SUM(
                (CASE e.event_type WHEN 'like' THEN :like_weight ELSE :view_weight END)
                * POW(0.5, TIMESTAMPDIFF(SECOND, e.created_at, NOW()) / (:half_life * 3600))
            ), 0) AS trending_score
        FROM skills s
        LEFT JOIN skill_engagement_events e ON e.skill_id = s.id
        GROUP BY s.id
        ORDER BY
            COALESCE(NULLIF(s.category, ''), 'zzz') ASC,
            s.featured DESC,
            trending_score DESC,
            s.name ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':like_weight', EVENT_WEIGHT_LIKE, PDO::PARAM_INT);
    $stmt->bindValue(':view_weight', EVENT_WEIGHT_VIEW, PDO::PARAM_INT);
    $stmt->bindValue(':half_life', TRENDING_HALF_LIFE_HOURS, PDO::PARAM_INT);
    $stmt->execute();

    $grouped = [];
    foreach ($stmt->fetchAll() as $row) {
        $category = ($row['category'] !== null && $row['category'] !== '') ? $row['category'] : 'Other';
        $grouped[$category][] = $row;
    }

    return $grouped;
}

/**
 * Whether a resume file has actually been uploaded to the server.
 *
 * There's no database table for this — see the flagged gap from the
 * page-structure plan. The resume is treated as a static file dropped
 * directly in the project folder (resume.pdf), checked for at request
 * time so the page can show a graceful empty state instead of a
 * broken link if it hasn't been added yet.
 */
function resumeFileExists(): bool
{
    return file_exists(__DIR__ . '/resume.pdf');
}

/**
 * How long a visitor must wait between contact form submissions,
 * in seconds. The rate limiter checks the most recent row in
 * contact_rate_limit_log for this IP hash against this window.
 */
const CONTACT_RATE_LIMIT_SECONDS = 60;

/**
 * Timestamp of this visitor's most recent contact form attempt
 * (successful or not), or null if they've never attempted one.
 */
function getLastContactAttempt(PDO $pdo, string $ipHash): ?string
{
    $stmt = $pdo->prepare("
        SELECT created_at FROM contact_rate_limit_log
        WHERE ip_hash = :ip_hash
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();

    $row = $stmt->fetch();
    return $row['created_at'] ?? null;
}

/**
 * Record a contact form attempt. Called once per allowed attempt
 * (i.e. NOT called again while a visitor is already inside the
 * rate-limit window), so repeatedly clicking submit while blocked
 * doesn't keep pushing the lockout further into the future.
 */
function logContactAttempt(PDO $pdo, string $ipHash): void
{
    $stmt = $pdo->prepare("
        INSERT INTO contact_rate_limit_log (ip_hash, created_at)
        VALUES (:ip_hash, NOW())
    ");
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();
}

/**
 * Validate contact form input. Returns an associative array of field
 * name => error message; an empty array means the input is valid.
 */
function validateContactInput(string $name, string $email, string $message): array
{
    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Please enter your name.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Name must be under 100 characters.';
    }

    if ($email === '') {
        $errors['email'] = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } elseif (mb_strlen($email) > 150) {
        $errors['email'] = 'Email must be under 150 characters.';
    }

    if ($message === '') {
        $errors['message'] = 'Please enter a message.';
    } elseif (mb_strlen($message) > 5000) {
        $errors['message'] = 'Message is too long (max 5000 characters).';
    }

    return $errors;
}

/**
 * Save an accepted contact submission. Only called after validation
 * passes AND the rate-limit check has already let the attempt through.
 */
function saveContactSubmission(PDO $pdo, string $name, string $email, string $message, string $ipHash): void
{
    $stmt = $pdo->prepare("
        INSERT INTO contact_submissions (name, email, message, ip_hash, status, created_at)
        VALUES (:name, :email, :message, :ip_hash, 'new', NOW())
    ");
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->bindValue(':message', $message, PDO::PARAM_STR);
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();
}

/* ============================================================
 * Admin: authentication
 * ============================================================ */

function verifyAdminLogin(PDO $pdo, string $username, string $password): ?array
{
    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admin_users WHERE username = :username LIMIT 1");
    $stmt->bindValue(':username', $username, PDO::PARAM_STR);
    $stmt->execute();
    $admin = $stmt->fetch();

    if ($admin === false || !password_verify($password, $admin['password_hash'])) {
        return null;
    }

    return $admin;
}

/* ============================================================
 * Admin: dashboard
 * ============================================================ */

function getRecentContactMessages(PDO $pdo, int $limit = 5): array
{
    $stmt = $pdo->prepare("
        SELECT id, name, email, message, created_at
        FROM contact_submissions
        WHERE status = 'new'
        ORDER BY created_at DESC
        LIMIT :limit
    ");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function countNewMessages(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM contact_submissions WHERE status = 'new'")->fetchColumn();
}

function countProjects(PDO $pdo): array
{
    $row = $pdo->query("SELECT COUNT(*) AS total, SUM(published) AS published FROM projects")->fetch();
    return ['total' => (int) $row['total'], 'published' => (int) ($row['published'] ?? 0)];
}

function countSkills(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
}

/* ============================================================
 * Admin: projects CRUD
 * ============================================================ */

function getAllProjectsForAdmin(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT id, title, slug, published, featured, updated_at
        FROM projects
        ORDER BY updated_at DESC
    ");

    return $stmt->fetchAll();
}

function getProjectByIdAdmin(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("
        SELECT id, title, slug, description, tech_stack, live_url, repo_url, image_path, published, featured, created_at, updated_at
        FROM projects
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    $row = $stmt->fetch();
    return $row ?: null;
}

function toggleProjectPublished(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare("UPDATE projects SET published = NOT published WHERE id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

/**
 * Flip a project's featured flag — the manual "pin to top" override,
 * closing the gap flagged in the page-structure plan (previously only
 * skills.featured existed).
 */
function toggleProjectFeatured(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare("UPDATE projects SET featured = NOT featured WHERE id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

/**
 * Delete an uploaded project image from disk. Only files inside /images that
 * match the random-name pattern produced by handleProjectImageUpload() are
 * removed, so a tampered image_path can never delete anything else.
 */
function deleteProjectImageFile(?string $imagePath): void
{
    $name = basename((string) $imagePath);
    if (preg_match('/^[a-f0-9]{16}\.(?:jpg|png|webp)$/', $name) !== 1) {
        return;
    }
    $file = __DIR__ . '/images/' . $name;
    if (is_file($file)) {
        @unlink($file);
    }
}

function deleteProject(PDO $pdo, int $id): void
{
    $project = getProjectByIdAdmin($pdo, $id);
    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    if ($project !== null) {
        deleteProjectImageFile($project['image_path'] ?? null);
    }
}

function validateProjectInput(string $title, string $slug, string $description = 'x', string $liveUrl = '', string $repoUrl = ''): array
{
    $errors = [];

    if ($description === '') {
        $errors['description'] = 'Add a short description so visitors know what the project is.';
    }
    if ($liveUrl !== '' && safeHttpUrl($liveUrl) === null) {
        $errors['live_url'] = 'Live URL must start with http:// or https://.';
    }
    if ($repoUrl !== '' && safeHttpUrl($repoUrl) === null) {
        $errors['repo_url'] = 'Repo URL must start with http:// or https://.';
    }

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    } elseif (mb_strlen($title) > 150) {
        $errors['title'] = 'Title must be under 150 characters.';
    }

    if ($slug === '') {
        $errors['slug'] = 'Slug is required.';
    } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        $errors['slug'] = 'Slug can only contain lowercase letters, numbers, and hyphens.';
    } elseif (mb_strlen($slug) > 160) {
        $errors['slug'] = 'Slug must be under 160 characters.';
    }

    return $errors;
}

function generateSlug(string $title): string
{
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim((string) $slug, '-');

    return $slug !== '' ? $slug : 'project';
}

function slugExists(PDO $pdo, string $slug, ?int $excludeId = null): bool
{
    $sql = "SELECT 1 FROM projects WHERE slug = :slug";
    if ($excludeId !== null) {
        $sql .= " AND id != :exclude_id";
    }
    $sql .= " LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
    if ($excludeId !== null) {
        $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
    }
    $stmt->execute();

    return (bool) $stmt->fetchColumn();
}

function handleProjectImageUpload(array $file): array
{
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $maxBytes = 2 * 1024 * 1024; // 2MB
    $temporaryPath = (string) ($file['tmp_name'] ?? '');

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || $temporaryPath === ''
        || !is_uploaded_file($temporaryPath)) {
        return ['path' => null, 'error' => 'Upload failed. Please choose the image again.'];
    }

    $fileSize = (int) ($file['size'] ?? 0);
    if ($fileSize <= 0 || $fileSize > $maxBytes) {
        return ['path' => null, 'error' => 'Image must be larger than 0 bytes and under 2MB.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        return ['path' => null, 'error' => 'The server cannot validate image uploads right now.'];
    }
    $mime = finfo_file($finfo, $temporaryPath);
    finfo_close($finfo);

    if (!isset($allowed[$mime]) || @getimagesize($temporaryPath) === false) {
        return ['path' => null, 'error' => 'Only valid JPG, PNG, or WEBP images are allowed.'];
    }

    $uploadDir = __DIR__ . '/images';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['path' => null, 'error' => 'The image folder could not be created.'];
    }

    $filename = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($temporaryPath, $destination)) {
        return ['path' => null, 'error' => 'Could not save the uploaded image.'];
    }

    return ['path' => BASE_URL . '/images/' . $filename, 'error' => null];
}

function createProject(PDO $pdo, array $data): int
{
    $stmt = $pdo->prepare("
        INSERT INTO projects (title, slug, description, tech_stack, live_url, repo_url, image_path, published, featured, created_at, updated_at)
        VALUES (:title, :slug, :description, :tech_stack, :live_url, :repo_url, :image_path, :published, :featured, NOW(), NOW())
    ");
    $stmt->bindValue(':title', $data['title'], PDO::PARAM_STR);
    $stmt->bindValue(':slug', $data['slug'], PDO::PARAM_STR);
    $stmt->bindValue(':description', $data['description'], PDO::PARAM_STR);
    $stmt->bindValue(':tech_stack', $data['tech_stack'] !== '' ? $data['tech_stack'] : null, PDO::PARAM_STR);
    $stmt->bindValue(':live_url', $data['live_url'] !== '' ? $data['live_url'] : null, PDO::PARAM_STR);
    $stmt->bindValue(':repo_url', $data['repo_url'] !== '' ? $data['repo_url'] : null, PDO::PARAM_STR);
    $stmt->bindValue(':image_path', !empty($data['image_path']) ? $data['image_path'] : null, PDO::PARAM_STR);
    $stmt->bindValue(':published', $data['published'], PDO::PARAM_INT);
    $stmt->bindValue(':featured', $data['featured'] ?? 0, PDO::PARAM_INT);
    $stmt->execute();

    return (int) $pdo->lastInsertId();
}

function updateProject(PDO $pdo, int $id, array $data): void
{
    $stmt = $pdo->prepare("
        UPDATE projects SET
            title = :title,
            slug = :slug,
            description = :description,
            tech_stack = :tech_stack,
            live_url = :live_url,
            repo_url = :repo_url,
            image_path = :image_path,
            published = :published,
            featured = :featured,
            updated_at = NOW()
        WHERE id = :id
    ");
    $stmt->bindValue(':title', $data['title'], PDO::PARAM_STR);
    $stmt->bindValue(':slug', $data['slug'], PDO::PARAM_STR);
    $stmt->bindValue(':description', $data['description'], PDO::PARAM_STR);
    $stmt->bindValue(':tech_stack', $data['tech_stack'] !== '' ? $data['tech_stack'] : null, PDO::PARAM_STR);
    $stmt->bindValue(':live_url', $data['live_url'] !== '' ? $data['live_url'] : null, PDO::PARAM_STR);
    $stmt->bindValue(':repo_url', $data['repo_url'] !== '' ? $data['repo_url'] : null, PDO::PARAM_STR);
    $stmt->bindValue(':image_path', !empty($data['image_path']) ? $data['image_path'] : null, PDO::PARAM_STR);
    $stmt->bindValue(':published', $data['published'], PDO::PARAM_INT);
    $stmt->bindValue(':featured', $data['featured'] ?? 0, PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

/* ============================================================
 * Admin: skills CRUD
 * ============================================================ */

function getAllSkillsForAdmin(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT id, name, category, featured
        FROM skills
        ORDER BY COALESCE(NULLIF(category, ''), 'zzz') ASC, name ASC
    ");

    return $stmt->fetchAll();
}

function validateSkillInput(string $name, string $category = ''): array
{
    $errors = [];

    if (mb_strlen($category) > 50) {
        $errors['category'] = 'Category must be under 50 characters.';
    }

    if ($name === '') {
        $errors['name'] = 'Name is required.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Name must be under 100 characters.';
    }

    return $errors;
}

function skillNameExists(PDO $pdo, string $name, ?int $excludeId = null): bool
{
    $sql = "SELECT 1 FROM skills WHERE name = :name";
    if ($excludeId !== null) {
        $sql .= " AND id != :exclude_id";
    }
    $sql .= " LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    if ($excludeId !== null) {
        $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
    }
    $stmt->execute();

    return (bool) $stmt->fetchColumn();
}

function createSkill(PDO $pdo, string $name, string $category, int $featured): void
{
    $stmt = $pdo->prepare("
        INSERT INTO skills (name, category, featured, created_at)
        VALUES (:name, :category, :featured, NOW())
    ");
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':category', $category !== '' ? $category : null, PDO::PARAM_STR);
    $stmt->bindValue(':featured', $featured, PDO::PARAM_INT);
    $stmt->execute();
}

function toggleSkillFeatured(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare("UPDATE skills SET featured = NOT featured WHERE id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function deleteSkill(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare("DELETE FROM skills WHERE id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

/**
 * A single skill by id, for the edit form.
 */
function getSkillById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, name, category, featured FROM skills WHERE id = :id LIMIT 1");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Update an existing skill's name, category, and featured flag.
 */
function updateSkill(PDO $pdo, int $id, string $name, string $category, int $featured): void
{
    $stmt = $pdo->prepare("
        UPDATE skills SET name = :name, category = :category, featured = :featured
        WHERE id = :id
    ");
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':category', $category !== '' ? $category : null, PDO::PARAM_STR);
    $stmt->bindValue(':featured', $featured, PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

/* ============================================================
 * Admin: contact submissions viewer
 * ============================================================ */

/**
 * All contact submissions, optionally filtered by status, newest
 * first. Includes ip_hash so the viewer can show a soft spam signal
 * (attempt frequency from the same sender) without a dedicated flag
 * column in the schema.
 */
function getAllContactSubmissions(PDO $pdo, ?string $statusFilter = null): array
{
    $sql = "SELECT id, name, email, message, status, ip_hash, created_at FROM contact_submissions";
    if ($statusFilter !== null) {
        $sql .= " WHERE status = :status";
    }
    $sql .= " ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    if ($statusFilter !== null) {
        $stmt->bindValue(':status', $statusFilter, PDO::PARAM_STR);
    }
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Mark a submission as read or archived.
 */
function updateContactStatus(PDO $pdo, int $id, string $status): void
{
    $stmt = $pdo->prepare("UPDATE contact_submissions SET status = :status WHERE id = :id");
    $stmt->bindValue(':status', $status, PDO::PARAM_STR);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

/**
 * How many contact-form attempts (successful or blocked) have been
 * logged from this sender's IP hash in total. Used as a soft spam
 * signal in the viewer — there's no dedicated "flagged" column in
 * the schema, so this cross-references the rate-limit log instead.
 */
function countRateLimitAttemptsForIp(PDO $pdo, string $ipHash): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM contact_rate_limit_log WHERE ip_hash = :ip_hash");
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();

    return (int) $stmt->fetchColumn();
}

/* ============================================================
 * Admin: GitHub sync
 * ============================================================ */

/**
 * Low-level GitHub API request. Returns [body, rawResponseHeaders].
 * Throws RuntimeException on network failure or a 4xx/5xx response,
 * so the caller can catch it and show a friendly error without
 * touching the existing cache.
 */
function githubApiRequestWithHeaders(string $url, array $headers): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('Could not initialize the GitHub request.');
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
    ]);

    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('GitHub request failed: ' . $error);
    }

    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $responseHeaders = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);

    if ($statusCode >= 400) {
        if ($statusCode === 401) {
            $message = 'GitHub rejected the access token (HTTP 401). Leave the token box empty, or paste a valid token.';
        } elseif ($statusCode === 403 || $statusCode === 429) {
            $message = "GitHub's rate limit was reached (HTTP {$statusCode}). Wait before retrying, or add a personal access token.";
        } elseif ($statusCode === 404) {
            $message = 'GitHub could not find the requested user or repository. Check the username and try again.';
        } else {
            $message = "GitHub API returned HTTP {$statusCode}.";
        }
        throw new RuntimeException($message, $statusCode);
    }

    return [$body, $responseHeaders];
}

/**
 * Approximate total commit count for one repo, using GitHub's
 * pagination trick: requesting 1 commit per page and reading the
 * "last" page number out of the Link response header, rather than
 * downloading every commit.
 */
function fetchRepoCommitCount(string $fullName, array $headers): int
{
    [$body, $responseHeaders] = githubApiRequestWithHeaders(
        "https://api.github.com/repos/{$fullName}/commits?per_page=1",
        $headers
    );

    if (preg_match('/<[^>]*[?&]page=(\d+)[^>]*>;\s*rel="last"/', $responseHeaders, $m)) {
        return (int) $m[1];
    }

    // No "last" link means the repo has 0 or 1 commits total.
    $decoded = json_decode($body, true);
    return is_array($decoded) ? count($decoded) : 0;
}

/**
 * Fetch live stats from GitHub for a username: public non-fork repo
 * count, a language breakdown, and an approximate total commit count.
 * Commit counts are capped to the first 15 repos to keep this within
 * a reasonable request budget — GitHub has no single endpoint that
 * returns a account-wide commit total directly.
 */
function fetchGithubStats(string $username, string $token = ''): array
{
    $headers = ['User-Agent: PortfolioForge-Sync', 'Accept: application/vnd.github+json'];
    if ($token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    // GitHub returns at most 100 repositories per page. Read up to 10 pages
    // so profiles with more than 100 public repositories are not undercounted.
    $ownRepos = [];
    for ($page = 1; $page <= 10; $page++) {
        [$reposJson, $responseHeaders] = githubApiRequestWithHeaders(
            'https://api.github.com/users/' . rawurlencode($username) . '/repos?per_page=100&type=owner&page=' . $page,
            $headers
        );

        $repos = json_decode($reposJson, true);
        if (!is_array($repos)) {
            throw new RuntimeException('Unexpected response from GitHub when listing repositories.');
        }

        foreach ($repos as $repo) {
            if (is_array($repo) && empty($repo['fork']) && !empty($repo['full_name'])) {
                $ownRepos[] = $repo;
            }
        }

        if ($repos === [] || !preg_match('/<[^>]*[?&]page=\d+[^>]*>;\s*rel="next"/i', $responseHeaders)) {
            break;
        }
    }

    $repoCount = count($ownRepos);
    $languages = [];
    foreach ($ownRepos as $repo) {
        if (!empty($repo['language'])) {
            $languages[$repo['language']] = ($languages[$repo['language']] ?? 0) + 1;
        }
    }
    arsort($languages);

    // GitHub has no account-wide commit-count endpoint. This is an estimate
    // from the first 15 owned repositories, intentionally limiting API use.
    $commitCount = 0;
    foreach (array_slice($ownRepos, 0, 15) as $repo) {
        try {
            $commitCount += fetchRepoCommitCount($repo['full_name'], $headers);
        } catch (RuntimeException $e) {
            if (in_array($e->getCode(), [401, 403, 429], true)) {
                throw $e;
            }
            // Empty repositories, inaccessible repos or renamed repos are skipped.
            continue;
        }
    }

    return ['repoCount' => $repoCount, 'commitCount' => $commitCount, 'languages' => $languages];
}

/**
 * Save fetched stats into github_cache. Updates the existing row if
 * one already exists (so the table holds one current snapshot, per
 * the schema's design intent) rather than growing a new row every sync.
 */
function saveGithubCache(PDO $pdo, int $repoCount, int $commitCount, array $topLanguages): void
{
    $languagesJson = json_encode(array_slice($topLanguages, 0, 6, true));
    $existingId = $pdo->query("SELECT id FROM github_cache ORDER BY last_synced_at DESC LIMIT 1")->fetchColumn();

    if ($existingId) {
        $stmt = $pdo->prepare("
            UPDATE github_cache SET
                public_repo_count = :repo_count,
                total_commit_count = :commit_count,
                top_languages = :languages,
                last_synced_at = NOW()
            WHERE id = :id
        ");
        $stmt->bindValue(':id', $existingId, PDO::PARAM_INT);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO github_cache (public_repo_count, total_commit_count, top_languages, last_synced_at, created_at)
            VALUES (:repo_count, :commit_count, :languages, NOW(), NOW())
        ");
    }

    $stmt->bindValue(':repo_count', $repoCount, PDO::PARAM_INT);
    $stmt->bindValue(':commit_count', $commitCount, PDO::PARAM_INT);
    $stmt->bindValue(':languages', $languagesJson, PDO::PARAM_STR);
    $stmt->execute();
}


/* ============================================================
 * Admin: login throttling
 * ============================================================ */

const LOGIN_MAX_FAILURES = 5;
const LOGIN_WINDOW_MINUTES = 15;

/** Create the throttle table on first use so existing installs upgrade without a manual SQL step. */
function ensureLoginAttemptTable(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin_login_attempts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ip_hash CHAR(64) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_login_attempts_ip_created (ip_hash, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $done = true;
}

function countRecentLoginFailures(PDO $pdo, string $ipHash): int
{
    ensureLoginAttemptTable($pdo);
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM admin_login_attempts
        WHERE ip_hash = :ip_hash AND created_at > (NOW() - INTERVAL " . LOGIN_WINDOW_MINUTES . " MINUTE)
    ");
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

function recordLoginFailure(PDO $pdo, string $ipHash): void
{
    ensureLoginAttemptTable($pdo);
    $stmt = $pdo->prepare("INSERT INTO admin_login_attempts (ip_hash, created_at) VALUES (:ip_hash, NOW())");
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();
}

function clearLoginFailures(PDO $pdo, string $ipHash): void
{
    ensureLoginAttemptTable($pdo);
    $stmt = $pdo->prepare("DELETE FROM admin_login_attempts WHERE ip_hash = :ip_hash");
    $stmt->bindValue(':ip_hash', $ipHash, PDO::PARAM_STR);
    $stmt->execute();
}
