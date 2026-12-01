<?= App\Core\View::partial('partials/page-hero', [
    'title' => 'Session locations',
    'eyebrow' => 'Home · Studio · Outdoors',
    'lead' => 'Choose the setting where you feel most at ease. Every format offers the same care and attention.',
    'crumbs' => [['Home', '/'], ['Locations', '/locations']],
]) ?>

<?php if (setting('in_home_enabled') === '1'): ?>
<section class="section pt-0" id="in-home" aria-labelledby="in-home-title">
    <div class="container-xl">
        <div class="location-section">
            <div class="location-section__head">
                <span class="location-tile__icon location-tile__icon--home"><?= icon('home') ?></span>
                <h2 id="in-home-title" class="display-title">In-home sessions</h2>
                <p class="lead"><?= e(setting('in_home_intro')) ?></p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3"><div class="info-block"><h3>Service area</h3><?= nl2p_ph(setting('in_home_service_area')) ?></div></div>
                <div class="col-md-6 col-lg-3"><div class="info-block"><h3>Space needed</h3><?= nl2p(setting('in_home_space_requirements')) ?></div></div>
                <div class="col-md-6 col-lg-3"><div class="info-block"><h3>Preparing</h3><?= nl2p(setting('in_home_preparation')) ?></div></div>
                <div class="col-md-6 col-lg-3"><div class="info-block"><h3>Travel & minimums</h3>
                    <?php $fee = dollars_to_cents(setting('in_home_travel_fee')) ?? 0; ?>
                    <p><?= $fee > 0 ? 'Travel fee: ' . e(money($fee)) . '. ' : '' ?><?= e(setting('in_home_travel_note')) ?></p>
                    <?php if ((int) setting('in_home_min_minutes') > 0): ?><p>Minimum session length: <?= e(duration_label((int) setting('in_home_min_minutes'))) ?>.</p><?php endif; ?>
                    <p class="small text-muted-soft">Your address is only used to deliver your session and is never shown publicly.</p>
                </div></div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section--cream" id="studio" aria-labelledby="studio-title">
    <div class="container-xl">
        <div class="location-section__head">
            <span class="location-tile__icon location-tile__icon--studio"><?= icon('studio') ?></span>
            <h2 id="studio-title" class="display-title">Studio sessions</h2>
            <p class="lead"><?= e(setting('studio_intro')) ?></p>
        </div>
        <?php if ($studios): ?>
        <div class="row g-4">
            <?php foreach ($studios as $l): ?>
            <div class="col-md-6">
                <article class="card location-card h-100">
                    <div class="location-card__media"><?= picture($l['image_id'] ? (int) $l['image_id'] : null, $l['name'], 'location-card__img', true, 'harbour', '(min-width: 768px) 50vw, 100vw') ?></div>
                    <div class="card-body">
                        <h3 class="h4"><a href="/locations/<?= e($l['slug']) ?>"><?= ph($l['name']) ?></a></h3>
                        <?php if ($l['address_line']): ?><p class="meta-line"><?= icon('map-pin') ?><?= e(trim($l['address_line'] . ', ' . $l['city'], ', ')) ?></p><?php endif; ?>
                        <p class="text-muted-soft"><?= e(str_limit($l['description'], 180)) ?></p>
                        <a href="/locations/<?= e($l['slug']) ?>" class="link-arrow">Directions, parking & accessibility <?= icon('arrow-right') ?></a>
                    </div>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <p class="text-muted-soft">Studio locations will be listed here soon.</p>
        <?php endif; ?>
    </div>
</section>

<?php if (setting('outdoor_enabled') === '1'): ?>
<section class="section" id="outdoor" aria-labelledby="outdoor-title">
    <div class="container-xl">
        <div class="location-section__head">
            <span class="location-tile__icon location-tile__icon--outdoor"><?= icon('tree') ?></span>
            <h2 id="outdoor-title" class="display-title">Outdoor sessions</h2>
            <p class="lead"><?= e(setting('outdoor_intro')) ?></p>
        </div>
        <div class="row g-4 mb-4">
            <div class="col-md-4"><div class="info-block"><h3><?= icon('sun') ?> Weather & rescheduling</h3><?= nl2p(setting('outdoor_weather_policy')) ?></div></div>
            <div class="col-md-4"><div class="info-block"><h3><?= icon('leaf') ?> What to wear & bring</h3><?= nl2p(setting('outdoor_clothing')) ?></div></div>
            <div class="col-md-4"><div class="info-block"><h3><?= icon('map-pin') ?> Location confirmation</h3><?= nl2p(setting('outdoor_requirements')) ?></div></div>
        </div>
        <?php if ($outdoors): ?>
        <h3 class="h5 mb-3">Favourite outdoor spots</h3>
        <div class="row g-4">
            <?php foreach ($outdoors as $l): ?>
            <div class="col-md-6 col-lg-4">
                <article class="card location-card h-100">
                    <div class="location-card__media"><?= picture($l['image_id'] ? (int) $l['image_id'] : null, $l['name'], 'location-card__img', true, 'pounamu', '(min-width: 992px) 33vw, 100vw') ?></div>
                    <div class="card-body">
                        <h4 class="h5"><a href="/locations/<?= e($l['slug']) ?>"><?= ph($l['name']) ?></a></h4>
                        <p class="text-muted-soft small mb-0"><?= e(str_limit($l['description'], 140)) ?></p>
                    </div>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?= App\Core\View::partial('partials/cta-band') ?>
