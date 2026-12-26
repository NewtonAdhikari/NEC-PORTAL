# Testing & Validation Documentation

Manual test procedures per module, plus the automated smoke test (`php tests/smoke.php`).

## Authentication
| Case | Steps | Expected |
|---|---|---|
| Admin login | Valid credentials on `/login/admin` | Redirect to `/admin`; last_login updated; audit entry |
| Student login | Valid credentials on `/login/student` | Redirect to `/student` |
| Invalid password | Wrong password 5x | Lockout message; further attempts blocked for lockout window |
| Session expiration | Idle > session timeout, then click anything | Redirect to login with flash message |
| Role restriction | Student session requests `/admin/questions` | Blocked: "not authorized" + redirect |
| Setup lockout | Visit `/setup` after admin exists | "Setup is already complete" page |

## Syllabus
- Create chapter/unit/topic/subtopic; publish each level.
- Student syllabus shows only published levels; unpublished ones are hidden.
- Reorder up/down changes student-facing order.
- Delete with dependent content archives instead of deleting; empty nodes delete.

## Notes
- Upload PDF/JPG/PNG/DOC/DOCX < 10 MB -> attachment stored with random name; opens via `/files/notes/{id}`.
- Upload > 10 MB or `.php`/`.exe` or mismatched MIME -> rejected with clear message.
- External link: non-HTTPS or invalid URL rejected; valid Drive/Dropbox/OneDrive link stored with provider.
- Written note with `<script>`/`onclick`/`javascript:` HTML -> sanitized on save.
- Unpublished note is invisible to students (library + direct URL).

## Questions
- Create with fewer than 2 options or correct answer outside filled options -> validation errors.
- Publish/unpublish/archive; used questions archive instead of delete.
- CSV import: valid rows preview; invalid rows (bad answer key, missing chapter, duplicate) reported individually and never imported; confirmation inserts in one transaction.

## Blueprint
- Chapter allocation sum != total questions -> validation error.
- Unit allocations per chapter != chapter allocation -> validation error.
- Difficulty percentages != 100 -> validation error.
- Availability page lists required vs available per scope+difficulty with shortage counts and a link to the question bank filter.
- Publish blocked while any category is insufficient; succeeds when satisfied and creates examination + immutable version.
- Duplicate creates an editable draft copy; archive closes its examinations.

## Examination
- Start: attempt created with snapshot; refresh restores the same attempt (no regeneration).
- Timer: browser countdown syncs to server time; answers after deadline rejected (409 + auto-finalize).
- Autosave: selecting an option persists via AJAX; palette updates; refresh keeps answers.
- Mark for review persists independently of the answer.
- Submit: result calculated once server-side; duplicate finalize calls are idempotent.
- Violations: tab switch/fullscreen exit recorded with timestamps; visible in admin monitoring.
- Admin "Finalize" on a stalled attempt grades latest saved answers.

## Results & Analytics
- Negative marking: wrong answers subtract negative_marks; unattempted never penalized.
- Percentage = final marks / max marks x 100; passing honors passing_marks and/or passing_percentage.
- Student sees own results only (cross-student access returns 404 via ownership checks).
- Admin analytics counts, chapter performance, question usage all derive from real attempts; CSV export matches filters.

## Security
- SQL injection: all queries use prepared statements; test `' OR 1=1 --` in search fields (returns no rows, no error).
- CSRF: POST without token -> 419/redirect with flash.
- Answer-key leakage: correct keys never sent to the browser during an attempt (only post-attempt review per policy).
- Directory traversal: `/files/questions/../../config/database.php` -> null path, denied.
- Uploads: extension + MIME (finfo) + size + embedded-PHP scan.
- Unauthorized admin access: `AdminMiddleware` on every `/admin*` route (see routes/web.php).

## Browser Compatibility / Responsive
Verify at 360px, 390px, 768px, 1024px, 1440px: sidebar drawer, stacked grids, scrollable
tables, exam palette accessibility, timer visibility.
