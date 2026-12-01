<?php use App\Services\Payments\PaymentService; ?>
<div class="admin-page-head">
    <div>
        <h1 class="admin-h1">Payments</h1>
        <p class="text-muted mb-0">
            <?php if (!$enabled): ?>Online payments are <strong>off</strong> — turn them on in <a href="/admin/settings/payments">Settings → Payments</a>.
            <?php elseif (!$active): ?>Online payments are on, but no provider is ready — check <a href="/admin/settings/payments">Settings → Payments</a>.
            <?php else: ?>Accepting: <?= e(implode(' · ', $active)) ?><?php endif; ?>
        </p>
    </div>
    <a href="/admin/payments/export?<?= e(http_build_query($_GET)) ?>" class="btn btn-outline-secondary"><?= icon('download') ?> Export CSV</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= e(money((int) $sum['received'])) ?></span><span class="stat-card__label">Received (filtered)</span></div></div>
    <div class="col-6 col-md-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= e(money((int) $sum['refunded'])) ?></span><span class="stat-card__label">Refunded</span></div></div>
    <div class="col-6 col-md-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= e(money((int) $sum['received'] - (int) $sum['refunded'])) ?></span><span class="stat-card__label">Net</span></div></div>
</div>

<form class="filter-bar" method="get" role="search">
    <div class="filter-bar__search"><label class="visually-hidden" for="pq">Search</label><?= icon('search') ?><input class="form-control" type="search" id="pq" name="q" value="<?= e($f['q']) ?>" placeholder="Booking/registration reference, Stripe or PayPal ID, email"></div>
    <label class="visually-hidden" for="ps">Status</label>
    <select class="form-select" id="ps" name="status" data-autosubmit><option value="">All (except abandoned)</option><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $f['status'] === $s ? ' selected' : '' ?>><?= e(payment_status_label($s)) ?></option><?php endforeach; ?></select>
    <label class="visually-hidden" for="pp">Method</label>
    <select class="form-select" id="pp" name="provider" data-autosubmit><option value="">All methods</option><?php foreach (['stripe' => 'Card (Stripe)', 'paypal' => 'PayPal'] + PaymentService::MANUAL_METHODS as $k => $l): ?><option value="<?= $k ?>"<?= $f['provider'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <div class="d-flex align-items-center gap-1"><label class="small text-muted" for="pf">From</label><input class="form-control" type="date" id="pf" name="from" value="<?= e($f['from']) ?>"></div>
    <div class="d-flex align-items-center gap-1"><label class="small text-muted" for="pt">To</label><input class="form-control" type="date" id="pt" name="to" value="<?= e($f['to']) ?>"></div>
    <button class="btn btn-outline-secondary">Filter</button>
</form>

<div class="panel">
<?php if (!$rows): ?><div class="empty-admin"><?= icon('tag') ?><p>No payments yet.</p></div><?php else: ?>
    <div class="table-responsive"><table class="table align-middle mb-0 admin-table">
        <thead><tr><th scope="col">Date</th><th scope="col">For</th><th scope="col">Client</th><th scope="col">Method</th><th scope="col" class="text-end">Amount</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Refund</span></th></tr></thead>
        <tbody><?php foreach ($rows as $p): $refundable = (int) $p['amount_cents'] - (int) $p['refunded_cents']; ?>
            <tr>
                <td class="small text-nowrap"><?= e(format_datetime($p['paid_at'] ?: $p['created_at'])) ?></td>
                <td><?php if ($p['booking_id']): ?><a href="/admin/bookings/<?= (int) $p['booking_id'] ?>"><?= e($p['booking_ref']) ?></a><br><span class="small text-muted"><?= e($p['service_name']) ?></span>
                    <?php elseif ($p['event_registration_id']): ?><a href="/admin/events/<?= (int) $p['event_id'] ?>/registrations"><?= e($p['reg_ref']) ?></a><br><span class="small text-muted"><?= e($p['event_title']) ?></span><?php else: ?>—<?php endif; ?></td>
                <td><?= e(trim($p['first_name'] . ' ' . $p['last_name'])) ?><?php if ($p['payer_email']): ?><br><span class="small text-muted"><?= e($p['payer_email']) ?></span><?php endif; ?></td>
                <td class="small"><?= e(ucfirst(PaymentService::methodLabel($p['provider']))) ?> <span class="text-muted">· <?= e($p['kind']) ?></span>
                    <?php if ($p['provider_payment_id'] || $p['provider_reference']): ?><br><code class="small"><?= e(str_limit((string) ($p['provider_payment_id'] ?: $p['provider_reference']), 28)) ?></code><?php endif; ?>
                    <?php if ($p['receipt_url']): ?><br><a href="<?= e($p['receipt_url']) ?>" target="_blank" rel="noopener" class="small">Receipt</a><?php endif; ?>
                    <?php if ($p['note']): ?><br><span class="small text-muted"><?= e($p['note']) ?></span><?php endif; ?></td>
                <td class="text-end text-nowrap"><?= e(money((int) $p['amount_cents'])) ?><?php if ((int) $p['refunded_cents'] > 0): ?><br><span class="small text-danger">−<?= e(money((int) $p['refunded_cents'])) ?></span><?php endif; ?></td>
                <td><?= payment_status_badge($p['status']) ?></td>
                <td class="text-end">
                    <?php if (in_array($p['status'], ['succeeded', 'partially_refunded'], true) && $refundable > 0): ?>
                    <details class="refund-details">
                        <summary class="btn btn-sm btn-outline-danger">Refund</summary>
                        <form method="post" action="/admin/payments/<?= (int) $p['id'] ?>/refund" class="refund-form" data-confirm="Refund this amount<?= in_array($p['provider'], ['stripe', 'paypal'], true) ? ' through ' . e(ucfirst($p['provider'])) : '' ?>? This cannot be undone.">
                            <?= csrf_field() ?>
                            <label class="form-label small" for="ra<?= (int) $p['id'] ?>">Amount ($)</label>
                            <input class="form-control form-control-sm mb-2" id="ra<?= (int) $p['id'] ?>" name="amount" inputmode="decimal" value="<?= e(cents_to_dollars($refundable)) ?>">
                            <label class="form-label small" for="rr<?= (int) $p['id'] ?>">Reason (shown to client)</label>
                            <input class="form-control form-control-sm mb-2" id="rr<?= (int) $p['id'] ?>" name="reason" maxlength="250">
                            <div class="form-check small mb-2 text-start"><input class="form-check-input" type="checkbox" id="rn<?= (int) $p['id'] ?>" name="notify" value="1" checked><label class="form-check-label" for="rn<?= (int) $p['id'] ?>">Email the client</label></div>
                            <button class="btn btn-danger btn-sm w-100"><?= in_array($p['provider'], ['stripe', 'paypal'], true) ? 'Refund via ' . e(ucfirst($p['provider'])) : 'Record refund' ?></button>
                        </form>
                    </details>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
<?php endif; ?>
</div>
<div class="d-flex justify-content-end mt-3"><?= $pager->links() ?></div>
<p class="small text-muted mt-2">Card and PayPal payments are confirmed automatically by Stripe and PayPal. Refunds for card and PayPal payments go back to the client’s original payment method; for cash or bank transfers, refund the client yourself and record it here.</p>
