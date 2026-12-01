<?php /** @var array $s */ ?>
<article class="card service-card h-100">
    <a href="/services/<?= e($s['slug']) ?>" class="service-card__media" tabindex="-1" aria-hidden="true">
        <?= picture($s['image_id'] ? (int) $s['image_id'] : null, '', 'service-card__img', true, ['blush', 'pounamu', 'rose', 'harbour', 'sand'][((int) $s['id']) % 5], '(min-width: 992px) 33vw, 100vw') ?>
    </a>
    <div class="card-body d-flex flex-column">
        <?php if (!empty($s['category_name'])): ?><p class="eyebrow eyebrow--sm mb-2"><?= e($s['category_name']) ?></p><?php endif; ?>
        <h3 class="card-title h4"><a href="/services/<?= e($s['slug']) ?>" class="stretched-link-soft"><?= e($s['name']) ?></a></h3>
        <p class="card-text text-muted-soft"><?= ph($s['short_description']) ?></p>
        <ul class="meta-list mt-auto">
            <li><?= icon('clock') ?><?= e(duration_label((int) $s['duration_minutes'])) ?></li>
            <li><?= icon('tag') ?><?= e(price_label($s['pricing_type'], $s['price_cents'] !== null ? (int) $s['price_cents'] : null)) ?></li>
        </ul>
        <?php if (!empty($s['formats'])): ?>
        <ul class="format-chips" aria-label="Available formats">
            <?php foreach ($s['formats'] as $f): ?><li><?= icon(['in_home' => 'home', 'studio' => 'studio', 'outdoor' => 'tree'][$f]) ?><?= e(location_type_label($f)) ?></li><?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ((int) $s['is_placeholder']): ?><span class="placeholder-badge mt-2">Placeholder service — edit in admin</span><?php endif; ?>
        <div class="d-flex gap-2 mt-3">
            <a class="btn btn-outline-primary btn-sm btn-pill" href="/services/<?= e($s['slug']) ?>">Details<span class="visually-hidden"> about <?= e($s['name']) ?></span></a>
            <?php if ((int) $s['booking_enabled']): ?><a class="btn btn-primary btn-sm btn-pill" href="/book?service=<?= e($s['slug']) ?>">Book<span class="visually-hidden"> <?= e($s['name']) ?></span></a><?php endif; ?>
        </div>
    </div>
</article>
