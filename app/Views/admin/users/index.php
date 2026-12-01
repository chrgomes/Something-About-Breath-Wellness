<div class="admin-page-head">
    <div><h1 class="admin-h1">Admin users</h1><p class="text-muted mb-0"><strong>Owner</strong>: everything. <strong>Admin</strong>: bookings, clients, services, availability, events, reports and content. <strong>Editor</strong>: website content, testimonials, FAQs, journal, media and inquiries.</p></div>
    <a href="/admin/users/create" class="btn btn-primary"><?= icon('plus') ?> Add user</a>
</div>
<div class="panel"><div class="table-responsive"><table class="table align-middle mb-0 admin-table">
    <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Last sign-in</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $u): ?>
        <tr><td class="fw-medium"><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e(ucfirst($u['role'])) ?></td>
        <td><?= (int) $u['is_active'] ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Disabled</span>' ?></td>
        <td class="small"><?= $u['last_login_at'] ? e(format_datetime($u['last_login_at'])) : 'Never' ?></td>
        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="/admin/users/<?= (int) $u['id'] ?>/edit">Edit</a></td></tr>
    <?php endforeach; ?></tbody>
</table></div></div>
