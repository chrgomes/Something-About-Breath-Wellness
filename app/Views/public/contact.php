<?php use App\Core\Session; ?>
<?= App\Core\View::partial('partials/page-hero', [
    'title' => 'Get in touch',
    'eyebrow' => 'Contact',
    'lead' => 'Questions about sessions, groups, workshops or workplace wellness — I’d love to hear from you.',
    'crumbs' => [['Home', '/'], ['Contact', '/contact']],
]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-7">
                <div class="form-card">
                    <?php if (errors()): ?><div class="alert alert-danger" role="alert" tabindex="-1" data-autofocus>Please correct the highlighted fields.</div><?php endif; ?>
                    <form method="post" action="/contact" novalidate>
                        <?= csrf_field() ?>
                        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="c-name">Name</label><input class="form-control<?= invalid('name') ?>" id="c-name" name="name" value="<?= e(old('name')) ?>" required autocomplete="name" maxlength="120"<?= aria_invalid('name') ?>><?= field_error('name') ?></div>
                            <div class="col-md-6"><label class="form-label" for="c-email">Email</label><input type="email" class="form-control<?= invalid('email') ?>" id="c-email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email"<?= aria_invalid('email') ?>><?= field_error('email') ?></div>
                            <div class="col-md-6"><label class="form-label" for="c-phone">Phone <span class="text-muted-soft">(optional)</span></label><input type="tel" class="form-control<?= invalid('phone') ?>" id="c-phone" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel"<?= aria_invalid('phone') ?>><?= field_error('phone') ?></div>
                            <div class="col-md-6"><label class="form-label" for="c-type">Inquiry type</label>
                                <select class="form-select<?= invalid('inquiry_type') ?>" id="c-type" name="inquiry_type"<?= aria_invalid('inquiry_type') ?>>
                                    <?php $sel = old('inquiry_type', $preType ?: 'general'); foreach ($types as $k => $label): ?>
                                        <option value="<?= e($k) ?>"<?= $sel === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select><?= field_error('inquiry_type') ?>
                            </div>
                            <div class="col-12"><label class="form-label" for="c-subject">Subject</label><input class="form-control<?= invalid('subject') ?>" id="c-subject" name="subject" value="<?= e(old('subject')) ?>" required maxlength="190"<?= aria_invalid('subject') ?>><?= field_error('subject') ?></div>
                            <div class="col-12"><label class="form-label" for="c-message">Message</label><textarea class="form-control<?= invalid('message') ?>" id="c-message" name="message" rows="6" required maxlength="5000"<?= aria_invalid('message') ?>><?= e(old('message')) ?></textarea><?= field_error('message') ?>
                                <div class="form-text">Please don’t send detailed medical information through this form.</div></div>
                            <div class="col-12"><div class="form-check">
                                <input class="form-check-input<?= invalid('consent') ?>" type="checkbox" id="c-consent" name="consent" value="1" required<?= aria_invalid('consent') ?>>
                                <label class="form-check-label" for="c-consent">I consent to being contacted about my inquiry. See the <a href="/privacy-policy">privacy policy</a>.</label>
                                <?= field_error('consent') ?>
                            </div></div>
                        </div>
                        <button class="btn btn-primary btn-lg btn-pill mt-4">Send message</button>
                    </form>
                </div>
            </div>
            <aside class="col-lg-5">
                <div class="detail-card">
                    <h2 class="h5">Contact details</h2>
                    <ul class="list-unstyled footer-contact footer-contact--dark">
                        <?php if ($em = setting('contact_email')): ?><li><?= icon('mail') ?><a href="mailto:<?= e($em) ?>"><?= e($em) ?></a></li><?php endif; ?>
                        <?php if ($ph = setting('contact_phone')): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $ph)) ?>"><?= e($ph) ?></a></li><?php endif; ?>
                        <li><?= icon('map-pin') ?><span>Serving <?= ph(setting('service_areas')) ?></span></li>
                        <li><?= icon('clock') ?><span><?= e(setting('business_hours_text')) ?></span></li>
                    </ul>
                    <hr>
                    <p class="mb-2"><strong>Ready to book?</strong> Skip the back-and-forth and send a booking request.</p>
                    <a href="/book" class="btn btn-outline-primary btn-pill">Book a session</a>
                </div>
            </aside>
        </div>
    </div>
</section>
