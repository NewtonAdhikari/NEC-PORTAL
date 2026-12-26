<?php
declare(strict_types=1);

namespace App\Validators;

use App\Core\Database;
use App\Models\QuestionOption;

/**
 * Row-level validation for CSV/XLSX question imports.
 * Nothing is imported silently: invalid rows are reported individually.
 */
final class QuestionImportValidator
{
    public const REQUIRED_COLUMNS = [
        'chapter_code', 'unit_number', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d',
        'correct_answer', 'difficulty',
    ];
    public const OPTIONAL_COLUMNS = ['topic_title', 'marks', 'negative_marks', 'explanation'];

    public static function headerValid(array $header): bool
    {
        $header = array_map(fn($h) => strtolower(trim((string) $h)), $header);
        foreach (self::REQUIRED_COLUMNS as $col) {
            if (!in_array($col, $header, true)) return false;
        }
        return true;
    }

    /**
     * Validate one data row.
     * @return array{ok: bool, error: ?string, data: ?array}
     */
    public static function validateRow(array $row, int $rowNumber): array
    {
        $get = fn($k) => trim((string) ($row[$k] ?? ''));
        $chapterCode = $get('chapter_code');
        $unitNumber = $get('unit_number');
        $questionText = $get('question_text');

        if ($questionText === '') return self::err($rowNumber, 'question_text is empty.');
        if (mb_strlen($questionText) > 5000) return self::err($rowNumber, 'question_text exceeds 5000 characters.');

        $chapter = Database::fetch('SELECT id, title FROM chapters WHERE code = ? OR title = ? LIMIT 1', [$chapterCode, $chapterCode]);
        if (!$chapter) return self::err($rowNumber, "Chapter '{$chapterCode}' not found. Create it first or fix the code.");
        if ($unitNumber === '') return self::err($rowNumber, 'unit_number is empty.');

        $unit = Database::fetch(
            'SELECT id, title FROM units WHERE chapter_id = ? AND (unit_number = ? OR title = ?) LIMIT 1',
            [$chapter['id'], $unitNumber, $unitNumber]
        );
        if (!$unit) return self::err($rowNumber, "Unit '{$unitNumber}' not found in chapter '{$chapterCode}'.");

        $topicId = null;
        $topicTitle = $get('topic_title');
        if ($topicTitle !== '') {
            $topic = Database::fetch('SELECT id FROM syllabus_topics WHERE unit_id = ? AND title = ? LIMIT 1', [$unit['id'], $topicTitle]);
            if (!$topic) return self::err($rowNumber, "Topic '{$topicTitle}' not found in unit '{$unitNumber}'.");
            $topicId = (int) $topic['id'];
        }

        $options = [];
        foreach (['a', 'b', 'c', 'd'] as $k) {
            $text = $get('option_' . $k);
            if ($text === '') return self::err($rowNumber, "Option {$k} is empty.");
            $options[$k] = $text;
        }

        $correct = strtolower($get('correct_answer'));
        if (!in_array($correct, ['a', 'b', 'c', 'd'], true)) {
            return self::err($rowNumber, "correct_answer must be one of a, b, c, d (got '{$correct}').");
        }

        $difficulty = strtolower($get('difficulty'));
        if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            return self::err($rowNumber, "difficulty must be easy, medium or hard (got '{$difficulty}').");
        }

        $marks = $get('marks') !== '' ? (float) $get('marks') : 1.0;
        $negativeMarks = $get('negative_marks') !== '' ? (float) $get('negative_marks') : 0.0;
        if ($marks <= 0) return self::err($rowNumber, 'marks must be greater than zero.');
        if ($negativeMarks < 0 || $negativeMarks > $marks) return self::err($rowNumber, 'negative_marks must be between 0 and marks.');

        return [
            'ok' => true, 'error' => null,
            'data' => [
                'chapter_id' => (int) $chapter['id'],
                'unit_id' => (int) $unit['id'],
                'topic_id' => $topicId,
                'question_text' => $questionText,
                'options' => $options,
                'correct_answer' => $correct,
                'difficulty' => $difficulty,
                'marks' => $marks,
                'negative_marks' => $negativeMarks,
                'explanation' => $get('explanation'),
            ],
        ];
    }

    /** Exact duplicate detection within the existing bank. */
    public static function isDuplicate(array $data): bool
    {
        $existing = Database::fetch(
            'SELECT id FROM questions WHERE chapter_id = ? AND unit_id = ? AND question_text = ? LIMIT 1',
            [$data['chapter_id'], $data['unit_id'], $data['question_text']]
        );
        return $existing !== null;
    }

    private static function err(int $rowNumber, string $message): array
    {
        return ['ok' => false, 'error' => "Row {$rowNumber}: {$message}", 'data' => null];
    }
}
