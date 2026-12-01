<?= App\Core\View::partial('partials/page-hero', [
    'title' => $page['title'],
    'eyebrow' => $page['page_type'] === 'legal' ? 'Policies' : null,
    'crumbs' => [['Home', '/'], [$page['title'], '/' . $page['slug']]],
]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <div class="row justify-content-center"><div class="col-lg-8">
            <?php if ((int) $page['is_placeholder']): ?>
                <div class="alert alert-warning" role="note"><strong>Template text.</strong> This page contains placeholder content that the business owner must review and customise before launch.</div>
            <?php endif; ?>
            <div class="prose prose--lg prose--article"><?= ph_html(App\Core\HtmlSanitizer::clean($page['content'])) ?></div>
            <p class="small text-muted-soft mt-5">Last updated <?= e(format_date($page['updated_at'], 'F j, Y')) ?></p>
        </div></div>
    </div>
</section>
