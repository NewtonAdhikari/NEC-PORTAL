<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Models\QuestionImportJob;
use App\Services\AuditService;
use App\Validators\QuestionImportValidator;

/**
 * CSV / XLSX bulk import: upload -> validate -> preview -> confirm ->
 * transactional insert. Invalid rows are never imported silently.
 */
final class QuestionImportController
{
    public function index(): void
    {
        $jobs = Database::fetchAll('SELECT * FROM question_import_jobs ORDER BY id DESC LIMIT 20');
        view('admin/questions/import', ['title' => 'Question Import', 'jobs' => $jobs], 'layouts/admin.php');
    }

    /** Step 1: upload + validate + preview (stored in question_import_jobs). */
    public function upload(): void
    {
        if (empty($_FILES['import_file']['name'])) {
            set_flash('error', 'Choose a CSV or XLSX file.');
            redirect('/admin/questions/import');
        }
        $name = $_FILES['import_file']['name'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx'], true)) {
            set_flash('error', 'Only .csv and .xlsx files are supported.');
            redirect('/admin/questions/import');
        }

        $rows = $ext === 'csv' ? $this->parseCsv($_FILES['import_file']['tmp_name']) : $this->parseXlsx($_FILES['import_file']['tmp_name']);
        if ($rows === null) {
            set_flash('error', 'Could not read the file. For XLSX, ensure it is a valid Excel 2007+ file.');
            redirect('/admin/questions/import');
        }
        if (count($rows) < 2) {
            set_flash('error', 'The file has no data rows.');
            redirect('/admin/questions/import');
        }

        $header = array_map(fn($h) => strtolower(trim((string) $h)), $rows[0]);
        if (!QuestionImportValidator::headerValid($header)) {
            set_flash('error', 'Missing required columns. Download the template and keep the header row intact.');
            redirect('/admin/questions/import');
        }

        // Normalize rows to associative arrays
        $dataRows = [];
        $headerMap = array_flip($header);
        for ($i = 1; $i < count($rows); $i++) {
            $row = [];
            foreach ($headerMap as $col => $idx) {
                $row[$col] = $rows[$i][$idx] ?? '';
            }
            if (trim(implode('', array_map('trim', $row))) === '') continue; // skip blank lines
            $dataRows[] = $row;
        }

        $valid = [];
        $invalid = [];
        foreach ($dataRows as $i => $row) {
            $rowNumber = $i + 2; // +1 header, +1 human numbering
            $result = QuestionImportValidator::validateRow($row, $rowNumber);
            if (!$result['ok']) {
                $invalid[] = $result['error'];
                continue;
            }
            if (QuestionImportValidator::isDuplicate($result['data'])) {
                $invalid[] = "Row {$rowNumber}: duplicate of an existing question (same chapter, unit and text).";
                continue;
            }
            $valid[] = $result['data'];
        }

        $jobId = Database::insert('question_import_jobs', [
            'filename' => mb_substr($name, 0, 200),
            'total_rows' => count($dataRows),
            'valid_rows' => count($valid),
            'invalid_rows' => count($invalid),
            'error_report' => json_encode($invalid, JSON_UNESCAPED_UNICODE),
            'validated_data' => count($valid) > 0 ? json_encode($valid, JSON_UNESCAPED_UNICODE) : null,
            'status' => count($valid) > 0 ? 'validated' : 'failed',
            'imported_by' => Auth::id(),
        ]);

        AuditService::log(Auth::id(), 'question.import.validate', 'question_import_jobs', $jobId,
            count($dataRows) . ' rows, ' . count($valid) . ' valid, ' . count($invalid) . ' invalid');

        view('admin/questions/import_preview', [
            'title' => 'Import Preview', 'job' => QuestionImportJob::find($jobId),
            'valid' => $valid, 'invalid' => $invalid,
        ], 'layouts/admin.php');
    }

