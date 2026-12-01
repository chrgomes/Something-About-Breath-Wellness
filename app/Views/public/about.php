<?php
$name = setting('practitioner_name');
$sections = [
    'about_biography' => 'My story',
    'about_background' => 'Professional background',
    'about_experience' => 'Experience',
    'about_philosophy' => 'Philosophy',
    'about_approach' => 'My approach',
];
?>
<?= App\Core\View::partial('partials/page-hero', ['title' => 'About', 'eyebrow' => 'Meet your guide', 'crumbs' => [['Home', '/'], ['About', '/about']]]) ?>

<section class="section pt-0">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-5">
                <div class="about-portrait sticky-lg-top">
                    <div class="framed-image">
                        <?= picture((int) setting('about_photo_id') ?: null, 'Portrait of ' . trim(str_replace('[Placeholder]', '', $name)), 'framed-image__img', false, 'rose', '(min-width: 992px) 40vw, 100vw') ?>
                    </div>
                    <p class="signature mt-4 mb-0"><?= ph($name) ?></p>
                    <p class="text-muted-soft"><?= e(setting('tagline')) ?></p>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="prose prose--lg about-intro"><?= nl2p_ph(setting('about_intro')) ?></div>

                <?php foreach ($sections as $key => $heading): $html = trim(setting($key)); if ($html === '') continue; ?>
                    <div class="about-block">
                        <h2 class="about-block__title"><?= e($heading) ?></h2>
                        <div class="prose"><?= ph_html(App\Core\HtmlSanitizer::clean($html)) ?></div>
                    </div>
                <?php endforeach; ?>

                <?php if ($yogaTraining || $breathTraining || $certifications): ?>
                <div class="about-block">
                    <h2 class="about-block__title">Training & credentials</h2>
                    <div class="row g-4">
                        <?php foreach (['Yoga training' => $yogaTraining, 'Breathwork training' => $breathTraining, 'Certifications' => $certifications] as $label => $items): if (!$items) continue; ?>
                        <div class="col-md-6">
                            <h3 class="h6 text-uppercase letter-wide text-muted-soft"><?= e($label) ?></h3>
                            <ul class="credential-list">
                                <?php foreach ($items as $it): ?>
                                    <li><?= icon('check') ?><span><strong><?= e($it['title']) ?></strong><?php if ($it['text']): ?><br><span class="text-muted-soft small"><?= e($it['text']) ?></span><?php endif; ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="about-block">
                    <span class="placeholder-badge">Placeholder</span>
                    <p class="text-muted-soft small mt-2 mb-0">Training and credentials will appear here once added under Admin → Website content → About page. Only verified qualifications should be listed.</p>
                </div>
                <?php endif; ?>

                <?php if ($expectations): ?>
                <div class="about-block">
                    <h2 class="about-block__title">What you can expect</h2>
                    <div class="row g-3">
                        <?php foreach ($expectations as $x): ?>
                        <div class="col-sm-6">
                            <div class="expect-card">
                                <h3 class="h5"><?= e($x['title']) ?></h3>
                                <p class="mb-0 text-muted-soft"><?= e($x['text']) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="about-block d-flex flex-wrap gap-2">
                    <a href="/book" class="btn btn-primary btn-pill btn-lg">Book a session</a>
                    <a href="/contact" class="btn btn-outline-primary btn-pill btn-lg">Say hello</a>
                </div>
            </div>
        </div>
    </div>
</section>
