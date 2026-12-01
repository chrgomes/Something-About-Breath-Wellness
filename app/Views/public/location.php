<?= App\Core\View::partial('partials/page-hero', [
    'title' => $loc['name'],
    'eyebrow' => $loc['type'] === 'studio' ? 'Studio' : 'Outdoor location',
    'lead' => $loc['address_line'] ? trim($loc['address_line'] . ', ' . $loc['city'] . ' ' . $loc['postal_code']) : $loc['city'],
    'crumbs' => [['Home', '/'], ['Locations', '/locations'], [$loc['name'], '/locations/' . $loc['slug']]],
]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-7">
                <div class="framed-image framed-image--wide mb-4"><?= picture($loc['image_id'] ? (int) $loc['image_id'] : null, $loc['name'], 'framed-image__img', false, $loc['type'] === 'studio' ? 'harbour' : 'pounamu') ?></div>
                <div class="prose prose--lg"><?= nl2p($loc['description']) ?></div>
                <div class="row g-4 mt-2">
                    <?php foreach (['directions' => ['Directions', 'map-pin'], 'parking' => ['Parking', 'info'], 'amenities' => ['Amenities', 'sparkle'], 'accessibility' => ['Accessibility', 'users'], 'weather_notes' => ['Weather & season', 'sun']] as $k => [$label, $ic]): if (!$loc[$k]) continue; ?>
                        <div class="col-md-6"><div class="info-block"><h2 class="h3-sm"><?= icon($ic) ?> <?= e($label) ?></h2><?= nl2p($loc[$k]) ?></div></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <aside class="col-lg-5">
                <div class="detail-card sticky-lg-top">
                    <h2 class="h5">Sessions offered here</h2>
                    <?php if ($services): ?>
                        <ul class="list-unstyled linked-list">
                            <?php foreach ($services as $s): ?><li><a href="/services/<?= e($s['slug']) ?>"><?= e($s['name']) ?><span><?= e(duration_label((int) $s['duration_minutes'])) ?></span></a></li><?php endforeach; ?>
                        </ul>
                    <?php else: ?><p class="text-muted-soft">Please get in touch to arrange a session here.</p><?php endif; ?>
                    <a href="/book" class="btn btn-primary btn-pill w-100 mt-2">Book a session</a>
                    <?php if ($loc['map_url']): ?><a href="<?= e($loc['map_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-pill w-100 mt-2">Open in Maps <?= icon('external') ?><span class="visually-hidden"> (opens in a new tab)</span></a><?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</section>
