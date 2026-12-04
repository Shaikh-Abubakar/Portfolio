<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$pageTitle = 'Resume';
$pageDescription = 'View or download my résumé as a PDF.';
$hasResume = resumeFileExists();

require __DIR__ . '/header.php';
?>

<section class="page-head wrap">
    <p class="hero__kicker">CV</p>
    <h1 class="page-head__title">Resume</h1>
    <p class="page-head__lede">
        <?= $hasResume ? 'View it inline below, or download a copy.' : "A resume hasn't been uploaded yet." ?>
    </p>
</section>

<section class="section wrap section--flush-top">
    <?php if ($hasResume): ?>
        <a href="<?= BASE_URL ?>/resume.pdf" class="btn btn--primary resume-download" download>
            Download PDF
        </a>
        <div class="resume-viewer">
            <iframe src="<?= BASE_URL ?>/resume.pdf" title="Resume" loading="lazy"></iframe>
        </div>
    <?php else: ?>
        <p class="empty-state">Check back soon — a downloadable resume will appear here once it's added.</p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
