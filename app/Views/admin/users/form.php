<div class="admin-page-head"><div><a href="/admin/users" class="back-link"><?= icon('arrow-left') ?> Admin users</a><h1 class="admin-h1"><?= $user['id'] ? 'Edit ' . e($user['name']) : 'New admin user' ?></h1></div></div>
<form method="post" action="/admin/users<?= $user['id'] ? '/' . (int) $user['id'] : '' ?>" class="panel" style="max-width:40rem" novalidate>
    <?= csrf_field() ?>
    <div class="panel__body row g-3">
        <div class="col-12"><label class="form-label" for="un">Name</label><input class="form-control<?= invalid('name') ?>" id="un" name="name" value="<?= e($user['name']) ?>" required><?= field_error('name') ?></div>
        <div class="col-12"><label class="form-label" for="ue">Email</label><input class="form-control<?= invalid('email') ?>" id="ue" name="email" type="email" value="<?= e($user['email']) ?>" required autocomplete="off"><?= field_error('email') ?></div>
        <div class="col-md-6"><label class="form-label" for="ur">Role</label><select class="form-select<?= invalid('role') ?>" id="ur" name="role"><?php foreach (['owner' => 'Owner', 'admin' => 'Admin', 'editor' => 'Editor'] as $k => $l): ?><option value="<?= $k ?>"<?= $user['role'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><?= field_error('role') ?></div>
        <div class="col-md-6"><label class="form-label" for="up"><?= $user['id'] ? 'New password (optional)' : 'Password' ?></label><input class="form-control<?= invalid('password') ?>" id="up" name="password" type="password" autocomplete="new-password" minlength="12"><?= field_error('password') ?><div class="form-text">At least 12 characters.</div></div>
        <?php if ($user['id']): ?><div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="ua" name="is_active" value="1"<?= (int) $user['is_active'] ? ' checked' : '' ?>><label class="form-check-label" for="ua">Active (can sign in)</label></div></div><?php else: ?><input type="hidden" name="is_active" value="1"><?php endif; ?>
    </div>
    <div class="panel__foot"><button class="btn btn-primary">Save</button></div>
</form>
