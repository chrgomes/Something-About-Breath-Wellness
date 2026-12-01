<?php use App\Core\Session; ?>
<div class="minimal-card">
    <h1 class="h3 mb-3" style="font-family:var(--font-display)">Choose a new password</h1>
    <?php if ($m = Session::getFlash('error')): ?><div class="alert alert-danger" role="alert"><?= e($m) ?></div><?php endif; ?>
    <?php if (!$valid): ?>
        <p>This reset link is invalid or has expired.</p><a class="btn btn-primary btn-pill" href="/admin/forgot-password">Request a new link</a>
    <?php else: ?>
    <form method="post" action="/admin/reset-password/<?= e($token) ?>">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="password">New password</label><input class="form-control" id="password" name="password" type="password" required minlength="12" autocomplete="new-password" aria-describedby="pw-help"><div class="form-text" id="pw-help">At least 12 characters, mixing letters with numbers or symbols.</div></div>
        <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm password</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
        <button class="btn btn-primary btn-pill w-100">Save password</button>
    </form>
    <?php endif; ?>
</div>
