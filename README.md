# NEC PREP

**Nepal Engineering Council Licence Examination Preparation Portal**

Prepare with Knowledge. Practice with Confidence. Achieve with Excellence.

NEC PREP is a full-stack, production-oriented examination preparation platform built for
shared hosting (InfinityFree) using **PHP 8.4 + MySQL 8 / MariaDB + PHP MVC + PDO**,
with HTML5 / CSS3 / JavaScript / Bootstrap-style custom design system on the frontend.
No Node.js, SSH, cron jobs, WebSockets or background workers are required in production.

---

## Feature Summary

| Area | Features |
|---|---|
| Authentication | Separate admin/student logins, backend-decided role routing, one-time secure admin setup (`/setup`), rate limiting, CSRF, audit logging |
| Student management | Create/edit students, generated usernames, initial passwords with forced change, reset, activate/deactivate, profiles, history |
| Syllabus | Chapter -> Unit -> Topic -> Subtopic hierarchy, publish/unpublish, reorder, archive-when-dependent |
| Notes | External links (Google Drive/Dropbox/OneDrive/HTTPS), PDF/JPG/JPEG/PNG/DOC/DOCX uploads (validated, PHP-mediated downloads), rich written notes with whitelist HTML sanitization, student notes library with filters/search/pagination |
| Question bank | MCQ single-answer CRUD, difficulty/marks/negative marks, explanations, images, publish/archive, CSV + XLSX bulk import with validation, duplicate detection, preview and transactional insert |
| Examination blueprints | 4 types (unit/chapter/mock/custom), chapter + unit + topic distributions, difficulty percentages (largest-remainder allocation), availability analysis that blocks publication when the bank is insufficient, immutable versioning, duplicate/archive |
| Exam engine | Per-attempt question snapshots, seeded randomization of questions/options, previous-attempt exclusion, recent-question avoidance with explicit fallbacks, server-authoritative timer, autosave, palette (not visited/answered/not answered/marked/answered+marked), browser monitoring (fullscreen/tab/blur violations), auto-finalization at deadline without cron |
| Results | Server-side scoring with negative marking, pass rules, chapter breakdown, answer review with explanations (per publication setting) |
| Analytics | Admin dashboard (registrations, participation, chapter performance), question usage/unused, difficulty distribution, filtered CSV export; student performance charts via Chart.js |
| Security | password_hash/verify, session regeneration + idle/absolute timeouts, role middleware on every admin route, prepared statements everywhere, output escaping, CSRF on all POSTs, upload MIME/extension/size validation, directory-traversal protection, audit logs |

## Visual Identity

Deep institutional maroon (#861426 / #65101E / #A51F2D), warm cream (#FBF3E5), warm white
cards (#FFFDF8), antique gold (#D5AA43), dark-brown text - implemented as CSS custom
properties in `assets/css/style.css`. Original SVG emblem (book + gear + Himalayan
silhouette), Mithila-inspired decorative bands and corner ornaments at 5-12% opacity,
Playfair Display headings + Inter body (Google Fonts with system fallbacks). The
examination screen (`views/exam/take.php`) is intentionally decoration-free.

## Requirements

- PHP 8.1+ (8.4 recommended) with `pdo_mysql`, `zip`, `fileinfo`, `mbstring`
- MySQL 8.0 / MariaDB 10.4+
- Apache with `mod_rewrite` (XAMPP locally, InfinityFree in production)

## Quick Start (XAMPP)

1. Copy this folder into `C:\xampp\htdocs\nec-preparation-platform`.
2. Start Apache + MySQL in the XAMPP control panel.
3. Import the database:
   - Open <http://localhost/phpmyadmin>
   - Import `database/schema.sql` (creates the `nec_prep` database and all tables)
   - Import `database/seed.sql` (platform settings only; no fabricated syllabus)
4. Create `.env` (copy from `.env.example`); XAMPP defaults work out of the box:
   ```
   DB_HOST=127.0.0.1
   DB_NAME=nec_prep
   DB_USER=root
   DB_PASS=
   ```
5. Ensure `storage/` is writable by PHP (on Windows this is automatic).
6. Open <http://localhost/nec-preparation-platform/setup> and create the first
   administrator (one-time; the page locks permanently afterwards).
7. Log in at `/login/admin`, create students, build the syllabus from the official
   NEC document, add notes/questions, configure a blueprint, publish it, and test as a student.
8. Optional verification: `php tests/smoke.php` from the project root.

See `DEPLOYMENT.md` for InfinityFree deployment and `DATABASE_SETUP.md` for the schema map.

## Important Notes

- **No official NEC syllabus content is bundled.** The syllabus must be entered by the
  administrator from the official NEC document; nothing is fabricated.
- Uploads are limited to 10 MB (InfinityFree practical limit); use external links for
  larger documents.
- Expired in-progress attempts are auto-finalized lazily on the next request - no cron.
- Existing attempts always reference immutable blueprint version snapshots, so blueprint
  updates never change historical results.

## Project Structure

```
app/          Controllers (Admin/, Student/), Models, Services, Core, Middleware, Validators, Helpers
config/       app.php, database.php (reads .env)
database/     schema.sql, seed.sql, migrations/
index.php     front controller - sits in the web root (InfinityFree requirement)
assets/       css, js, images, icons (only other web-accessible folder)
.htaccess     protects app internals and rewrites all URLs to index.php
storage/      uploads/ (notes, images, questions), logs/  - blocked from web access
views/        layouts/, public/, auth/, admin/, student/, exam/, errors/
routes/       web.php (central route table)
tests/        smoke.php
.env.example  DEPLOYMENT.md  DATABASE_SETUP.md  TESTING.md
```
