<div class="admin-page-head">
    <div><h1 class="admin-h1">Clients</h1><p class="text-muted mb-0"><?= (int) $total ?> clients</p></div>
    <a href="/admin/clients/export?<?= e(http_build_query($_GET)) ?>" class="btn btn-outline-secondary"><?= icon('download') ?> Export CSV</a>
</div>
<form class="filter-bar" method="get" role="search">
    <div class="filter-bar__search"><label class="visually-hidden" for="cq">Search clients</label><?= icon('search') ?><input class="form-control" type="search" id="cq" name="q" value="<?= e($q) ?>" placeholder="Name, email or phone"></div>
    <label class="visually-hidden" for="cf">Filter</label>
    <select class="form-select" id="cf" name="filter" data-autosubmit>
        <option value="">All clients</option>
        <option value="upcoming"<?= $filter === 'upcoming' ? ' selected' : '' ?>>With upcoming sessions</option>
        <option value="new"<?= $filter === 'new' ? ' selected' : '' ?>>New (30 days)</option>
        <option value="consent"<?= $filter === 'consent' ? ' selected' : '' ?>>Marketing consent</option>
    </select>
    <label class="visually-hidden" for="csort">Sort</label>
    <select class="form-select" id="csort" name="sort" data-autosubmit>
        <option value="">Recent activity</option>
        <option value="name"<?= ($_GET['sort'] ?? '') === 'name' ? ' selected' : '' ?>>Name</option>
        <option value="created"<?= ($_GET['sort'] ?? '') === 'created' ? ' selected' : '' ?>>Newest</option>
    </select>
    <button class="btn btn-outline-secondary">Search</button>
</form>
<div class="panel">
<?php if (!$rows): ?><div class="empty-admin"><?= icon('users') ?><p>No clients yet. Clients are created automatically from booking requests and event registrations.</p></div><?php else: ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0 admin-table">
        <thead><tr><th scope="col">Name</th><th scope="col">Contact</th><th scope="col">Bookings</th><th scope="col">Upcoming</th><th scope="col">Last booking</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $c): ?>
            <tr class="row-link" data-href="/admin/clients/<?= (int) $c['id'] ?>">
                <td><a class="fw-medium" href="/admin/clients/<?= (int) $c['id'] ?>"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></a></td>
                <td><?= e($c['email']) ?><br><span class="small text-muted"><?= e((string) $c['phone']) ?></span></td>
                <td><?= (int) $c['total_bookings'] ?><?= (int) $c['registrations'] ? ' <span class="small text-muted">+ ' . (int) $c['registrations'] . ' event</span>' : '' ?></td>
                <td><?= (int) $c['upcoming'] ? '<span class="badge text-bg-success">' . (int) $c['upcoming'] . '</span>' : '<span class="text-muted">—</span>' ?></td>
                <td class="small"><?= $c['last_booking_at'] ? e(format_date($c['last_booking_at'], 'M j, Y')) : '<span class="text-muted">—</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</div>
<div class="d-flex justify-content-end mt-3"><?= $pager->links() ?></div>
