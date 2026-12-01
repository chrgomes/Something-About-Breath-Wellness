<div class="admin-page-head">
    <div><h1 class="admin-h1">Media library</h1><p class="text-muted mb-0"><?= (int) $total ?> images · JPG, PNG, WebP or GIF up to <?= (int) App\Core\Config::get('security.upload_max_mb', 8) ?> MB. Images are resized and stripped of location data automatically.</p></div>
</div>
<section class="panel mb-4">
    <form method="post" action="/admin/media" enctype="multipart/form-data" class="panel__body row g-2 align-items-end">
        <?= csrf_field() ?>
        <div class="col-md-5"><label class="form-label" for="up-file">Image</label><input class="form-control" type="file" id="up-file" name="file" accept="image/jpeg,image/png,image/webp,image/gif" required></div>
        <div class="col-md-5"><label class="form-label" for="up-alt">Alt text</label><input class="form-control" id="up-alt" name="alt_text" maxlength="255" placeholder="Describe the image for screen readers, e.g. “Woman resting in child’s pose on a sunlit deck”"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100"><?= icon('plus') ?> Upload</button></div>
    </form>
</section>
<?php if (!$items): ?>
    <div class="panel"><div class="empty-admin"><?= icon('image') ?><p>No images yet. Upload calm, natural-light photos of your practice, spaces and outdoor locations.</p></div></div>
<?php else: ?>
<div class="media-library">
    <?php foreach ($items as $m): ?>
    <figure class="media-item">
        <a href="/uploads/<?= e($m['filename']) ?>" target="_blank" rel="noopener"><img src="/uploads/<?= e($m['thumb_filename'] ?: $m['filename']) ?>" alt="<?= e((string) $m['alt_text']) ?>" loading="lazy"></a>
        <figcaption>
            <span class="small text-muted d-block text-truncate" title="<?= e($m['original_name']) ?>"><?= e($m['original_name']) ?> · <?= (int) $m['width'] ?>×<?= (int) $m['height'] ?> · <?= round($m['size_bytes'] / 1024) ?> KB</span>
            <form method="post" action="/admin/media/<?= (int) $m['id'] ?>" class="d-flex gap-1 mt-1">
                <?= csrf_field() ?><input type="hidden" name="page" value="<?= (int) $pager->page ?>">
                <label class="visually-hidden" for="alt<?= (int) $m['id'] ?>">Alt text</label>
                <input class="form-control form-control-sm" id="alt<?= (int) $m['id'] ?>" name="alt_text" value="<?= e((string) $m['alt_text']) ?>" placeholder="Alt text<?= $m['alt_text'] ? '' : ' (missing)' ?>">
                <button class="btn btn-sm btn-outline-primary">Save</button>
            </form>
            <form method="post" action="/admin/media/<?= (int) $m['id'] ?>/delete" data-confirm="Delete this image?" class="mt-1"><?= csrf_field() ?><button class="btn btn-link btn-sm text-danger p-0">Delete</button></form>
        </figcaption>
    </figure>
    <?php endforeach; ?>
</div>
<div class="d-flex justify-content-end mt-3"><?= $pager->links() ?></div>
<?php endif; ?>
