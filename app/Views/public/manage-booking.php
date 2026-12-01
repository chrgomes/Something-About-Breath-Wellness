<?php
use App\Core\Session;
use App\Services\BookingService;

/** @var array $b @var string $token @var bool $canCancel */
$details = BookingService::details($b);
?>
<?= App\Core\View::partial('partials/page-hero', ['title' => 'Your booking', 'eyebrow' => $b['reference']]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-7">
                <?php if ($m = Session::getFlash('status')): ?><div class="alert alert-success" role="status"><?= e($m) ?></div><?php endif; ?>
                <?php if ($m = Session::getFlash('error')): ?><div class="alert alert-danger" role="alert"><?= e($m) ?></div><?php endif; ?>

                <div class="detail-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h2 class="h4 mb-0"><?= e($b['service_name']) ?></h2>
                        <?= status_badge($b['status']) ?>
                    </div>
                    <?php if ($b['status'] === 'pending'): ?><p class="text-muted-soft">This request is awaiting confirmation. You’ll receive an email once it’s confirmed.</p><?php endif; ?>
                    <dl class="review-list review-list--compact">
                        <?php foreach ($details as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?>
                    </dl>
                    <?php if ($b['location_type'] === 'studio' && $b['location_map_url']): ?><a href="<?= e($b['location_map_url']) ?>" target="_blank" rel="noopener" class="link-arrow">Map & directions <?= icon('external') ?></a><?php endif; ?>
                </div>

                <?php if ($b['status'] === 'reschedule_requested' && $b['proposed_starts_at']): ?>
                <div class="detail-card mt-4 border-accent">
                    <h2 class="h5">A new time has been proposed</h2>
                    <p class="lead mb-3"><?= e(format_datetime($b['proposed_starts_at'])) ?></p>
                    <form method="post" action="/booking/manage/<?= e(rawurlencode($b['reference'])) ?>" class="d-inline">
                        <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($token) ?>"><input type="hidden" name="action" value="accept">
                        <button class="btn btn-primary btn-pill">Accept this time</button>
                    </form>
                    <p class="small text-muted-soft mt-3 mb-0">Doesn’t work? Use “Request a different time” below or reply to the email.</p>
                </div>
                <?php elseif ($b['status'] === 'reschedule_requested'): ?>
                    <div class="notice-card mt-4"><?= icon('info') ?><p class="mb-0">Your reschedule request has been sent. You’ll hear back by email.</p></div>
                <?php endif; ?>
            </div>

            <div class="col-lg-5">
                <?php if (!empty($pay)): ?><div class="mb-4"><?= App\Core\View::partial('partials/payment-panel', ['pay' => $pay, 'action' => '/booking/manage/' . rawurlencode($b['reference']) . '/pay', 'token' => $token]) ?></div><?php endif; ?>
                <?php if (in_array($b['status'], ['pending', 'confirmed'], true)): ?>
                <div class="detail-card mb-4">
                    <h2 class="h5">Request a different time</h2>
                    <form method="post" action="/booking/manage/<?= e(rawurlencode($b['reference'])) ?>">
                        <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($token) ?>"><input type="hidden" name="action" value="reschedule">
                        <label class="form-label" for="note">Which days and times would suit you?</label>
                        <textarea class="form-control" id="note" name="note" rows="3" maxlength="1000" required></textarea>
                        <button class="btn btn-outline-primary btn-pill mt-3">Send reschedule request</button>
                    </form>
                </div>
                <?php endif; ?>

                <?php if (in_array($b['status'], BookingService::ACTIVE, true)): ?>
                <div class="detail-card">
                    <h2 class="h5">Cancel</h2>
                    <?php if ($canCancel): ?>
                        <form method="post" action="/booking/manage/<?= e(rawurlencode($b['reference'])) ?>" data-confirm="Cancel this booking?">
                            <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($token) ?>"><input type="hidden" name="action" value="cancel">
                            <label class="form-label" for="reason">Reason <span class="text-muted-soft">(optional)</span></label>
                            <input class="form-control" id="reason" name="reason" maxlength="500">
                            <button class="btn btn-outline-danger btn-pill mt-3">Cancel booking</button>
                        </form>
                        <p class="small text-muted-soft mt-3 mb-0"><?= ph(setting('policy_cancellation_summary')) ?></p>
                    <?php else: ?>
                        <p class="mb-0">This session is less than <?= (int) setting('booking_client_cancel_hours') ?> hours away, so it can’t be cancelled online. Please <a href="/contact">get in touch</a> directly.</p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
