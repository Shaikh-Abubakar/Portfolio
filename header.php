<?php
declare(strict_types=1);

$currentFile = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$activePage = match ($currentFile) {
    'projects.php', 'project.php' => 'projects',
    'skills.php' => 'skills',
    'contact.php' => 'contact',
    default => 'home',
};
$pageDescription = $pageDescription ?? 'A personal portfolio of web projects, skills, and ways to get in touch.';
$pageImage = $pageImage ?? null;
$fullTitle = isset($pageTitle) ? $pageTitle . ' — ' . SITE_NAME : SITE_NAME;
$favicon = "data:image/svg+xml," . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6c4cff"/><stop offset="1" stop-color="#ff4fa3"/></linearGradient></defs><rect width="64" height="64" rx="18" fill="url(#g)"/><path d="M22 46V18h12a10 10 0 0 1 0 20H22" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/></svg>'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fbf9ff">
    <meta name="color-scheme" content="light">
    <meta name="description" content="<?= h($pageDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= h(SITE_NAME) ?>">
    <meta property="og:title" content="<?= h($fullTitle) ?>">
    <meta property="og:description" content="<?= h($pageDescription) ?>">
<?php if ($pageImage !== null): ?>
    <meta property="og:image" content="<?= h($pageImage) ?>">
<?php endif; ?>
    <title><?= h($fullTitle) ?></title>
    <link rel="icon" href="<?= h($favicon) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap">
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css?v=aurora-20261204">
    <script src="<?= BASE_URL ?>/assets/js/site.js?v=aurora-20261204" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <div class="scroll-progress" aria-hidden="true"><span></span></div>
    <div class="bg-blobs" aria-hidden="true"><i></i><i></i><i></i><i></i></div>

    <header class="site-header">
        <div class="wrap site-header__row">
            <a href="<?= BASE_URL ?>/" class="site-header__mark" aria-label="<?= h(SITE_NAME) ?> home">
                <span class="site-header__logo" aria-hidden="true">P</span>
                <span><?= h(SITE_NAME) ?></span>
            </a>
            <nav class="site-nav" aria-label="Main navigation">
                <a href="<?= BASE_URL ?>/"<?= $activePage === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
                <a href="<?= BASE_URL ?>/projects.php"<?= $activePage === 'projects' ? ' aria-current="page"' : '' ?>>Projects</a>
                <a href="<?= BASE_URL ?>/skills.php"<?= $activePage === 'skills' ? ' aria-current="page"' : '' ?>>Skills</a>
                <a href="<?= BASE_URL ?>/contact.php"<?= $activePage === 'contact' ? ' aria-current="page"' : '' ?>>Contact</a>
            </nav>
        </div>
    </header>
    <main id="main-content">
