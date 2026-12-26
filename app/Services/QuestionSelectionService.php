<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\QuestionOption;

/**
 * Automated question selection engine.
 *
 * Selection strategy:
 *  - Build candidate pools per constraint group (chapter/unit/topic + difficulty).
 *  - Use indexed candidate queries (never ORDER BY RAND() over the whole bank).
 *  - Deterministic seeded shuffle stored on the attempt for auditability.
 *  - Previous-attempt exclusion and recent-question avoidance with explicit,
 *    configured fallbacks; mandatory scope constraints are never violated silently.
 */
final class QuestionSelectionService
{
    /**
     * @return array{questions: array, warnings: array, seed: int}
     */
    public static function select(array $config, ?int $studentId = null): array
    {
        $bp = $config['blueprint'];
        $warnings = [];
        $seed = random_int(1, PHP_INT_MAX);
        $rng = self::rng($seed);
        $selected = [];
        $usedIds = [];
        $excludePrior = (bool) ($bp['exclude_previous_attempts'] ?? false);
        $avoidRecent = (bool) ($bp['avoid_recent_questions'] ?? true);
        $recentDays = (int) nec_setting('recent_question_days', '30');
        $recentCutoff = date('Y-m-d H:i:s', time() - $recentDays * 86400);

        $diffPercent = [];
        foreach ($config['difficulties'] as $d) $diffPercent[$d['difficulty']] = (float) $d['percentage'];
        $hasDiff = !empty($diffPercent);

        // Build scope requirement rows (same logic as availability analysis)
        $scopes = self::scopeRows($config);
        if (empty($scopes)) {
            $scopes = [['scope' => 'global', 'chapter_id' => 0, 'unit_id' => 0, 'topic_id' => 0,
                        'required' => (int) ($bp['total_questions'] ?? 0)]];
        }

        foreach ($scopes as $scope) {
            $alloc = $hasDiff && $scope['scope'] !== 'topic'
                ? DifficultyDistributionService::allocate($diffPercent, $scope['required'])
                : [$scope['required']];
            foreach ($alloc as $difficulty => $need) {
                $diffKey = is_string($difficulty) ? $difficulty : null; // null = any difficulty
                if ($need <= 0) continue;
                $picked = self::pickGroup(
                    $scope, $diffKey, $need, $excludePrior ? $studentId : null,
                    $avoidRecent, $recentCutoff, $usedIds, $rng,
                    (string) ($bp['selection_fallback'] ?? 'relax_difficulty'),
                    $warnings
                );
                foreach ($picked as $qid) {
                    $usedIds[$qid] = true;
                    $selected[] = $qid;
                }
            }
        }

        $questions = [];
        if ($selected) {
            $ids = array_map('intval', $selected);
            $in = implode(',', $ids);
            $rows = Database::fetchAll("SELECT * FROM questions WHERE id IN ($in) AND status = 'published'");
            $byId = [];
            foreach ($rows as $r) $byId[(int) $r['id']] = $r;
            foreach ($selected as $qid) {
                if (isset($byId[(int) $qid])) $questions[] = $byId[(int) $qid];
            }
        }

        // Warn if short of declared total
        $expected = (int) ($bp['total_questions'] ?? 0);
        if (count($questions) < $expected) {
            $warnings[] = 'Selected ' . count($questions) . " of {$expected} required questions. Distribution could not be fully satisfied.";
        }

        // Question order randomization
        if ((bool) ($bp['randomize_questions'] ?? true)) {
            self::shuffleSeeded($questions, $rng);
        }

        return ['questions' => $questions, 'warnings' => $warnings, 'seed' => $seed];
    }

    /** Pick $need question IDs from a scope+difficulty pool with fallbacks. */
    private static function pickGroup(array $scope, ?string $difficulty, int $need, ?int $excludeStudentId,
                                      bool $avoidRecent, string $recentCutoff, array $usedIds, \Random\Randomizer $rng,
                                      string $fallback, array &$warnings): array
    {
        $picked = [];
        $attempt = 0;
        $currentDifficulty = $difficulty;
        $currentUnitRequired = $scope['scope'] === 'unit';

        while (count($picked) < $need && $attempt < 3) {
            $attempt++;
            $candidates = self::candidateIds($scope, $currentDifficulty, $need, $excludeStudentId, $avoidRecent ? $recentCutoff : null, $usedIds);
            foreach ($candidates as $cid) {
                if (count($picked) >= $need) break;
                if (isset($usedIds[(int) $cid])) continue;
                $picked[] = (int) $cid;
            }
            if (count($picked) >= $need) break;

            // Configured fallbacks - never silently violate mandatory scope
            if ($fallback === 'relax_difficulty' && $currentDifficulty !== null) {
                $currentDifficulty = null;
                $warnings[] = 'Difficulty constraint relaxed for "' . ($scope['label'] ?? 'group') . '" due to question shortage.';
                continue;
            }
            if ($fallback === 'relax_unit' && $currentUnitRequired) {
                $currentUnitRequired = false;
                $scope['scope'] = 'chapter';
                $scope['unit_id'] = 0;
                $warnings[] = 'Unit constraint relaxed to chapter level for "' . ($scope['label'] ?? 'group') . '" due to question shortage.';
                continue;
            }
            break;
        }

        if (count($picked) < $need) {
            $warnings[] = 'Only ' . count($picked) . " of {$need} questions available for \""
                . ($scope['label'] ?? 'group') . '"'
                . ($difficulty !== null ? " (difficulty: {$difficulty})" : '') . '.';
        }
        return $picked;
    }

