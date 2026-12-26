<?php

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Database;
use App\Models\QuestionOption;

/**
 * Lightweight practice mode:
 * Instant-feedback question practice that is not
 * recorded as an examination attempt.
 */
final class PracticeController
{
    /**
     * Display practice categories and question counts.
     */
    public function index(): void
    {
        $chapters = \App\Models\Chapter::ordered('published');

        $counts = [];

        $rows = Database::fetchAll(
            "SELECT chapter_id, COUNT(*) AS c
             FROM questions
             WHERE status = 'published'
             GROUP BY chapter_id"
        );

        foreach ($rows as $row) {
            $counts[(int) $row['chapter_id']] = (int) $row['c'];
        }

        view(
            'student/practice/index',
            [
                'title' => 'Practice Questions',
                'chapters' => $chapters,
                'counts' => $counts,
            ],
            'layouts/student.php'
        );
    }

    /**
     * Run a practice session.
     *
     * Questions are randomly selected from the chosen chapter/unit.
     * Answers are not recorded as examination attempts.
     */
    public function run(): void
    {
        // Read request parameters.
        $chapterId = (int) ($_GET['chapter_id'] ?? 0);

        $unitId = (int) ($_GET['unit_id'] ?? 0);

        $count = min(
            20,
            max(5, (int) ($_GET['count'] ?? 10))
        );

        $requestedDifficulty = $_GET['difficulty'] ?? '';

        $difficulty = in_array(
            $requestedDifficulty,
            ['easy', 'medium', 'hard'],
            true
        ) ? $requestedDifficulty : '';

        if ($chapterId <= 0) {
            redirect('/student/practice');
            return;
        }

        // Build question filters.
        $where = [
            "q.status = 'published'",
            'q.chapter_id = ?',
        ];

        $params = [$chapterId];

        if ($unitId > 0) {
            $where[] = 'q.unit_id = ?';
            $params[] = $unitId;
        }

        if ($difficulty !== '') {
            $where[] = 'q.difficulty = ?';
            $params[] = $difficulty;
        }

        // Retrieve available questions.
        $questions = Database::fetchAll(
            "SELECT
                q.id,
                q.question_text,
                q.question_image_path,
                q.difficulty,
                q.explanation
             FROM questions q
             WHERE " . implode(' AND ', $where) . "
             LIMIT 400",
            $params
        );

        if (empty($questions)) {
            set_flash(
                'error',
                'No published questions are available for this selection yet.'
            );

            redirect('/student/practice');
            return;
        }

        // Randomize questions and select the requested count.
        shuffle($questions);

        $questions = array_slice($questions, 0, $count);

        // Retrieve options and correct answer for every question.
        foreach ($questions as &$question) {

            $questionId = (int) $question['id'];

            $options = QuestionOption::forQuestion($questionId);

            $question['options'] = $options;

            // Determine the correct answer from is_correct.
            $correctAnswer = '';

            foreach ($options as $option) {

                $isCorrect = (
                    isset($option['is_correct'])
                    && (
                        $option['is_correct'] === true
                        || (int) $option['is_correct'] === 1
                    )
                );

                if ($isCorrect) {

                    $correctAnswer = strtolower(
                        trim((string) (
                            $option['option_key']
                            ?? $option['key']
                            ?? ''
                        ))
                    );

                    break;
                }
            }

            // Pass the answer key to the practice view.
            $question['correct_answer'] = $correctAnswer;
        }

        unset($question);

        // Render practice session.
        view(
            'student/practice/run',
            [
                'title' => 'Practice Session',
                'questions' => $questions,
                'chapter' => \App\Models\Chapter::find($chapterId),
                'unitId' => $unitId,
                'difficulty' => $difficulty,
            ],
            'layouts/student.php'
        );
    }
}
