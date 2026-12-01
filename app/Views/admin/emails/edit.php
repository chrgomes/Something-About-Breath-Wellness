<div class="admin-page-head">
    <div>
        <a href="/admin/email-templates" class="back-link"><?= icon('arrow-left') ?> Email templates</a>
        <h1 class="admin-h1"><?= e($tpl['name']) ?></h1>
        <p class="text-muted mb-0">Sent to <?= $tpl['recipient'] === 'client' ? 'the client' : 'you (notification address in Settings → Notifications)' ?> · key <code><?= e($tpl['template_key']) ?></code></p>
    </div>
    <form method="post" action="/admin/email-templates/<?= (int) $tpl['id'] ?>/test"><?= csrf_field() ?><button class="btn btn-outline-secondary"><?= icon('mail') ?> Send test to me</button></form>
</div>
<div class="row g-4">
    <div class="col-xl-8">
        <form method="post" action="/admin/email-templates/<?= (int) $tpl['id'] ?>" class="panel" novalidate data-dirty-check>
            <?= csrf_field() ?>
            <div class="panel__body">
                <div class="mb-3"><label class="form-label" for="ts">Subject</label><input class="form-control<?= invalid('subject') ?>" id="ts" name="subject" value="<?= e($tpl['subject']) ?>" maxlength="190"><?= field_error('subject') ?></div>
                <div class="mb-3"><label class="form-label" for="tb">Message</label><textarea class="form-control font-monospace<?= invalid('body') ?>" id="tb" name="body" rows="16"><?= e($tpl['body']) ?></textarea><?= field_error('body') ?>
                    <div class="form-text">Plain text. Blank lines start new paragraphs. <code>{{booking_details}}</code> inserts a neat table of the booking.</div></div>
                <div class="mb-3"><label class="form-label" for="tc">Button label (optional)</label><input class="form-control" id="tc" name="cta_label" value="<?= e((string) $tpl['cta_label']) ?>" maxlength="80"><div class="form-text">Shown when the email has a link to act on (e.g. manage booking).</div></div>
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="ta" name="is_active" value="1"<?= (int) $tpl['is_active'] ? ' checked' : '' ?>><label class="form-check-label" for="ta">Send this email</label></div>
            </div>
            <div class="panel__foot"><button class="btn btn-primary">Save template</button></div>
        </form>
    </div>
    <div class="col-xl-4">
        <section class="panel"><div class="panel__head"><h2 class="panel__title">Placeholders</h2></div><div class="panel__body">
            <p class="small text-muted">Click to copy. Not every placeholder applies to every email.</p>
            <div class="d-flex flex-wrap gap-1"><?php foreach ($placeholders as $p): ?><button type="button" class="btn btn-sm btn-light border font-monospace" data-copy="{{<?= e($p) ?>}}">{{<?= e($p) ?>}}</button><?php endforeach; ?></div>
        </div></section>
    </div>
</div>
