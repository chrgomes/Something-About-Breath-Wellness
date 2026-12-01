<div class="minimal-card text-center">
    <a href="/" class="brand justify-content-center mb-4"><span class="brand__mark" aria-hidden="true"><?= icon('leaf') ?></span></a>
    <p class="eyebrow"><?= (int) $status ?></p>
    <h1 class="display-title h2"><?= e($pageTitle) ?></h1>
    <p class="text-muted-soft mt-3"><?= e($message ?? 'Something went wrong on our side. Please take a breath and try again in a moment.') ?></p>
    <div class="d-flex gap-2 justify-content-center mt-4">
        <a href="/" class="btn btn-primary btn-pill">Return home</a>
        <a href="/contact" class="btn btn-outline-primary btn-pill">Contact</a>
    </div>
    <?php if (!empty($debug)): ?>
        <pre class="text-start small mt-4 p-3 bg-light border rounded" style="white-space:pre-wrap"><?= e($debug) ?></pre>
    <?php endif; ?>
</div>
