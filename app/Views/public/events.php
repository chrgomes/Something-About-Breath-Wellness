<?= App\Core\View::partial('partials/page-hero', [
    'title' => 'Workshops & events',
    'eyebrow' => 'Practise together',
    'lead' => 'Group classes, breathwork workshops and seasonal gatherings.',
    'crumbs' => [['Home', '/'], ['Events', '/events']],
]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <?php if (!$events): ?>
            <div class="empty-state">
                <?= icon('calendar') ?>
                <h2 class="h4">No upcoming events right now</h2>
                <p class="text-muted-soft">New workshops are announced here and in the newsletter. Private sessions are always available.</p>
                <a href="/book" class="btn btn-primary btn-pill">Book a private session</a>
            </div>
        <?php else: ?>
        <div class="d-grid gap-4">
            <?php foreach ($events as $ev): ?>
            <article class="event-row">
                <div class="event-row__media"><?= picture($ev['image_id'] ? (int) $ev['image_id'] : null, '', 'event-row__img', true, 'sand', '(min-width: 768px) 30vw, 100vw') ?></div>
                <div class="event-row__date" aria-hidden="true"><span><?= date('M', strtotime($ev['starts_at'])) ?></span><strong><?= date('j', strtotime($ev['starts_at'])) ?></strong></div>
                <div class="event-row__body">
                    <p class="eyebrow eyebrow--sm mb-1"><?= e(ucfirst($ev['event_type'])) ?></p>
                    <h2 class="h3"><a href="/events/<?= e($ev['slug']) ?>"><?= ph($ev['title']) ?></a></h2>
                    <ul class="meta-list">
                        <li><?= icon('calendar') ?><?= e(format_date($ev['starts_at'])) ?></li>
                        <li><?= icon('clock') ?><?= e(format_time($ev['starts_at']) . ' – ' . format_time($ev['ends_at'])) ?></li>
                        <li><?= icon('map-pin') ?><?= e($ev['location_name'] ?: ($ev['location_text'] ?: 'Location TBC')) ?></li>
                        <li><?= icon('tag') ?><?= e(price_label($ev['pricing_type'], $ev['price_cents'] !== null ? (int) $ev['price_cents'] : null)) ?></li>
                    </ul>
                    <p class="text-muted-soft mb-2"><?= e($ev['summary']) ?></p>
                    <?php if ($ev['status'] === 'cancelled'): ?>
                        <span class="badge text-bg-dark">Cancelled</span>
                    <?php elseif ($ev['spots_left'] <= 0): ?>
                        <span class="badge text-bg-warning"><?= (int) $ev['waitlist_enabled'] ? 'Full — waiting list open' : 'Full' ?></span>
                    <?php elseif ($ev['spots_left'] <= 3): ?>
                        <span class="badge text-bg-light border">Only <?= (int) $ev['spots_left'] ?> left</span>
                    <?php endif; ?>
                </div>
                <div class="event-row__cta"><a href="/events/<?= e($ev['slug']) ?>" class="btn btn-outline-primary btn-pill">Details<span class="visually-hidden"> for <?= e($ev['title']) ?></span></a></div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
