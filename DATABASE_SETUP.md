# Database Setup Guide

Full schema lives in `database/schema.sql` (InnoDB, utf8mb4, 30 tables, foreign keys,
unique constraints and indexes). Seed settings in `database/seed.sql`.

## Local (XAMPP)

```bash
# via phpMyAdmin: import schema.sql then seed.sql
# or via CLI:
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

Then run the one-time setup page `/setup` to create the first administrator.

## Table Map

### Authentication
| Table | Purpose |
|---|---|
| `users` | Admins and students; password hashes only (password_hash), status, must_change_password |
| `student_profiles` | Full name, phone, institution, bio |
| `sessions` | Session audit (user, PHP session id, IP, expiry) |
| `password_reset_tokens` | Hashed single-use tokens with expiry |
| `login_attempts` | Rate limiting source (per username/IP with time window) |

### Syllabus (Chapter -> Unit -> Topic -> Subtopic)
`chapters`, `units`, `syllabus_topics`, `syllabus_subtopics` - each with
`status` (published/draft/archived), `display_order` for reordering, cascading FKs.
Questions, notes and blueprint distributions all attach to this hierarchy.

### Notes
`notes` (type: external/file/written; written HTML sanitized on save),
`note_attachments` (validated files stored under `storage/uploads/notes`,
served only through PHP-mediated `/files/notes/{id}`),
`note_external_links` (HTTPS-only URLs with provider detection).

### Questions
`questions` (chapter required, unit/topic optional, difficulty enum, marks,
negative_marks, explanation, image path, status) and `question_options`
(a-d keys with exactly one `is_correct`), `question_import_jobs` (full import
audit incl. validated data + error report JSON).

### Blueprints
`examination_blueprints` (configuration + status + current_version_id) with
distribution child tables `blueprint_chapter_distribution`,
`blueprint_unit_distribution`, `blueprint_topic_distribution`,
`blueprint_difficulty_distribution` (percentages) and `blueprint_versions`
(immutable `config_json` snapshots per published version).

### Examinations
`examinations` (published instance per blueprint version, availability window,
max attempts, review policy), `examination_attempts` (started_at/deadline_at for the
server-authoritative timer, selection_seed for auditability),
`examination_questions` (per-attempt immutable snapshots: text, options JSON,
correct key, marks, syllabus mapping), `student_answers` (unique per attempt+question,
mark-for-review flag), `exam_violations` (fullscreen/tab/blur with timestamps),
`examination_results` (unique per attempt - prevents duplicate calculation).

### Platform
`notifications` (usage tracking + messages), `audit_logs` (every administrative
action with IP), `platform_settings` (site identity, security limits, upload caps).

## Transactions

Examination generation, attempt creation, question import, result calculation and
blueprint publication all run inside PDO transactions (see
`ExaminationGenerationService`, `QuestionImportController`, `ResultService`,
`BlueprintService`).

## Conventions

- All access via PDO prepared statements (no raw interpolation).
- Timestamps on every table; `updated_at` auto-updating.
- Archival policy: records referenced by past attempts are archived, never hard-deleted
  (questions, chapters, units, topics enforce this in their controllers).
- Indexes on all filter combinations used by the admin lists and the selection engine,
  e.g. `questions (chapter_id, unit_id, difficulty, status)` and
  `examination_attempts (status, deadline_at)` for lazy finalization.
