<?php /** @var array $t */ ?>
<figure class="testimonial<?= (int) $t['is_placeholder'] ? ' testimonial--placeholder' : '' ?>">
    <span class="testimonial__icon" aria-hidden="true"><?= icon('quote') ?></span>
    <blockquote class="testimonial__quote"><p><?= e(str_replace('[Placeholder testimonial] ', '', $t['content'])) ?></p></blockquote>
    <figcaption class="testimonial__name">
        — <?= e($t['display_name']) ?>
        <?php if ((int) $t['is_placeholder']): ?><span class="placeholder-badge ms-1">Placeholder — not a real testimonial</span><?php endif; ?>
    </figcaption>
</figure>
