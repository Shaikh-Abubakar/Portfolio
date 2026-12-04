# Change log

## Aurora redesign and hardening - December 2026

### Visual redesign
- New light "Aurora" theme: drifting pastel colour blobs, violet/pink/coral/teal accents, Bricolage Grotesque + Plus Jakarta Sans.
- Animations: rotating hero word, morphing gradient orb, floating stat cards, skills marquee, count-up numbers, animated language bars, scroll reveals, cursor spotlight and tilt on cards, button shine, confetti on like/contact success, scroll-progress bar.
- Tech stacks render as colour-coded chips; image placeholders show the project initial.
- All motion respects `prefers-reduced-motion`; the site still works without JavaScript.
- Admin area restyled to match.

### Fixes
- Contact form: validation errors no longer count toward the rate limit; added honeypot field.
- Dashboard "new messages" now shows the real count (was capped at 5).
- Admin login throttling: 5 failures / 15 minutes / IP (table `admin_login_attempts` is created automatically).
- Deleting or replacing a project image now removes the old file from disk.
- Project form: description required; live/repo URLs must be http(s); skill category length error is now displayed.
- MySQL session time zone is synced to PHP so relative times and rate limits are accurate.
- Mobile horizontal overflow from the tilted marquee removed.

### Additions
- `BASE_URL` is auto-detected from the install folder (override with `base_url` / `PORTFOLIO_BASE_URL`), fixing unstyled pages when the folder is not named `portfolio website`.
- Configurable site name, owner name, tagline and social links (`config.local.php` or `SITE_*` env vars).
- Open Graph/description tags, favicon, `robots.txt`, `noindex` on admin pages.
- "Reply by email" link on admin messages.
- `.htaccess`: also blocks README.md; adds compression and caching.
- Rewritten README with screenshots.

### Compatibility
- Still PHP + MySQL with vanilla HTML/CSS/JS; table names, data, images and default `BASE_URL` unchanged.
