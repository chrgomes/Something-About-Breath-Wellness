<div class="admin-page-head"><div><h1 class="admin-h1">My account</h1><p class="text-muted mb-0"><?= e($admin['name']) ?> · <?= e($admin['email']) ?> · <?= e(ucfirst($admin['role'])) ?></p></div></div>
<form method="post" action="/admin/account" class="panel" style="max-width:36rem" novalidate>
    <?= csrf_field() ?>
    <div class="panel__head"><h2 class="panel__title">Change password</h2></div>
    <div class="panel__body">
        <div class="mb-3"><label class="form-label" for="cp">Current password</label><input class="form-control<?= invalid('current_password') ?>" id="cp" name="current_password" type="password" autocomplete="current-password" required><?= field_error('current_password') ?></div>
        <div class="mb-3"><label class="form-label" for="np">New password</label><input class="form-control<?= invalid('password') ?>" id="np" name="password" type="password" autocomplete="new-password" minlength="12" required><?= field_error('password') ?><div class="form-text">At least 12 characters, mixing letters with numbers or symbols.</div></div>
        <div class="mb-3"><label class="form-label" for="np2">Confirm new password</label><input class="form-control<?= invalid('password_confirmation') ?>" id="np2" name="password_confirmation" type="password" autocomplete="new-password" required><?= field_error('password_confirmation') ?></div>
    </div>
    <div class="panel__foot"><button class="btn btn-primary">Change password</button></div>
</form>
