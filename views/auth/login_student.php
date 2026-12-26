<div class="card">
    <h2 style="font-size:22px;">Student Login</h2>
    <p class="text-secondary">Access your dashboard, notes, practice and examinations.</p>
    <form method="post" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="login_as" value="student">
        <div class="form-group">
            <label for="username">Username <span class="req">*</span></label>
            <input class="form-control" type="text" id="username" name="username" value="<?= e(old('username')) ?>" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password <span class="req">*</span></label>
            <div class="password-toggle">
                <input class="form-control" type="password" id="password" name="password" required>
                <button type="button" class="toggle-btn" data-toggle-password="password">Show</button>
            </div>
        </div>
        <button class="btn btn-primary btn-block btn-lg" type="submit">Login</button>
        <p class="form-hint mt-2 text-center">Accounts are created by your administrator. No public registration.</p>
        <p class="form-hint text-center"><a href="<?= e(url('/login/admin')) ?>">Are you an administrator?</a></p>
    </form>
</div>
