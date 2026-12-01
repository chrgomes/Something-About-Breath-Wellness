<?php
use App\Core\Session;
use App\Services\EventService;

$registered = Session::getFlash('registered');
$error = Session::getFlash('error');
?>
<?= App\Core\View::partial('partials/page-hero', [
    'title' => $event['title'],
    'eyebrow' => ucfirst($event['event_type']),
    'lead' => $event['summary'],
    'crumbs' => [['Home', '/'], ['Events', '/events'], [$event['title'], '/events/' . $event['slug']]],
]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-7">
                <div class="framed-image framed-image--wide mb-4"><?= picture($event['image_id'] ? (int) $event['image_id'] : null, $event['title'], 'framed-image__img', false, 'sand') ?></div>
                <?php if ($event['status'] === 'cancelled'): ?><div class="alert alert-warning">This event has been cancelled.</div><?php endif; ?>
                <div class="prose prose--lg"><?= ph_html(App\Core\HtmlSanitizer::clean($event['description'])) ?></div>
                <?php if ($event['cancellation_info']): ?>
                <div class="about-block"><h2 class="about-block__title">Cancellations</h2><div class="prose"><?= nl2p($event['cancellation_info']) ?></div></div>
                <?php endif; ?>
            </div>
            <aside class="col-lg-5" id="register">
                <div class="detail-card">
                    <dl class="detail-list">
                        <div><dt><?= icon('calendar') ?>Date</dt><dd><?= e(format_date($event['starts_at'])) ?></dd></div>
                        <div><dt><?= icon('clock') ?>Time</dt><dd><?= e(format_time($event['starts_at']) . ' – ' . format_time($event['ends_at'])) ?></dd></div>
                        <div><dt><?= icon('map-pin') ?>Location</dt><dd><?= ph(EventService::locationText($event)) ?></dd></div>
                        <div><dt><?= icon('tag') ?>Price</dt><dd><?= e(price_label($event['pricing_type'], $event['price_cents'] !== null ? (int) $event['price_cents'] : null)) ?></dd></div>
                        <div><dt><?= icon('users') ?>Places</dt><dd><?= $spotsLeft > 0 ? (int) $spotsLeft . ' of ' . (int) $event['capacity'] . ' available' : 'Full' ?></dd></div>
                        <?php if ($event['registration_deadline']): ?><div><dt><?= icon('alert') ?>Register by</dt><dd><?= e(format_datetime($event['registration_deadline'])) ?></dd></div><?php endif; ?>
                    </dl>

                    <?php if ($registered): ?>
                        <div class="alert alert-success" role="status" tabindex="-1" data-autofocus>
                            <?php if ($registered['status'] === 'registered'): ?>
                                <strong>You’re registered!</strong> Your reference is <strong><?= e($registered['reference']) ?></strong>. A confirmation email is on its way.
                                <?php if (!empty($registered['url']) && App\Services\Payments\PaymentService::enabled() && $event['price_cents'] && $event['pricing_type'] !== 'free'): ?><a class="btn btn-primary btn-pill btn-sm mt-2" href="<?= e($registered['url']) ?>#payment">Pay for your place now</a><?php endif; ?>
                            <?php else: ?>
                                <strong>You’re on the waiting list.</strong> Reference <strong><?= e($registered['reference']) ?></strong>. I’ll email you if a place opens up.
                            <?php endif; ?>
                        </div>
                    <?php elseif ($isOpen && ($spotsLeft > 0 || (int) $event['waitlist_enabled'])): ?>
                        <h2 class="h5 mt-2"><?= $spotsLeft > 0 ? 'Register' : 'Join the waiting list' ?></h2>
                        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
                        <form method="post" action="/events/<?= e($event['slug']) ?>/register" novalidate>
                            <?= csrf_field() ?>
                            <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                            <div class="row g-3">
                                <div class="col-sm-6"><label class="form-label" for="ev-first">First name</label><input class="form-control<?= invalid('first_name') ?>" id="ev-first" name="first_name" value="<?= e(old('first_name')) ?>" required autocomplete="given-name"<?= aria_invalid('first_name') ?>><?= field_error('first_name') ?></div>
                                <div class="col-sm-6"><label class="form-label" for="ev-last">Last name</label><input class="form-control<?= invalid('last_name') ?>" id="ev-last" name="last_name" value="<?= e(old('last_name')) ?>" required autocomplete="family-name"<?= aria_invalid('last_name') ?>><?= field_error('last_name') ?></div>
                                <div class="col-12"><label class="form-label" for="ev-email">Email</label><input type="email" class="form-control<?= invalid('email') ?>" id="ev-email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email"<?= aria_invalid('email') ?>><?= field_error('email') ?></div>
                                <div class="col-sm-7"><label class="form-label" for="ev-phone">Phone <span class="text-muted-soft">(optional)</span></label><input type="tel" class="form-control<?= invalid('phone') ?>" id="ev-phone" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel"<?= aria_invalid('phone') ?>><?= field_error('phone') ?></div>
                                <div class="col-sm-5"><label class="form-label" for="ev-p">Places</label><input type="number" class="form-control<?= invalid('participants') ?>" id="ev-p" name="participants" min="1" max="<?= (int) $event['max_per_registration'] ?>" value="<?= e(old('participants', '1')) ?>"<?= aria_invalid('participants') ?>><?= field_error('participants') ?></div>
                                <div class="col-12"><label class="form-label" for="ev-msg">Message <span class="text-muted-soft">(optional)</span></label><textarea class="form-control" id="ev-msg" name="message" rows="2" maxlength="1000"><?= e(old('message')) ?></textarea></div>
                                <div class="col-12"><div class="form-check">
                                    <input class="form-check-input<?= invalid('accept_policies') ?>" type="checkbox" id="ev-accept" name="accept_policies" value="1" required>
                                    <label class="form-check-label small" for="ev-accept">I accept the <a href="/cancellation-policy" target="_blank">cancellation policy</a> and <a href="/wellness-disclaimer" target="_blank">wellness disclaimer</a>, and consent to my details being used to manage this registration.</label>
                                    <?= field_error('accept_policies') ?>
                                </div></div>
                            </div>
                            <button class="btn btn-primary btn-pill w-100 mt-3"><?= $spotsLeft > 0 ? 'Reserve my place' : 'Join waiting list' ?></button>
                        </form>
                    <?php else: ?>
                        <p class="mb-0 text-muted-soft">Registration is closed for this event.</p>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</section>
