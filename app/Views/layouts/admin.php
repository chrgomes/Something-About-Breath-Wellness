<?php
/** @var string $content @var array $admin */
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pending = Auth::hasRole('admin') ? (int) Database::value("SELECT COUNT(*) FROM bookings WHERE status IN ('pending','reschedule_requested')") : 0;
$newInquiries = (int) Database::value("SELECT COUNT(*) FROM contact_inquiries WHERE status = 'new'");
$businessName = trim(str_replace('[Placeholder]', '', setting('business_name'))) ?: 'Wellness';

$groups = [
    '' => [
        ['/admin', 'Dashboard', 'dashboard', 'editor', null],
        ['/admin/calendar', 'Calendar', 'calendar', 'admin', null],
        ['/admin/bookings', 'Bookings', 'list', 'admin', $pending],
        ['/admin/clients', 'Clients', 'users', 'admin', null],
    ],
    'Offerings' => [
        ['/admin/services', 'Services', 'leaf', 'admin', null],
        ['/admin/categories', 'Service categories', 'tag', 'admin', null],
        ['/admin/availability', 'Availability', 'clock', 'admin', null],
        ['/admin/locations', 'Locations', 'map-pin', 'admin', null],
        ['/admin/events', 'Workshops & events', 'sparkle', 'admin', null],
    ],
    'Website' => [
        ['/admin/content', 'Website content', 'layers', 'editor', null],
        ['/admin/pages', 'Pages & policies', 'file', 'editor', null],
        ['/admin/testimonials', 'Testimonials', 'quote', 'editor', null],
        ['/admin/faqs', 'FAQs', 'help', 'editor', null],
        ['/admin/posts', 'Journal', 'file', 'editor', null],
        ['/admin/media', 'Media library', 'image', 'editor', null],
        ['/admin/seo', 'SEO', 'search', 'owner', null],
    ],
    'Communication' => [
        ['/admin/inquiries', 'Contact inquiries', 'inbox', 'editor', $newInquiries],
        ['/admin/newsletter', 'Newsletter', 'mail', 'editor', null],
        ['/admin/email-templates', 'Email templates', 'mail', 'owner', null],
    ],
    'Business' => [
        ['/admin/reports', 'Reports', 'chart', 'admin', null],
        ['/admin/settings/business', 'Settings', 'settings', 'owner', null],
        ['/admin/users', 'Admin users', 'shield', 'owner', null],
    ],
];
$isActive = static function (string $href) use ($path): bool {
    if ($href === '/admin') {
        return $path === '/admin';
    }
    if ($href === '/admin/settings/business') {
        return in_array($path, ['/admin/settings/business', '/admin/settings/booking', '/admin/settings/notifications', '/admin/settings/seo'], true);
    }
    if ($href === '/admin/content') {
        return $path === '/admin/content' || in_array($path, ['/admin/settings/home', '/admin/settings/about', '/admin/settings/locations', '/admin/settings/policies'], true);
    }
    return str_starts_with($path, $href);
};
?>
<!doctype html>
<html lang="en-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e(($pageTitle ?? 'Admin') . ' · ' . $businessName) ?></title>
    <?= App\Core\View::partial('partials/head-icons') ?>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&display=swap">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin-body">
<a class="skip-link" href="#admin-main">Skip to content</a>
<div class="admin-shell">
    <aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminNav" aria-label="Admin navigation">
        <div class="admin-sidebar__brand">
            <a href="/admin" class="admin-brand" aria-label="<?= e($businessName) ?> — dashboard"><img src="/assets/images/brand/wordmark-light.png" alt="" width="993" height="276"></a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminNav" aria-label="Close menu"></button>
        </div>
        <nav class="admin-nav">
            <?php foreach ($groups as $heading => $items):
                $visible = array_filter($items, static fn ($i) => Auth::hasRole($i[3]));
                if (!$visible) continue; ?>
                <?php if ($heading): ?><p class="admin-nav__heading"><?= e($heading) ?></p><?php endif; ?>
                <ul class="list-unstyled mb-3">
                    <?php foreach ($visible as [$href, $label, $ic, $role, $badge]): ?>
                        <li><a href="<?= e($href) ?>" class="admin-nav__link<?= $isActive($href) ? ' active' : '' ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>>
                            <?= icon($ic) ?><span><?= e($label) ?></span>
                            <?php if ($badge): ?><span class="admin-nav__badge" aria-label="<?= (int) $badge ?> need attention"><?= (int) $badge ?></span><?php endif; ?>
                        </a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </nav>
        <div class="admin-sidebar__foot">
            <a href="/" target="_blank" rel="noopener" class="admin-nav__link"><?= icon('external') ?><span>View website</span></a>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminNav" aria-controls="adminNav" aria-label="Open menu"><?= icon('menu') ?></button>
            <div class="admin-topbar__title"><?= e($pageTitle ?? '') ?></div>
            <div class="dropdown ms-auto">
                <button class="btn admin-user dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="admin-user__avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($admin['name'] ?? 'A', 0, 1))) ?></span>
                    <span class="d-none d-sm-inline"><?= e($admin['name'] ?? '') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text small text-muted"><?= e(ucfirst($admin['role'] ?? '')) ?> · <?= e($admin['email'] ?? '') ?></span></li>
                    <li><a class="dropdown-item" href="/admin/account">My account</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form method="post" action="/admin/logout"><?= csrf_field() ?><button class="dropdown-item"><?= icon('logout') ?> Sign out</button></form></li>
                </ul>
            </div>
        </header>

        <main id="admin-main" class="admin-content" tabindex="-1">
            <?php if ($m = Session::getFlash('status')): ?><div class="alert alert-success alert-dismissible fade show" role="status"><?= e($m) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button></div><?php endif; ?>
            <?php if ($m = Session::getFlash('error')): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($m) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button></div><?php endif; ?>
            <?php if (errors()): ?><div class="alert alert-danger" role="alert">Please correct the highlighted fields.</div><?php endif; ?>
            <?= $content ?>
        </main>
    </div>
</div>

<!-- Media picker (used by image fields) -->
<div class="modal fade" id="mediaPicker" tabindex="-1" aria-labelledby="mediaPickerTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="mediaPickerTitle">Choose an image</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form class="media-upload-inline mb-3" data-media-upload enctype="multipart/form-data">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5"><label class="form-label small" for="mp-file">Upload a new image</label><input class="form-control" type="file" id="mp-file" name="file" accept="image/jpeg,image/png,image/webp,image/gif"></div>
                        <div class="col-md-5"><label class="form-label small" for="mp-alt">Alt text (describe the image)</label><input class="form-control" id="mp-alt" name="alt_text" maxlength="255"></div>
                        <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Upload</button></div>
                    </div>
                    <div class="small text-danger mt-1" data-media-upload-error></div>
                </form>
                <div class="media-grid" data-media-grid><p class="text-muted">Loading…</p></div>
            </div>
        </div>
    </div>
</div>

<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>" defer></script>
<script src="<?= asset('js/admin.js') ?>" defer></script>
<?php foreach ($scripts ?? [] as $s): ?><script src="<?= asset($s) ?>" defer></script><?php endforeach; ?>
</body>
</html>