    /** Step 2: confirm - insert valid rows in one transaction. */
    public function confirm(array $params): void
    {
        $job = QuestionImportJob::find((int) $params['id']);
        if (!$job || $job['status'] !== 'validated') {
            set_flash('error', 'This import job is not awaiting confirmation.');
            redirect('/admin/questions/import');
        }
        $rows = json_decode((string) $job['validated_data'], true);
        if (!is_array($rows) || !$rows) {
            set_flash('error', 'No valid rows to import.');
            redirect('/admin/questions/import');
        }

        $inserted = 0;
        Database::beginTransaction();
        try {
            foreach ($rows as $data) {
                $qid = Database::insert('questions', [
                    'chapter_id' => $data['chapter_id'],
                    'unit_id' => $data['unit_id'],
                    'topic_id' => $data['topic_id'],
                    'difficulty' => $data['difficulty'],
                    'question_text' => $data['question_text'],
                    'marks' => $data['marks'],
                    'negative_marks' => $data['negative_marks'],
                    'explanation' => $data['explanation'] !== '' ? $data['explanation'] : null,
                    'status' => 'published',
                    'created_by' => Auth::id(),
                ]);
                $order = 0;
                foreach ($data['options'] as $key => $text) {
                    $order++;
                    Database::insert('question_options', [
                        'question_id' => $qid,
                        'option_key' => $key,
                        'option_text' => $text,
                        'display_order' => $order,
                        'is_correct' => $key === $data['correct_answer'] ? 1 : 0,
                    ]);
                }
                $inserted++;
            }
            Database::update('question_import_jobs', ['status' => 'imported'], 'id = ?', [$job['id']]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[import] ' . $e->getMessage());
            Database::update('question_import_jobs', ['status' => 'failed'], 'id = ?', [$job['id']]);
            set_flash('error', 'Import failed and was rolled back. No rows were inserted.');
            redirect('/admin/questions/import');
        }

        AuditService::log(Auth::id(), 'question.import.commit', 'question_import_jobs', (int) $job['id'], $inserted . ' rows imported');
        set_flash('success', $inserted . ' questions imported successfully.');
        redirect('/admin/questions');
    }

    /** Downloadable CSV template. */
   
public function template(): void
{
    // Prevent PHP warnings or notices from corrupting the CSV output.
    if (ob_get_level() > 0) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }

    // CSV download headers.
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="nec-prep-question-template.csv"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'w');

    if ($out === false) {
        http_response_code(500);
        exit('Unable to generate CSV template.');
    }

    // UTF-8 BOM for proper Excel compatibility.
    fwrite($out, "\xEF\xBB\xBF");

    // CSV column headers.
    $headers = [
        'chapter_code',
        'unit_number',
        'topic_title',
        'question_text',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_answer',
        'difficulty',
        'marks',
        'negative_marks',
        'explanation'
    ];

    fputcsv($out, $headers, ',', '"', '');

    // Example question 1.
    fputcsv($out, [
        'CH1',
        '1',
        'Sample topic title',
        'What does CPU stand for?',
        'Central Processing Unit',
        'Computer Personal Unit',
        'Central Print Unit',
        'Control Panel Unit',
        'a',
        'easy',
        '1',
        '0',
        'CPU is the primary component of a computer that performs most processing.'
    ], ',', '"', '');

    // Example question 2.
    fputcsv($out, [
        'CH1',
        '2',
        '',
        'Which of the following is a volatile memory?',
        'ROM',
        'RAM',
        'Hard disk',
        'SSD',
        'b',
        'easy',
        '1',
        '0.25',
        'RAM loses its contents when power is removed.'
    ], ',', '"', '');

    fclose($out);
    exit;
}

    private function parseCsv(string $path): ?array
    {
        if (!is_readable($path)) return null;
        $rows = [];
        $handle = fopen($path, 'r');
        if (!$handle) return null;
        while (($row = fgetcsv($handle, 10000)) !== false) {
            if (count($row) === 1 && trim((string) $row[0]) === '') continue;
            $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }

    /** Minimal XLSX reader (shared strings + sheet1) without external libraries. */
    private function parseXlsx(string $path): ?array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return null;

        // Shared strings
        $shared = [];
        $ss = $zip->getFromName('xl/sharedStrings.xml');
        if ($ss !== false) {
            $xml = simplexml_load_string($ss);
            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    $text = '';
                    foreach ($si->xpath('.//t') as $t) $text .= (string) $t;
                    $shared[] = $text;
                }
            }
        }

        // First worksheet
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === false) return null;
        $xml = simplexml_load_string($sheet);
        if ($xml === false) return null;

        $rows = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $cells = [];
            $refCols = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                preg_match('/^([A-Z]+)/', $ref, $m);
                $colLetters = $m[1] ?? '';
                $colIndex = 0;
                for ($i = 0, $len = strlen($colLetters); $i < $len; $i++) {
                    $colIndex = $colIndex * 26 + (ord($colLetters[$i]) - 64);
                }
                $colIndex--; // 0-based
                $type = (string) $cell['t'];
                $value = (string) ($cell->v ?? '');
                if ($type === 's') $value = $shared[(int) $value] ?? '';
                elseif ($type === 'inlineStr' && isset($cell->is)) {
                    $value = '';
                    foreach ($cell->is->xpath('.//t') as $t) $value .= (string) $t;
                }
                $cells[$colIndex] = $value;
                $refCols[] = $colIndex;
            }
            if (!$cells) continue;
            $max = max($refCols);
            $full = [];
            for ($i = 0; $i <= $max; $i++) $full[] = $cells[$i] ?? '';
            $rows[] = $full;
        }
        return $rows;
    }
}
