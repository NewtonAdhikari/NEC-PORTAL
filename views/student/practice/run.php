
<?php
?>

<div class="card mb-3">
    <div class="card-title">
        <h3>
            Practice:
            <?= e(
                !empty($chapter['code'])
                    ? $chapter['code'] . ' - ' . ($chapter['title'] ?? '')
                    : ($chapter['title'] ?? 'Practice Session')
            ) ?>
            <?= !empty($difficulty) ? ' (' . e(ucfirst($difficulty)) . ')' : '' ?>
        </h3>

        <a
            class="btn btn-outline btn-sm"
            href="<?= e(url('/student/practice')) ?>"
        >
            End Session
        </a>
    </div>

    <p class="text-secondary">
        <?= count($questions) ?> questions.
        Choose an answer and press "Check" for instant feedback
        with explanation. Answers are not recorded.
    </p>
</div>

<?php if (empty($questions)): ?>

    <div class="card">
        <p>No questions are available for this practice session.</p>
        <a class="btn btn-primary" href="<?= e(url('/student/practice')) ?>">
            Back to Practice
        </a>
    </div>

<?php else: ?>

    <?php foreach ($questions as $i => $q): ?>

        <?php
        $questionId = (int) ($q['id'] ?? 0);

        $questionText = (string) ($q['question_text'] ?? '');

        $questionDifficulty = (string) ($q['difficulty'] ?? 'easy');

        $explanation = (string) ($q['explanation'] ?? '');

        /*
         * Normalize options.
         * Supports:
         * key/text
         * option_key/option_text
         * option_label/option_value
         *
         * Also supports option_a, option_b, option_c, option_d
         * if the model returns them directly.
         */

        $rawOptions = $q['options'] ?? [];

        $options = [];

        if (is_array($rawOptions)) {

            foreach ($rawOptions as $index => $option) {

                if (is_array($option)) {

                    $optionKey =
                        $option['key']
                        ?? $option['option_key']
                        ?? $option['option_label']
                        ?? $option['option_letter']
                        ?? '';

                    $optionText =
                        $option['text']
                        ?? $option['option_text']
                        ?? $option['option_value']
                        ?? '';

                    if (is_string($optionKey) || is_numeric($optionKey)) {
                        $optionKey = strtolower(trim((string) $optionKey));
                    } else {
                        $optionKey = '';
                    }

                    $optionText = is_scalar($optionText)
                        ? trim((string) $optionText)
                        : '';

                    if ($optionKey === '' && $optionText !== '') {
                        $optionKey = chr(97 + count($options));
                    }

                    if ($optionKey !== '' && $optionText !== '') {
                        $options[] = [
                            'key' => $optionKey,
                            'text' => $optionText,
                        ];
                    }

                } elseif (is_string($option) || is_numeric($option)) {

                    $options[] = [
                        'key' => chr(97 + count($options)),
                        'text' => trim((string) $option),
                    ];
                }
            }
        }

        // Fallback for questions containing option_a through option_d.
        if (empty($options)) {

            foreach (['a', 'b', 'c', 'd'] as $letter) {

                $column = 'option_' . $letter;

                if (!empty($q[$column])) {
                    $options[] = [
                        'key' => $letter,
                        'text' => (string) $q[$column],
                    ];
                }
            }
        }

        // Get the correct answer.
        $correctAnswer = strtolower(trim((string) (
  			  $q['correct_answer']
  	 			 ?? $q['correct_key']
  			  ?? ''
			)));
        ?>

        <div
            class="card mb-2"
            style="max-width:860px;"
            id="practice_question_<?= (int) $i ?>"
        >

            <p>
                <strong>Q<?= (int) $i + 1 ?>.</strong>
                <?= e($questionText) ?>
                <?= difficulty_badge($questionDifficulty) ?>
            </p>

            <?php if (!empty($q['question_image_path'])): ?>

                <p>
                    <img
                        src="<?= e(url(
                            '/files/questions/' .
                            basename((string) $q['question_image_path'])
                        )) ?>"
                        alt="Question image"
                        style="
                            max-width:420px;
                            width:100%;
                            border:1px solid var(--border);
                            border-radius:6px;
                        "
                    >
                </p>

            <?php endif; ?>

            <div data-practice-block="<?= (int) $i ?>">

                <?php if (!empty($options)): ?>

                    <?php foreach ($options as $option): ?>

                        <label class="option-row">

                            <input
                                type="radio"
                                name="practice_<?= (int) $i ?>"
                                value="<?= e($option['key']) ?>"
                            >

                            <span>
                                <span class="option-key">
                                    <?= strtoupper(e($option['key'])) ?>)
                                </span>

                                <?= e($option['text']) ?>
                            </span>

                        </label>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="text-secondary">
                        No answer options are available for this question.
                    </p>

                <?php endif; ?>

            </div>

            <div class="flex mt-2">

                <button
                    class="btn btn-primary btn-sm"
                    type="button"
                    data-check="<?= (int) $i ?>"
                    data-correct="<?= e($correctAnswer) ?>"
                    <?= empty($options) ? 'disabled' : '' ?>
                >
                    Check Answer
                </button>

                <span
                    id="feedback_<?= (int) $i ?>"
                    aria-live="polite"
                ></span>

            </div>

            <div
                id="explanation_<?= (int) $i ?>"
                class="note-content mt-2"
                style="
                    display:none;
                    background:#fdf6e8;
                    padding:12px;
                    border-radius:6px;
                    border:1px solid var(--gold-light);
                "
            >

                <strong>Explanation:</strong>

                <?php if ($explanation !== ''): ?>

                    <?= e($explanation) ?>

                <?php else: ?>

                    Not provided for this question.

                <?php endif; ?>

            </div>

        </div>

    <?php endforeach; ?>

