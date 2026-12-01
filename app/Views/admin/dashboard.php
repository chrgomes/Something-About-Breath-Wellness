<?php use App\Core\Auth; ?>
<div class="admin-page-head">
    <div>
        <h1 class="admin-h1">Good <?= (int) date('G') < 12 ? 'morning' : ((int) date('G') < 18 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', $admin['name'])[0]) ?></h1>
        <p class="text-muted mb-0"><?= e(date('l, F j, Y')) ?></p>
    </div>
    <?php if (Auth::hasRole('admin')): ?><a href="/admin/calendar" class="btn btn-primary"><?= icon('calendar') ?> Open calendar</a><?php endif; ?>
</div>

<?php $ph = array_filter($placeholders); if ($ph): ?>
<div class="launch-card mb-4">
    <h2 class="h6 mb-2"><?= icon('alert') ?> Before launch</h2>
    <ul class="mb-0 small">
        <?php if ($placeholders['settings']): ?><li>Replace placeholder business details and About text — <a href="/admin/settings/business">Settings</a> · <a href="/admin/settings/about">About page</a></li><?php endif; ?>
        <?php if ($placeholders['services']): ?><li><?= (int) $placeholders['services'] ?> service(s) still marked as placeholders — <a href="/admin/services">Services</a></li><?php endif; ?>
        <?php if ($placeholders['testimonials']): ?><li><?= (int) $placeholders['testimonials'] ?> placeholder testimonial(s) are published — <a href="/admin/testimonials">Testimonials</a></li><?php endif; ?>
        <?php if ($placeholders['pages']): ?><li><?= (int) $placeholders['pages'] ?> policy page(s) still use template text — <a href="/admin/pages">Pages & policies</a></li><?php endif; ?>
        <?php if ($placeholders['smtp']): ?><li>Email is not being sent (mail driver is not SMTP) — see config/config.php</li><?php endif; ?>
    </ul>
</div>
<?php endif; ?>

<?php if (isset($stats)): ?>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['Pending requests', $stats['pending'], '/admin/bookings?status=pending', 'warning'],
        ['Reschedule requests', $stats['reschedule'], '/admin/bookings?status=reschedule_requested', 'info'],
        ['Today', $stats['today'], '/admin/bookings?range=today', ''],
        ['This week', $stats['week'], '/admin/bookings?range=week', ''],
        ['Upcoming confirmed', $stats['upcoming'], '/admin/bookings?status=confirmed&range=upcoming', ''],
        ['Completed (30 days)', $stats['completed_30'], '/admin/bookings?status=completed', ''],
        ['Cancelled/declined (30 days)', $stats['cancelled_30'], '/admin/bookings?status=cancelled', ''],
        ['Clients', $stats['clients'], '/admin/clients', ''],
    ] as [$label, $value, $href, $tone]): ?>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e($href) ?>" class="stat-card<?= $tone && $value ? ' stat-card--' . $tone : '' ?>">
            <span class="stat-card__value"><?= (int) $value ?></span>
            <span class="stat-card__label"><?= e($label) ?></span>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <section class="panel">
            <div class="panel__head"><h2 class="panel__title">Needs your attention</h2><a href="/admin/bookings?status=pending" class="small">All pending</a></div>
            <?php if (!$needsAction): ?>
                <p class="text-muted mb-0 p-3">All caught up — no requests waiting.</p>
            <?php else: ?>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Requested time</th><th scope="col">Client</th><th scope="col">Service</th><th scope="col">Status</th></tr></thead>
                <tbody>
                <?php foreach ($needsAction as $b): ?>
                    <tr class="row-link" data-href="/admin/bookings/<?= (int) $b['id'] ?>">
                        <td><a href="/admin/bookings/<?= (int) $b['id'] ?>"><?= e(format_datetime($b['starts_at'])) ?></a></td>
                        <td><?= e($b['first_name'] . ' ' . $b['last_name']) ?></td>
                        <td><?= e($b['service_name']) ?><br><span class="small text-muted"><?= e(location_type_label($b['location_type'])) ?></span></td>
                        <td><?= status_badge($b['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php endif; ?>
        </section>

        <section class="panel mt-4">
            <div class="panel__head"><h2 class="panel__title">Next 7 days</h2><a href="/admin/calendar" class="small">Calendar</a></div>
            <?php if (!$todayList): ?>
                <p class="text-muted mb-0 p-3">No confirmed sessions in the next week.</p>
            <?php else: ?>
            <ul class="agenda list-unstyled mb-0">
                <?php foreach ($todayList as $b): ?>
                <li><a href="/admin/bookings/<?= (int) $b['id'] ?>" class="agenda__item">
                    <span class="agenda__time"><strong><?= e(date('D j', strtotime($b['starts_at']))) ?></strong><?= e(format_time($b['starts_at'])) ?></span>
                    <span class="agenda__body"><strong><?= e($b['first_name'] . ' ' . $b['last_name']) ?></strong> · <?= e($b['service_name']) ?><br>
                    <span class="small text-muted"><?= e(location_type_label($b['location_type'])) ?><?= $b['location_name'] ? ' — ' . e($b['location_name']) : ($b['city'] ? ' — ' . e($b['city']) : '') ?> · <?= (int) $b['participants'] ?> participant<?= (int) $b['participants'] === 1 ? '' : 's' ?></span></span>
                </a></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-xl-5">
        <section class="panel">
            <div class="panel__head"><h2 class="panel__title">This month (estimated)</h2></div>
            <div class="p-3">
                <p class="display-6 mb-1"><?= e(money($stats['est_month'])) ?></p>
                <p class="small text-muted mb-0">Sum of estimated prices and travel fees for confirmed and completed sessions this month. Payments are not processed online yet; quotes count as $0.</p>
            </div>
        </section>

        <section class="panel mt-4">
            <div class="panel__head"><h2 class="panel__title">Popular services (90 days)</h2></div>
            <?php if (!$popular): ?><p class="text-muted p-3 mb-0">No sessions yet.</p><?php else: $max = max(array_column($popular, 'n')); ?>
            <ul class="bar-list list-unstyled p-3 mb-0">
                <?php foreach ($popular as $p): ?>
                    <li><span class="bar-list__label"><?= e($p['service_name']) ?></span><span class="bar-list__bar"><span style="width: <?= round($p['n'] / $max * 100) ?>%"></span></span><span class="bar-list__n"><?= (int) $p['n'] ?></span></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>

        <?php if ($events): ?>
        <section class="panel mt-4">
            <div class="panel__head"><h2 class="panel__title">Upcoming events</h2><a href="/admin/events" class="small">All events</a></div>
            <ul class="list-unstyled mb-0">
            <?php foreach ($events as $ev): ?>
                <li class="px-3 py-2 border-top d-flex justify-content-between align-items-center">
                    <span><a href="/admin/events/<?= (int) $ev['id'] ?>/registrations"><?= e($ev['title']) ?></a><br><span class="small text-muted"><?= e(format_datetime($ev['starts_at'])) ?></span></span>
                    <span class="badge text-bg-light border"><?= (int) $ev['taken'] ?>/<?= (int) $ev['capacity'] ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>

        <section class="panel mt-4">
            <div class="panel__head"><h2 class="panel__title">New inquiries</h2><a href="/admin/inquiries" class="small">All inquiries</a></div>
            <?php if (!$inquiries): ?><p class="text-muted p-3 mb-0">No new messages.</p><?php else: ?>
            <ul class="list-unstyled mb-0">
                <?php foreach ($inquiries as $q): ?><li class="px-3 py-2 border-top"><a href="/admin/inquiries/<?= (int) $q['id'] ?>"><?= e($q['subject']) ?></a><br><span class="small text-muted"><?= e($q['name']) ?> · <?= e(format_datetime($q['created_at'])) ?></span></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php else: ?>
<section class="panel">
    <div class="panel__head"><h2 class="panel__title">New inquiries</h2></div>
    <?php if (!$inquiries): ?><p class="text-muted p-3 mb-0">No new messages.</p><?php else: ?>
    <ul class="list-unstyled mb-0"><?php foreach ($inquiries as $q): ?><li class="px-3 py-2 border-top"><a href="/admin/inquiries/<?= (int) $q['id'] ?>"><?= e($q['subject']) ?></a> <span class="small text-muted">— <?= e($q['name']) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
</section>
<?php endif; ?>
