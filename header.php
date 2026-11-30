<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? h($pageTitle) . ' — PortfolioForge' : 'PortfolioForge' ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
</head>
<body>
    <header class="site-header">
        <div class="wrap site-header__row">
            <a href="<?= BASE_URL ?>/" class="site-header__mark">PortfolioForge</a>
            <nav class="site-nav">
                <a href="<?= BASE_URL ?>/">Home</a>
                <a href="<?= BASE_URL ?>/projects.php">Projects</a>
                <a href="<?= BASE_URL ?>/skills.php">Skills</a>
                <a href="<?= BASE_URL ?>/contact.php">Contact</a>
            </nav>
        </div>
    </header>
    <main>
