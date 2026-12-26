<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Question;

/**
 * Analyzes whether the actual published question bank can satisfy a
 * blueprint's required distribution.
 */
final class QuestionAvailabilityService
{
    /**
     * Build required rows from a blueprint distribution and compare against
     * actual published question counts.
     *
     * @return array{rows: array, ok: bool, missing: int}
     */
    public static function analyze(array $config): array
    {
        $counts = Question::availabilityCounts();
        $rows = [];
        $ok = true;

        // Difficulty percentages (default: no difficulty constraint)
        $diffPercent = [];
        foreach ($config['difficulties'] as $d) {
            $diffPercent[$d['difficulty']] = (float) $d['percentage'];
        }
        $hasDiffConstraint = !empty($diffPercent);

        // Build requirement rows: chapters (or units within chapters), then topics
        $requirements = [];
        if (!empty($config['units'])) {
            foreach ($config['units'] as $u) {
                if ((int) $u['question_count'] <= 0) continue;
                $requirements[] = [
                    'scope' => 'unit', 'chapter_id' => (int) $u['chapter_id'],
                    'unit_id' => (int) $u['unit_id'], 'topic_id' => 0,
                    'label' => $u['unit_title'] ?? ('Unit #' . $u['unit_id']),
                    'chapter_label' => $u['chapter_title'] ?? ('Chapter #' . $u['chapter_id']),
                    'required' => (int) $u['question_count'],
                ];
            }
        } elseif (!empty($config['chapters'])) {
            foreach ($config['chapters'] as $c) {
                if ((int) $c['question_count'] <= 0) continue;
                $requirements[] = [
                    'scope' => 'chapter', 'chapter_id' => (int) $c['chapter_id'], 'unit_id' => 0, 'topic_id' => 0,
                    'label' => $c['chapter_title'] ?? ('Chapter #' . $c['chapter_id']),
                    'chapter_label' => $c['chapter_title'] ?? ('Chapter #' . $c['chapter_id']),
                    'required' => (int) $c['question_count'],
                ];
            }
        }
        if (!empty($config['topics'])) {
            foreach ($config['topics'] as $t) {
                if ((int) $t['question_count'] <= 0) continue;
                $requirements[] = [
                    'scope' => 'topic', 'chapter_id' => 0, 'unit_id' => 0, 'topic_id' => (int) $t['topic_id'],
                    'label' => $t['topic_title'] ?? ('Topic #' . $t['topic_id']),
                    'chapter_label' => '', 'required' => (int) $t['question_count'],
                ];
            }
        }

        $totalMissing = 0;
        foreach ($requirements as $req) {
            // For each difficulty slice, compute required vs available
            if ($hasDiffConstraint && ($req['scope'] !== 'topic')) {
                $alloc = DifficultyDistributionService::allocate($diffPercent, $req['required']);
            } else {
                $alloc = ['easy' => 0, 'medium' => 0, 'hard' => 0];
                $alloc['__any'] = $req['required'];
            }
            foreach ($alloc as $difficulty => $required) {
                if ($required <= 0) continue;
                $available = self::availableCount($counts, $req['scope'], $req['chapter_id'], $req['unit_id'], $req['topic_id'], $difficulty === '__any' ? null : $difficulty);
                $short = max(0, $required - $available);
                if ($short > 0) { $ok = false; $totalMissing += $short; }
                $rows[] = [
                    'scope' => $req['scope'],
                    'label' => $req['label'],
                    'chapter_label' => $req['chapter_label'],
                    'difficulty' => $difficulty === '__any' ? 'any' : $difficulty,
                    'required' => $required,
                    'available' => $available,
                    'short' => $short,
                    'status' => $short > 0 ? 'insufficient' : 'ok',
                ];
            }
        }

        // If no requirements at all: report whole bank vs declared total
        if (empty($requirements) && (int) ($config['blueprint']['total_questions'] ?? 0) > 0) {
            $available = 0;
            array_walk_recursive($counts, function ($v) use (&$available) { if (is_int($v)) $available += $v; });
            $required = (int) $config['blueprint']['total_questions'];
            $short = max(0, $required - $available);
            if ($short > 0) { $ok = false; $totalMissing += $short; }
            $rows[] = ['scope' => 'global', 'label' => 'Entire question bank', 'chapter_label' => '',
                'difficulty' => 'any', 'required' => $required, 'available' => $available,
                'short' => $short, 'status' => $short > 0 ? 'insufficient' : 'ok'];
        }

        return ['rows' => $rows, 'ok' => $ok, 'missing' => $totalMissing];
    }

    private static function availableCount(array $counts, string $scope, int $chapterId, int $unitId, int $topicId, ?string $difficulty): int
    {
        $sub = match ($scope) {
            'unit'    => $counts[$chapterId][$unitId] ?? [],
            'chapter' => self::sumTree($counts[$chapterId] ?? []),
            'topic'   => self::findTopicCount($counts, $topicId),
            default   => self::sumTree($counts),
        };
        if ($difficulty === null) {
            $sum = 0;
            array_walk_recursive($sub, function ($v) use (&$sum) { if (is_int($v)) $sum += $v; });
            return $sum;
        }
        $sum = 0;
        array_walk_recursive($sub, function ($v, $k) use (&$sum, $difficulty) { if ($k === $difficulty && is_int($v)) $sum += $v; });
        return $sum;
    }

    private static function sumTree(array $tree): array
    {
        // collapse unit -> topic levels into a single difficulty-keyed array
        $out = [];
        array_walk_recursive($tree, function ($v, $k) use (&$out) {
            if (is_int($v)) $out[$k] = ($out[$k] ?? 0) + $v;
        });
        return $out;
    }

    private static function findTopicCount(array $counts, int $topicId): array
    {
        $out = [];
        foreach ($counts as $chapters) {
            foreach ($chapters as $units) {
                foreach ($units as $tid => $diffs) {
                    if ($tid === $topicId) {
                        foreach ($diffs as $d => $c) $out[$d] = ($out[$d] ?? 0) + $c;
                    }
                }
            }
        }
        return $out;
    }
}
