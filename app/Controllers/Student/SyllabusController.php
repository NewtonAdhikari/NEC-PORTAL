<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Chapter;
use App\Models\Unit;
use App\Models\SyllabusTopic;
use App\Models\SyllabusSubtopic;

final class SyllabusController
{
    public function index(): void
    {
        $chapters = Chapter::ordered('published');
        $unitsByChapter = [];
        foreach ($chapters as $c) {
            $unitsByChapter[(int) $c['id']] = Unit::byChapter((int) $c['id'], 'published');
        }
        view('student/syllabus/index', [
            'title' => 'NEC Syllabus', 'chapters' => $chapters, 'unitsByChapter' => $unitsByChapter,
        ], 'layouts/student.php');
    }

    /** Chapter detail: units, topics, subtopics + related notes/questions. */
    public function show(array $params): void
    {
        $id = (int) $params['id'];
        $chapter = Chapter::find($id);
        if (!$chapter || $chapter['status'] !== 'published') { set_flash('error', 'Chapter not found.'); redirect('/student/syllabus'); }

        $units = Unit::byChapter($id, 'published');
        $topicsByUnit = [];
        foreach ($units as $u) {
            $topics = SyllabusTopic::byUnit((int) $u['id'], 'published');
            foreach ($topics as &$t) {
                $t['subtopics'] = Database::fetchAll(
                    "SELECT * FROM syllabus_subtopics WHERE topic_id = ? AND status = 'published' ORDER BY display_order, id", [$t['id']]);
            }
            unset($t);
            $topicsByUnit[(int) $u['id']] = $topics;
        }

        $notes = Database::fetchAll(
            "SELECT n.id, n.title, n.note_type, n.description FROM notes n
             WHERE n.chapter_id = ? AND n.status = 'published'
             ORDER BY n.unit_id, n.display_order, n.id", [$id]);
        $questionCount = (int) Database::value(
            "SELECT COUNT(*) FROM questions WHERE chapter_id = ? AND status = 'published'", [$id]);
        $exams = Database::fetchAll(
            "SELECT e.id, e.title, e.exam_type, e.total_questions, e.duration_minutes
             FROM examinations e JOIN examination_blueprints b ON b.id = e.blueprint_id
             WHERE b.status = 'published' AND e.status = 'published'
               AND (e.available_from IS NULL OR e.available_from <= NOW())
               AND (e.available_until IS NULL OR e.available_until >= NOW())
               AND EXISTS (SELECT 1 FROM blueprint_chapter_distribution d WHERE d.blueprint_id = b.id AND d.chapter_id = ?)
             ORDER BY e.id DESC", [$id]);

        view('student/syllabus/show', [
            'title' => $chapter['title'], 'chapter' => $chapter, 'units' => $units,
            'topicsByUnit' => $topicsByUnit, 'notes' => $notes, 'questionCount' => $questionCount,
            'exams' => $exams,
        ], 'layouts/student.php');
    }
}
