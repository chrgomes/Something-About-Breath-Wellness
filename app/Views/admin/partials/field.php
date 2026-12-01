<?php
/** Renders one admin form field. @var string $name @var array $f @var mixed $value @var array $options */
$id = 'fld-' . $name;
$help = $f['help'] ?? null;
$describedBy = trim(($help ? $id . '-help ' : '') . (isset(errors()[$name]) ? $name . '-error' : ''));
$aria = $describedBy ? ' aria-describedby="' . e($describedBy) . '"' : '';
$aria .= isset(errors()[$name]) ? ' aria-invalid="true"' : '';
$required = str_contains($f['rules'] ?? '', 'required');
$ro = !empty($f['readonly']) ? ' readonly' : '';
$type = $f['type'];
$label = '<label class="form-label" for="' . e($id) . '">' . e($f['label']) . ($required ? ' <span class="text-danger" aria-hidden="true">*</span>' : '') . '</label>';
?>
<?php if ($type === 'checkbox'): ?>
    <div class="form-check form-switch">
        <input type="hidden" name="<?= e($name) ?>" value="0">
        <input class="form-check-input" type="checkbox" role="switch" id="<?= e($id) ?>" name="<?= e($name) ?>" value="1"<?= (int) $value ? ' checked' : '' ?><?= $aria ?>>
        <label class="form-check-label" for="<?= e($id) ?>"><?= e($f['label']) ?></label>
    </div>
<?php elseif ($type === 'set'): $vals = is_array($value) ? $value : explode(',', (string) $value); ?>
    <fieldset<?= $aria ?>>
        <legend class="form-label fs-6"><?= e($f['label']) ?></legend>
        <div class="d-flex flex-wrap gap-3">
        <?php foreach ($f['options'] as $k => $lbl): ?>
            <div class="form-check"><input class="form-check-input" type="checkbox" id="<?= e($id . '-' . $k) ?>" name="<?= e($name) ?>[]" value="<?= e($k) ?>"<?= in_array($k, $vals, true) ? ' checked' : '' ?>><label class="form-check-label" for="<?= e($id . '-' . $k) ?>"><?= e($lbl) ?></label></div>
        <?php endforeach; ?>
        </div>
    </fieldset>
<?php elseif ($type === 'location_options'): ?>
    <fieldset<?= $aria ?>>
        <legend class="form-label fs-6"><?= e($f['label']) ?></legend>
        <div class="row g-3">
            <div class="col-md-4"><div class="choice-box">
                <div class="form-check"><input class="form-check-input" type="checkbox" id="lo-home" name="locations[]" value="in_home:*"<?= in_array('in_home:*', $locationSelected, true) ? ' checked' : '' ?>><label class="form-check-label fw-medium" for="lo-home">In-home</label></div>
                <p class="small text-muted mb-0 mt-1">Service area & travel fee: Website content → Session locations.</p>
            </div></div>
            <?php foreach (['studio' => 'Studio', 'outdoor' => 'Outdoor'] as $t => $tl): $locs = array_filter($locationChoices, static fn ($l) => $l['type'] === $t); ?>
            <div class="col-md-4"><div class="choice-box">
                <div class="form-check"><input class="form-check-input" type="checkbox" id="lo-<?= $t ?>" name="locations[]" value="<?= $t ?>:*"<?= in_array("$t:*", $locationSelected, true) ? ' checked' : '' ?>><label class="form-check-label fw-medium" for="lo-<?= $t ?>"><?= $tl ?> — any active location</label></div>
                <?php if ($locs): ?><p class="small text-muted mb-1 mt-2">…or only these:</p><?php endif; ?>
                <?php foreach ($locs as $l): ?>
                    <div class="form-check ms-2"><input class="form-check-input" type="checkbox" id="lo-<?= (int) $l['id'] ?>" name="locations[]" value="<?= $t ?>:<?= (int) $l['id'] ?>"<?= in_array("$t:{$l['id']}", $locationSelected, true) ? ' checked' : '' ?>><label class="form-check-label small" for="lo-<?= (int) $l['id'] ?>"><?= e($l['name']) ?><?= (int) $l['is_active'] ? '' : ' (inactive)' ?></label></div>
                <?php endforeach; ?>
                <?php if (!$locs): ?><p class="small text-muted mb-0 mt-1">No <?= strtolower($tl) ?> locations yet. <a href="/admin/locations/create">Add one</a>.</p><?php endif; ?>
            </div></div>
            <?php endforeach; ?>
        </div>
    </fieldset>
