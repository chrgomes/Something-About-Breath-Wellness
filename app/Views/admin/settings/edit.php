<?php
/** @var array $fields @var array $values */
$map = ['text' => 'text', 'textarea' => 'textarea', 'html' => 'html', 'email' => 'email', 'url' => 'url', 'tel' => 'text', 'number' => 'number', 'money' => 'money', 'bool' => 'checkbox', 'image' => 'image', 'select' => 'select', 'lines' => 'textarea'];
?>
<div class="admin-page-head">
    <div>
        <?php if ($isContent): ?><a href="/admin/content" class="back-link"><?= icon('arrow-left') ?> Website content</a><?php endif; ?>
        <h1 class="admin-h1"><?= e($meta['title']) ?></h1>
        <p class="text-muted mb-0"><?= e($meta['description']) ?></p>
    </div>
    <?php if ($isContent): ?><a href="<?= e(['home' => '/', 'about' => '/about', 'locations' => '/locations', 'policies' => '/book'][$group]) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary"><?= icon('external') ?> Preview page</a><?php endif; ?>
</div>
<ul class="nav nav-pills status-tabs mb-3">
    <?php foreach ($tabs as $k => $t): ?><li class="nav-item"><a class="nav-link<?= $k === $group ? ' active' : '' ?>" href="/admin/settings/<?= e($k) ?>"<?= $k === $group ? ' aria-current="page"' : '' ?>><?= e($t['title']) ?></a></li><?php endforeach; ?>
</ul>

<?php if ($mail): ?>
<section class="panel mb-4">
    <div class="panel__head"><h2 class="panel__title">Email delivery (from config/config.php)</h2></div>
    <div class="panel__body small">
        <p class="mb-1">Driver: <strong><?= e($mail['driver']) ?></strong><?= $mail['driver'] === 'smtp' ? ' · ' . e($mail['host']) . ':' . (int) $mail['port'] . ' · credentials ' . ($mail['user_set'] ? 'set' : '<strong class="text-danger">missing</strong>') : '' ?> · From: <?= e($mail['from']) ?></p>
        <?php if ($mail['driver'] !== 'smtp'): ?><p class="text-warning-emphasis mb-1">Emails are not being delivered (driver “<?= e($mail['driver']) ?>”). Set the SMTP details in config/config.php before launch.</p><?php endif; ?>
        <?php if ($recentFailures): ?><p class="text-danger mb-1"><?= (int) $recentFailures ?> email(s) failed in the last 7 days — see the <a href="/admin/notification-log">notification log</a>.</p><?php endif; ?>
        <p class="mb-0 text-muted">To send a test, open any <a href="/admin/email-templates">email template</a> and use “Send test”.</p>
    </div>
</section>
<?php endif; ?>

<form method="post" action="/admin/settings/<?= e($group) ?>" class="admin-form" novalidate data-dirty-check>
    <?= csrf_field() ?>
    <section class="panel mb-4"><div class="panel__body"><div class="row g-3">
        <?php foreach ($fields as $key => $f):
            $type = $map[$f['type']] ?? 'text';
            $field = ['label' => $f['label'], 'type' => $type, 'help' => $f['help'], 'options' => $f['options'] ?? null, 'rows' => $f['type'] === 'lines' ? 6 : 4];
            if ($f['type'] === 'lines' && !$f['help']) { $field['help'] = 'One per line: Title | Description'; }
            $value = $values[$key];
            if ($f['type'] === 'money' && $value !== '' && $value !== null) { $value = number_format((float) $value, 2, '.', ''); }
            $width = in_array($f['type'], ['text', 'email', 'url', 'tel', 'number', 'money', 'select'], true) ? 'col-md-6' : 'col-12';
        ?>
            <div class="<?= $width ?>">
                <?= App\Core\View::partial('admin/partials/field', ['name' => $key, 'f' => $field + ['_money_dollars' => true], 'value' => $f['type'] === 'money' ? $value : $value, 'options' => $f['options'] ?? []]) ?>
                <?php if (is_placeholder_text((string) $values[$key])): ?><span class="placeholder-badge mt-1">Contains placeholder text</span><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div></div></section>
    <div class="form-actions"><button class="btn btn-primary btn-lg">Save changes</button></div>
</form>
