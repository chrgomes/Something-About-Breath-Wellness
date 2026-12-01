<div class="admin-page-head">
    <div><h1 class="admin-h1">Bookings</h1><p class="text-muted mb-0"><?= (int) $total ?> matching</p></div>
    <div class="d-flex gap-2">
        <a href="/admin/bookings/export?<?= e(http_build_query($_GET)) ?>" class="btn btn-outline-secondary"><?= icon('download') ?> Export CSV</a>
        <a href="/admin/calendar" class="btn btn-primary"><?= icon('calendar') ?> Calendar</a>
    </div>
</div>

<ul class="nav nav-pills status-tabs mb-3">
    <?php foreach (['' => 'All', 'active' => 'Active', 'pending' => 'Pending', 'reschedule_requested' => 'Reschedule', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'declined' => 'Declined'] as $k => $label): ?>
        <li class="nav-item"><a class="nav-link<?= $filters['status'] === $k ? ' active' : '' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['status' => $k, 'page' => 1]))) ?>"<?= $filters['status'] === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
    <?php endforeach; ?>
</ul>

<form class="filter-bar" method="get" role="search">
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <div class="filter-bar__search"><label class="visually-hidden" for="bq">Search</label><?= icon('search') ?><input class="form-control" type="search" id="bq" name="q" value="<?= e($filters['q']) ?>" placeholder="Reference, client name or email"></div>
    <label class="visually-hidden" for="bs">Service</label>
    <select class="form-select" id="bs" name="service_id"><option value="">All services</option><?php foreach ($services as $s): ?><option value="<?= (int) $s['id'] ?>"<?= $filters['service_id'] === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
    <label class="visually-hidden" for="blt">Location type</label>
    <select class="form-select" id="blt" name="location_type"><option value="">All formats</option><?php foreach (['in_home', 'studio', 'outdoor'] as $t): ?><option value="<?= $t ?>"<?= $filters['location_type'] === $t ? ' selected' : '' ?>><?= e(location_type_label($t)) ?></option><?php endforeach; ?></select>
    <label class="visually-hidden" for="bl">Location</label>
    <select class="form-select" id="bl" name="location_id"><option value="">All locations</option><?php foreach ($locations as $l): ?><option value="<?= (int) $l['id'] ?>"<?= $filters['location_id'] === (int) $l['id'] ? ' selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?></select>
    <div class="d-flex align-items-center gap-1"><label class="small text-muted" for="bfrom">From</label><input class="form-control" type="date" id="bfrom" name="from" value="<?= e($filters['from']) ?>"></div>
    <div class="d-flex align-items-center gap-1"><label class="small text-muted" for="bto">To</label><input class="form-control" type="date" id="bto" name="to" value="<?= e($filters['to']) ?>"></div>
    <button class="btn btn-outline-secondary">Filter</button>
    <a href="/admin/bookings" class="btn btn-link">Reset</a>
</form>

<div class="panel">
<?php if (!$rows): ?>
    <div class="empty-admin"><?= icon('calendar') ?><p>No bookings match these filters.</p></div>
<?php else: ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0 admin-table">
        <thead><tr><th scope="col">When</th><th scope="col">Client</th><th scope="col">Service</th><th scope="col">Where</th><th scope="col">Status</th><th scope="col">Ref</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $b): ?>
            <tr class="row-link" data-href="/admin/bookings/<?= (int) $b['id'] ?>">
                <td class="text-nowrap"><a href="/admin/bookings/<?= (int) $b['id'] ?>" class="fw-medium"><?= e(format_date($b['starts_at'], 'D, M j, Y')) ?></a><br><span class="small text-muted"><?= e(format_time($b['starts_at']) . ' – ' . format_time($b['ends_at'])) ?></span></td>
                <td><?= e($b['first_name'] . ' ' . $b['last_name']) ?><br><span class="small text-muted"><?= e($b['email']) ?></span></td>
                <td><?= e($b['service_name']) ?><br><span class="small text-muted"><?= e(session_type_label($b['session_type'])) ?> · <?= (int) $b['participants'] ?> pax</span></td>
                <td><?= e(location_type_label($b['location_type'])) ?><br><span class="small text-muted"><?= e($b['location_type'] === 'in_home' ? (string) $b['city'] : (string) $b['location_name']) ?></span></td>
                <td><?= status_badge($b['status']) ?></td>
                <td><code><?= e($b['reference']) ?></code></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</div>
<div class="d-flex justify-content-end mt-3"><?= $pager->links() ?></div>
