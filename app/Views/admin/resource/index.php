<?php
/** @var array $def @var array $rows */
$fmt = static function (string $col, $value, array $row) use ($def, $lookups) {
    $field = $def['fields'][$col] ?? ['type' => 'text'];
    if ($value === null || $value === '') {
        return '<span class="text-muted">—</span>';
    }
    if (isset($lookups[$col])) {
        return e($lookups[$col][(string) $value] ?? $value);
    }
    return match (true) {
        $col === 'status' => status_badge((string) $value),
        $field['type'] === 'checkbox' || str_starts_with($col, 'is_') || $col === 'show_on_home' => (int) $value ? '<span class="badge text-bg-success-subtle text-success-emphasis">Yes</span>' : '<span class="badge text-bg-light text-muted border">No</span>',
        $field['type'] === 'money' => e(money((int) $value)),
        $field['type'] === 'datetime' => e(format_datetime((string) $value)),
        $col === 'duration_minutes' => e(duration_label((int) $value)),
        $col === 'slug' => '<code>/' . e($value) . '</code>',
        default => e(str_limit((string) $value, 90)),
    };
};
$first = array_key_first($def['list']);
?>
<div class="admin-page-head">
    <div>
        <h1 class="admin-h1"><?= e($def['title']) ?></h1>
        <p class="text-muted mb-0"><?= (int) $total ?> <?= $total === 1 ? e($def['singular']) : 'records' ?></p>
    </div>
    <?php if (empty($def['no_create'])): ?><a href="/admin/<?= e($key) ?>/create" class="btn btn-primary"><?= icon('plus') ?> Add <?= e($def['singular']) ?></a><?php endif; ?>
</div>
<?php if (!empty($def['help'])): ?><div class="help-note mb-3"><?= icon('info') ?> <?= e($def['help']) ?></div><?php endif; ?>

<form class="filter-bar" method="get" role="search">
    <?php if (!empty($def['search'])): ?>
    <div class="filter-bar__search">
        <label class="visually-hidden" for="q">Search</label>
        <?= icon('search') ?><input class="form-control" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Search…">
    </div>
    <?php endif; ?>
    <?php foreach ($def['filters'] ?? [] as $col => $f): ?>
        <label class="visually-hidden" for="f-<?= e($col) ?>"><?= e($f['label']) ?></label>
        <select class="form-select" id="f-<?= e($col) ?>" name="<?= e($col) ?>" data-autosubmit>
            <option value=""><?= e($f['label']) ?>: all</option>
            <?php foreach ($filterOptions[$col] as $v => $label): ?><option value="<?= e($v) ?>"<?= ($activeFilters[$col] ?? null) === (string) $v ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
    <?php endforeach; ?>
    <button class="btn btn-outline-secondary">Apply</button>
    <?php if ($q !== '' || $activeFilters): ?><a href="/admin/<?= e($key) ?>" class="btn btn-link">Clear</a><?php endif; ?>
</form>

<div class="panel">
    <?php if (!$rows): ?>
        <div class="empty-admin"><?= icon('inbox') ?><p>No <?= e(strtolower($def['title'])) ?> found.</p></div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table">
            <thead><tr>
                <?php foreach ($def['list'] as $col => $label):
                    $isSorted = $sort === $col;
                    $nextDir = $isSorted && $dir === 'asc' ? 'desc' : 'asc';
                    $qs = http_build_query(array_merge($_GET, ['sort' => $col, 'dir' => $nextDir, 'page' => 1])); ?>
                    <th scope="col"<?= $isSorted ? ' aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>><a href="?<?= e($qs) ?>" class="sort-link"><?= e($label) ?><?= $isSorted ? ($dir === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                <?php endforeach; ?>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($def['list'] as $col => $label): ?>
                        <td><?php if ($col === $first): ?><a href="/admin/<?= e($key) ?>/<?= (int) $row['id'] ?>/edit" class="fw-medium"><?= $fmt($col, $row[$col] ?? null, $row) ?></a><?php if ((int) ($row['is_placeholder'] ?? 0)): ?> <span class="placeholder-badge">Placeholder</span><?php endif; ?><?php else: ?><?= $fmt($col, $row[$col] ?? null, $row) ?><?php endif; ?></td>
                    <?php endforeach; ?>
                    <td class="text-end text-nowrap">
                        <?php foreach ($def['row_actions'] ?? [] as $a): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= e(str_replace('{id}', (string) $row['id'], $a['url'])) ?>"><?= e($a['label']) ?></a>
                        <?php endforeach; ?>
                        <?php if (!empty($def['toggle'])): ?>
                            <form method="post" action="/admin/<?= e($key) ?>/<?= (int) $row['id'] ?>/toggle" class="d-inline"><?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-secondary"><?= (int) $row[$def['toggle']] ? 'Hide' : 'Show' ?><span class="visually-hidden"> record <?= (int) $row['id'] ?></span></button>
                            </form>
                        <?php endif; ?>
                        <a class="btn btn-sm btn-outline-primary" href="/admin/<?= e($key) ?>/<?= (int) $row['id'] ?>/edit" aria-label="Edit"><?= icon('pencil') ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<div class="d-flex justify-content-end mt-3"><?= $pager->links() ?></div>
