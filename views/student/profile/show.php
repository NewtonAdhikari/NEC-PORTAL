<div class="grid-2">
    <div class="card">
        <div class="card-title"><h3>My Profile</h3></div>
        <?php if ($errors): ?><div class="alert alert-error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('/student/profile')) ?>">
            <?= csrf_field() ?>
            <div class="form-group"><label>Full Name <span class="req">*</span></label>
                <input class="form-control" name="full_name" value="<?= e($user['full_name'] ?? '') ?>" required>
                <?php if (isset($errors['full_name'])): ?><div class="field-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group"><label>Username</label><input class="form-control" value="<?= e($user['username'] ?? '') ?>" disabled></div>
            <div class="form-group"><label>Email <span class="req">*</span></label>
                <input class="form-control" type="email" name="email" value="<?= e($user['email'] ?? '') ?>" required>
                <?php if (isset($errors['email'])): ?><div class="field-error"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="form-group"><label>Phone</label><input class="form-control" name="phone" value="<?= e($user['phone'] ?? '') ?>"></div>
            <div class="form-group"><label>Institution</label><input class="form-control" name="institution" value="<?= e($user['institution'] ?? '') ?>"></div>
            <div class="form-group"><label>About Me</label><textarea class="form-control" name="bio" rows="3"><?= e($user['bio'] ?? '') ?></textarea></div>
            <button class="btn btn-primary" type="submit">Save Profile</button>
        </form>
    </div>
    <div class="card">
        <div class="card-title"><h3>Change Password</h3></div>
        <form method="post" action="<?= e(url('/student/password')) ?>">
            <?= csrf_field() ?>
            <div class="form-group"><label>Current Password <span class="req">*</span></label>
                <div class="password-toggle"><input class="form-control" type="password" name="current_password" required>
                <button type="button" class="toggle-btn" data-toggle-password="current_password">Show</button></div>
            </div>
            <div class="form-group"><label>New Password (min 8 characters) <span class="req">*</span></label>
                <div class="password-toggle"><input class="form-control" type="password" name="new_password" required>
                <button type="button" class="toggle-btn" data-toggle-password="new_password">Show</button></div>
            </div>
            <div class="form-group"><label>Confirm New Password <span class="req">*</span></label>
                <input class="form-control" type="password" name="confirm_password" required>
            </div>
            <button class="btn btn-danger" type="submit">Change Password</button>
        </form>
    </div>
</div>
