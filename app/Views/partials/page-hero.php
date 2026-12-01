<?php
/** @var string $title @var ?string $eyebrow @var ?string $lead @var array $crumbs */
?>
<section class="page-hero">
    <div class="page-hero__art" aria-hidden="true"></div>
    <div class="container-xl position-relative">
        <?php if (!empty($crumbs)): ?>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <?php foreach ($crumbs as $i => [$label, $href]): ?>
                    <?php if ($i === array_key_last($crumbs)): ?>
                        <li class="breadcrumb-item active" aria-current="page"><?= e(str_replace('[Placeholder] ', '', $label)) ?></li>
                    <?php else: ?>
                        <li class="breadcrumb-item"><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ol>
        </nav>
        <?php endif; ?>
        <?php if (!empty($eyebrow)): ?><p class="eyebrow"><?= e($eyebrow) ?></p><?php endif; ?>
        <h1 class="display-title"><?= ph($title) ?></h1>
        <?php if (!empty($lead)): ?><p class="lead page-hero__lead"><?= ph($lead) ?></p><?php endif; ?>
    </div>
</section>
