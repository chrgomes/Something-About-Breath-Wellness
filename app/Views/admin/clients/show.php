<?php $c = $client; $o = static fn ($k) => old($k, $c[$k] ?? ''); ?>
<div class="admin-page-head">
    <div>
        <a href="/admin/clients" class="back-link"><?= icon('arrow-left') ?> Clients</a>
        <h1 class="admin-h1"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></h1>
        <p class="text-muted mb-0">Client #<?= (int) $c['id'] ?> · since <?= e(format_date($c['created_at'], 'F j, Y')) ?></p>
    </div>
    <a href="/admin/bookings?client_id=<?= (int) $c['id'] ?>" class="btn btn-outline-secondary">All bookings</a>
</div>

<div class="row g-3 mb-4">
    <?php foreach (['confirmed' => 'Confirmed', 'pending' => 'Pending', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'declined' => 'Declined'] as $k => $l): ?>
        <div class="col-6 col-md"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= (int) ($summary[$k] ?? 0) ?></span><span class="stat-card__label"><?= $l ?></span></div></div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <section class="panel mb-4">
            <div class="panel__head"><h2 class="panel__title">Upcoming</h2></div>
            <?php if (!$upcoming): ?><p class="text-muted p-3 mb-0">No upcoming sessions.</p><?php else: ?>
            <ul class="agenda list-unstyled mb-0"><?php foreach ($upcoming as $b): ?>
                <li><a class="agenda__item" href="/admin/bookings/<?= (int) $b['id'] ?>"><span class="agenda__time"><strong><?= e(date('M j', strtotime($b['starts_at']))) ?></strong><?= e(format_time($b['starts_at'])) ?></span><span class="agenda__body"><?= e($b['service_name']) ?> <?= status_badge($b['status']) ?></span></a></li>
            <?php endforeach; ?></ul>
            <?php endif; ?>
        </section>

        <section class="panel mb-4">
            <div class="panel__head"><h2 class="panel__title">Booking history</h2></div>
            <?php if (!$bookings): ?><p class="text-muted p-3 mb-0">No bookings.</p><?php else: ?>
            <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">
                <thead><tr><th scope="col">Date</th><th scope="col">Service</th><th scope="col">Format</th><th scope="col">Status</th></tr></thead>
                <tbody><?php foreach ($bookings as $b): ?>
                    <tr class="row-link" data-href="/admin/bookings/<?= (int) $b['id'] ?>"><td><a href="/admin/bookings/<?= (int) $b['id'] ?>"><?= e(format_date($b['starts_at'], 'M j, Y')) ?></a></td><td><?= e($b['service_name']) ?></td><td><?= e(location_type_label($b['location_type'])) ?></td><td><?= status_badge($b['status']) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
            <?php endif; ?>
        </section>

        <?php if ($registrations): ?>
        <section class="panel mb-4">
            <div class="panel__head"><h2 class="panel__title">Event registrations</h2></div>
            <ul class="list-unstyled mb-0"><?php foreach ($registrations as $r): ?><li class="px-3 py-2 border-top"><?= e($r['title']) ?> · <?= e(format_date($r['starts_at'], 'M j, Y')) ?> <?= status_badge($r['status']) ?></li><?php endforeach; ?></ul>
        </section>
        <?php endif; ?>

        <section class="panel" id="notes">
            <div class="panel__head"><h2 class="panel__title">Private notes</h2></div>
            <div class="panel__body">
                <form method="post" action="/admin/clients/<?= (int) $c['id'] ?>/note" class="mb-3"><?= csrf_field() ?>
                    <label class="visually-hidden" for="cnote">Add a note</label>
                    <textarea class="form-control mb-2" id="cnote" name="note" rows="2" placeholder="Practical notes only (e.g. preferred times, parking). Don't record health details here."></textarea>
                    <button class="btn btn-sm btn-outline-primary">Add note</button>
                </form>
                <?php foreach ($notes as $n): ?><div class="note"><p class="mb-1"><?= nl2br(e($n['note'])) ?></p><p class="small text-muted mb-0"><?= e($n['admin_name'] ?? 'Admin') ?> · <?= e(format_datetime($n['created_at'])) ?></p></div><?php endforeach; ?>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <section class="panel mb-4" id="edit">
            <div class="panel__head"><h2 class="panel__title">Details</h2></div>
            <form method="post" action="/admin/clients/<?= (int) $c['id'] ?>" class="panel__body" novalidate><?= csrf_field() ?>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small" for="cf1">First name</label><input class="form-control<?= invalid('first_name') ?>" id="cf1" name="first_name" value="<?= e($o('first_name')) ?>"><?= field_error('first_name') ?></div>
                    <div class="col-6"><label class="form-label small" for="cf2">Last name</label><input class="form-control<?= invalid('last_name') ?>" id="cf2" name="last_name" value="<?= e($o('last_name')) ?>"><?= field_error('last_name') ?></div>
                    <div class="col-12"><label class="form-label small" for="cf3">Email</label><input class="form-control<?= invalid('email') ?>" id="cf3" name="email" type="email" value="<?= e($o('email')) ?>"><?= field_error('email') ?></div>
                    <div class="col-12"><label class="form-label small" for="cf4">Phone</label><input class="form-control<?= invalid('phone') ?>" id="cf4" name="phone" value="<?= e($o('phone')) ?>"><?= field_error('phone') ?></div>
                    <div class="col-12"><label class="form-label small" for="cf5">Preferred contact</label>
                        <select class="form-select" id="cf5" name="preferred_contact"><?php foreach (['email' => 'Email', 'phone' => 'Phone', 'text' => 'Text'] as $k => $l): ?><option value="<?= $k ?>"<?= $o('preferred_contact') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
                    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="cf6" name="marketing_consent" value="1"<?= (int) $c['marketing_consent'] ? ' checked' : '' ?>><label class="form-check-label small" for="cf6">Has consented to marketing emails</label></div></div>
                </div>
                <button class="btn btn-primary btn-sm mt-3">Save</button>
            </form>
        </section>
        <?php if ($inquiries): ?>
        <section class="panel">
            <div class="panel__head"><h2 class="panel__title">Messages</h2></div>
            <ul class="list-unstyled mb-0 small"><?php foreach ($inquiries as $q): ?><li class="px-3 py-2 border-top"><a href="/admin/inquiries/<?= (int) $q['id'] ?>"><?= e($q['subject']) ?></a><br><span class="text-muted"><?= e(format_date($q['created_at'], 'M j, Y')) ?></span></li><?php endforeach; ?></ul>
        </section>
        <?php endif; ?>
    </div>
</div>