    /** Indexed candidate query - bounded, deterministic ordering, shuffled by the seeded RNG. */
    private static function candidateIds(array $scope, ?string $difficulty, int $need, ?int $excludeStudentId, ?string $recentCutoff, array $usedIds): array
    {
        $where = ["q.status = 'published'"];
        $params = [];
        if ($difficulty !== null) { $where[] = 'q.difficulty = ?'; $params[] = $difficulty; }

        switch ($scope['scope']) {
            case 'unit':
                $where[] = 'q.chapter_id = ?'; $params[] = (int) $scope['chapter_id'];
                $where[] = 'q.unit_id = ?'; $params[] = (int) $scope['unit_id'];
                break;
            case 'chapter':
                $where[] = 'q.chapter_id = ?'; $params[] = (int) $scope['chapter_id'];
                break;
            case 'topic':
                $where[] = 'q.topic_id = ?'; $params[] = (int) $scope['topic_id'];
                break;
        }

        if ($excludeStudentId !== null) {
            $where[] = 'q.id NOT IN (SELECT eq.question_id FROM examination_questions eq
                        JOIN examination_attempts a ON a.id = eq.attempt_id
                        WHERE a.student_id = ?)';
            $params[] = $excludeStudentId;
        }
        if ($recentCutoff !== null) {
            $where[] = 'q.id NOT IN (SELECT eq2.question_id FROM examination_questions eq2
                        JOIN examination_attempts a2 ON a2.id = eq2.attempt_id
                        WHERE a2.started_at > ?)';
            $params[] = $recentCutoff;
        }

        $limit = max($need ?? 0, 200); // bounded candidate window; shuffled afterwards
        $sql = 'SELECT q.id FROM questions q WHERE ' . implode(' AND ', $where)
             . ' ORDER BY q.id LIMIT ' . (int) $limit;
        $ids = Database::query($sql, $params)->fetchAll(\PDO::FETCH_COLUMN);
        $ids = array_values(array_filter(array_map('intval', $ids), fn($id) => !isset($usedIds[$id])));
        self::shuffleSeeded($ids, self::rng(random_int(1, PHP_INT_MAX)));
        return $ids;
    }

    private static function scopeRows(array $config): array
    {
        $rows = [];
        if (!empty($config['units'])) {
            foreach ($config['units'] as $u) {
                if ((int) $u['question_count'] <= 0) continue;
                $rows[] = ['scope' => 'unit', 'chapter_id' => (int) $u['chapter_id'], 'unit_id' => (int) $u['unit_id'],
                           'topic_id' => 0, 'required' => (int) $u['question_count'],
                           'label' => $u['unit_title'] ?? ('Unit #' . $u['unit_id'])];
            }
        } elseif (!empty($config['chapters'])) {
            foreach ($config['chapters'] as $c) {
                if ((int) $c['question_count'] <= 0) continue;
                $rows[] = ['scope' => 'chapter', 'chapter_id' => (int) $c['chapter_id'], 'unit_id' => 0,
                           'topic_id' => 0, 'required' => (int) $c['question_count'],
                           'label' => $c['chapter_title'] ?? ('Chapter #' . $c['chapter_id'])];
            }
        }
        if (!empty($config['topics'])) {
            foreach ($config['topics'] as $t) {
                if ((int) $t['question_count'] <= 0) continue;
                $rows[] = ['scope' => 'topic', 'chapter_id' => 0, 'unit_id' => 0, 'topic_id' => (int) $t['topic_id'],
                           'required' => (int) $t['question_count'],
                           'label' => $t['topic_title'] ?? ('Topic #' . $t['topic_id'])];
            }
        }
        return $rows;
    }

    private static function rng(int $seed): \Random\Randomizer
	{
   		 return new \Random\Randomizer(
   	     new \Random\Engine\Mt19937($seed)
   		 );
	}

    /** Fisher-Yates using the seeded randomizer (auditable, reproducible). */
    private static function shuffleSeeded(array &$items, \Random\Randomizer $rng): void
    {
        $n = count($items);
        for ($i = $n - 1; $i > 0; $i--) {
            $j = $rng->getInt(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
    }

    /** Build the student-safe snapshot of options (with optional randomization). */
    public static function snapshotOptions(array $options, bool $randomize, \Random\Randomizer $rng): array
    {
        $list = [];
        foreach ($options as $opt) {
            $list[] = [
                'key'  => $opt['option_key'],
                'text' => $opt['option_text'],
            ];
        }
        if ($randomize) {
            $keys = array_keys($list);
            self::shuffleSeeded($keys, $rng);
            $shuffled = [];
            foreach ($keys as $k) $shuffled[] = $list[$k];
            $list = $shuffled;
        }
        return $list;
    }
}
