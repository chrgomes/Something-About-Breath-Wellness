<?php use App\Core\Session; ?>
<div class="minimal-card">
    <h1 class="h3 mb-1" style="font-family:var(--font-display)">Reset your password</h1>
    <p class="text-muted-soft mb-4">Enter your admin email and we’ll send you a reset link.</p>
    <?php if ($m = Session::getFlash('status')): ?><div class="alert alert-success" role="status"><?= e($m) ?></div><?php endif; ?>
    <?php if ($m = Session::getFlash('error')): ?><div class="alert alert-danger" role="alert"><?= e($m) ?></div><?php endif; ?>
    <form method="post" action="/admin/forgot-password">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" required autocomplete="username"></div>
        <button class="btn btn-primary btn-pill w-100">Send reset link</button>
    </form>
    <p class="text-center mt-3 mb-0 small"><a href="/admin/login">Back to sign in</a></p>
</div>
