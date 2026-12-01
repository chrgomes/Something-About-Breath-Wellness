<?php
$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
$byDay = [];
foreach ($rules as $r) {
    $byDay[(int) $r['weekday']][] = $r;
}
$oldDays = array_map('strval', (array) old('weekdays', []));
?>
<div class="admin-page-head">
    <div><h1 class="admin-h1">Availability</h1><p class="text-muted mb-0">Set when clients can request sessions. Booking rules (notice, buffers, daily limit) are in <a href="/admin/settings/booking">Booking rules</a>.</p></div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <section class="panel mb-4" id="hours">
            <div class="panel__head"><h2 class="panel__title">Weekly working hours</h2></div>
            <div class="panel__body">
                <div class="week-grid">
                    <?php foreach ($days as $n => $label): ?>
                        <div class="week-grid__row">
                            <div class="week-grid__day"><?= $label ?></div>
                            <div class="week-grid__slots">
                                <?php foreach ($byDay[$n] ?? [] as $r): ?>
                                    <form method="post" action="/admin/availability/rules/<?= (int) $r['id'] ?>/delete" class="hours-chip" data-confirm="Remove these hours?">
                                        <?= csrf_field() ?>
                                        <span><?= e(format_time($r['start_time'])) ?> – <?= e(format_time($r['end_time'])) ?><?= $r['location_name'] ? ' · ' . e($r['location_name']) : '' ?></span>
                                        <button class="btn-close btn-close-sm" aria-label="Remove <?= e($label . ' ' . format_time($r['start_time'])) ?>"></button>
                                    </form>
                                <?php endforeach; ?>
                                <?php if (empty($byDay[$n])): ?><span class="text-muted small">Day off</span><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form method="post" action="/admin/availability/rules" class="sub-form mt-4" novalidate>
                    <?= csrf_field() ?>
                    <h3 class="h6">Add working hours</h3>
                    <fieldset class="mb-2">
                        <legend class="form-label small mb-1">Days</legend>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($days as $n => $label): ?>
                                <input type="checkbox" class="btn-check" id="wd<?= $n ?>" name="weekdays[]" value="<?= $n ?>" autocomplete="off"<?= in_array((string) $n, $oldDays, true) ? ' checked' : '' ?>>
                                <label class="btn btn-sm btn-outline-secondary" for="wd<?= $n ?>"><?= substr($label, 0, 3) ?></label>
                            <?php endforeach; ?>
                        </div>
                        <?= field_error('weekdays') ?>
                    </fieldset>
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-3"><label class="form-label small" for="rs">From</label><input type="time" class="form-control<?= invalid('start_time') ?>" id="rs" name="start_time" value="<?= e(old('start_time', '09:00')) ?>" step="900"></div>
                        <div class="col-6 col-md-3"><label class="form-label small" for="re">To</label><input type="time" class="form-control<?= invalid('end_time') ?>" id="re" name="end_time" value="<?= e(old('end_time', '17:00')) ?>" step="900"><?= field_error('end_time') ?></div>
                        <div class="col-md-4"><label class="form-label small" for="rl">Applies to</label>
                            <select class="form-select" id="rl" name="location_id"><option value="">All locations & formats</option><?php foreach ($studios as $s): ?><option value="<?= (int) $s['id'] ?>">Only <?= e($s['name']) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="col-md-2"><button class="btn btn-primary w-100">Add</button></div>
                    </div>
                    <p class="form-text mb-0">Tip: add two blocks (e.g. 9–12 and 14–19) for a lunch break. If a studio has its own hours, sessions at that studio follow only those hours.</p>
                </form>
            </div>
        </section>

        <section class="panel" id="exceptions">
            <div class="panel__head"><h2 class="panel__title">Days off, vacations & exceptions</h2></div>
            <div class="panel__body">
                <form method="post" action="/admin/availability/exceptions" class="sub-form mb-4" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-2">
                        <div class="col-md-4"><label class="form-label small" for="xk">Type</label>
                            <select class="form-select" id="xk" name="kind"><option value="unavailable">Unavailable (day off, vacation, holiday, blocked time)</option><option value="available"<?= old('kind') === 'available' ? ' selected' : '' ?>>Extra hours</option></select></div>
                        <div class="col-md-8"><label class="form-label small" for="xl">Label (optional)</label><input class="form-control" id="xl" name="label" value="<?= e(old('label')) ?>" placeholder="e.g. Holiday, Public holiday (Waitangi Day, Matariki), Teaching a retreat" maxlength="150"></div>
                        <div class="col-6 col-md-3"><label class="form-label small" for="xs">From date</label><input type="date" class="form-control<?= invalid('start_date') ?>" id="xs" name="start_date" value="<?= e(old('start_date')) ?>"><?= field_error('start_date') ?></div>
                        <div class="col-6 col-md-3"><label class="form-label small" for="xe">To date</label><input type="date" class="form-control<?= invalid('end_date') ?>" id="xe" name="end_date" value="<?= e(old('end_date')) ?>"><?= field_error('end_date') ?></div>
                        <div class="col-6 col-md-2"><label class="form-label small" for="xst">From time</label><input type="time" class="form-control<?= invalid('start_time') ?>" id="xst" name="start_time" value="<?= e(old('start_time', '')) ?>" step="900"><?= field_error('start_time') ?></div>
                        <div class="col-6 col-md-2"><label class="form-label small" for="xet">To time</label><input type="time" class="form-control<?= invalid('end_time') ?>" id="xet" name="end_time" value="<?= e(old('end_time', '')) ?>" step="900"></div>
                        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Add</button></div>
                        <div class="col-md-6"><label class="form-label small" for="xloc">Location (optional)</label><select class="form-select" id="xloc" name="location_id"><option value="">All locations</option><?php foreach ($locations as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['name']) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <p class="form-text mb-0">Leave times empty to block whole days. Leave “To date” empty for a single day.</p>
                    <?= field_error('end_time') ?>
                </form>

                <?php if (!$exceptions): ?><p class="text-muted mb-0">No upcoming exceptions.</p><?php else: ?>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead><tr><th scope="col">Dates</th><th scope="col">Time</th><th scope="col">Type</th><th scope="col">Label</th><th scope="col"><span class="visually-hidden">Remove</span></th></tr></thead>
                    <tbody><?php foreach ($exceptions as $x): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(format_date($x['start_date'], 'j M Y')) ?><?= $x['end_date'] !== $x['start_date'] ? ' – ' . e(format_date($x['end_date'], 'j M Y')) : '' ?></td>
                            <td><?= $x['start_time'] ? e(format_time($x['start_time']) . '–' . format_time($x['end_time'])) : 'All day' ?></td>
                            <td><?= $x['kind'] === 'unavailable' ? '<span class="badge text-bg-secondary">Unavailable</span>' : '<span class="badge text-bg-success">Extra hours</span>' ?><?= $x['location_name'] ? '<br><span class="small text-muted">' . e($x['location_name']) . '</span>' : '' ?></td>
                            <td><?= e((string) $x['label']) ?></td>
                            <td class="text-end"><form method="post" action="/admin/availability/exceptions/<?= (int) $x['id'] ?>/delete" data-confirm="Remove this exception?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Remove"><?= icon('trash') ?></button></form></td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
                <?php endif; ?>
                <?php if ($pastCount): ?><p class="small text-muted mt-2 mb-0"><?= (int) $pastCount ?> past exception(s) hidden.</p><?php endif; ?>
            </div>
        </section>
    </div>

    <div class="col-xl-5">
        <section class="panel">
            <div class="panel__head"><h2 class="panel__title">Check a day</h2></div>
            <div class="panel__body">
                <form method="get" class="row g-2 align-items-end mb-3">
                    <div class="col-6"><label class="form-label small" for="pd">Date</label><input type="date" class="form-control" id="pd" name="preview" value="<?= e($previewDate) ?>"></div>
                    <div class="col-6"><label class="form-label small" for="pl">Location</label><select class="form-select" id="pl" name="preview_location"><option value="">General</option><?php foreach ($studios as $s): ?><option value="<?= (int) $s['id'] ?>"<?= $previewLoc === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-12"><button class="btn btn-outline-secondary btn-sm">Show working hours</button></div>
                </form>
                <p class="fw-medium mb-2"><?= e(format_date($previewDate)) ?></p>
                <?php if (!$windows): ?>
                    <p class="text-muted mb-0">Not working this day.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-2"><?php foreach ($windows as [$s, $e]): ?><li><?= icon('clock') ?> <?= e($s->format('g:i a')) ?> – <?= e($e->format('g:i a')) ?></li><?php endforeach; ?></ul>
                    <p class="small text-muted mb-0">Bookable start times also depend on existing bookings, events, buffers, minimum notice and each service’s length.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
