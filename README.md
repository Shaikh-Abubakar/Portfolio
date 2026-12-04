<div align="center">

# PortfolioForge

**A colourful, animated, database-backed portfolio — PHP + MySQL, no build step.**

![PHP 8.0+](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL 5.7+ / MariaDB 10.3+](https://img.shields.io/badge/MySQL-5.7%2B%20%2F%20MariaDB%2010.3%2B-4479A1?logo=mysql&logoColor=white)
![Vanilla JS](https://img.shields.io/badge/Front%20end-HTML%20%C2%B7%20CSS%20%C2%B7%20vanilla%20JS-ff4fa3)
![Theme](https://img.shields.io/badge/Theme-light%20%22Aurora%22-6c4cff)

<img src="docs/screenshots/home.webp" alt="PortfolioForge home page: light theme with an animated gradient orb, rotating headline and floating stat cards" width="880">

</div>

---

## Contents

[Features](#features) · [Quick start](#quick-start) · [Configuration](#configuration) · [Make it yours](#make-it-yours) · [Admin guide](#admin-guide) · [Design system](#design-system-and-animations) · [How ranking works](#how-trending-and-engagement-work) · [Security](#security-and-privacy) · [Project structure](#project-structure) · [Upgrading](#upgrading-from-an-earlier-version) · [Troubleshooting](#troubleshooting) · [Deployment](#deployment) · [Limitations](#known-limitations)

## Features

**Public site**

- **Home** – animated hero with a rotating headline word, live stat cards, a skills marquee, trending projects, GitHub stats with language bars, and a call-to-action.
- **Projects** – responsive card grid with exact-match technology filters, cursor-spotlight and 3D tilt hover, and project detail pages with live/source links, views and a like button.
- **Skills** – grouped by category, featured skills highlighted, click-to-count engagement.
- **Contact** – validated form with CSRF protection, a honeypot, and a 60-second rate limit that only counts *successful* messages (a typo never locks anyone out).
- **Résumé** – inline viewer and download for `resume.pdf`, shown only when the file exists.
- Accessible by default: skip link, visible focus rings, semantic landmarks, `prefers-reduced-motion` support, and everything works with JavaScript disabled.

**Admin dashboard**

- Projects: create, edit, publish/unpublish, feature, delete, with validated image upload (JPG/PNG/WEBP, 2 MB). Replaced or deleted projects also remove their image file.
- Skills: quick-add, edit, feature, delete.
- Contact inbox: filter by status, mark read, archive, and **reply by email** in one click.
- GitHub sync: repositories, languages and estimated commits cached in the database.
- Login throttling: 5 failed attempts per IP in 15 minutes triggers a temporary lockout.

<table>
<tr>
<td width="68%"><img src="docs/screenshots/admin-dashboard.webp" alt="Admin dashboard"></td>
<td width="32%"><img src="docs/screenshots/mobile.webp" alt="Mobile layout"></td>
</tr>
</table>

## Quick start

### Requirements

| Needed | Why |
|---|---|
| PHP **8.0+** with `pdo_mysql`, `mbstring`, `curl`, `fileinfo` | database, string handling, GitHub sync, upload validation |
| MySQL **5.7+** or MariaDB **10.3+** | storage |
| Apache with `.htaccess` enabled (or Nginx with equivalent rules) | access rules and upload hardening |

No Node, Composer, framework or API key is needed. The only external request the browser makes is to Google Fonts; if that is blocked the site falls back to system fonts and still looks good.

### Option A – XAMPP / WAMP / MAMP

1. Start **Apache** and **MySQL**.
2. Put the project files directly in `C:\xampp\htdocs\portfolio website\` (so `index.php` and `style.css` sit side by side). When asked to merge or replace, choose **Yes / Replace** — do not create a nested folder.
3. Open **phpMyAdmin → Import** and import `schema.sql`. It creates the `portfolio` database and all tables (no sample data).
4. Copy `config.local.example.php` to `config.local.php` and adjust the database user/password if yours differ from the XAMPP defaults.
5. Visit `http://localhost/portfolio%20website/admin/create_admin.php` and create your admin account.
6. **Delete `admin/create_admin.php`.**
7. Open `http://localhost/portfolio%20website/` and sign in at `/admin/login.php` to add your content.

### Option B – PHP's built-in server (fastest for development)

```bash
# 1. Create the database and a user (MySQL/MariaDB must be running)
mysql -u root -p < schema.sql
mysql -u root -p -e "CREATE USER 'pf'@'localhost' IDENTIFIED BY 'change-me'; GRANT ALL ON portfolio.* TO 'pf'@'localhost';"

# 2. Serve the project from the domain root
DB_USER=pf DB_PASS=change-me php -S 127.0.0.1:8080

# 3. Create your admin account, then delete admin/create_admin.php
#    http://127.0.0.1:8080/admin/create_admin.php
```

The base path is auto-detected, so `PORTFOLIO_BASE_URL` is only needed for unusual setups (reverse proxies, rewritten paths).

## Configuration

Settings are read in this order: **environment variable → `config.local.php` → default.**

| Setting | Env var | `config.local.php` key | Default |
|---|---|---|---|
| Base URL path | `PORTFOLIO_BASE_URL` | `base_url` | `auto` (detected from the folder name) |
| DB host / port | `DB_HOST` / `DB_PORT` | `db_host` / `db_port` | `localhost` / `3306` |
| DB name | `DB_NAME` | `db_name` | `portfolio` |
| DB user / password | `DB_USER` / `DB_PASS` | `db_user` / `db_pass` | `root` / *(empty)* |
| Site name | `SITE_NAME` | `site_name` | `PortfolioForge` |
| Your name | `SITE_OWNER` | `owner_name` | *(empty)* |
| Hero sentence | `SITE_TAGLINE` | `tagline` | a short generic sentence |
| GitHub / LinkedIn URL | `SITE_GITHUB_URL` / `SITE_LINKEDIN_URL` | `github_url` / `linkedin_url` | *(empty)* |
| Contact email in footer | `SITE_EMAIL` | `email` | *(empty)* |

- `config.local.php` is git-ignored and blocked by `.htaccess`. Never commit credentials.
- The empty-password `root` default exists only so a fresh XAMPP works. On a real server use a dedicated, least-privilege database user.
- **Base URL and images:** uploaded image paths are stored with the base path. If you must change `base_url` later, update them once (after a backup):
  ```sql
  UPDATE projects SET image_path = REPLACE(image_path, '/portfolio website/', '/portfolio/');
  ```
- Using a different database name? Change the `CREATE DATABASE` / `USE` lines at the top of `schema.sql` and set `DB_NAME`.

## Make it yours

| I want to… | Where |
|---|---|
| Change the rotating hero words | `data-words="web,interfaces,products,details"` in `index.php` |
| Change the hero headline | the `<h1 class="hero__title">` in `index.php` |
| Change colours | CSS variables at the top of `style.css` (`--violet`, `--pink`, `--coral`, `--teal`, `--amber`, `--bg`, `--ink`) |
| Change fonts | the Google Fonts `<link>` in `header.php` and `--font-display` / `--font-body` in `style.css` |
| Add a résumé | drop a file named `resume.pdf` next to `index.php` |
| Add your name/links | `config.local.php` (see table above) |
| Slow down or remove an animation | the keyframes at the bottom of `style.css`; JS effects live in `assets/js/site.js` |

After editing `style.css` or `site.js`, bump the `?v=aurora-…` query string in `header.php` (and the admin/login headers) so browsers fetch the new file.

## Admin guide

| Page | URL | What it does |
|---|---|---|
| Login | `/admin/login.php` | username + password, CSRF-protected, throttled |
| Dashboard | `/admin/index.php` | counts, newest unread messages, GitHub cache status |
| Projects | `/admin/projects.php` | publish toggle, feature toggle, edit, delete |
| Skills | `/admin/skills.php` | quick add and manage |
| Contact | `/admin/contact.php` | inbox with Read / Archive / **Reply by email** |
| GitHub | `/admin/github.php` | sync repository, language and commit statistics |

**Project tips**

- *Tech stack* is comma-separated (`PHP, MySQL, JavaScript`); each item becomes a colour-coded chip and a filter on the Projects page.
- Slug is optional — it is generated from the title. Live and repo URLs must start with `http://` or `https://`.
- A description is required. Screenshots look best at 16:10 and are cropped from the top.
- *Featured* pins a project/skill above engagement-ranked items.

**Forgot your password?** `create_admin.php` locks itself once an admin exists, and you are told to delete it. To reset: temporarily re-upload `admin/create_admin.php`, log in, open it to set a new password, then delete it again. Or set a hash directly:

```bash
php -r "echo password_hash('your-new-password', PASSWORD_DEFAULT), PHP_EOL;"
# then: UPDATE admin_users SET password_hash='<hash>' WHERE username='admin';
```

### GitHub statistics

1. Admin → **GitHub**, enter a username (plain name, `@name` or a profile URL all work).
2. A personal access token is optional; it only raises GitHub's API rate limit and is **not stored**.
3. Click **Refresh now**. If a sync fails, the previous snapshot stays visible.

Up to 1,000 owned, non-fork public repositories are counted. Commits are *estimated* from the first 15 repositories, so treat that figure as approximate.

## Design system and animations

**"Aurora" light theme** – an airy off-white canvas with slowly drifting pastel colour blobs, ink-indigo text, and a violet → pink → coral brand gradient. Headings use *Bricolage Grotesque*, body text *Plus Jakarta Sans* (system-font fallback).

| Animation | Where | Technique |
|---|---|---|
| Drifting colour blobs | every page | CSS keyframes (transform only) |
| Staggered hero entrance, shimmering gradient headline | home | CSS |
| Rotating headline word | home | small JS swap |
| Morphing, spinning gradient orb + floating stat cards + twinkling sparkles | home | CSS |
| Skills marquee (pauses on hover) | home | CSS |
| Count-up numbers, animated language bars | home | IntersectionObserver |
| Scroll-reveal for cards, headings and forms | all pages | IntersectionObserver |
| Cursor spotlight and 3D tilt on cards | projects, home, admin | pointer events |
| Shine sweep and arrow-slide on buttons | all pages | CSS |
| Confetti burst on like / contact success | detail, contact | tiny JS |
| Scroll-progress bar, header blur-on-scroll | all pages | JS + CSS |
| Heart pop, input shake on error, toggle slide | forms / likes | CSS |

Everything respects `prefers-reduced-motion`: movement is switched off, layout and colour stay. Touch devices skip the hover-only effects. Most animations use only `transform`/`opacity`, so they stay smooth on modest hardware.

## How trending and engagement work

- A **view** is logged once per browser session after the project page renders. A **like** is limited to one per project and IP hash.
- Each event's weight decays with a 7-day half-life: a like is worth 3, a view 1.
- Order on the site is: featured first, then time-decayed score, then newest.
- Skills use the same score; a skill counts as viewed when a visitor deliberately clicks it.

## Security and privacy

- PDO prepared statements everywhere; all output escaped with `h()`.
- CSRF tokens on every form, including logout (POST only).
- Sessions are HTTP-only, `SameSite=Lax`, `Secure` over HTTPS, with ID regeneration on login.
- Admin login throttling (5 failures / 15 min / IP); the table is created automatically.
- Uploads: size, MIME and image-data checks, random file names, and no PHP execution inside `images/`.
- Admin-entered links are only rendered if they are real `http(s)` URLs, which blocks `javascript:` links.
- Contact form: honeypot field plus rate limit. Security headers (`nosniff`, `Referrer-Policy`, `X-Frame-Options`, `Permissions-Policy`) are sent by `db.php`.
- IP addresses are stored only as SHA-256 hashes. The contact form stores names, emails and messages — delete them according to your privacy obligations.
- Admin pages are `noindex`. Use HTTPS in production.

## Project structure

```text
.
├── admin/                    Admin pages (login, dashboard, projects, skills, contact, GitHub)
├── assets/js/site.js         All front-end animation and enhancement code
├── docs/screenshots/         Images used in this README
├── images/                   Project screenshots (uploads land here)
├── .htaccess                 Access rules, compression, caching
├── config.local.example.php  Copy to config.local.php
├── contact.php  index.php  project.php  projects.php  resume.php  skills.php
├── db.php                    Configuration, PDO connection, security headers, timezone sync
├── functions.php             Queries, validation, ranking, GitHub sync, helpers
├── header.php  footer.php    Shared layout, SEO/Open Graph tags
├── schema.sql                Database for a clean install
├── session.php               Session cookie settings
├── style.css                 Theme, layout, animations, admin styles
├── robots.txt                Blocks /admin/ and tracking endpoints (when served from the domain root)
├── track_*.php               POST-only view/like/skill endpoints
├── CHANGES.md                Change log
└── resume.pdf                Optional résumé
```

Database tables: `admin_users`, `admin_login_attempts`, `projects`, `project_engagement_events`, `skills`, `skill_engagement_events`, `contact_submissions`, `contact_rate_limit_log`, `github_cache`.

## Upgrading from an earlier version

1. Back up the database, `images/` and `resume.pdf`, then copy the new files over the old ones.
2. **No manual SQL is required** — the new `admin_login_attempts` table is created automatically on first login attempt (and is included in `schema.sql` for fresh installs).
3. Existing projects, skills, images and `BASE_URL` values keep working. Optionally add the new `site_name`, `owner_name`, `tagline` and social keys to `config.local.php`.
4. Hard-refresh the browser (**Ctrl/Cmd + Shift + R**) once.

## Troubleshooting

| Symptom | Fix |
|---|---|
| No styling at all (plain page) | The CSS path is wrong. The app now auto-detects its folder, so remove any `base_url` line from `config.local.php` (or set it to `auto`). Open `/your-folder/style.css` directly: it must show CSS, not a 404. Make sure `index.php` and `style.css` are in the same folder, not one level deeper |
| Old look still showing | Hard-refresh; confirm the page source references `style.css?v=aurora-20261204` and that the request returns 200 (404 means the folder or `base_url` is wrong) |
| Database connection error | MySQL running? database imported? credentials in `config.local.php` or env vars? |
| `could not find driver` | enable `pdo_mysql`, restart PHP/Apache |
| `Call to undefined function mb_strlen()` | enable `mbstring` |
| GitHub sync: cURL unavailable | enable `curl` |
| "Form token invalid" | cookies must be enabled; reload the page and retry |
| Image upload fails | check `fileinfo`, write permission on `images/`, 2 MB limit, `upload_max_filesize` / `post_max_size` |
| Links or images point to the wrong folder | check `base_url` and `projects.image_path` |
| A project is missing publicly | Admin → Projects → make sure it is **Published** |
| "Too many failed attempts" at login | wait 15 minutes, or `DELETE FROM admin_login_attempts;` |
| Times look off by hours | the app syncs MySQL to PHP's time zone per request; set `date.timezone` in `php.ini` to your zone |
| Fonts look generic | Google Fonts is blocked or offline; the fallback stack is used intentionally |

## Deployment

- [ ] PHP 8.0+ with `pdo_mysql`, `mbstring`, `curl`, `fileinfo`
- [ ] `schema.sql` imported; a dedicated DB user with a strong password
- [ ] `PORTFOLIO_BASE_URL` and DB settings set via environment variables or a private `config.local.php`
- [ ] HTTPS enabled
- [ ] `images/` writable by PHP and not executable
- [ ] `admin/create_admin.php` **deleted** after creating the admin
- [ ] Backups for the database, `images/` and `resume.pdf`
- [ ] Tested: publish a project, filter by tech, send a contact message, log in/out, upload an image

**Nginx** does not read `.htaccess`. Add equivalent rules:

```nginx
location ~* ^/images/.*\.php$                       { return 403; }
location ~* /(config\.local.*\.php|schema\.sql|CHANGES\.md|README\.md)$ { return 403; }
location ~ /\.                                      { return 403; }
```

## Known limitations

- Likes and views are de-duplicated by hashed IP. Visitors sharing one IP (office, campus) share a like.
- GitHub commit totals are estimates, not lifetime counts.
- The contact form stores messages in the database; it does not send email notifications.
- No automated test suite is bundled. The behaviours above were verified by hand against PHP 8.3 and MariaDB 10.11.

## License

No license file is included. Add a `LICENSE` before redistributing or accepting contributions.
