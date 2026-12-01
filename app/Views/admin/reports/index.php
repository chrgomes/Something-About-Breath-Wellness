<?php
$bar = static function (array $rows, string $labelKey, callable $label) {
    if (!$rows) { return '<p class="text-muted p-3 mb-0">No data for this period.</p>'; }
    $max = max(array_map(static fn ($r) => (int) $r['n'], $rows)) ?: 1;
    $html = '<ul class="bar-list list-unstyled p-3 mb-0">';
    foreach ($rows as $r) {
        $html .= '<li><span class="bar-list__label">' . e($label($r[$labelKey])) . '</span><span class="bar-list__bar"><span style="width:' . round($r['n'] / $max * 100) . '%"></span></span><span class="bar-list__n">' . (int) $r['n'] . '</span></li>';
    }
    return $html . '</ul>';
};
$days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
?>
<div class="admin-page-head">
    <div><h1 class="admin-h1">Reports</h1><p class="text-muted mb-0">Bookings are counted by session date. Values are estimates from service prices (payments are not processed online).</p></div>
    <a href="/admin/reports/export?<?= e(http_build_query(['from' => $from, 'to' => $to])) ?>" class="btn btn-outline-secondary"><?= icon('download') ?> Export CSV</a>
</div>
<form class="filter-bar" method="get">
    <div class="d-flex align-items-center gap-1"><label class="small text-muted" for="rf">From</label><input type="date" class="form-control" id="rf" name="from" value="<?= e($from) ?>"></div>
    <div class="d-flex align-items-center gap-1"><label class="small text-muted" for="rt">To</label><input type="date" class="form-control" id="rt" name="to" value="<?= e($to) ?>"></div>
    <button class="btn btn-outline-secondary">Update</button>
</form>
<div class="row g-3 mb-4">
    <?php $kept = array_sum(array_map(static fn ($r) => (int) $r['kept'], $byService)); $est = array_sum(array_map(static fn ($r) => (int) $r['est'], $byService)); $all = array_sum(array_map(static fn ($r) => (int) $r['n'], $byService)); ?>
    <div class="col-6 col-lg-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= (int) $all ?></span><span class="stat-card__label">Booking requests</span></div></div>
    <div class="col-6 col-lg-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= (int) $kept ?></span><span class="stat-card__label">Confirmed / completed</span></div></div>
    <div class="col-6 col-lg-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= e(money($est)) ?></span><span class="stat-card__label">Estimated value</span></div></div>
    <div class="col-6 col-lg-3"><div class="stat-card stat-card--static"><span class="stat-card__value"><?= (int) $newClients ?> <small class="fs-6 text-muted">/ <?= (int) $repeatClients ?> repeat</small></span><span class="stat-card__label">New clients</span></div></div>
</div>
<div class="row g-4">
    <div class="col-xl-6"><section class="panel h-100"><div class="panel__head"><h2 class="panel__title">By month</h2></div>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th scope="col">Month</th><th scope="col">Requests</th><th scope="col">Kept</th><th scope="col">Cancelled/declined</th><th scope="col">Est. value</th></tr></thead><tbody>
        <?php foreach ($byMonth as $r): ?><tr><td><?= e(date('M Y', strtotime($r['m'] . '-01'))) ?></td><td><?= (int) $r['n'] ?></td><td><?= (int) $r['kept'] ?></td><td><?= (int) $r['lost'] ?></td><td><?= e(money((int) $r['est'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$byMonth): ?><tr><td colspan="5" class="text-muted">No bookings in this period.</td></tr><?php endif; ?>
        </tbody></table></div></section></div>
    <div class="col-xl-6"><section class="panel h-100"><div class="panel__head"><h2 class="panel__title">By status</h2></div><?= $bar($byStatus, 'status', 'booking_status_label') ?></section></div>
    <div class="col-xl-6"><section class="panel h-100"><div class="panel__head"><h2 class="panel__title">Popular services</h2></div>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th scope="col">Service</th><th scope="col">Requests</th><th scope="col">Kept</th><th scope="col">Est. value</th></tr></thead><tbody>
        <?php foreach ($byService as $r): ?><tr><td><?= e($r['service_name']) ?></td><td><?= (int) $r['n'] ?></td><td><?= (int) $r['kept'] ?></td><td><?= e(money((int) $r['est'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div></section></div>
    <div class="col-xl-3"><section class="panel h-100"><div class="panel__head"><h2 class="panel__title">Format</h2></div><?= $bar($byLocation, 'location_type', 'location_type_label') ?></section></div>
    <div class="col-xl-3"><section class="panel h-100"><div class="panel__head"><h2 class="panel__title">Busiest days</h2></div><?= $bar($byWeekday, 'd', static fn ($d) => $days[(int) $d]) ?></section></div>
    <div class="col-xl-6"><section class="panel h-100"><div class="panel__head"><h2 class="panel__title">Events</h2></div>
        <ul class="list-unstyled mb-0"><?php foreach ($events as $ev): ?><li class="px-3 py-2 border-top d-flex justify-content-between"><span><?= e($ev['title']) ?> <span class="small text-muted">· <?= e(format_date($ev['starts_at'], 'j M')) ?></span></span><span><?= (int) $ev['taken'] ?>/<?= (int) $ev['capacity'] ?></span></li><?php endforeach; ?>
        <?php if (!$events): ?><li class="px-3 py-2 text-muted">No events in this period.</li><?php endif; ?></ul></section></div>
    <div class="col-xl-6"><section class="panel h-100"><div class="panel__head"><h2 class="panel__title">Inquiries by type</h2></div><?= $bar($inquiries, 'inquiry_type', static fn ($t) => App\Controllers\ContactController::TYPES[$t] ?? $t) ?></section></div>
</div>
