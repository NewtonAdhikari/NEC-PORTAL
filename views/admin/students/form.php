<?php /** @var array|null $student @var array $errors */
$isEdit = !empty($student['id']); ?>
<div class="card" style="max-width:680px;">
    <div class="card-title"><h3><?= $isEdit ? 'Edit Student' : 'Create Student' ?></h3>
        <?php if ($isEdit): ?><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/students')) ?>">Back to list</a><?php endif; ?>
    </div>
    <?php if (isset($errors['general'])): ?><div class="alert alert-error"><?= e($errors['general']) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url($isEdit ? '/admin/students/' . (int) $student['id'] . '/edit' : '/admin/students/create')) ?>">
        <?= csrf_field() ?>
        <div class="grid-2">
            <div class="form-group">
                <label>Full Name <span class="req">*</span></label>
                <input class="form-control" name="full_name" value="<?= e($student['full_name'] ?? old('full_name')) ?>" required>
                <?php if (isset($errors['full_name'])): ?><div class="field-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Username <span class="req">*</span></label>
                <input class="form-control" name="username" value="<?= e($student['username'] ?? old('username')) ?>" <?= $isEdit ? 'disabled' : 'required' ?>>
                <div class="form-hint">4-60 characters: letters, numbers, dot, dash, underscore.</div>
                <?php if (isset($errors['username'])): ?><div class="field-error"><?= e($errors['username']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Email <span class="req">*</span></label>
                <input class="form-control" type="email" name="email" value="<?= e($student['email'] ?? old('email')) ?>" required>
                <?php if (isset($errors['email'])): ?><div class="field-error"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input class="form-control" name="phone" value="<?= e($student['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Institution</label>
                <input class="form-control" name="institution" value="<?= e($student['institution'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select class="form-control" name="status">
                    <option value="active" <?= ($student['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($student['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <?php if (!$isEdit): ?>
            <div class="form-group">
                <label>Initial Password <span class="req">*</span></label>
                <input class="form-control" type="text" name="password" value="<?= e(old('password')) ?>" required>
                <div class="form-hint">Minimum 8 characters. The student must change it at first login.</div>
                <?php if (isset($errors['password'])): ?><div class="field-error"><?= e($errors['password']) ?></div><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save Changes' : 'Create Student' ?></button>
            <?php if (!$isEdit): ?><a class="btn btn-outline" href="<?= e(url('/admin/students')) ?>">Cancel</a><?php endif; ?>
        </div>
    </form>

    <?php if ($isEdit): ?>
    <hr style="border:none;border-top:1px solid var(--border);margin:24px 0;">
    <h3>Reset Password</h3>
    <form method="post" action="<?= e(url('/admin/students/' . (int) $student['id'] . '/reset-password')) ?>" class="inline-form" data-confirm="Reset this student's password?">
        <?= csrf_field() ?>
        <input class="form-control" type="text" name="new_password" placeholder="New password (min 8 chars)" required>
        <button class="btn btn-danger btn-sm" type="submit">Reset Password</button>
    </form>
    <?php endif; ?>
</div>
