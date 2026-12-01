<?php
use App\Services\BookingService;

/** @var array $b */
$active = in_array($b['status'], BookingService::ACTIVE, true);
$canConfirm = in_array($b['status'], ['pending', 'reschedule_requested'], true);
$durationMin = (int) ((strtotime($b['ends_at']) - strtotime($b['starts_at'])) / 60);
?>
<div class="admin-page-head">
    <div>
        <a href="/admin/bookings" class="back-link"><?= icon('arrow-left') ?> Bookings</a>
        <h1 class="admin-h1 d-flex align-items-center gap-2 flex-wrap"><?= e($b['service_name']) ?> <?= status_badge($b['status']) ?></h1>
        <p class="text-muted mb-0"><code><?= e($b['reference']) ?></code> · requested <?= e(format_datetime($b['created_at'])) ?></p>
    </div>
</div>

<?php if ($conflicts): ?>
<div class="alert alert-danger"><?= icon('alert') ?> <strong>Time conflict.</strong> This booking overlaps (including buffer/travel time) with:
    <ul class="mb-0"><?php foreach ($conflicts as $c): ?><li><?= e($c['label']) ?> — <?= e(format_datetime($c['starts_at'])) ?></li><?php endforeach; ?></ul>
    It can’t be confirmed at this time. Propose another time or decline.
</div>
<?php endif; ?>
<?php if ($overlappingPending && $canConfirm): ?>
<div class="alert alert-warning"><?= icon('info') ?> Other pending requests overlap this time:
    <?php foreach ($overlappingPending as $o): ?><a href="/admin/bookings/<?= (int) $o['id'] ?>"><?= e($o['reference']) ?></a> <?php endforeach; ?>
    — confirming this one will block them from being confirmed.
