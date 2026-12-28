<?php
namespace App\Validators;

use App\Core\Database;

class QuestionImportValidator
{
    private const REQUIRED_COLUMNS = [
        'chapter_code',
        'unit_number',
        'question_text',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_answer',
        'difficulty',
    ];

    private const OPTIONAL_COLUMNS = [
        'topic_title',
        'marks',
        'negative_marks',
        'explanation',
    ];

    /**
     * Normalize spreadsheet column names.
     */
    private static function normalizeHeader(string $header): string
    {
        // Remove UTF-8 BOM.
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);

        $header = strtolower(trim((string) $header));

        // Convert spaces and hyphens to underscores.
        $header = preg_replace('/[\s\-]+/', '_', $header);

        return (string) $header;
    }

    /**
     * Convert a spreadsheet row into an associative array.
     */
    public static function normalizeRow(
        array $headers,
        array $row
    ): array {
        $normalized = [];

        foreach ($headers as $index => $header) {
            $key = self::normalizeHeader((string) $header);

            if ($key === '') {
                continue;
            }

            $normalized[$key] = isset($row[$index])
                ? trim((string) $row[$index])
                : '';
        }

        return $normalized;
    }

    /**
     * Validate spreadsheet headers.
     */
    public static function headerValid(array $headers): bool
    {
        $normalizedHeaders = array_map(
            static function ($header) {
                return self::normalizeHeader((string) $header);
            },
            $headers
        );

        foreach (self::REQUIRED_COLUMNS as $column) {
            if (!in_array($column, $normalizedHeaders, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return missing required headers.
     */
    public static function missingHeaders(array $headers): array
    {
        $normalizedHeaders = array_map(
            static function ($header) {
                return self::normalizeHeader((string) $header);
            },
            $headers
        );

        return array_values(
            array_diff(
                self::REQUIRED_COLUMNS,
                $normalizedHeaders
            )
        );
    }

    /**
     * Validate one imported question.
     */
    public static function validateRow(
        array $row,
        int $rowNumber = 0
    ): array {
        /*
         * Normalize incoming keys.
         */
        $normalizedRow = [];

        foreach ($row as $key => $value) {
            $normalizedKey = self::normalizeHeader((string) $key);

            $normalizedRow[$normalizedKey] = is_scalar($value)
                ? trim((string) $value)
                : '';
        }

        $get = static function (string $key) use ($normalizedRow): string {
            return trim((string) ($normalizedRow[$key] ?? ''));
        };

        /*
         * 1. Validate required fields.
         */
        foreach (self::REQUIRED_COLUMNS as $column) {
            if ($get($column) === '') {
                return self::err(
                    $rowNumber,
                    "The {$column} field is required."
                );
            }
        }

        $chapterCode = $get('chapter_code');
        $unitNumber = $get('unit_number');
        $questionText = $get('question_text');

        /*
         * 2. Validate question text.
         */
        if (function_exists('mb_strlen')) {
            $questionLength = mb_strlen($questionText);
        } else {
            $questionLength = strlen($questionText);
        }

        if ($questionLength < 5) {
            return self::err(
                $rowNumber,
                'Question text must contain at least 5 characters.'
            );
        }

        /*
         * 3. Find chapter.
         */
        $chapter = Database::fetch(
            'SELECT id, title
             FROM chapters
             WHERE code = ? OR title = ?
             LIMIT 1',
            [$chapterCode, $chapterCode]
        );

        if (!$chapter) {
            return self::err(
                $rowNumber,
                "Chapter '{$chapterCode}' was not found."
            );
        }

        /*
         * 4. Find unit belonging to the chapter.
         *
         * Matches either unit_number or unit title.
         */
        $unit = Database::fetch(
            'SELECT id, title
             FROM units
             WHERE chapter_id = ?
               AND (
                    CAST(unit_number AS CHAR) = ?
                    OR title = ?
               )
             LIMIT 1',
            [
                (int) $chapter['id'],
                $unitNumber,
                $unitNumber,
            ]
        );

        if (!$unit) {
            return self::err(
                $rowNumber,
                "Unit '{$unitNumber}' was not found in chapter '{$chapterCode}'."
            );
        }

        /*
         * 5. Find optional topic.
         */
        $topicId = null;
        $topicTitle = $get('topic_title');

        if ($topicTitle !== '') {
            $topic = Database::fetch(
                'SELECT id
                 FROM topics
                 WHERE unit_id = ?
                   AND title = ?
                 LIMIT 1',
                [
                    (int) $unit['id'],
                    $topicTitle,
                ]
            );

            if (!$topic) {
                return self::err(
                    $rowNumber,
                    "Topic '{$topicTitle}' was not found in the selected unit."
                );
            }

            $topicId = (int) $topic['id'];
        }

        /*
         * 6. Validate four options.
         */
        $options = [
            'a' => $get('option_a'),
            'b' => $get('option_b'),
            'c' => $get('option_c'),
            'd' => $get('option_d'),
        ];

        foreach ($options as $key => $value) {
            if ($value === '') {
                return self::err(
                    $rowNumber,
                    'Option ' . strtoupper($key) . ' cannot be empty.'
                );
            }
        }

        /*
         * 7. Validate correct answer.
         */
        $correct = strtolower($get('correct_answer'));

        if (!in_array($correct, ['a', 'b', 'c', 'd'], true)) {
            return self::err(
                $rowNumber,
                'Correct answer must be A, B, C, or D.'
            );
        }

        /*
         * 8. Validate difficulty.
         */
        $difficulty = strtolower($get('difficulty'));

        if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            return self::err(
                $rowNumber,
                'Difficulty must be easy, medium, or hard.'
            );
        }

        /*
         * 9. Validate marks.
         */
        $marksValue = $get('marks');
        $negativeValue = $get('negative_marks');

        $marks = ($marksValue === '') ? 1.0 : $marksValue;
        $negativeMarks = ($negativeValue === '') ? 0.0 : $negativeValue;

        if (!is_numeric($marks)) {
            return self::err(
                $rowNumber,
                'Marks must be a valid number.'
            );
        }

        if (!is_numeric($negativeMarks)) {
            return self::err(
                $rowNumber,
                'Negative marks must be a valid number.'
            );
        }

        $marks = (float) $marks;
        $negativeMarks = (float) $negativeMarks;

        if ($marks <= 0) {
            return self::err(
                $rowNumber,
                'Marks must be greater than zero.'
            );
        }

        if ($negativeMarks < 0) {
            return self::err(
                $rowNumber,
                'Negative marks cannot be less than zero.'
            );
        }

        if ($negativeMarks > $marks) {
            return self::err(
                $rowNumber,
                'Negative marks cannot exceed the question marks.'
            );
        }

        /*
         * 10. Return validated question data.
         */
        return [
            'ok' => true,
            'error' => null,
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

    /**
     * Check whether a question already exists.
     */
    public static function isDuplicate(array $data): bool
    {
        $existing = Database::fetch(
            'SELECT id
             FROM questions
             WHERE chapter_id = ?
               AND unit_id = ?
               AND question_text = ?
             LIMIT 1',
            [
                $data['chapter_id'],
                $data['unit_id'],
                $data['question_text'],
            ]
        );

        return $existing !== null && $existing !== false;
    }

    /**
     * Return a standardized validation error.
     */
    private static function err(
        int $rowNumber,
        string $message
    ): array {
        return [
            'ok' => false,
            'error' => $rowNumber > 0
                ? "Row {$rowNumber}: {$message}"
                : $message,
            'data' => null,
        ];
    }
}
