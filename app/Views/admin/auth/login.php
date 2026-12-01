<?php use App\Core\Session; ?>
<div class="minimal-card">
    <a href="/" class="d-block text-center mb-3"><img src="/assets/images/brand/logo.png" alt="<?= e(setting('business_name')) ?> — website" class="minimal-logo" width="1003" height="597"></a>
    <h1 class="h3 mb-1" style="font-family:var(--font-display)">Admin sign in</h1>
    <p class="text-muted-soft mb-4">Manage bookings, clients and website content.</p>
    <?php if ($m = Session::getFlash('status')): ?><div class="alert alert-success" role="status"><?= e($m) ?></div><?php endif; ?>
    <?php if ($m = Session::getFlash('error')): ?><div class="alert alert-danger" role="alert"><?= e($m) ?></div><?php endif; ?>
    <form method="post" action="/admin/login">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="<?= e(old('email')) ?>" required autocomplete="username" autofocus></div>
        <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" id="password" name="password" type="password" required autocomplete="current-password"></div>
        <button class="btn btn-primary btn-pill w-100 mt-2">Sign in</button>
    </form>
    <p class="text-center mt-3 mb-0 small"><a href="/admin/forgot-password">Forgot your password?</a></p>
</div>
