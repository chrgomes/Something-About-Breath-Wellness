<?php
/** @var DateTimeImmutable $first @var DateTimeImmutable $gridStart @var DateTimeImmutable $gridEnd */
$prev = $first->modify('-1 month')->format('Y-m');
$next = $first->modify('+1 month')->format('Y-m');
$q = static fn (array $over) => '?' . http_build_query(array_merge($_GET, $over));
$blockedOn = static function (string $date) use ($blocked): array {
    return array_values(array_filter($blocked, static fn ($x) => $x['start_date'] <= $date && $x['end_date'] >= $date));
};
$today = date('Y-m-d');
?>
<div class="admin-page-head">
    <div><h1 class="admin-h1"><?= e($first->format('F Y')) ?></h1></div>
    <div class="d-flex gap-2 align-items-center">
        <a class="btn btn-icon" href="<?= e($q(['month' => $prev])) ?>" aria-label="Previous month"><?= icon('arrow-left') ?></a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e($q(['month' => date('Y-m')])) ?>">Today</a>
        <a class="btn btn-icon" href="<?= e($q(['month' => $next])) ?>" aria-label="Next month"><?= icon('arrow-right') ?></a>
    </div>
</div>

<form class="filter-bar" method="get">
    <input type="hidden" name="month" value="<?= e($first->format('Y-m')) ?>">
    <label class="visually-hidden" for="cs">Status</label>
    <select class="form-select" id="cs" name="status" data-autosubmit>
        <?php foreach (['active' => 'Active (pending + confirmed)', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'reschedule_requested' => 'Reschedule requested', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'all' => 'All statuses'] as $k => $l): ?>
            <option value="<?= $k ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="visually-hidden" for="csv">Service</label>
    <select class="form-select" id="csv" name="service_id" data-autosubmit><option value="">All services</option><?php foreach ($services as $s): ?><option value="<?= (int) $s['id'] ?>"<?= $filters['service_id'] === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
    <label class="visually-hidden" for="clt">Format</label>
    <select class="form-select" id="clt" name="location_type" data-autosubmit><option value="">All formats</option><?php foreach (['in_home', 'studio', 'outdoor'] as $t): ?><option value="<?= $t ?>"<?= $filters['location_type'] === $t ? ' selected' : '' ?>><?= e(location_type_label($t)) ?></option><?php endforeach; ?></select>
    <noscript><button class="btn btn-outline-secondary">Apply</button></noscript>
    <span class="calendar-legend ms-auto small"><span class="cal-chip cal-chip--pending">Pending</span><span class="cal-chip cal-chip--confirmed">Confirmed</span><span class="cal-chip cal-chip--event">Event</span><span class="cal-chip cal-chip--blocked">Unavailable</span></span>
</form>

<div class="panel admin-calendar">
    <div class="admin-calendar__grid" role="grid" aria-label="<?= e($first->format('F Y')) ?>">
        <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?><div class="admin-calendar__dow" role="columnheader"><?= $d ?></div><?php endforeach; ?>
        <?php for ($d = $gridStart; $d < $gridEnd; $d = $d->modify('+1 day')):
            $date = $d->format('Y-m-d');
            $items = $byDay[$date] ?? [];
            $blk = $blockedOn($date);
            $outside = $d->format('m') !== $first->format('m');
            $fullBlock = (bool) array_filter($blk, static fn ($x) => $x['kind'] === 'unavailable' && !$x['start_time']);
        ?>
            <div class="admin-calendar__day<?= $outside ? ' is-outside' : '' ?><?= $date === $today ? ' is-today' : '' ?><?= $fullBlock ? ' is-blocked' : '' ?>" role="gridcell">
                <div class="admin-calendar__num"><?= (int) $d->format('j') ?><span class="d-md-none"> <?= $d->format('D') ?></span></div>
                <?php foreach ($blk as $x): ?><span class="cal-chip cal-chip--blocked" title="<?= e($x['label'] ?? '') ?>"><?= e($x['kind'] === 'available' ? 'Extra hours' : ($x['label'] ?: 'Unavailable')) ?><?= $x['start_time'] ? ' ' . e(substr($x['start_time'], 0, 5)) . '–' . e(substr($x['end_time'], 0, 5)) : '' ?></span><?php endforeach; ?>
                <?php foreach ($items as $it): ?>
                    <?php if ($it['kind'] === 'event'): ?>
                        <a class="cal-chip cal-chip--event" href="/admin/events/<?= (int) $it['id'] ?>/registrations"><?= e(date('g:ia', strtotime($it['starts_at']))) ?> <?= e($it['title']) ?></a>
                    <?php else: ?>
                        <a class="cal-chip cal-chip--<?= e($it['status'] === 'reschedule_requested' ? 'pending' : $it['status']) ?>" href="/admin/bookings/<?= (int) $it['id'] ?>" title="<?= e(booking_status_label($it['status']) . ' · ' . $it['service_name']) ?>">
                            <?= e(date('g:ia', strtotime($it['starts_at']))) ?> <?= e($it['first_name'] . ' ' . mb_substr($it['last_name'], 0, 1) . '.') ?>
                            <span class="visually-hidden">— <?= e($it['service_name'] . ', ' . booking_status_label($it['status'])) ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endfor; ?>
    </div>
</div>
<p class="small text-muted mt-2">Unavailable days and extra hours come from <a href="/admin/availability">Availability</a>. Published events block booking times automatically.</p>
