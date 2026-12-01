<div class="admin-page-head"><div><h1 class="admin-h1">Contact inquiries</h1><p class="text-muted mb-0"><?= (int) $total ?> matching</p></div></div>
<ul class="nav nav-pills status-tabs mb-3">
    <?php foreach (['open' => 'Open', 'new' => 'New', 'responded' => 'Responded', 'archived' => 'Archived', 'all' => 'All'] as $k => $l): ?>
        <li class="nav-item"><a class="nav-link<?= $status === $k ? ' active' : '' ?>" href="?<?= e(http_build_query(['status' => $k, 'type' => $type, 'q' => $q])) ?>"><?= $l ?></a></li>
    <?php endforeach; ?>
</ul>
<form class="filter-bar" method="get" role="search">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <div class="filter-bar__search"><label class="visually-hidden" for="iq">Search</label><?= icon('search') ?><input class="form-control" type="search" id="iq" name="q" value="<?= e($q) ?>" placeholder="Name, email or text"></div>
    <label class="visually-hidden" for="it">Type</label>
    <select class="form-select" id="it" name="type" data-autosubmit><option value="">All types</option><?php foreach ($types as $k => $l): ?><option value="<?= e($k) ?>"<?= $type === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <button class="btn btn-outline-secondary">Search</button>
</form>
<div class="panel">
<?php if (!$rows): ?><div class="empty-admin"><?= icon('inbox') ?><p>No inquiries here.</p></div><?php else: ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0 admin-table">
        <thead><tr><th scope="col">Received</th><th scope="col">From</th><th scope="col">Subject</th><th scope="col">Type</th><th scope="col">Status</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr class="row-link<?= $r['status'] === 'new' ? ' fw-semibold' : '' ?>" data-href="/admin/inquiries/<?= (int) $r['id'] ?>">
                <td class="small text-nowrap"><?= e(format_datetime($r['created_at'])) ?></td>
                <td><?= e($r['name']) ?><br><span class="small text-muted"><?= e($r['email']) ?></span></td>
                <td><a href="/admin/inquiries/<?= (int) $r['id'] ?>"><?= e($r['subject']) ?></a></td>
                <td class="small"><?= e($types[$r['inquiry_type']] ?? $r['inquiry_type']) ?></td>
                <td><?= status_badge($r['status']) ?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
<?php endif; ?>
</div>
<div class="d-flex justify-content-end mt-3"><?= $pager->links() ?></div>
