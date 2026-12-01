<?= App\Core\View::partial('partials/page-hero', [
    'title' => 'Services',
    'eyebrow' => 'Yoga · Breathwork · Meditation',
    'lead' => 'Private sessions, small groups and workplace wellness — offered in your home, in the studio or outdoors.',
    'crumbs' => [['Home', '/'], ['Services', '/services']],
]) ?>

<?php $nonEmpty = array_filter($categories, static fn ($c) => !empty($byCat[(int) $c['id']])); ?>
<?php if (count($nonEmpty) > 1): ?>
<nav class="container-xl" aria-label="Service categories">
    <ul class="pill-nav">
        <?php foreach ($nonEmpty as $c): ?><li><a href="#<?= e($c['slug']) ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?>
    </ul>
</nav>
<?php endif; ?>

<?php foreach ($nonEmpty as $i => $c): ?>
<section class="section <?= $i % 2 ? 'section--cream' : '' ?>" id="<?= e($c['slug']) ?>" aria-labelledby="cat-<?= (int) $c['id'] ?>">
    <div class="container-xl">
        <div class="section-head">
            <div>
                <h2 id="cat-<?= (int) $c['id'] ?>" class="display-title"><?= e($c['name']) ?></h2>
                <?php if ($c['description']): ?><p class="text-muted-soft mb-0 mt-2 section-head__lead"><?= e($c['description']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="row g-4">
            <?php foreach ($byCat[(int) $c['id']] as $s): ?>
                <div class="col-md-6 col-lg-4"><?= App\Core\View::partial('partials/service-card', ['s' => $s]) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endforeach; ?>

<?php if (!empty($byCat[0])): ?>
<section class="section">
    <div class="container-xl">
        <h2 class="display-title mb-4">More sessions</h2>
        <div class="row g-4">
            <?php foreach ($byCat[0] as $s): ?><div class="col-md-6 col-lg-4"><?= App\Core\View::partial('partials/service-card', ['s' => $s]) ?></div><?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section--tight">
    <div class="container-xl">
        <div class="notice-card">
            <?= icon('info') ?>
            <p class="mb-0"><?= e(setting('policy_wellness_disclaimer')) ?> <a href="/wellness-disclaimer">Read the full disclaimer</a>.</p>
        </div>
    </div>
</section>

<?= App\Core\View::partial('partials/cta-band', ['title' => 'Not sure which session is right for you?', 'text' => 'Send a question or book a free introductory call — we’ll find the right fit together.']) ?>
