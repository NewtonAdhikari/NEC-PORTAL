# InfinityFree Deployment Guide

This guide deploys NEC PREP to InfinityFree shared hosting. The application is designed
around InfinityFree's real constraints: PHP 8.x, MySQL via phpMyAdmin, FTP/File Manager,
no SSH, no Node.js, no cron jobs, ~10 MB upload limit.

## 1. Create the hosting account and database

1. Create an account at infinityfree.com and add a hosting website (e.g. `necprep.epizy.com`).
2. In the control panel open **MySQL Databases** and create a database, e.g. `nec_prep`.
3. Note the assigned credentials:
   - SQL host: `sqlXXX.epizy.com` (NOT `localhost`)
   - Database name: `epiz_xxxxxxxx_nec_prep`
   - Username: `epiz_xxxxxxxx`
   - Password: (shown in the panel)

## 2. Import the schema

1. Open **phpMyAdmin** from the control panel and select your database.
2. Import `database/schema.sql` (it contains `CREATE DATABASE` / `USE nec_prep` for local
   use; on InfinityFree select your assigned database first and ignore database-level
   statements if your user lacks the privilege - all tables will be created inside it).
3. Import `database/seed.sql` for platform settings.
4. If an import step fails because of `CREATE DATABASE`/`USE` permissions, remove those
   two lines from the top of each file and re-import.

## 3. Upload the application

InfinityFree requires the entry file (`index.php`) to sit **directly in `htdocs/`**
- the document root cannot be pointed at a subfolder. The project is therefore
structured with the web root at the project root: `index.php`, `.htaccess` and
`assets/` are web-accessible, everything else is protected by `.htaccess` rules.

Upload the whole project (FTP client or File Manager) so that its contents land
in `htdocs/` like this:

```
htdocs/
├── index.php     <- required entry file (InfinityFree rule)
├── .htaccess     <- rewrites all URLs to index.php + blocks internals
├── assets/       <- css/js/images (web-accessible)
├── app/  config/  database/  routes/  views/  storage/  tests/
└── .env          <- created in step 4
```

Only `index.php`, `assets/` and `.htaccess` are web-accessible. The root
`.htaccess` denies direct access to `app/`, `config/`, `database/`, `storage/`,
`views/`, `routes/`, `tests/` and to `.env` / `.sql` / `.log` / `.md` files.
Verify after upload by visiting `https://your-domain/config/app.php` - it must
return 403, while `https://your-domain/` loads the homepage.

## 4. Configure the application

Create `.env` in the project root (next to `index.php`):

```
APP_NAME="NEC PREP"
APP_URL="https://necprep.epizy.com"
DB_HOST=sqlXXX.epizy.com
DB_NAME=epiz_xxxxxxxx_nec_prep
DB_USER=epiz_xxxxxxxx
DB_PASS=your-password
```

If paths look wrong after deployment, set `base_url` explicitly in
`config/app.php` (e.g. `'base_url' => 'https://necprep.epizy.com'`).

## 5. Run the one-time administrator setup

1. Visit `https://your-domain/setup` **before anyone else does**.
2. Create the first administrator (username, email, strong password).
3. The setup page locks permanently once an administrator exists.

## 6. Post-deployment verification checklist

| # | Test | Expected |
|---|---|---|
| 1 | Open homepage | Hero, features, syllabus preview render in maroon/cream/gold theme |
| 2 | Admin login | Redirects to `/admin` dashboard with real DB counts |
| 3 | Create student | Success message with initial password |
| 4 | Student login | Lands on student dashboard |
| 5 | Create chapter/unit/topic (from official NEC syllabus) | Visible in tree + student syllabus |
| 6 | Create note with PDF upload < 10 MB | Student can open/download via PHP-mediated URL |
| 7 | Add external Drive link | Opens in new tab |
| 8 | Add questions + CSV import | Invalid rows reported, valid rows import transactionally |
| 9 | Create blueprint with chapter distribution > availability | Publish blocked with shortage report |
| 10 | Create blueprint within availability | Publish succeeds, examination created (v1) |
| 11 | Student starts exam | Distraction-free interface, server timer, palette |
| 12 | Refresh during exam | Same attempt and saved answers restored (no new questions) |
| 13 | Change answer | Autosaves (check palette turns green) |
| 14 | Wait for deadline | Next request auto-finalizes with latest saved answers |
| 15 | Submit | Result calculated server-side; visible to student and admin |
| 16 | Admin edits + republishes blueprint | New version created; old attempts untouched |
| 17 | Direct GET to `/admin` as student | Blocked with authorization message |
| 18 | Mobile 360px | Sidebar drawer, stacked cards, accessible palette |

## 7. Operational limits to respect

- **Uploads**: keep files at or below 10 MB; host larger study material on Google Drive /
  Dropbox / OneDrive and add them as external links.
- **Concurrency**: free shared hosting does not guarantee unlimited concurrent examinees;
  schedule large mock tests across cohorts.
- **Maintenance**: expired attempts and cleanup are triggered on requests (lazy), not by cron.
- **HTTPS**: enable the free SSL from the control panel; the session cookie is sent with
  `secure` when the request arrives over HTTPS.

## 8. Backups

Periodically export the database via phpMyAdmin and download `storage/uploads/`. The
`audit_logs` table provides a full trail of administrative changes.
