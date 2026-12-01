<div class="admin-page-head"><div><a href="/admin/email-templates" class="back-link"><?= icon('arrow-left') ?> Email templates</a><h1 class="admin-h1">Notification log</h1></div></div>
<ul class="nav nav-pills status-tabs mb-3"><?php foreach (['' => 'All', 'sent' => 'Sent', 'failed' => 'Failed', 'logged' => 'Logged (not sent)', 'skipped' => 'Skipped'] as $k => $l): ?><li class="nav-item"><a class="nav-link<?= $status === $k ? ' active' : '' ?>" href="?status=<?= e($k) ?>"><?= $l ?></a></li><?php endforeach; ?></ul>
<div class="panel"><div class="table-responsive"><table class="table table-sm align-middle mb-0 admin-table">
    <thead><tr><th scope="col">When</th><th scope="col">To</th><th scope="col">Subject</th><th scope="col">Status</th><th scope="col">Related</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
        <tr><td class="small text-nowrap"><?= e(format_datetime($r['created_at'])) ?></td><td class="small"><?= e($r['recipient_email']) ?></td><td class="small"><?= e($r['subject']) ?><?php if ($r['error']): ?><br><span class="text-danger"><?= e($r['error']) ?></span><?php endif; ?></td><td><?= status_badge($r['status']) ?></td>
        <td class="small"><?php if ($r['related_type'] === 'booking'): ?><a href="/admin/bookings/<?= (int) $r['related_id'] ?>">Booking</a><?php elseif ($r['related_type'] === 'inquiry'): ?><a href="/admin/inquiries/<?= (int) $r['related_id'] ?>">Inquiry</a><?php elseif ($r['related_type'] === 'event'): ?><a href="/admin/events/<?= (int) $r['related_id'] ?>/registrations">Event</a><?php else: ?><?= e((string) $r['related_type']) ?><?php endif; ?></td></tr>
    <?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="5" class="text-muted p-3">Nothing logged yet.</td></tr><?php endif; ?></tbody>
</table></div></div>
<div class="d-flex justify-content-end mt-3"><?= $pager->links() ?></div>
