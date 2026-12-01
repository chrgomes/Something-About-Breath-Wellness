<?= App\Core\View::partial('partials/page-hero', ['title' => 'Newsletter', 'eyebrow' => 'Email preferences']) ?>
<section class="section pt-0"><div class="container-xl"><div class="row justify-content-center"><div class="col-lg-6">
    <div class="detail-card text-center">
        <?php if ($sub['status'] === 'unsubscribed'): ?>
            <h2 class="h4">You’re unsubscribed</h2>
            <p class="text-muted-soft mb-0"><?= e($sub['email']) ?> will no longer receive newsletter emails.</p>
        <?php else: ?>
            <h2 class="h4">Unsubscribe <?= e($sub['email']) ?>?</h2>
            <form method="post" action="/newsletter/unsubscribe/<?= e($token) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-pill mt-3">Unsubscribe</button></form>
        <?php endif; ?>
    </div>
</div></div></div></section>
