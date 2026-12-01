<div class="admin-page-head">
    <div><h1 class="admin-h1">Email templates</h1><p class="text-muted mb-0">Wording of every automatic email. They are sent in your branded layout.</p></div>
    <a href="/admin/notification-log" class="btn btn-outline-secondary"><?= icon('list') ?> Notification log</a>
</div>
<div class="panel"><div class="table-responsive"><table class="table table-hover align-middle mb-0 admin-table">
    <thead><tr><th scope="col">Template</th><th scope="col">Sent to</th><th scope="col">Subject</th><th scope="col">Active</th></tr></thead>
    <tbody><?php foreach ($rows as $t): ?>
        <tr class="row-link" data-href="/admin/email-templates/<?= (int) $t['id'] ?>">
            <td><a class="fw-medium" href="/admin/email-templates/<?= (int) $t['id'] ?>"><?= e($t['name']) ?></a></td>
            <td><?= $t['recipient'] === 'client' ? 'Client' : 'You (admin)' ?></td>
            <td class="small"><?= e($t['subject']) ?></td>
            <td><?= (int) $t['is_active'] ? '<span class="badge text-bg-success">On</span>' : '<span class="badge text-bg-secondary">Off</span>' ?></td>
        </tr>
    <?php endforeach; ?></tbody>
</table></div></div>
