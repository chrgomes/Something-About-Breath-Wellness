<?php
use App\Core\Session;
use App\Services\Settings;

$benefits = Settings::lines('home_benefits');
$steps = Settings::lines('home_steps');
$benefitIcons = ['moon', 'wind', 'leaf', 'heart', 'sun', 'sparkle'];
$nzTones = ['pounamu', 'harbour', 'kowhai', 'pohutukawa'];
?>
<!-- Hero -->
<section class="hero" aria-labelledby="hero-title">
    <div class="hero__media">
        <?= picture((int) setting('home_hero_image_id') ?: null, '', 'hero__img', false, 'hero') ?>
    </div>
    <div class="hero__veil" aria-hidden="true"></div>
    <div class="container-xl hero__content">
        <p class="eyebrow eyebrow--light reveal"><?= e(setting('home_hero_eyebrow')) ?></p>
        <h1 id="hero-title" class="hero__title reveal"><?= e(setting('home_hero_title')) ?></h1>
        <p class="hero__lead reveal"><?= e(setting('home_hero_subtitle')) ?></p>
        <div class="d-flex flex-wrap gap-3 mt-4 reveal">
            <a href="/book" class="btn btn-light btn-lg btn-pill"><?= e(setting('home_cta_primary')) ?></a>
            <a href="/services" class="btn btn-outline-light btn-lg btn-pill"><?= e(setting('home_cta_secondary')) ?></a>
        </div>
    </div>
    <a href="#philosophy" class="hero__scroll" aria-label="Scroll to introduction"><?= icon('chevron-down') ?></a>
</section>

<!-- Philosophy -->
<section class="section" id="philosophy" aria-labelledby="philosophy-title">
    <div class="container-xl">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <p class="eyebrow">Philosophy</p>
                <h2 id="philosophy-title" class="display-title"><?= e(setting('home_intro_title')) ?></h2>
            </div>
            <div class="col-lg-6 offset-lg-1 prose prose--lg">
                <?= nl2p_ph(setting('home_intro_body')) ?>
                <a href="/about" class="link-arrow">More about my approach <?= icon('arrow-right') ?></a>
            </div>
        </div>
    </div>
</section>

<!-- Featured services -->
<?php if ($featured): ?>
<section class="section section--cream" aria-labelledby="services-title">
    <div class="container-xl">
        <div class="section-head">
            <div>
                <p class="eyebrow">Services</p>
                <h2 id="services-title" class="display-title"><?= e(setting('home_services_title')) ?></h2>
            </div>
            <a href="/services" class="link-arrow">All services <?= icon('arrow-right') ?></a>
        </div>
        <div class="row g-4">
            <?php foreach ($featured as $s): ?>
                <div class="col-md-6 col-lg-4 reveal"><?= App\Core\View::partial('partials/service-card', ['s' => $s + ['formats' => App\Controllers\ServiceController::formats((int) $s['id'])]]) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Benefits / experience -->
