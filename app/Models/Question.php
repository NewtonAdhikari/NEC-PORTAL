<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Question extends Model
{
    protected static string $table = 'questions';

    public static function withOptions(int $id): ?array
    {
        $q = self::find($id);
        if (!$q) return null;
        $q['options'] = QuestionOption::forQuestion($id);
        return $q;
    }

    /** Search + filter + paginate for the admin question bank. */
    public static function search(array $f, int $limit, int $offset, int &$total): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['chapter_id'])) { $where[] = 'q.chapter_id = ?'; $params[] = (int) $f['chapter_id']; }
        if (!empty($f['unit_id'])) { $where[] = 'q.unit_id = ?'; $params[] = (int) $f['unit_id']; }
        if (!empty($f['topic_id'])) { $where[] = 'q.topic_id = ?'; $params[] = (int) $f['topic_id']; }
        if (!empty($f['difficulty'])) { $where[] = 'q.difficulty = ?'; $params[] = $f['difficulty']; }
        if (!empty($f['status'])) { $where[] = 'q.status = ?'; $params[] = $f['status']; }
        if (!empty($f['search'])) {
            $where[] = 'q.question_text LIKE ?';
            $params[] = '%' . $f['search'] . '%';
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM questions q WHERE $whereSql", $params);
        return Database::fetchAll(
            "SELECT q.*, c.title AS chapter_title, u.title AS unit_title, t.title AS topic_title
             FROM questions q
             LEFT JOIN chapters c ON c.id = q.chapter_id
             LEFT JOIN units u ON u.id = q.unit_id
             LEFT JOIN syllabus_topics t ON t.id = q.topic_id
             WHERE $whereSql
             ORDER BY q.id DESC
             LIMIT $limit OFFSET $offset",
            $params
        );
    }

    /** Count published questions grouped by chapter/unit/difficulty for availability analysis. */
    public static function availabilityCounts(): array
    {
        $rows = Database::fetchAll(
            "SELECT chapter_id, COALESCE(unit_id, 0) AS unit_id, COALESCE(topic_id, 0) AS topic_id, difficulty, COUNT(*) AS cnt
             FROM questions WHERE status = 'published' GROUP BY chapter_id, unit_id, topic_id, difficulty"
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['chapter_id']][(int) $r['unit_id']][(int) $r['topic_id']][$r['difficulty']] = (int) $r['cnt'];
        }
        return $map;
    }
}
