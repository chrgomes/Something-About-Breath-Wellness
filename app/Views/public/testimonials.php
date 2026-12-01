<?= App\Core\View::partial('partials/page-hero', [
    'title' => 'Kind words',
    'eyebrow' => 'Testimonials',
    'lead' => 'Shared with permission by people who have practised together.',
    'crumbs' => [['Home', '/'], ['Testimonials', '/testimonials']],
]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <?php if (!$items): ?>
            <div class="empty-state"><?= icon('quote') ?><p class="text-muted-soft">Testimonials will appear here soon.</p></div>
        <?php else: ?>
        <div class="masonry">
            <?php foreach ($items as $t): ?><div class="masonry__item"><?= App\Core\View::partial('partials/testimonial', ['t' => $t]) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <p class="small text-muted-soft text-center mt-5">Individual experiences vary. Testimonials reflect personal experiences and are not a guarantee of any outcome.</p>
    </div>
</section>
<?= App\Core\View::partial('partials/cta-band') ?>