<?php if ($benefits): ?>
<section class="section" aria-labelledby="benefits-title">
    <div class="container-xl">
        <div class="text-center mx-auto section-intro">
            <p class="eyebrow">The experience</p>
            <h2 id="benefits-title" class="display-title"><?= e(setting('home_benefits_title')) ?></h2>
        </div>
        <div class="row g-4 mt-2">
            <?php foreach ($benefits as $i => $b): ?>
                <div class="col-sm-6 col-lg-3 reveal">
                    <div class="feature">
                        <span class="feature__icon feature__icon--<?= $nzTones[$i % 4] ?>"><?= icon($benefitIcons[$i % count($benefitIcons)]) ?></span>
                        <h3 class="feature__title"><?= e($b['title']) ?></h3>
                        <p class="feature__text"><?= e($b['text']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="small text-muted-soft text-center mt-4 mb-0">Experiences vary from person to person. Sessions are a wellness practice, not medical treatment.</p>
    </div>
</section>
<?php endif; ?>

<!-- How it works -->
<?php if ($steps): ?>
<section class="section section--pounamu" aria-labelledby="steps-title">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-4">
                <p class="eyebrow">Booking</p>
                <h2 id="steps-title" class="display-title"><?= e(setting('home_steps_title')) ?></h2>
                <a href="/book" class="btn btn-primary btn-pill mt-3">Start a booking request</a>
            </div>
            <div class="col-lg-8">
                <ol class="steps">
                    <?php foreach ($steps as $i => $st): ?>
                        <li class="steps__item reveal">
                            <span class="steps__num" aria-hidden="true"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <div>
                                <h3 class="steps__title"><?= e($st['title']) ?></h3>
                                <p class="mb-0"><?= e($st['text']) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Locations -->
<section class="section" aria-labelledby="locations-title">
    <div class="container-xl">
        <div class="text-center mx-auto section-intro">
            <p class="eyebrow">Locations</p>
            <h2 id="locations-title" class="display-title"><?= e(setting('home_locations_title')) ?></h2>
            <p class="lead text-muted-soft"><?= e(setting('home_locations_body')) ?></p>
        </div>
        <div class="row g-4 mt-2">
            <?php if (setting('in_home_enabled') === '1'): ?>
            <div class="col-md-4 reveal">
                <a class="location-tile location-tile--home" href="/locations#in-home">
                    <span class="location-tile__icon"><?= icon('home') ?></span>
                    <h3 class="location-tile__title">In your home</h3>
                    <p><?= e(str_limit(setting('in_home_intro'), 120)) ?></p>
                    <span class="link-arrow">Learn more <?= icon('arrow-right') ?></span>
                </a>
            </div>
            <?php endif; ?>
            <?php if ($studioCount): ?>
            <div class="col-md-4 reveal">
                <a class="location-tile location-tile--studio" href="/locations#studio">
                    <span class="location-tile__icon"><?= icon('studio') ?></span>
                    <h3 class="location-tile__title">In the studio</h3>
                    <p><?= e(str_limit(setting('studio_intro'), 120)) ?></p>
                    <span class="link-arrow">Learn more <?= icon('arrow-right') ?></span>
                </a>
            </div>
            <?php endif; ?>
            <?php if (setting('outdoor_enabled') === '1'): ?>
            <div class="col-md-4 reveal">
                <a class="location-tile location-tile--outdoor" href="/locations#outdoor">
                    <span class="location-tile__icon"><?= icon('tree') ?></span>
                    <h3 class="location-tile__title">Outdoors</h3>
                    <p><?= e(str_limit(setting('outdoor_intro'), 120)) ?></p>
                    <span class="link-arrow">Learn more <?= icon('arrow-right') ?></span>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- About preview -->
<section class="section section--cream" aria-labelledby="about-title">
    <div class="container-xl">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <div class="framed-image reveal">
                    <?= picture((int) setting('home_about_image_id') ?: ((int) setting('about_photo_id') ?: null), 'Portrait of ' . trim(str_replace('[Placeholder]', '', setting('practitioner_name'))), 'framed-image__img', true, 'rose', '(min-width: 992px) 40vw, 100vw') ?>
                </div>
            </div>
            <div class="col-lg-6 offset-lg-1">
                <p class="eyebrow">About</p>
                <h2 id="about-title" class="display-title"><?= e(setting('home_about_title')) ?></h2>
                <div class="prose prose--lg mt-3"><?= nl2p_ph(setting('home_about_body')) ?></div>
                <p class="signature mt-3"><?= ph(setting('practitioner_name')) ?></p>
                <a href="/about" class="btn btn-outline-primary btn-pill mt-2">Read my story</a>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<?php if ($testimonials): ?>
<section class="section" aria-labelledby="testimonials-title">
    <div class="container-xl">
        <div class="section-head">
            <div>
                <p class="eyebrow">Testimonials</p>
                <h2 id="testimonials-title" class="display-title"><?= e(setting('home_testimonials_title')) ?></h2>
            </div>
            <a href="/testimonials" class="link-arrow">Read more <?= icon('arrow-right') ?></a>
        </div>
        <div class="row g-4">
            <?php foreach (array_slice($testimonials, 0, 3) as $t): ?>
                <div class="col-md-4 reveal"><?= App\Core\View::partial('partials/testimonial', ['t' => $t]) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Events -->
<?php if ($events): ?>
<section class="section section--pounamu-deep" aria-labelledby="events-title">
    <div class="container-xl">
        <div class="section-head">
            <div>
                <p class="eyebrow">Workshops &amp; classes</p>
                <h2 id="events-title" class="display-title text-ivory"><?= e(setting('home_events_title')) ?></h2>
            </div>
            <a href="/events" class="link-arrow link-arrow--light">All events <?= icon('arrow-right') ?></a>
        </div>
        <div class="row g-4">
            <?php foreach ($events as $ev): ?>
            <div class="col-md-4 reveal">
                <a href="/events/<?= e($ev['slug']) ?>" class="event-card">
                    <span class="event-card__date"><span><?= date('M', strtotime($ev['starts_at'])) ?></span><strong><?= date('j', strtotime($ev['starts_at'])) ?></strong></span>
                    <span class="event-card__body">
                        <span class="event-card__title"><?= e(str_replace('[Placeholder] ', '', $ev['title'])) ?></span>
                        <span class="event-card__meta"><?= e(format_date($ev['starts_at'], 'l')) ?> · <?= e(format_time($ev['starts_at'])) ?></span>
                    </span>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- FAQ -->
<?php if ($faqs): ?>
<section class="section" aria-labelledby="faq-title">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-4">
                <p class="eyebrow">FAQ</p>
                <h2 id="faq-title" class="display-title"><?= e(setting('home_faq_title')) ?></h2>
                <a href="/faq" class="link-arrow mt-2">All questions <?= icon('arrow-right') ?></a>
            </div>
            <div class="col-lg-8"><?= App\Core\View::partial('partials/faq-list', ['faqs' => $faqs, 'id' => 'home-faq']) ?></div>
        </div>
    </div>
</section>
<?php endif; ?>

<?= App\Core\View::partial('partials/cta-band') ?>

<!-- Newsletter -->
<?php if (setting('home_newsletter_enabled') === '1'): ?>
<section class="section section--tight" aria-labelledby="newsletter-title">
    <div class="container-xl">
        <div class="newsletter">
            <div>
                <h2 id="newsletter-title" class="display-title h2 mb-1"><?= e(setting('home_newsletter_title')) ?></h2>
                <p class="mb-0 text-muted-soft"><?= e(setting('home_newsletter_body')) ?></p>
            </div>
            <form method="post" action="/newsletter" class="newsletter__form" novalidate>
                <?= csrf_field() ?>
                <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <?php if ($m = Session::getFlash('newsletter_status')): ?><div class="alert alert-success py-2 mb-2" role="status"><?= e($m) ?></div><?php endif; ?>
                <?php if ($m = Session::getFlash('newsletter_error')): ?><div class="alert alert-danger py-2 mb-2" role="alert"><?= e($m) ?></div><?php endif; ?>
                <div class="input-group">
                    <label class="visually-hidden" for="nl-email">Email address</label>
                    <input type="email" class="form-control" id="nl-email" name="email" placeholder="you@example.com" required autocomplete="email">
                    <button class="btn btn-primary" type="submit">Subscribe</button>
                </div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" value="1" id="nl-consent" name="consent" required>
                    <label class="form-check-label small" for="nl-consent">I agree to receive occasional emails. I can unsubscribe at any time.</label>
                </div>
            </form>
        </div>
    </div>
</section>
<?php endif; ?>
