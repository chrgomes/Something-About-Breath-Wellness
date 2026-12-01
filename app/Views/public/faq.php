<?= App\Core\View::partial('partials/page-hero', [
    'title' => 'Frequently asked questions',
    'eyebrow' => 'FAQ',
    'crumbs' => [['Home', '/'], ['FAQ', '/faq']],
]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <div class="row justify-content-center"><div class="col-lg-9">
            <?php $n = 0; foreach ($grouped as $topic => $faqs): $n++; ?>
                <h2 class="h4 mt-<?= $n > 1 ? '5' : '0' ?> mb-3"><?= e($topic) ?></h2>
                <?= App\Core\View::partial('partials/faq-list', ['faqs' => $faqs, 'id' => 'faq-' . $n]) ?>
            <?php endforeach; ?>
            <div class="notice-card mt-5"><?= icon('help') ?><p class="mb-0">Still have a question? <a href="/contact">Send me a message</a> — I’m happy to help.</p></div>
        </div></div>
    </div>
</section>
