<?php /** @var array $faqs @var string $id */ $id ??= 'faq'; ?>
<div class="accordion faq-accordion" id="<?= e($id) ?>">
    <?php foreach ($faqs as $i => $f): ?>
    <div class="accordion-item">
        <h3 class="accordion-header" id="<?= e($id) ?>-h<?= (int) $f['id'] ?>">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?= e($id) ?>-c<?= (int) $f['id'] ?>" aria-expanded="false" aria-controls="<?= e($id) ?>-c<?= (int) $f['id'] ?>">
                <?= e($f['question']) ?>
            </button>
        </h3>
        <div id="<?= e($id) ?>-c<?= (int) $f['id'] ?>" class="accordion-collapse collapse" aria-labelledby="<?= e($id) ?>-h<?= (int) $f['id'] ?>" data-bs-parent="#<?= e($id) ?>">
            <div class="accordion-body"><?= nl2p($f['answer']) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
