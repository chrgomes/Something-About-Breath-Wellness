<?php
use App\Core\Session;
use App\Services\EventService;
?>
<?= App\Core\View::partial('partials/page-hero', ['title' => 'Your registration', 'eyebrow' => $r['reference']]) ?>
<section class="section pt-0">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-7">
                <?php if ($m = Session::getFlash('status')): ?><div class="alert alert-success" role="status"><?= e($m) ?></div><?php endif; ?>
                <?php if ($m = Session::getFlash('error')): ?><div class="alert alert-danger" role="alert"><?= e($m) ?></div><?php endif; ?>
                <div class="detail-card">
                    <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
                        <h2 class="h4 mb-0"><a href="/events/<?= e($event['slug']) ?>"><?= ph($event['title']) ?></a></h2>
                        <?= status_badge($r['status']) ?>
                    </div>
                    <dl class="review-list review-list--compact mb-0">
                        <?php foreach (EventService::details($event) + ['Places' => (string) $r['participants'], 'Name' => $r['first_name'] . ' ' . $r['last_name']] as $k => $v): ?>
                            <div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <?php if ($r['status'] === 'waitlisted'): ?><p class="mt-3 mb-0 text-muted-soft">You're on the waiting list. We'll email you if a place becomes available.</p><?php endif; ?>
                </div>
                <?php if ($event['cancellation_info']): ?><div class="notice-card mt-4"><?= icon('info') ?><div><?= nl2p($event['cancellation_info']) ?></div></div><?php endif; ?>
            </div>
            <div class="col-lg-5">
                <?php if ($pay): ?><?= App\Core\View::partial('partials/payment-panel', ['pay' => $pay, 'action' => '/events/registration/' . rawurlencode($r['reference']) . '/pay', 'token' => $token]) ?><?php endif; ?>
            </div>
        </div>
    </div>
</section>
