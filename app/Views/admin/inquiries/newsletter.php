<div class="admin-page-head">
    <div><h1 class="admin-h1">Newsletter subscribers</h1><p class="text-muted mb-0"><?= (int) $active ?> subscribed · <?= (int) $total ?> total</p></div>
    <a href="/admin/newsletter/export" class="btn btn-outline-secondary"><?= icon('download') ?> Export subscribed (CSV)</a>
</div>
<div class="help-note mb-3"><?= icon('info') ?> Export the list to your email marketing tool. Only email people who have consented, identify yourself, and include a working unsubscribe link in every email (New Zealand’s Unsolicited Electronic Messages Act 2007) — the export includes a personal unsubscribe link for each subscriber.</div>
<div class="panel">
<?php if (!$rows): ?><div class="empty-admin"><?= icon('mail') ?><p>No subscribers yet.</p></div><?php else: ?>
    <div class="table-responsive"><table class="table align-middle mb-0 admin-table">
        <thead><tr><th scope="col">Email</th><th scope="col">Name</th><th scope="col">Status</th><th scope="col">Consent</th><th scope="col"><span class="visually-hidden">Remove</span></th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr><td><?= e($r['email']) ?></td><td><?= e((string) $r['first_name']) ?></td><td><?= status_badge($r['status']) ?></td><td class="small"><?= e(format_datetime($r['consent_at'])) ?></td>
            <td class="text-end"><form method="post" action="/admin/newsletter/<?= (int) $r['id'] ?>/delete" data-confirm="Remove this subscriber permanently?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Remove"><?= icon('trash') ?></button></form></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
<?php endif; ?>
</div>
<div class="d-flex justify-content-end mt-3"><?= $pager->links() ?></div>
