<div class="minimal-card">
    <p class="eyebrow">First-time setup</p>
    <h1 class="display-title h2">Create the owner account</h1>
    <p class="text-muted-soft">This page works only until the first account exists. You’ll need the <code>setup_key</code> from <code>config/config.php</code>.</p>
    <form method="post" action="/setup" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="s-key">Setup key</label><input class="form-control<?= invalid('setup_key') ?>" id="s-key" name="setup_key" type="password" required autocomplete="off"><?= field_error('setup_key') ?></div>
        <div class="mb-3"><label class="form-label" for="s-name">Your name</label><input class="form-control<?= invalid('name') ?>" id="s-name" name="name" value="<?= e(old('name')) ?>" required autocomplete="name"><?= field_error('name') ?></div>
        <div class="mb-3"><label class="form-label" for="s-email">Email</label><input class="form-control<?= invalid('email') ?>" id="s-email" name="email" type="email" value="<?= e(old('email')) ?>" required autocomplete="username"><?= field_error('email') ?></div>
        <div class="mb-3"><label class="form-label" for="s-pass">Password</label><input class="form-control<?= invalid('password') ?>" id="s-pass" name="password" type="password" required minlength="12" autocomplete="new-password" aria-describedby="s-pass-help"><?= field_error('password') ?><div class="form-text" id="s-pass-help">At least 12 characters, mixing letters with numbers or symbols.</div></div>
        <div class="mb-4"><label class="form-label" for="s-pass2">Confirm password</label><input class="form-control<?= invalid('password_confirmation') ?>" id="s-pass2" name="password_confirmation" type="password" required autocomplete="new-password"><?= field_error('password_confirmation') ?></div>
        <button class="btn btn-primary btn-pill w-100">Create account</button>
    </form>
</div>
