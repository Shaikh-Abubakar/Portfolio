    </main>
    <footer class="site-footer">
        <div class="wrap site-footer__row">
            <p>&copy; <?= date('Y') ?> <?= h(SITE_OWNER !== '' ? SITE_OWNER : SITE_NAME) ?>. Made with care, coffee and a little motion.</p>
            <nav class="site-footer__links" aria-label="Social links">
                <?php if (SITE_GITHUB_URL !== '' && safeHttpUrl(SITE_GITHUB_URL) !== null): ?>
                    <a href="<?= h(SITE_GITHUB_URL) ?>" target="_blank" rel="noopener noreferrer">GitHub</a>
                <?php endif; ?>
                <?php if (SITE_LINKEDIN_URL !== '' && safeHttpUrl(SITE_LINKEDIN_URL) !== null): ?>
                    <a href="<?= h(SITE_LINKEDIN_URL) ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                <?php endif; ?>
                <?php if (SITE_EMAIL !== '' && filter_var(SITE_EMAIL, FILTER_VALIDATE_EMAIL)): ?>
                    <a href="mailto:<?= h(SITE_EMAIL) ?>">Email</a>
                <?php endif; ?>
                <a href="#main-content">Back to top ↑</a>
            </nav>
        </div>
    </footer>
</body>
</html>
