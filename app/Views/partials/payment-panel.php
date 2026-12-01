<?php
/** @var array $pay from BookingController::paymentPanel() @var string $action form URL @var string $token */
$p = $pay['payable'];
$status = $p['payment_status'];
?>
<div class="detail-card mt-4 payment-panel" id="payment">
    <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
        <h2 class="h5 mb-0">Payment</h2>
        <?= payment_status_badge($status) ?>
    </div>
    <dl class="review-list review-list--compact mb-3">
        <div><dt>Total</dt><dd><?= $p['total_cents'] === null ? 'To be confirmed' : e(money((int) $p['total_cents'])) ?></dd></div>
        <?php if ($p['paid_cents'] > 0): ?><div><dt>Paid</dt><dd><?= e(money((int) $p['paid_cents'])) ?></dd></div><?php endif; ?>
        <?php if ($p['balance_cents'] !== null && $p['paid_cents'] > 0): ?><div><dt>Balance</dt><dd><?= e(money((int) $p['balance_cents'])) ?></dd></div><?php endif; ?>
    </dl>

    <?php if ($pay['can_pay']): ?>
        <?php $deposit = $pay['due_now'] < (int) $p['balance_cents']; ?>
        <p class="mb-3"><?= $deposit ? 'A deposit of <strong>' . e(money($pay['due_now'])) . '</strong> secures your booking.' : 'Amount due: <strong>' . e(money($pay['due_now'])) . '</strong>' ?></p>
        <div class="d-grid gap-2">
            <?php foreach ($pay['gateways'] as $key => $label): ?>
                <form method="post" action="<?= e($action) ?>">
                    <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($token) ?>"><input type="hidden" name="provider" value="<?= e($key) ?>">
                    <button class="btn <?= $key === 'stripe' ? 'btn-primary' : 'btn-outline-primary' ?> btn-pill w-100 pay-btn pay-btn--<?= e($key) ?>">
                        <?= $key === 'stripe' ? 'Pay ' . e(money($pay['due_now'])) . ' by card' : 'Pay with PayPal' ?>
                    </button>
                </form>
            <?php endforeach; ?>
        </div>
        <p class="small text-muted-soft mt-3 mb-0"><?= icon('shield') ?> Secure checkout by Stripe or PayPal — your card details are never seen or stored by us.<?php if (trim(str_replace('[Placeholder]', '', $pay['note'])) !== ''): ?> <?= ph($pay['note']) ?><?php endif; ?></p>
    <?php elseif ($status === 'paid'): ?>
        <p class="mb-0"><?= icon('check-circle') ?> Paid in full — thank you.</p>
    <?php elseif (!$p['payable_status'] && $p['type'] === 'booking'): ?>
        <p class="mb-0 text-muted-soft">Payment opens once your booking is confirmed. You'll receive an email with a link.</p>
    <?php elseif ($p['total_cents'] === null): ?>
        <p class="mb-0 text-muted-soft">The amount for this booking will be confirmed by email.</p>
    <?php endif; ?>
    <?php if ($pay['bank'] !== '' && ($p['balance_cents'] === null || $p['balance_cents'] > 0)): ?>
        <p class="small mt-3 mb-0"><?= e($pay['bank']) ?></p>
    <?php endif; ?>
</div>