<?php endif; ?>


<script>
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('[data-check]').forEach(function (btn) {

        btn.addEventListener('click', function () {

            const questionIndex = btn.getAttribute('data-check');

            const correct = (
                btn.getAttribute('data-correct') || ''
            ).toLowerCase();

            const chosen = document.querySelector(
                'input[name="practice_' + questionIndex + '"]:checked'
            );

            const feedback = document.getElementById(
                'feedback_' + questionIndex
            );

            const explanation = document.getElementById(
                'explanation_' + questionIndex
            );

            const block = document.querySelector(
                '[data-practice-block="' + questionIndex + '"]'
            );

            if (!chosen) {

                feedback.innerHTML =
                    '<span class="badge badge-warning">' +
                    'Select an option first' +
                    '</span>';

                return;
            }

            if (!correct) {

                feedback.innerHTML =
                    '<span class="badge badge-danger">' +
                    'Correct answer is unavailable. Please contact the administrator.' +
                    '</span>';

                return;
            }

            const selectedAnswer = chosen.value.toLowerCase();

            const isCorrect = selectedAnswer === correct;

            // Highlight correct and selected answers.
            block.querySelectorAll('.option-row').forEach(function (row) {

                const input = row.querySelector('input');

                row.style.borderColor = '';

                if (input.value.toLowerCase() === correct) {

                    row.style.borderColor = '#25824B';

                } else if (input.checked) {

                    row.style.borderColor = '#C43B3B';

                }

            });

            // Display feedback.
            if (isCorrect) {

                feedback.innerHTML =
                    '<span class="badge badge-success">' +
                    'Correct!' +
                    '</span>';

            } else {

                feedback.innerHTML =
                    '<span class="badge badge-danger">' +
                    'Incorrect - correct answer: ' +
                    correct.toUpperCase() +
                    '</span>';

            }

            // Display explanation.
            explanation.style.display = '';

            // Prevent changing the answer after checking.
            block.querySelectorAll('input[type="radio"]').forEach(
                function (input) {
                    input.disabled = true;
                }
            );

            // Prevent repeated checking.
            btn.disabled = true;

        });

    });

});
</script>
