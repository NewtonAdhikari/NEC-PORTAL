<?php
declare(strict_types=1);

/**
 * NEC PREP smoke tests (CLI).
 * Run AFTER importing schema.sql + seed.sql and creating the first admin:
 *
 *   php tests/smoke.php
 *
 * Verifies: database connectivity, schema presence, core service logic
 * (difficulty allocation), security primitives, and upload validation.
 * No test mutates examination data; it only reads and exercises pure logic.
 */

require dirname(__DIR__) . '/app/Core/bootstrap.php';

use App\Core\Database;
use App\Services\DifficultyDistributionService;
use App\Validators\Validator;

$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "  PASS  {$name}\n"; }
    else { $fail++; echo "  FAIL  {$name}" . ($detail ? " - {$detail}" : '') . "\n"; }
}

echo "NEC PREP smoke tests\n====================\n";

// 1. Database connectivity + schema presence
try {
    $tables = Database::pdo()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    check('Database connection', true);
    $expected = ['users','student_profiles','login_attempts','chapters','units','syllabus_topics',
        'syllabus_subtopics','notes','note_attachments','note_external_links','questions',
        'question_options','question_import_jobs','examination_blueprints','blueprint_versions',
        'examinations','examination_attempts','examination_questions','student_answers',
        'examination_results','exam_violations','platform_settings','audit_logs','notifications',
        'blueprint_chapter_distribution','blueprint_unit_distribution','blueprint_topic_distribution',
        'blueprint_difficulty_distribution','sessions','password_reset_tokens'];
    $missing = array_diff($expected, $tables);
    check('Schema tables present (' . count($expected) . ')', empty($missing), 'missing: ' . implode(',', $missing));
} catch (Throwable $e) {
    check('Database connection', false, $e->getMessage());
    echo "\nFix your .env DB settings and re-run.\n";
    exit(1);
}

// 2. Difficulty distribution: exact totals + determinism
$alloc = DifficultyDistributionService::allocate(['easy' => 30, 'medium' => 50, 'hard' => 20], 100);
check('Largest-remainder 30/50/20 of 100', $alloc === ['easy' => 30, 'medium' => 50, 'hard' => 20],
      json_encode($alloc));
$alloc2 = DifficultyDistributionService::allocate(['easy' => 33.3, 'medium' => 33.3, 'hard' => 33.4], 7);
check('Allocation sums exactly to total', array_sum($alloc2) === 7, json_encode($alloc2));
check('Percentage validation', DifficultyDistributionService::validatePercentages(['easy' => 30, 'medium' => 50, 'hard' => 20])
      && !DifficultyDistributionService::validatePercentages(['easy' => 30, 'medium' => 50, 'hard' => 19]));

// 3. Password hashing round-trip
$hash = password_hash('secret-password-123', PASSWORD_DEFAULT);
check('password_verify round-trip', password_verify('secret-password-123', $hash)
      && !password_verify('wrong', $hash));

// 4. CSRF token stability within a session
$t1 = App\Core\Csrf::token();
$t2 = App\Core\Csrf::token();
check('CSRF token stable per session', $t1 === $t2 && strlen($t1) === 64);

// 5. Validator
$v = (new Validator(['email' => 'bad', 'x' => '']))->required('x', 'X')->email('email', 'Email');
check('Validator catches required + email', $v->fails() && count($v->errors()) === 2);

// 6. FileStorageService path traversal protection
$traversal = App\Services\FileStorageService::absolutePath('../../config/database.php');
check('Directory traversal blocked', $traversal === null);

// 7. HtmlSanitizer strips scripts
$clean = App\Controllers\Admin\HtmlSanitizer::sanitize('<p onclick="evil()">Hi<script>alert(1)</script><a href="javascript:x">L</a></p>');
check('HTML sanitizer strips scripts/events/js: URLs',
      !str_contains($clean, '<script') && !str_contains($clean, 'onclick') && !str_contains($clean, 'javascript:'),
      $clean);

// 8. Question bank readability by the selection engine (informational)
$published = (int) Database::value("SELECT COUNT(*) FROM questions WHERE status = 'published'");
echo "\nPublished questions in bank: {$published}\n";
echo $published === 0 ? "  NOTE  Import questions before publishing blueprints (availability check blocks publication otherwise).\n" : '';

echo "\nResults: {$pass} passed, {$fail} failed.\n";
exit($fail === 0 ? 0 : 1);
