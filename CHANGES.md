# What changed in this version

## Added / fixed
- `project.php` — NEW. The public project page that Home and Projects link to (it was missing, so every project link 404'd).
- `admin/projects.php` — was misnamed `projects (1).php`; renamed so the admin Projects page works.
- `admin/create_admin.php` — now locked: it only works when no admin exists yet, or for a logged-in admin. Before, anyone could reset the admin password.
- `functions.php` — added `csrfToken()`, `csrfField()`, `verifyCsrfOrDie()`.
- CSRF tokens added to every POST form and checked in every POST handler:
  `contact.php`, `admin/login.php`, `admin/projects.php`, `admin/project-form.php`,
  `admin/skills.php`, `admin/skill-form.php`, `admin/contact.php`, `admin/github.php`, `admin/create_admin.php`.
- `track_like.php`, `track_view.php`, `track_skill_view.php` — POST only (a plain GET can no longer change counts).
- `db.php` — SAME database settings and SAME BASE_URL. Connection errors are now logged, and only shown on localhost.

- GitHub sync — one empty/renamed repo no longer aborts the whole sync; error messages now say what failed
  (bad username vs rate limit vs bad token); username box accepts `@name` or a pasted profile link.

## Design (CSS only)
- `style.css` — original rules kept; a "VIBRANT LAYER" section was added near the end (dark aurora theme,
  gradients, animation, glass cards). Delete that section to get the old paper look back.
- `creative.css`, `creative.js`, `Design system.css` were never loaded by any page; moved to `_unused/` (not deleted).

## Deliberately NOT changed
- Database: no schema or data changes, same credentials, same tables.
- `BASE_URL` stays `'/portfolio website'` so existing image paths in your database keep working.
- IP hashing in `getVisitorIpHash()` (changing it would reset like/view de-duplication).

## After you copy this over
- Log in once and use the site normally; the first form load creates the CSRF token in your session.
- If you ever get "form token was invalid", refresh the page and try again.
