
<?php
/**
 * NEC PREP - Distraction-free examination interface.
 */

$paletteStatus = function (array $answers, int $eqId): string {
    $a = $answers[$eqId] ?? null;

    if ($a === null) {
        return 'not-visited';
    }

    $hasAnswer = !empty($a['answer_key']);
    $marked = (int) ($a['is_marked_for_review'] ?? 0) === 1;

    if ($hasAnswer && $marked) return 'answered-marked';
    if ($marked) return 'marked';
    if ($hasAnswer) return 'answered';

    return 'not-answered';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Examination - <?= e($attempt['title']) ?> | NEC PREP</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">

<style>
    body {
        background: #f6f1e7;
    }

    .exam-topbar {
        background: var(--primary-dark);
        color: #fff;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        position: sticky;
        top: 0;
        z-index: 50;
        border-bottom: 3px solid var(--gold);
    }

    .exam-topbar .exam-title {
        font: 700 17px Inter, sans-serif;
    }

    .exam-main {
        display: grid;
        grid-template-columns: 1fr 300px;
        gap: 20px;
        padding: 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    @media (max-width: 900px) {
        .exam-main {
            grid-template-columns: 1fr;
        }
    }

    .question-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 24px;
        min-width: 0;
    }

    .palette-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 18px;
        position: sticky;
        top: 76px;
        height: fit-content;
    }

    .legend {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 6px 10px;
        font-size: 12px;
        margin-top: 12px;
        align-items: center;
    }

    .legend .swatch {
        width: 22px;
        height: 18px;
        border-radius: 4px;
        border: 1px solid var(--border);
    }

    .exam-navigation {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .exam-navigation button:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    .question-card[hidden] {
        display: none !important;
    }

    .exam-palette {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }

    .exam-timer.warning {
        color: #ff7777;
    }

    @media (max-width: 600px) {
        .exam-main {
            padding: 12px;
        }

        .question-card {
            padding: 16px;
        }

        .palette-card {
            position: static;
        }
    }
</style>
</head>

<body>

<div id="examRoot"
     data-attempt-id="<?= (int) $attempt['id'] ?>"
     data-deadline-ts="<?= (int) $deadlineTs ?>"
     data-server-now="<?= (int) $serverNow ?>"
     data-csrf="<?= e(App\Core\Csrf::token()) ?>"
     data-base-url="<?= e(url('/')) ?>"
     data-total="<?= count($questions) ?>">

    <!-- EXAM TOP BAR -->
    <div class="exam-topbar">

        <div>
            <div class="exam-title">
                <?= e($attempt['title']) ?>
            </div>

            <div style="font-size:12px;color:var(--gold-light);">
                <?= e($attempt['full_name'] ?? $_SESSION['user_name'] ?? '') ?>
                &middot;
                Attempt #<?= (int) $attempt['attempt_number'] ?>
            </div>
        </div>

        <span class="spacer" style="flex:1;"></span>

        <span class="exam-timer" id="examTimer">
            --:--
        </span>

        <button
            class="btn btn-outline btn-sm"
            id="btnFullscreen"
            type="button"
            style="border-color:var(--gold);color:var(--gold-light);">
            Fullscreen
        </button>

        <button
            class="btn btn-primary btn-sm"
            id="btnSubmit"
            type="button">
            Submit
        </button>

    </div>

    <div class="deco-band"></div>

    <!-- BROWSER VIOLATION NOTICE -->
    <div
        id="violationNotice"
        style="display:none;background:#fbeaea;color:#C43B3B;border:1px solid #f0c4c4;padding:10px 16px;font-size:13px;text-align:center;">

        A browser focus change was detected and recorded.
        Keep this window visible and focused during the examination.

        <br>

        Note: browser monitoring cannot prevent operating-system shortcuts
        or the use of another device.

    </div>

    <!-- EXAM CONTENT -->
    <div class="exam-main">

        <main>

            <!-- QUESTION COUNTER -->
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">

                <span id="questionCounter" style="font:600 14px Inter;">
                    Question 1 of <?= count($questions) ?>
                </span>

                <span class="text-secondary" style="font-size:12px;">
                    Answers autosave as you select them
                </span>

            </div>

            <!-- QUESTIONS -->
            <?php foreach ($questions as $i => $q): ?>

                <?php
                $questionId = (int) $q['id'];
                $savedAnswer = $answers[$questionId]['answer_key'] ?? '';
                $savedMark = (int) (
                    $answers[$questionId]['is_marked_for_review'] ?? 0
                ) === 1;
                ?>

                <section
                    class="question-card"
                    data-question-block
                    data-question-id="<?= $questionId ?>"
                    <?= $i === 0 ? '' : 'hidden' ?>>

                    <div style="margin-bottom:18px;">

                        <p>
                            <strong>Q<?= $i + 1 ?>.</strong>

                            <?= e($q['question_text']) ?>

                            <span class="chip">
                                <?= e($q['marks'] + 0) ?>
                                mark<?= (float) $q['marks'] == 1 ? '' : 's' ?>
                            </span>
                        </p>

                    </div>

                    <!-- QUESTION IMAGE -->
                    <?php if (!empty($q['question_image_path'])): ?>

                        <p>
                            <img
                                src="<?= e(url('/files/questions/' . basename($q['question_image_path']))) ?>"
                                alt="Question image"
                                style="max-width:480px;width:100%;border:1px solid var(--border);border-radius:8px;">
                        </p>

                    <?php endif; ?>

                    <!-- OPTIONS -->
                    <div class="question-options">

                        <?php foreach ($q['options'] as $o): ?>

                            <?php
                            $optionKey = $o['key'] ?? $o['option_key'] ?? '';
                            $optionText = $o['text'] ?? $o['option_text'] ?? '';

                            $isSelected = (string) $savedAnswer === (string) $optionKey;
                            ?>

                            <label class="option-row <?= $isSelected ? 'selected' : '' ?>">

                                <input
                                    type="radio"
                                    name="answer_<?= $questionId ?>"
                                    value="<?= e($optionKey) ?>"
                                    <?= $isSelected ? 'checked' : '' ?>>

                                <span>
                                    <span class="option-key">
                                        <?= e($optionKey) ?>)
                                    </span>

                                    <?= e($optionText) ?>
                                </span>

                            </label>

                        <?php endforeach; ?>

                    </div>

                    <!-- NAVIGATION AND REVIEW -->
                    <div class="flex-between mt-3">

                        <div class="exam-navigation">

                            <button
  		   					  class="btn btn-outline"
   		 		  					 type="button"
    								 data-exam-prev>
    						  &laquo; Previous
							</button>

							<button
   								 class="btn btn-primary"
								    type="button"
  									  data-exam-next>
  									  Next &raquo;
							</button>

                        </div>

                        <label class="inline-form checkbox-row">

                            <input
                                type="checkbox"
                                id="mark_<?= $questionId ?>"
                                <?= $savedMark ? 'checked' : '' ?>>

                            Mark for review

                        </label>

                        <span
                            class="text-secondary"
                            id="saveStatus_<?= $questionId ?>"
                            style="font-size:12px;">
                        </span>

                    </div>

                </section>

            <?php endforeach; ?>

            <!-- EXAM SUBMISSION FORM -->
            <form
                id="submitForm"
                method="post"
                action="<?= e(url('/student/attempt/' . (int) $attempt['id'] . '/submit')) ?>">

                <?= csrf_field() ?>

            </form>

        </main>

        <!-- QUESTION PALETTE -->
        <aside class="palette-card">

            <h4 style="margin-top:0;">
                Question Palette
            </h4>

            <div class="exam-palette">

                <?php foreach ($questions as $i => $q): ?>

                    <button
                        type="button"
                        class="palette-btn <?= e($paletteStatus($answers, (int) $q['id'])) ?>"
                        data-question-index="<?= $i ?>"
                        title="Question <?= $i + 1 ?>">

                        <?= $i + 1 ?>

                    </button>

                <?php endforeach; ?>

            </div>

            <div class="legend">

                <span class="swatch" style="background:#f2ead9;"></span>
                <span>Not visited</span>

                <span class="swatch" style="background:#fbeaea;"></span>
                <span>Not answered</span>

                <span class="swatch" style="background:#e2f1e8;"></span>
                <span>Answered</span>

                <span class="swatch" style="background:#faeeda;"></span>
                <span>Marked for review</span>

                <span class="swatch" style="background:linear-gradient(#faeeda 60%, #e2f1e8 60%);"></span>
                <span>Answered &amp; marked</span>

            </div>

            <p class="form-hint mt-2">
                The countdown is synchronized with the server clock.
                If your connection drops, your last saved answers are preserved
                and the attempt is graded at deadline.
            </p>

        </aside>

    </div>

</div>

<!-- EXAM JAVASCRIPT -->
<script src="<?= e(asset('js/exam.js')) ?>?v=20261227_05" defer></script>

</body>
</html>