</div>
<?php endif; ?>
<?php if ($b['status'] === 'reschedule_requested'): ?>
<div class="alert alert-info">
    <?php if ($b['proposed_starts_at']): ?>
        You proposed <strong><?= e(format_datetime($b['proposed_starts_at'])) ?></strong>. Waiting for the client to accept.
    <?php else: ?>
        <strong>The client asked to reschedule:</strong> <?= nl2br(e($b['reschedule_note'])) ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-8">
        <section class="panel mb-4">
            <div class="panel__head"><h2 class="panel__title">Session</h2></div>
            <div class="panel__body">
                <dl class="def-grid">
                    <div><dt>Date</dt><dd><?= e(format_date($b['starts_at'])) ?></dd></div>
                    <div><dt>Time</dt><dd><?= e(format_time($b['starts_at']) . ' – ' . format_time($b['ends_at'])) ?> (<?= e(duration_label($durationMin)) ?>)</dd></div>
                    <div><dt>Session type</dt><dd><?= e(session_type_label($b['session_type'])) ?></dd></div>
                    <div><dt>Participants</dt><dd><?= (int) $b['participants'] ?></dd></div>
                    <div><dt>Location</dt><dd><?= e(BookingService::locationText($b, true)) ?></dd></div>
                    <div><dt>Price</dt><dd><?= e(BookingService::priceText($b)) ?></dd></div>
                    <div><dt>Payment</dt><dd><?= e(ucfirst(str_replace('_', ' ', $b['payment_status']))) ?></dd></div>
                    <div><dt>Policies accepted</dt><dd><?= e(format_datetime($b['policies_accepted_at'])) ?></dd></div>
                </dl>
                <?php if ($b['preferences']): ?><h3 class="h6 mt-3">Preferences</h3><p class="mb-2"><?= nl2br(e($b['preferences'])) ?></p><?php endif; ?>
                <?php if ($b['client_message']): ?><h3 class="h6 mt-3">Message from client</h3><blockquote class="client-msg"><?= nl2br(e($b['client_message'])) ?></blockquote><?php endif; ?>
                <?php if ($b['cancellation_reason']): ?><h3 class="h6 mt-3">Reason</h3><p class="mb-0"><?= e($b['cancellation_reason']) ?></p><?php endif; ?>
            </div>
        </section>

        <?php if ($active || $b['status'] === 'confirmed'): ?>
        <section class="panel mb-4">
            <div class="panel__head"><h2 class="panel__title">Actions</h2></div>
            <div class="panel__body">
                <div class="action-grid">
                    <?php if ($canConfirm): ?>
                    <form method="post" action="/admin/bookings/<?= (int) $b['id'] ?>/action" class="action-card">
                        <?= csrf_field() ?><input type="hidden" name="action" value="confirm">
                        <h3 class="h6"><?= icon('check-circle') ?> Confirm</h3>
                        <label class="form-label small" for="c-comment">Optional note to client</label>
                        <textarea class="form-control form-control-sm mb-2" id="c-comment" name="comment" rows="2" placeholder="e.g. parking instructions"></textarea>
                        <button class="btn btn-success btn-sm w-100"<?= $conflicts ? ' disabled' : '' ?>>Confirm & email client</button>
                    </form>
                    <?php endif; ?>

                    <form method="post" action="/admin/bookings/<?= (int) $b['id'] ?>/action" class="action-card">
                        <?= csrf_field() ?>
                        <h3 class="h6"><?= icon('calendar') ?> Change the time</h3>
                        <div class="row g-2 mb-2">
                            <div class="col-7"><label class="form-label small" for="r-date">Date</label><input class="form-control form-control-sm" type="date" id="r-date" name="date" required value="<?= e(date('Y-m-d', strtotime($b['proposed_starts_at'] ?: $b['starts_at']))) ?>"></div>
                            <div class="col-5"><label class="form-label small" for="r-time">Time</label><input class="form-control form-control-sm" type="time" id="r-time" name="time" required step="300" value="<?= e(date('H:i', strtotime($b['proposed_starts_at'] ?: $b['starts_at']))) ?>"></div>
                        </div>
                        <label class="form-label small" for="r-comment">Message to client (optional)</label>
                        <textarea class="form-control form-control-sm mb-2" id="r-comment" name="comment" rows="2"></textarea>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary btn-sm flex-fill" name="action" value="propose" title="Email the client a new time to accept">Propose to client</button>
                            <button class="btn btn-primary btn-sm flex-fill" name="action" value="reschedule" title="Move it now (already agreed with the client)">Reschedule now</button>
                        </div>
                        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="r-notify" name="notify_client" value="1" checked><label class="form-check-label small" for="r-notify">Email the client when rescheduling</label></div>
                    </form>

                    <?php if ($active): ?>
                    <form method="post" action="/admin/bookings/<?= (int) $b['id'] ?>/action" class="action-card">
                        <?= csrf_field() ?><input type="hidden" name="action" value="request_info">
                        <h3 class="h6"><?= icon('help') ?> Ask for more information</h3>
                        <label class="form-label small" for="i-comment">Your question</label>
                        <textarea class="form-control form-control-sm mb-2" id="i-comment" name="comment" rows="2" required></textarea>
                        <button class="btn btn-outline-secondary btn-sm w-100">Email question</button>
                    </form>
                    <?php endif; ?>

                    <?php if ($b['status'] === 'confirmed'): ?>
                    <form method="post" action="/admin/bookings/<?= (int) $b['id'] ?>/action" class="action-card">
                        <?= csrf_field() ?><input type="hidden" name="action" value="complete">
                        <h3 class="h6"><?= icon('check') ?> Mark as completed</h3>
                        <p class="small text-muted">After the session has taken place.</p>
                        <button class="btn btn-outline-secondary btn-sm w-100">Mark completed</button>
                    </form>
                    <?php endif; ?>

                    <form method="post" action="/admin/bookings/<?= (int) $b['id'] ?>/action" class="action-card action-card--danger" data-confirm="Are you sure?">
                        <?= csrf_field() ?>
                        <h3 class="h6"><?= icon('x') ?> <?= $canConfirm ? 'Decline or cancel' : 'Cancel' ?></h3>
                        <label class="form-label small" for="x-comment">Reason / message to client</label>
                        <textarea class="form-control form-control-sm mb-2" id="x-comment" name="comment" rows="2"></textarea>
                        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="x-notify" name="notify_client" value="1" checked><label class="form-check-label small" for="x-notify">Email the client</label></div>
                        <div class="d-flex gap-2">
                            <?php if ($canConfirm): ?><button class="btn btn-outline-danger btn-sm flex-fill" name="action" value="decline">Decline</button><?php endif; ?>
                            <button class="btn btn-danger btn-sm flex-fill" name="action" value="cancel">Cancel booking</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if (App\Services\Payments\PaymentService::enabled() || $payments): ?>
            <?= App\Core\View::partial('admin/payments/panel', ['pp' => $pp, 'payments' => $payments, 'canPay' => $canPay, 'amountOverride' => $b['amount_due_cents']]) ?>
        <?php endif; ?>

        <section class="panel mb-4" id="notes">
            <div class="panel__head"><h2 class="panel__title">Private notes</h2></div>
            <div class="panel__body">
                <form method="post" action="/admin/bookings/<?= (int) $b['id'] ?>/note" class="mb-3">
                    <?= csrf_field() ?>
                    <label class="visually-hidden" for="note">Add a note</label>
                    <textarea class="form-control mb-2" id="note" name="note" rows="2" placeholder="Visible to admins only. Avoid recording sensitive health details."></textarea>
                    <button class="btn btn-sm btn-outline-primary">Add note</button>
                </form>
                <?php foreach ($notes as $n): ?>
                    <div class="note"><p class="mb-1"><?= nl2br(e($n['note'])) ?></p><p class="small text-muted mb-0"><?= e($n['admin_name'] ?? 'Admin') ?> · <?= e(format_datetime($n['created_at'])) ?></p></div>
                <?php endforeach; ?>
                <?php if (!$notes): ?><p class="small text-muted mb-0">No notes yet.</p><?php endif; ?>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <section class="panel mb-4">
            <div class="panel__head"><h2 class="panel__title">Client</h2><a href="/admin/clients/<?= (int) $b['client_id'] ?>" class="small">Profile</a></div>
            <div class="panel__body">
                <p class="fw-medium mb-1"><?= e($b['first_name'] . ' ' . $b['last_name']) ?></p>
                <p class="mb-1"><a href="mailto:<?= e($b['email']) ?>"><?= e($b['email']) ?></a></p>
                <?php if ($b['phone']): ?><p class="mb-1"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $b['phone'])) ?>"><?= e($b['phone']) ?></a></p><?php endif; ?>
                <p class="small text-muted mb-0">Prefers: <?= e(ucfirst($b['preferred_contact'])) ?> · <?= (int) $clientBookings ?> booking<?= $clientBookings === 1 ? '' : 's' ?> total</p>
            </div>
        </section>

        <section class="panel mb-4">
            <div class="panel__head"><h2 class="panel__title">History</h2></div>
            <ol class="timeline list-unstyled mb-0">
                <?php foreach ($history as $h): ?>
                    <li><span class="timeline__dot"></span><div>
                        <strong><?= e(booking_status_label($h['to_status'])) ?></strong>
                        <span class="small text-muted">· <?= e($h['changed_by'] === 'admin' ? ($h['admin_name'] ?? 'Admin') : ucfirst($h['changed_by'])) ?></span><br>
                        <?php if ($h['comment']): ?><span class="small"><?= e($h['comment']) ?></span><br><?php endif; ?>
                        <span class="small text-muted"><?= e(format_datetime($h['created_at'])) ?></span>
                    </div></li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="panel">
            <div class="panel__head"><h2 class="panel__title">Emails</h2></div>
            <ul class="list-unstyled mb-0 small">
                <?php foreach ($emails as $m): ?>
                    <li class="px-3 py-2 border-top"><?= status_badge($m['status']) ?> <?= e($m['subject']) ?><br><span class="text-muted"><?= e($m['recipient_email']) ?> · <?= e(format_datetime($m['created_at'])) ?></span><?php if ($m['error']): ?><br><span class="text-danger"><?= e($m['error']) ?></span><?php endif; ?></li>
                <?php endforeach; ?>
                <?php if (!$emails): ?><li class="px-3 py-2 text-muted">No emails sent yet.</li><?php endif; ?>
            </ul>
        </section>
    </div>
</div>
