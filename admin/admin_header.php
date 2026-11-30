<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? h($pageTitle) . ' — Admin — PortfolioForge' : 'Admin — PortfolioForge' ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a href="<?= BASE_URL ?>/admin/index.php" class="admin-sidebar__mark">PortfolioForge</a>
            <nav class="admin-nav">
                <a href="<?= BASE_URL ?>/admin/index.php" class="admin-nav__item<?= ($activeNav ?? '') === 'dashboard' ? ' admin-nav__item--active' : '' ?>">Dashboard</a>
                <a href="<?= BASE_URL ?>/admin/projects.php" class="admin-nav__item<?= ($activeNav ?? '') === 'projects' ? ' admin-nav__item--active' : '' ?>">Projects</a>
                <a href="<?= BASE_URL ?>/admin/skills.php" class="admin-nav__item<?= ($activeNav ?? '') === 'skills' ? ' admin-nav__item--active' : '' ?>">Skills</a>
                <a href="<?= BASE_URL ?>/admin/contact.php" class="admin-nav__item<?= ($activeNav ?? '') === 'contact' ? ' admin-nav__item--active' : '' ?>">Contact</a>
                <a href="<?= BASE_URL ?>/admin/github.php" class="admin-nav__item<?= ($activeNav ?? '') === 'github' ? ' admin-nav__item--active' : '' ?>">GitHub</a>
            </nav>
            <div class="admin-sidebar__footer">
                <a href="<?= BASE_URL ?>/" class="admin-nav__item" target="_blank">View site &#8599;</a>
                <a href="<?= BASE_URL ?>/admin/logout.php" class="admin-nav__item admin-nav__item--logout">Logout</a>
            </div>
        </aside>
        <main class="admin-main">
