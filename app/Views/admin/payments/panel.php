<?php
/** Admin payment box for a booking or registration. @var array $pp payable @var array $payments @var bool $canPay */
use App\Services\Payments\PaymentService;
$type = $pp['type'];
?>
<section class="panel mb-4" id="payment">
    <div class="panel__head"><h2 class="panel__title">Payment</h2><?= payment_status_badge($pp['payment_status']) ?></div>
    <div class="panel__body">
        <dl class="def-grid mb-3">
            <div><dt>Amount owed</dt><dd><?= $pp['total_cents'] === null ? '<span class="text-warning-emphasis">Not set (quote)</span>' : e(money((int) $pp['total_cents'])) ?></dd></div>
            <div><dt>Paid</dt><dd><?= e(money((int) $pp['paid_cents'])) ?></dd></div>
            <div><dt>Balance</dt><dd><?= $pp['balance_cents'] === null ? '—' : e(money((int) $pp['balance_cents'])) ?></dd></div>
        </dl>
        <?php if ($type === 'booking'): ?>
        <form method="post" action="/admin/payments/amount" class="row g-2 align-items-end mb-3">
            <?= csrf_field() ?><input type="hidden" name="type" value="booking"><input type="hidden" name="id" value="<?= (int) $pp['id'] ?>">
            <div class="col-sm-6"><label class="form-label small" for="pa-amount">Set amount owed ($)</label>
                <input class="form-control form-control-sm" id="pa-amount" name="amount" inputmode="decimal" value="<?= isset($amountOverride) && $amountOverride !== null ? e(cents_to_dollars((int) $amountOverride)) : '' ?>" placeholder="<?= $pp['total_cents'] !== null ? e(cents_to_dollars((int) $pp['total_cents'])) : 'e.g. 150' ?>" aria-describedby="pa-help"></div>
            <div class="col-sm-6"><button class="btn btn-sm btn-outline-secondary">Save amount</button></div>
            <div class="col-12 form-text mt-0" id="pa-help">For quotes, discounts or extras. Leave empty to use the price estimate plus travel fee.</div>
        </form>
        <?php endif; ?>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <form method="post" action="/admin/payments/request"><?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= (int) $pp['id'] ?>">
                <button class="btn btn-sm btn-primary"<?= $canPay ? '' : ' disabled title="Needs: payments on, a provider set up, a confirmed booking and an amount owed"' ?>><?= icon('mail') ?> Email payment link</button></form>
        </div>
        <details>
            <summary class="small fw-medium mb-2">Record a cash, bank transfer or EFTPOS payment</summary>
            <form method="post" action="/admin/payments/record" class="row g-2 align-items-end">
                <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= (int) $pp['id'] ?>">
                <div class="col-sm-4"><label class="form-label small" for="rm-amount">Amount ($)</label><input class="form-control form-control-sm" id="rm-amount" name="amount" inputmode="decimal" required value="<?= $pp['balance_cents'] ? e(cents_to_dollars((int) $pp['balance_cents'])) : '' ?>"></div>
                <div class="col-sm-4"><label class="form-label small" for="rm-method">Method</label><select class="form-select form-select-sm" id="rm-method" name="method"><?php foreach (PaymentService::MANUAL_METHODS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
                <div class="col-sm-4"><label class="form-label small" for="rm-note">Note</label><input class="form-control form-control-sm" id="rm-note" name="note" maxlength="200"></div>
                <div class="col-12"><button class="btn btn-sm btn-outline-primary">Record payment</button></div>
            </form>
        </details>
        <?php if ($payments): ?>
        <ul class="list-unstyled small mt-3 mb-0">
            <?php foreach ($payments as $p): ?>
                <li class="py-2 border-top d-flex justify-content-between gap-2"><span><?= payment_status_badge($p['status']) ?> <?= e(money((int) $p['amount_cents'])) ?> · <?= e(PaymentService::methodLabel($p['provider'])) ?><?= (int) $p['refunded_cents'] ? ' · refunded ' . e(money((int) $p['refunded_cents'])) : '' ?></span><span class="text-muted"><?= e(format_datetime($p['paid_at'] ?: $p['created_at'])) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <a href="/admin/payments?q=<?= e(rawurlencode($pp['reference'])) ?>" class="small">Refunds and details →</a>
        <?php endif; ?>
    </div>
</section>