<?php elseif ($type === 'image'): $url = media_url($value ? (int) $value : null, true); ?>
    <?= $label ?>
    <div class="image-field" data-image-field>
        <input type="hidden" name="<?= e($name) ?>" id="<?= e($id) ?>" value="<?= e($value) ?>" data-image-input>
        <div class="image-field__preview" data-image-preview><?php if ($url): ?><img src="<?= e($url) ?>" alt=""><?php else: ?><span class="text-muted small">No image</span><?php endif; ?></div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary" data-image-choose><?= icon('image') ?> Choose image</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-image-clear<?= $value ? '' : ' hidden' ?>>Remove</button>
        </div>
    </div>
<?php else: ?>
    <?= $label ?>
    <?php if ($type === 'textarea'): ?>
        <textarea class="form-control<?= invalid($name) ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= (int) ($f['rows'] ?? 4) ?>"<?= $aria . $ro ?>><?= e($value) ?></textarea>
    <?php elseif ($type === 'html'): ?>
        <div class="rte" data-rte>
            <div class="rte__toolbar" role="toolbar" aria-label="Formatting">
                <button type="button" data-cmd="formatBlock" data-arg="H2" title="Heading">H2</button>
                <button type="button" data-cmd="formatBlock" data-arg="H3" title="Subheading">H3</button>
                <button type="button" data-cmd="formatBlock" data-arg="P" title="Paragraph">¶</button>
                <button type="button" data-cmd="bold" title="Bold"><strong>B</strong></button>
                <button type="button" data-cmd="italic" title="Italic"><em>I</em></button>
                <button type="button" data-cmd="insertUnorderedList" title="Bulleted list">• List</button>
                <button type="button" data-cmd="insertOrderedList" title="Numbered list">1. List</button>
                <button type="button" data-cmd="formatBlock" data-arg="BLOCKQUOTE" title="Quote">“ ”</button>
                <button type="button" data-cmd="createLink" title="Link">Link</button>
                <button type="button" data-cmd="unlink" title="Remove link">Unlink</button>
                <button type="button" data-cmd="source" title="Edit HTML">HTML</button>
            </div>
            <div class="rte__editor form-control" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="<?= e($id) ?>-lbl"></div>
            <textarea class="form-control rte__source" id="<?= e($id) ?>" name="<?= e($name) ?>" rows="10" hidden<?= $aria ?>><?= e($value) ?></textarea>
        </div>
        <span id="<?= e($id) ?>-lbl" class="visually-hidden"><?= e($f['label']) ?></span>
    <?php elseif ($type === 'select'): ?>
        <select class="form-select<?= invalid($name) ?>" id="<?= e($id) ?>" name="<?= e($name) ?>"<?= $aria ?>>
            <?php if (!$required && !array_key_exists('', $options)): ?><option value="">— None —</option><?php endif; ?>
            <?php foreach ($options as $k => $lbl): ?><option value="<?= e($k) ?>"<?= (string) $value === (string) $k ? ' selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
        </select>
    <?php else:
        $inputType = match ($type) { 'number' => 'number', 'email' => 'email', 'url' => 'url', 'date' => 'date', 'time' => 'time', 'datetime' => 'datetime-local', default => 'text' };
        $v = $value;
        if ($type === 'money' && $value !== null && $value !== '' && is_numeric($value) && !str_contains((string) $value, '.') && !is_array(App\Core\Session::getFlash('old'))) { $v = cents_to_dollars((int) $value); }
        if ($type === 'datetime' && $value) { $v = date('Y-m-d\TH:i', strtotime((string) $value)); }
    ?>
        <?php if ($type === 'money'): ?><div class="input-group"><span class="input-group-text">$</span><?php endif; ?>
        <input class="form-control<?= invalid($name) ?>" type="<?= $inputType ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" value="<?= e($v) ?>"<?= $type === 'money' ? ' inputmode="decimal"' : '' ?><?= $type === 'slug' ? ' pattern="[a-z0-9-]+"' : '' ?><?= $aria . $ro ?>>
        <?php if ($type === 'money'): ?></div><?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
<?php if ($help): ?><div class="form-text" id="<?= e($id) ?>-help"><?= e($help) ?></div><?php endif; ?>
<?= field_error($name) ?>
