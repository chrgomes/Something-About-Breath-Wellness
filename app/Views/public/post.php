<article>
    <?= App\Core\View::partial('partials/page-hero', [
        'title' => $post['title'],
        'eyebrow' => ($post['category_name'] ?: 'Journal') . ' · ' . format_date($post['published_at'], 'F j, Y'),
        'lead' => $post['excerpt'],
        'crumbs' => [['Home', '/'], ['Journal', '/journal'], [$post['title'], '/journal/' . $post['slug']]],
    ]) ?>
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if ($post['image_id']): ?><div class="framed-image framed-image--wide mb-5"><?= picture((int) $post['image_id'], $post['title'], 'framed-image__img', false) ?></div><?php endif; ?>
                <div class="prose prose--lg prose--article"><?= ph_html(App\Core\HtmlSanitizer::clean($post['content'])) ?></div>
                <p class="signature mt-5"><?= e($author) ?></p>
                <div class="notice-card mt-4"><?= icon('info') ?><p class="mb-0 small"><?= e(setting('policy_wellness_disclaimer')) ?></p></div>
            </div>
        </div>
    </div>
</article>
<?php if ($more): ?>
<section class="section">
    <div class="container-xl">
        <h2 class="display-title mb-4">More from the journal</h2>
        <div class="row g-4">
            <?php foreach ($more as $p): ?>
            <div class="col-md-4"><article class="card post-card h-100"><div class="card-body">
                <p class="eyebrow eyebrow--sm mb-2"><?= e(format_date($p['published_at'], 'M j, Y')) ?></p>
                <h3 class="h5"><a href="/journal/<?= e($p['slug']) ?>" class="stretched-link-soft"><?= ph($p['title']) ?></a></h3>
            </div></article></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
