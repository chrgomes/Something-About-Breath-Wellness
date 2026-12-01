<?php use App\Services\EventService; ?>
<div class="admin-page-head">
    <div>
        <a href="/admin/events" class="back-link"><?= icon('arrow-left') ?> Events</a>
        <h1 class="admin-h1"><?= e($event['title']) ?></h1>
        <p class="text-muted mb-0"><?= e(format_datetime($event['starts_at'])) ?> · <?= e(EventService::locationText($event)) ?> · <?= status_badge($event['status']) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="/admin/events/<?= (int) $event['id'] ?>/registrations/export" class="btn btn-outline-secondary"><?= icon('download') ?> Export CSV</a>
        <a href="/admin/events/<?= (int) $event['id'] ?>/edit" class="btn btn-outline-primary"><?= icon('pencil') ?> Edit event</a>
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= (int) $taken ?>/<?= (int) $event['capacity'] ?></span><span class="stat-card__label">Places taken</span></div></div>
    <div class="col-6 col-md-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= max(0, (int) $event['capacity'] - $taken) ?></span><span class="stat-card__label">Places left</span></div></div>
    <div class="col-6 col-md-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= (int) $waitlisted ?></span><span class="stat-card__label">On waiting list</span></div></div>
    <div class="col-6 col-md-3"><div class="stat-card stat-card--static<?= $taken < (int) $event['min_participants'] ? ' stat-card--warning' : '' ?>"><span class="stat-card__value"><?= (int) $event['min_participants'] ?></span><span class="stat-card__label">Minimum to run</span></div></div>
</div>
<div class="panel">
<?php if (!$rows): ?><div class="empty-admin"><?= icon('users') ?><p>No registrations yet.</p></div><?php else: ?>
    <div class="table-responsive"><table class="table align-middle mb-0 admin-table">
        <thead><tr><th scope="col">Name</th><th scope="col">Contact</th><th scope="col">Places</th><th scope="col">Status</th><th scope="col">Payment</th><th scope="col">Registered</th><th scope="col">Change status</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr>
                <td><a href="/admin/clients/<?= (int) $r['client_id'] ?>"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></a><br><code class="small"><?= e($r['reference']) ?></code><?php if ($r['message']): ?><br><span class="small text-muted"><?= e(str_limit($r['message'], 80)) ?></span><?php endif; ?></td>
                <td class="small"><?= e($r['email']) ?><br><?= e((string) $r['phone']) ?></td>
                <td><?= (int) $r['participants'] ?></td>
                <td><?= status_badge($r['status']) ?></td>
                <td><?= payment_status_badge($r['payment_status']) ?>
                    <?php if (in_array($r['payment_status'], ['unpaid', 'deposit_paid'], true)): ?>
                    <details class="mt-1"><summary class="small">Payment actions</summary>
                        <form method="post" action="/admin/payments/request" class="mt-1"><?= csrf_field() ?><input type="hidden" name="type" value="registration"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-outline-primary w-100">Email payment link</button></form>
                        <form method="post" action="/admin/payments/record" class="mt-1 d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="type" value="registration"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <label class="visually-hidden" for="rp<?= (int) $r['id'] ?>">Amount</label><input class="form-control form-control-sm" id="rp<?= (int) $r['id'] ?>" name="amount" placeholder="$" inputmode="decimal" style="width:5rem" required>
                            <label class="visually-hidden" for="rpm<?= (int) $r['id'] ?>">Method</label><select class="form-select form-select-sm" id="rpm<?= (int) $r['id'] ?>" name="method"><?php foreach (App\Services\Payments\PaymentService::MANUAL_METHODS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select>
                            <button class="btn btn-sm btn-outline-secondary">Record</button></form>
                    </details>
                    <?php endif; ?></td>
                <td class="small"><?= e(format_datetime($r['created_at'])) ?></td>
                <td>
                    <form method="post" action="/admin/events/<?= (int) $event['id'] ?>/registrations/<?= (int) $r['id'] ?>" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <label class="visually-hidden" for="rs<?= (int) $r['id'] ?>">Status</label>
                        <select class="form-select form-select-sm" id="rs<?= (int) $r['id'] ?>" name="status"><?php foreach (['registered' => 'Registered', 'waitlisted' => 'Waiting list', 'attended' => 'Attended', 'cancelled' => 'Cancelled'] as $k => $l): ?><option value="<?= $k ?>"<?= $r['status'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
                        <button class="btn btn-sm btn-outline-primary">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
<?php endif; ?>
</div>
<p class="small text-muted mt-2">Moving someone from the waiting list to “Registered” emails them a confirmation.</p>
