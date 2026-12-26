
/* =====================================================================
   NEC PREP - Examination Interface JS
   Features:
   - Question navigation
   - Previous / Next buttons
   - Question palette
   - Server-authoritative timer
   - Answer autosave
   - Mark for review
   - Browser monitoring
   - Fullscreen
   - Examination submission

   Updated: 27 December 2026
   ===================================================================== */

(function () {
    'use strict';

    // ================================================================
    // 1. INITIAL CONFIGURATION
    // ================================================================

    var root = document.getElementById('examRoot');

    if (!root) {
        console.error('[NEC PREP] Exam root not found.');
        return;
    }

    var attemptId = parseInt(root.getAttribute('data-attempt-id'), 10) || 0;
    var deadlineTs = parseInt(root.getAttribute('data-deadline-ts'), 10) || 0;
    var serverNow = parseInt(root.getAttribute('data-server-now'), 10) || 0;
    var csrfToken = root.getAttribute('data-csrf') || '';
    var baseUrl = root.getAttribute('data-base-url') || '/';

    var skew = Date.now() / 1000 - serverNow;
    var submitted = false;

    function postUrl(path) {
        return baseUrl.replace(/\/$/, '') +
            '/index.php?r=/' + path.replace(/^\//, '');
    }

    // ================================================================
    // 2. QUESTION ELEMENTS
    // ================================================================

    var questionBlocks = Array.prototype.slice.call(
        root.querySelectorAll('[data-question-block]')
    );

    var paletteButtons = Array.prototype.slice.call(
        root.querySelectorAll('.palette-btn')
    );

    var questionIds = questionBlocks.map(function (block) {
        return parseInt(block.getAttribute('data-question-id'), 10) || 0;
    });

    var total = questionBlocks.length;
    var current = 0;

    console.log('[NEC PREP] Questions loaded:', total);

    if (total === 0) {
        console.error(
            '[NEC PREP] No question blocks found. Check data-question-block in take.php.'
        );
        return;
    }

    // ================================================================
    // 3. TIMER ELEMENT
    // ================================================================

    var timerEl = document.getElementById('examTimer');

    function fmt(sec) {
        sec = Math.max(0, Math.floor(sec));

        var h = Math.floor(sec / 3600);
        var m = Math.floor((sec % 3600) / 60);
        var s = sec % 60;

        return (h > 0 ? h + ':' : '') +
            String(m).padStart(2, '0') + ':' +
            String(s).padStart(2, '0');
    }

    // ================================================================
    // 4. NAVIGATION BUTTON STATE
    // ================================================================

    function updateNavigationButtons() {
        root.querySelectorAll(
            '[data-exam-prev], #btnPrev'
        ).forEach(function (button) {
            button.disabled = current <= 0;
        });

        root.querySelectorAll(
            '[data-exam-next], #btnNext'
        ).forEach(function (button) {
            button.disabled = current >= total - 1;
        });
    }

    // ================================================================
    // 5. QUESTION COUNTER
    // ================================================================

    function updateCounter() {
        var counter = document.getElementById('questionCounter');

        if (counter) {
            counter.textContent =
                'Question ' + (current + 1) + ' of ' + total;
        }
    }

    // ================================================================
    // 6. SHOW QUESTION
    // ================================================================

    function showQuestion(index) {
        if (total === 0) {
            return;
        }

        index = parseInt(index, 10);

        if (!Number.isFinite(index)) {
            index = 0;
        }

        current = Math.max(0, Math.min(total - 1, index));

        questionBlocks.forEach(function (block, i) {
            var active = i === current;

            /*
             * IMPORTANT FIX:
             * Remove the hidden attribute from the active question.
             * Merely setting display to an empty string does not remove
             * the HTML hidden attribute.
             */

            if (active) {
                block.hidden = false;
                block.removeAttribute('hidden');
                block.style.removeProperty('display');
            } else {
                block.hidden = true;
                block.setAttribute('hidden', '');
                block.style.display = 'none';
            }

            block.setAttribute(
                'aria-hidden',
                active ? 'false' : 'true'
            );
        });

        // Update palette selection.
        paletteButtons.forEach(function (button, i) {
            button.classList.toggle('current', i === current);
        });

        updateCounter();
        updateNavigationButtons();

        // Scroll to the active question.
        var activeBlock = questionBlocks[current];

        if (activeBlock) {
            window.scrollTo({
                top: activeBlock.getBoundingClientRect().top +
                    window.pageYOffset - 90,
                behavior: 'smooth'
            });
        }

        console.log(
            '[NEC PREP] Showing question:',
            current + 1,
            'of',
            total
        );
    }

    // ================================================================
    // 7. NEXT / PREVIOUS / PALETTE NAVIGATION
    // ================================================================

    root.addEventListener('click', function (event) {
        var target = event.target;

        if (!target || !target.closest) {
            return;
        }

        var nextButton = target.closest(
            '[data-exam-next], #btnNext'
        );

        var previousButton = target.closest(
            '[data-exam-prev], #btnPrev'
        );

        var paletteButton = target.closest('.palette-btn');

        // NEXT QUESTION
        if (nextButton) {
            event.preventDefault();

            if (current < total - 1) {
                showQuestion(current + 1);
            }

            return;
        }

        // PREVIOUS QUESTION
        if (previousButton) {
            event.preventDefault();

            if (current > 0) {
                showQuestion(current - 1);
            }

            return;
        }

        // QUESTION PALETTE
        if (paletteButton) {
            event.preventDefault();

            var index = paletteButtons.indexOf(paletteButton);

            if (index !== -1) {
                showQuestion(index);
            }
        }
    });

    // ================================================================
    // 8. PALETTE STATUS
    // ================================================================

    function updatePalette() {
        paletteButtons.forEach(function (button, i) {
            var qid = questionIds[i];

            if (!qid) {
                return;
            }

            var radio = root.querySelector(
                'input[name="answer_' + qid + '"]:checked'
            );

            var mark = document.getElementById('mark_' + qid);
            var marked = mark ? mark.checked : false;

            button.classList.remove(
                'answered-marked',
                'marked',
                'answered',
                'not-answered',
                'current'
            );

            if (radio && marked) {
                button.classList.add('answered-marked');
            } else if (marked) {
                button.classList.add('marked');
            } else if (radio) {
                button.classList.add('answered');
            } else {
                button.classList.add('not-answered');
            }

            if (i === current) {
                button.classList.add('current');
            }
        });
    }

    // ================================================================
    // 9. ANSWER AUTOSAVE
    // ================================================================

    var saveTimers = {};

    function saveAnswer(qid, answer, marked) {
        var body = new URLSearchParams();

        body.set('question_id', qid);
        body.set('answer', answer || '');
        body.set('_csrf', csrfToken);

        if (marked !== undefined && marked !== null) {
            body.set('marked', marked ? '1' : '0');
        }

        return fetch(
            postUrl('/student/attempt/' + attemptId + '/answer'),
            {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken
                },
                body: body
            }
        )
        .then(function (response) {
            if (!response.ok) {
                throw new Error(
                    'Autosave HTTP error: ' + response.status
                );
            }

            return response.json();
        })
        .then(function (data) {
            if (data.ok) {
                updatePalette();

                var status = document.getElementById(
                    'saveStatus_' + qid
                );

                if (status) {
                    status.textContent = 'Saved';
                }
            }

            if (data.finalized) {
                submitted = true;

                window.location.href =
                    postUrl('/student/results/' + attemptId);
            }

            return data;
        })
        .catch(function (error) {
            console.error(
                '[NEC PREP] Autosave failed:',
                error
            );

            var status = document.getElementById(
                'saveStatus_' + qid
            );

            if (status) {
                status.textContent = 'Save failed. Retrying...';
            }

            return {
                ok: false,
                retry: true
            };
        });
    }

    function queueSave(qid, answer, marked) {
        clearTimeout(saveTimers[qid]);

        saveTimers[qid] = setTimeout(function () {
            saveAnswer(qid, answer, marked).then(function (data) {
                if (data && data.retry && !submitted) {
                    setTimeout(function () {
                        if (!submitted) {
                            saveAnswer(qid, answer, marked);
                        }
                    }, 2500);
                }
            });
        }, 350);
    }

    // ================================================================
    // 10. ANSWER SELECTION AND REVIEW MARKING
    // ================================================================

    questionBlocks.forEach(function (block) {
        var qid = block.getAttribute('data-question-id');

        if (!qid) {
            return;
        }

        // Radio answer selection.
        block.querySelectorAll(
            'input[type="radio"]'
        ).forEach(function (radio) {
            radio.addEventListener('change', function () {
                block.querySelectorAll('.option-row').forEach(
                    function (option) {
                        option.classList.remove('selected');
                    }
                );

                var selectedRow = radio.closest('.option-row');

                if (selectedRow) {
                    selectedRow.classList.add('selected');
                }

                var status = document.getElementById(
                    'saveStatus_' + qid
                );

                if (status) {
                    status.textContent = 'Saving...';
                }

                queueSave(qid, radio.value, undefined);

                updatePalette();
            });
        });

        // Mark for review.
        var mark = document.getElementById('mark_' + qid);

        if (mark) {
            mark.addEventListener('change', function () {
                queueSave(qid, '', mark.checked);
                updatePalette();
            });
        }
    });

    // ================================================================
    // 11. BROWSER MONITORING
    // ================================================================

    function reportViolation(type) {
        if (submitted || !attemptId) {
            return;
        }

        var body = new URLSearchParams();

        body.set('type', type);
        body.set('_csrf', csrfToken);

        fetch(
            postUrl('/student/attempt/' + attemptId + '/violation'),
            {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-Token': csrfToken
                },
                body: body
            }
        ).catch(function (error) {
            console.warn(
                '[NEC PREP] Monitoring error:',
                error
            );
        });

        var notice = document.getElementById('violationNotice');

        if (notice) {
            notice.style.display = '';
        }
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden && !submitted) {
            reportViolation('tab_hidden');
        }
    });

    window.addEventListener('blur', function () {
        if (!document.hidden && !submitted) {
            reportViolation('window_blur');
        }
    });

    document.addEventListener('fullscreenchange', function () {
        if (!document.fullscreenElement && !submitted) {
            reportViolation('fullscreen_exit');
        }
    });

    // ================================================================
    // 12. FULLSCREEN
    // ================================================================

    var fsBtn = document.getElementById('btnFullscreen');

    if (fsBtn) {
        fsBtn.addEventListener('click', function (event) {
            event.preventDefault();

            if (document.fullscreenElement) {
                document.exitFullscreen().catch(function () {});
            } else {
                document.documentElement
                    .requestFullscreen()
                    .catch(function () {});
            }
        });
    }

    // ================================================================
    // 13. EXAMINATION SUBMISSION
    // ================================================================

    function doSubmit(auto) {
        if (submitted) {
            return;
        }

        if (!auto && !window.confirm(
            'Submit the examination? Your answers will be graded immediately.'
        )) {
            return;
        }

        submitted = true;

        // Cancel pending autosave timers.
        Object.keys(saveTimers).forEach(function (qid) {
            clearTimeout(saveTimers[qid]);
        });

        var form = document.getElementById('submitForm');

        if (form) {
            HTMLFormElement.prototype.submit.call(form);
        } else {
            console.error(
                '[NEC PREP] Submit form not found.'
            );

            submitted = false;
        }
    }

    var submitBtn = document.getElementById('btnSubmit');

    if (submitBtn) {
        submitBtn.addEventListener('click', function (event) {
            event.preventDefault();
            doSubmit(false);
        });
    }

    // ================================================================
    // 14. TIMER TICK
    // ================================================================

    function tick() {
        if (!deadlineTs) {
            return;
        }

        var remaining =
            deadlineTs - (Date.now() / 1000 - skew);

        if (timerEl) {
            timerEl.textContent = fmt(remaining);

            if (remaining < 300) {
                timerEl.classList.add('warning');
            }
        }

        if (remaining <= 0 && !submitted) {
            window.alert(
                'Time is over. Your attempt will be finalized with your latest saved answers.'
            );

            // doSubmit sets submitted itself.
            doSubmit(true);
        }
    }

    // ================================================================
    // 15. INITIALIZATION
    // ================================================================

    // Start with the first question visible.
    showQuestion(0);

    // Initialize palette status.
    updatePalette();

    // Initialize navigation button states.
    updateNavigationButtons();

    // Start timer.
    tick();

    window.setInterval(tick, 1000);

    console.info(
        '[NEC PREP] Examination initialized successfully.',
        {
            attemptId: attemptId,
            totalQuestions: total
        }
    );

})();
