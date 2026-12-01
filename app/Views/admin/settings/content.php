<div class="admin-page-head"><div><h1 class="admin-h1">Website content</h1><p class="text-muted mb-0">Edit the words and images on your website — no code needed.</p></div></div>
<div class="row g-3">
    <?php foreach ($groups as $key => $g): ?>
    <div class="col-md-6 col-xl-3"><a href="/admin/settings/<?= e($key) ?>" class="tile-link"><strong><?= e($g['title']) ?></strong><span><?= e($g['description']) ?></span></a></div>
    <?php endforeach; ?>
    <div class="col-md-6 col-xl-3"><a href="/admin/pages" class="tile-link"><strong>Pages & policies</strong><span>Privacy policy, terms, booking and cancellation policies, wellness disclaimer.</span></a></div>
    <div class="col-md-6 col-xl-3"><a href="/admin/services" class="tile-link"><strong>Services</strong><span>Descriptions, prices, durations, images and where each can be booked.</span></a></div>
    <div class="col-md-6 col-xl-3"><a href="/admin/testimonials" class="tile-link"><strong>Testimonials</strong><span>Approved client words for the homepage and service pages.</span></a></div>
    <div class="col-md-6 col-xl-3"><a href="/admin/faqs" class="tile-link"><strong>FAQs</strong><span>Questions shown on the FAQ page and homepage.</span></a></div>
    <div class="col-md-6 col-xl-3"><a href="/admin/posts" class="tile-link"><strong>Journal</strong><span>Articles and updates.</span></a></div>
    <div class="col-md-6 col-xl-3"><a href="/admin/media" class="tile-link"><strong>Media library</strong><span>Upload and manage photos.</span></a></div>
</div>
