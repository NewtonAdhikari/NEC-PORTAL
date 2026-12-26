<div class="card" style="max-width:760px;">
    <div class="card-title"><h3>Platform Settings</h3></div>
    <form method="post" action="<?= e(url('/admin/settings')) ?>">
        <?= csrf_field() ?>
        <div class="grid-2">
            <div class="form-group"><label>Site Name</label><input class="form-control" name="site_name" value="<?= e($settings['site_name'] ?? '') ?>"></div>
            <div class="form-group"><label>Contact Email</label><input class="form-control" type="email" name="contact_email" value="<?= e($settings['contact_email'] ?? '') ?>"></div>
            <div class="form-group" style="grid-column:1/-1;"><label>Full Name</label><input class="form-control" name="site_fullname" value="<?= e($settings['site_fullname'] ?? '') ?>"></div>
            <div class="form-group" style="grid-column:1/-1;"><label>Tagline</label><input class="form-control" name="site_tagline" value="<?= e($settings['site_tagline'] ?? '') ?>"></div>
            <div class="form-group"><label>Contact Phone</label><input class="form-control" name="contact_phone" value="<?= e($settings['contact_phone'] ?? '') ?>"></div>
            <div class="form-group"><label>Max Upload Size (MB)</label><input class="form-control" type="number" min="1" max="10" name="max_upload_mb" value="<?= e($settings['max_upload_mb'] ?? '10') ?>"><div class="form-hint">InfinityFree practical limit: 10 MB.</div></div>
            <div class="form-group"><label>Session Timeout (minutes)</label><input class="form-control" type="number" min="15" name="session_timeout_minutes" value="<?= e($settings['session_timeout_minutes'] ?? '120') ?>"></div>
            <div class="form-group"><label>Max Login Attempts</label><input class="form-control" type="number" min="3" name="max_login_attempts" value="<?= e($settings['max_login_attempts'] ?? '5') ?>"></div>
            <div class="form-group"><label>Login Lockout (minutes)</label><input class="form-control" type="number" min="5" name="login_lockout_minutes" value="<?= e($settings['login_lockout_minutes'] ?? '15') ?>"></div>
            <div class="form-group"><label>Recent-Question Avoidance Window (days)</label><input class="form-control" type="number" min="1" name="recent_question_days" value="<?= e($settings['recent_question_days'] ?? '30') ?>"></div>
        </div>
        <button class="btn btn-primary" type="submit">Save Settings</button>
    </form>
</div>
