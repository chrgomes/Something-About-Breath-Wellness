<?= App\Core\View::partial('partials/page-hero', [
    'title' => 'Journal',
    'eyebrow' => 'Notes on practice',
    'lead' => 'Simple practices, reflections and updates.',
    'crumbs' => [['Home', '/'], ['Journal', '/journal']],
]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <?php if ($categories): ?>
        <ul class="pill-nav mb-4" aria-label="Filter by category">
            <li><a href="/journal"<?= $activeCategory === '' ? ' aria-current="page" class="active"' : '' ?>>All</a></li>
            <?php foreach ($categories as $c): ?>
                <li><a href="/journal?category=<?= e($c['slug']) ?>"<?= $activeCategory === $c['slug'] ? ' aria-current="page" class="active"' : '' ?>><?= e($c['name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if (!$posts): ?>
            <div class="empty-state"><?= icon('file') ?><h2 class="h4">No posts yet</h2><p class="text-muted-soft">Check back soon.</p></div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($posts as $i => $p): ?>
            <div class="col-md-6 col-lg-4">
                <article class="card post-card h-100">
                    <a href="/journal/<?= e($p['slug']) ?>" class="post-card__media" tabindex="-1" aria-hidden="true"><?= picture($p['image_id'] ? (int) $p['image_id'] : null, '', 'post-card__img', true, ['mist', 'sand', 'blush'][$i % 3], '(min-width: 992px) 33vw, 100vw') ?></a>
                    <div class="card-body">
                        <p class="eyebrow eyebrow--sm mb-2"><?= e($p['category_name'] ?: 'Journal') ?> · <time datetime="<?= e(date('Y-m-d', strtotime($p['published_at']))) ?>"><?= e(format_date($p['published_at'], 'M j, Y')) ?></time></p>
                        <h2 class="h4"><a href="/journal/<?= e($p['slug']) ?>" class="stretched-link-soft"><?= ph($p['title']) ?></a></h2>
                        <p class="text-muted-soft mb-0"><?= e($p['excerpt'] ?: str_limit($p['content'], 140)) ?></p>
                    </div>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="d-flex justify-content-center mt-5"><?= $pager->links() ?></div>
        <?php endif; ?>
    </div>
</section>
