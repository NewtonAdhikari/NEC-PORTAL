<div class="card">
    <?php if (!empty($done)): ?>
        <h2 style="font-size:22px;">Setup Complete</h2>
        <p class="text-secondary">An administrator account already exists. This one-time setup is closed.</p>
        <a class="btn btn-primary btn-block" href="<?= e(url('/login/admin')) ?>">Go to Admin Login</a>
    <?php else: ?>
        <h2 style="font-size:22px;">One-Time Initial Setup</h2>
        <p class="text-secondary">Create the first administrator account. This page locks permanently once an administrator exists.</p>
        <form method="post" action="<?= e(url('/setup')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="username">Admin Username <span class="req">*</span></label>
                <input class="form-control" type="text" id="username" name="username" value="<?= e(old('username')) ?>" required>
                <?php if (isset($errors['username'])): ?><div class="field-error"><?= e($errors['username']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="email">Email <span class="req">*</span></label>
                <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required>
                <?php if (isset($errors['email'])): ?><div class="field-error"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="password">Password (min 8 characters) <span class="req">*</span></label>
                <div class="password-toggle">
                    <input class="form-control" type="password" id="password" name="password" required>
                    <button type="button" class="toggle-btn" data-toggle-password="password">Show</button>
                </div>
                <?php if (isset($errors['password'])): ?><div class="field-error"><?= e($errors['password']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="password_confirm">Confirm Password <span class="req">*</span></label>
                <input class="form-control" type="password" id="password_confirm" name="password_confirm" required>
                <?php if (isset($errors['password_confirm'])): ?><div class="field-error"><?= e($errors['password_confirm']) ?></div><?php endif; ?>
            </div>
            <button class="btn btn-primary btn-block btn-lg" type="submit">Create Administrator</button>
        </form>
    <?php endif; ?>
</div>
