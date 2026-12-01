<?php
/** @var array $def @var array $row @var ?int $id @var array $sections */
?>
<div class="admin-page-head">
    <div>
        <a href="/admin/<?= e($key) ?>" class="back-link"><?= icon('arrow-left') ?> <?= e($def['title']) ?></a>
        <h1 class="admin-h1"><?= $id ? e($row[array_key_first($def['fields'])] ?? 'Edit') : 'New ' . e($def['singular']) ?></h1>
    </div>
    <div class="d-flex gap-2">
        <?php if ($publicUrl): ?><a href="<?= e($publicUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary"><?= icon('external') ?> View</a><?php endif; ?>
        <?php if ($key === 'events' && $id): ?><a href="/admin/events/<?= (int) $id ?>/registrations" class="btn btn-outline-secondary"><?= icon('users') ?> Registrations</a><?php endif; ?>
    </div>
</div>

<form method="post" action="/admin/<?= e($key) . ($id ? '/' . (int) $id : '') ?>" class="admin-form" novalidate data-dirty-check>
    <?= csrf_field() ?>
    <?php foreach ($sections as $section => $fields): ?>
    <section class="panel mb-4">
        <?php if ($section): ?><div class="panel__head"><h2 class="panel__title"><?= e($section) ?></h2></div><?php endif; ?>
        <div class="panel__body"><div class="row g-3">
            <?php foreach ($fields as $name => $f): ?>
                <div class="<?= e($f['width'] ?? 'col-12') ?>">
                    <?= App\Core\View::partial('admin/partials/field', ['name' => $name, 'f' => $f, 'value' => $row[$name] ?? null, 'options' => $options[$name] ?? [], 'locationChoices' => $locationChoices ?? [], 'locationSelected' => $locationSelected ?? []]) ?>
                </div>
            <?php endforeach; ?>
        </div></div>
    </section>
    <?php endforeach; ?>
    <div class="form-actions">
        <button class="btn btn-primary btn-lg">Save <?= e($def['singular']) ?></button>
        <a href="/admin/<?= e($key) ?>" class="btn btn-link">Cancel</a>
    </div>
</form>

<?php if ($id && empty($def['no_delete']) && !in_array($row['slug'] ?? null, $def['protected_slugs'] ?? [], true)): ?>
<form method="post" action="/admin/<?= e($key) ?>/<?= (int) $id ?>/delete" class="mt-4 danger-zone" data-confirm="Delete this <?= e($def['singular']) ?> permanently? This cannot be undone.">
    <?= csrf_field() ?>
    <button class="btn btn-outline-danger btn-sm"><?= icon('trash') ?> Delete <?= e($def['singular']) ?></button>
    <?php if (!empty($def['toggle'])): ?><span class="small text-muted ms-2">Tip: hiding keeps history; deleting removes it.</span><?php endif; ?>
</form>
<?php endif; ?>
