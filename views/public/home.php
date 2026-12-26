<?php /** @var array $chapters */ ?>
<!-- Hero -->
<section class="hero deco-corner">
    <div class="container">
        <div>
            <span class="hero-badge">NEC Licence Examination Preparation</span>
            <h1>Your Journey to Engineering Excellence Starts Here.</h1>
            <p class="lead">
                Study the official syllabus structure chapter by chapter, build your notes library,
                practise thousands of questions, and face full-length timed mock examinations -
                all scored automatically on the server with detailed performance analytics.
            </p>
            <div class="flex mt-3">
                <a class="btn btn-primary btn-lg" href="<?= e(url('/login/student')) ?>">Student Login</a>
                <a class="btn btn-secondary btn-lg" href="<?= e(url('/student/syllabus')) ?>">Explore Syllabus</a>
            </div>
            <div class="flex mt-3 text-secondary" style="font-size:13px;">
                <span>&#10003; Chapter-wise notes</span>
                <span>&#10003; Intelligent question bank</span>
                <span>&#10003; Server-validated timed examinations</span>
                <span>&#10003; Performance tracking</span>
            </div>
        </div>
        <div class="hero-illustration">
            <div class="card" style="border:2px solid var(--gold);padding:30px;">
                <?= nec_emblem(96) ?>
                <h3 class="mt-2">Engineering Excellence</h3>
                <p class="text-secondary">Structured preparation modelled on the Nepal Engineering Council
                licence examination, designed for computer engineering candidates.</p>
                <div class="deco-band" style="border-radius:99px;"></div>
            </div>
        </div>
    </div>
</section>

<!-- Platform Overview -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Platform Overview</h2>
            <div class="ornament">&#10087;</div>
            <p class="text-secondary">Everything you need to prepare systematically for the NEC licence examination.</p>
        </div>
        <div class="grid-4">
            <div class="card feature-card">
                <div class="feature-icon">&#128218;</div>
                <h4>Structured NEC Syllabus</h4>
                <p class="text-secondary">Chapters, units, topics and subtopics organized exactly as you will be examined.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon">&#128214;</div>
                <h4>Comprehensive Study Notes</h4>
                <p class="text-secondary">PDFs, images, Word documents, external resources and written notes per chapter and unit.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon">&#129504;</div>
                <h4>Intelligent Question Bank</h4>
                <p class="text-secondary">Difficulty-tagged MCQs mapped to the syllabus with explanations and negative marking.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon">&#9201;</div>
                <h4>Full-Length Mock Examinations</h4>
                <p class="text-secondary">Blueprint-driven papers with randomized sets, server timers and instant scoring.</p>
            </div>
        </div>
    </div>
</section>

<!-- Workflow -->
<section class="section" style="background:var(--surface);border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
    <div class="container">
        <div class="section-head">
            <h2>Preparation Workflow</h2>
            <div class="ornament">&#10087;</div>
        </div>
        <div class="workflow">
            <div class="step"><h4>Study the syllabus</h4><p class="text-secondary">Understand every chapter and unit.</p></div>
            <div class="step"><h4>Read chapter-wise notes</h4><p class="text-secondary">Build understanding unit by unit.</p></div>
            <div class="step"><h4>Practise questions</h4><p class="text-secondary">Test recall with instant feedback.</p></div>
            <div class="step"><h4>Attempt examinations</h4><p class="text-secondary">Simulate the real timed experience.</p></div>
            <div class="step"><h4>Review performance</h4><p class="text-secondary">Identify and fix weak chapters.</p></div>
        </div>
    </div>
</section>

<!-- Examination features -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Examination Features</h2>
            <div class="ornament">&#10087;</div>
        </div>
        <div class="grid-3">
            <div class="card"><h4>Unit-wise Tests</h4><p class="text-secondary">Focused tests for each syllabus unit.</p></div>
            <div class="card"><h4>Chapter-wise Tests</h4><p class="text-secondary">Consolidate each chapter before moving on.</p></div>
            <div class="card"><h4>Full-Length Mock Tests</h4><p class="text-secondary">Complete simulation across all chapters.</p></div>
            <div class="card"><h4>Timed Examinations</h4><p class="text-secondary">Server-validated countdown - no browser tricks.</p></div>
            <div class="card"><h4>Negative Marking</h4><p class="text-secondary">Realistic scoring rules configured by administrators.</p></div>
            <div class="card"><h4>Performance Tracking</h4><p class="text-secondary">Chapter-wise analytics based on your actual attempts.</p></div>
        </div>
    </div>
</section>

<!-- Syllabus preview (database-driven) -->
<section class="section" style="background:var(--surface);border-top:1px solid var(--border);">
    <div class="container">
        <div class="section-head">
            <h2>Syllabus Preview</h2>
            <div class="ornament">&#10087;</div>
            <p class="text-secondary">The chapters published by your administrators.</p>
        </div>
        <?php if (empty($chapters)): ?>
            <div class="card table-empty">The syllabus is being prepared. Please check back soon.</div>
        <?php else: ?>
        <div class="grid-2">
            <?php foreach ($chapters as $c): ?>
                <div class="card chapter-card">
                    <h4><?= e($c['code'] ? $c['code'] . ' - ' : '') . e($c['title']) ?></h4>
                    <p class="text-secondary"><?= e($c['description'] ?: 'Official syllabus chapter.') ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- CTA -->
<section class="section">
    <div class="container">
        <div class="cta-band">
            <h2>Start Preparing for Your NEC Licence Examination.</h2>
            <p style="max-width:520px;margin:8px auto 20px;">Log in with the account provided by your institution and begin today.</p>
            <a class="btn btn-lg" href="<?= e(url('/login/student')) ?>">Student Login</a>
        </div>
    </div>
</section>
