<div class="admin-page-head">
    <div>
        <a href="/admin/inquiries" class="back-link"><?= icon('arrow-left') ?> Inquiries</a>
        <h1 class="admin-h1"><?= e($inq['subject']) ?></h1>
        <p class="text-muted mb-0"><?= e($types[$inq['inquiry_type']] ?? '') ?> · <?= e(format_datetime($inq['created_at'])) ?> · <?= status_badge($inq['status']) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach (['responded' => 'Mark responded', 'read' => 'Mark unresolved', 'archived' => 'Archive'] as $k => $l): if ($inq['status'] === $k) continue; ?>
            <form method="post" action="/admin/inquiries/<?= (int) $inq['id'] ?>/status"><?= csrf_field() ?><input type="hidden" name="status" value="<?= $k ?>"><button class="btn btn-outline-secondary btn-sm"><?= $l ?></button></form>
        <?php endforeach; ?>
        <form method="post" action="/admin/inquiries/<?= (int) $inq['id'] ?>/delete" data-confirm="Delete this inquiry permanently?"><?= csrf_field() ?><button class="btn btn-outline-danger btn-sm"><?= icon('trash') ?> Delete</button></form>
    </div>
</div>
<div class="row g-4">
    <div class="col-xl-8">
        <section class="panel mb-4"><div class="panel__body">
            <blockquote class="client-msg mb-0"><?= nl2br(e($inq['message'])) ?></blockquote>
        </div></section>
        <?php if ($inq['reply_message']): ?>
        <section class="panel mb-4"><div class="panel__head"><h2 class="panel__title">Your replies</h2></div><div class="panel__body"><p class="mb-0 small" style="white-space:pre-line"><?= e($inq['reply_message']) ?></p></div></section>
        <?php endif; ?>
        <section class="panel">
            <div class="panel__head"><h2 class="panel__title">Reply by email</h2></div>
            <form method="post" action="/admin/inquiries/<?= (int) $inq['id'] ?>/reply" class="panel__body">
                <?= csrf_field() ?>
                <label class="visually-hidden" for="reply">Reply</label>
                <textarea class="form-control mb-2" id="reply" name="message" rows="7" required placeholder="Write your reply. It is sent using the “Reply to a contact inquiry” template."></textarea>
                <button class="btn btn-primary">Send reply</button>
                <a href="mailto:<?= e($inq['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $inq['subject'])) ?>" class="btn btn-link">Or reply from your email app</a>
            </form>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel"><div class="panel__head"><h2 class="panel__title">From</h2></div><div class="panel__body">
            <p class="fw-medium mb-1"><?= e($inq['name']) ?></p>
            <p class="mb-1"><a href="mailto:<?= e($inq['email']) ?>"><?= e($inq['email']) ?></a></p>
            <?php if ($inq['phone']): ?><p class="mb-1"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $inq['phone'])) ?>"><?= e($inq['phone']) ?></a></p><?php endif; ?>
            <p class="small text-muted mb-0">Consent to contact given <?= e(format_datetime($inq['consent_at'])) ?></p>
            <?php if ($client): ?><a href="/admin/clients/<?= (int) $client['id'] ?>" class="btn btn-sm btn-outline-secondary mt-3">Client profile</a><?php endif; ?>
        </div></section>
    </div>
</div>
