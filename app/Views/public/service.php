<?php
/** @var array $service @var array $formats */
$price = price_label($service['pricing_type'], $service['price_cents'] !== null ? (int) $service['price_cents'] : null);
$types = array_filter(explode(',', (string) $service['session_types']));
?>
<?= App\Core\View::partial('partials/page-hero', [
    'title' => $service['name'],
    'eyebrow' => $service['category_name'] ?: 'Service',
    'lead' => $service['short_description'],
    'crumbs' => [['Home', '/'], ['Services', '/services'], [$service['name'], '/services/' . $service['slug']]],
]) ?>

<section class="section pt-0">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-7">
                <div class="framed-image framed-image--wide mb-5">
                    <?= picture($service['image_id'] ? (int) $service['image_id'] : null, $service['name'], 'framed-image__img', false, 'blush', '(min-width: 992px) 58vw, 100vw') ?>
                </div>
                <?php if ((int) $service['is_placeholder']): ?><p><span class="placeholder-badge">Placeholder service — replace text and price in the admin</span></p><?php endif; ?>
                <div class="prose prose--lg"><?= ph_html(App\Core\HtmlSanitizer::clean($service['description'])) ?></div>

                <?php if ($service['instructions']): ?>
                <div class="notice-card mt-4"><?= icon('info') ?><div><h2 class="h6 mb-1">Good to know</h2><?= nl2p($service['instructions']) ?></div></div>
                <?php endif; ?>
                <?php if ($service['preparation']): ?>
                <div class="about-block">
                    <h2 class="about-block__title">How to prepare</h2>
                    <div class="prose"><?= nl2p($service['preparation']) ?></div>
                </div>
                <?php endif; ?>

                <?php if ($testimonials): ?>
                <div class="about-block">
                    <h2 class="about-block__title">What clients say</h2>
                    <div class="d-grid gap-3"><?php foreach ($testimonials as $t): ?><?= App\Core\View::partial('partials/testimonial', ['t' => $t]) ?><?php endforeach; ?></div>
                </div>
                <?php endif; ?>
            </div>

            <aside class="col-lg-5" aria-label="Session details">
                <div class="detail-card sticky-lg-top">
                    <p class="detail-card__price"><?= e($price) ?></p>
                    <dl class="detail-list">
                        <div><dt><?= icon('clock') ?>Duration</dt><dd><?= e(duration_label((int) $service['duration_minutes'])) ?></dd></div>
                        <div><dt><?= icon('users') ?>Session types</dt><dd><?= e(implode(', ', array_map('session_type_label', $types))) ?></dd></div>
                        <?php if ((int) $service['max_participants'] > 1): ?>
                        <div><dt><?= icon('user') ?>Participants</dt><dd><?= (int) $service['min_participants'] ?>–<?= (int) $service['max_participants'] ?> people</dd></div>
                        <?php endif; ?>
                        <div><dt><?= icon('map-pin') ?>Where</dt><dd>
                            <?php if ($formats): ?>
                                <ul class="list-unstyled mb-0">
                                <?php foreach ($formats as $f): ?>
                                    <li><?= e($f['label']) ?><?php if ($f['locations']): ?> <span class="text-muted-soft small">— <?= e(implode(', ', array_column($f['locations'], 'name'))) ?></span><?php endif; ?></li>
                                <?php endforeach; ?>
                                </ul>
                            <?php else: ?>By arrangement<?php endif; ?>
                        </dd></div>
                    </dl>
                    <?php if ((int) $service['booking_enabled'] && $formats): ?>
                        <a href="/book?service=<?= e($service['slug']) ?>" class="btn btn-primary btn-lg btn-pill w-100">Request this session</a>
                        <p class="small text-muted-soft text-center mt-2 mb-0">Requests are confirmed personally by email.</p>
                    <?php else: ?>
                        <a href="/contact?type=<?= $service['pricing_type'] === 'quote' ? 'corporate' : 'private_session' ?>" class="btn btn-primary btn-lg btn-pill w-100">Enquire</a>
                    <?php endif; ?>
                    <?php if ($service['pricing_type'] === 'quote'): ?>
                        <a href="/contact?type=corporate" class="btn btn-outline-primary btn-pill w-100 mt-2">Request a quote</a>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php if ($related): ?>
<section class="section section--cream">
    <div class="container-xl">
        <h2 class="display-title mb-4">You might also like</h2>
        <div class="row g-4">
            <?php foreach ($related as $s): ?><div class="col-md-6 col-lg-4"><?= App\Core\View::partial('partials/service-card', ['s' => $s]) ?></div><?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
