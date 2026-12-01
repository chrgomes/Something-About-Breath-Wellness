<?php
/** @var string $content @var array $seo */
use App\Core\Database;
use App\Core\Session;

$seo = $seo ?? App\Services\Seo::build([]);
$businessName = trim(str_replace('[Placeholder]', '', setting('business_name'))) ?: 'Wellness';
$logo = (int) setting('logo_id');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$hasEvents = (int) Database::value("SELECT COUNT(*) FROM events WHERE status = 'published' AND ends_at > NOW()") > 0;
$hasPosts = (int) Database::value("SELECT COUNT(*) FROM blog_posts WHERE status = 'published' AND published_at <= NOW()") > 0;
$nav = array_filter([
    ['/about', 'About'],
    ['/services', 'Services'],
    ['/locations', 'Locations'],
    $hasEvents ? ['/events', 'Workshops'] : null,
    $hasPosts ? ['/journal', 'Journal'] : null,
    ['/contact', 'Contact'],
]);
$footerPages = Database::fetchAll('SELECT slug, title FROM pages WHERE is_published = 1 AND show_in_footer = 1 ORDER BY sort_order, title');
$ga = setting('analytics_ga4_id');
$isActive = static fn (string $href) => $href === '/' ? $path === '/' : str_starts_with($path, $href);
?>
<!doctype html>
<html lang="en-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($seo['title']) ?></title>
    <meta name="description" content="<?= e($seo['description']) ?>">
    <meta name="robots" content="<?= e($seo['robots']) ?>">
    <link rel="canonical" href="<?= e($seo['canonical']) ?>">
    <meta property="og:type" content="<?= e($seo['type']) ?>">
    <meta property="og:title" content="<?= e($seo['og_title']) ?>">
    <meta property="og:description" content="<?= e($seo['description']) ?>">
    <meta property="og:url" content="<?= e($seo['canonical']) ?>">
    <meta property="og:site_name" content="<?= e($seo['site_name']) ?>">
    <meta property="og:locale" content="en_CA">
    <?php if ($seo['image']): ?>
    <meta property="og:image" content="<?= e($seo['image']) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="<?= e($seo['image']) ?>">
    <?php else: ?>
    <meta name="twitter:card" content="summary">
    <?php endif; ?>
    <?php if ($v = setting('search_console_verification')): ?>
    <meta name="google-site-verification" content="<?= e($v) ?>">
    <?php endif; ?>
    <meta name="theme-color" content="#fbf8f2">
    <?= App\Core\View::partial('partials/head-icons') ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&display=swap">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/site.css') ?>">
    <?php foreach ($seo['jsonld'] as $ld): if ($ld): ?>
    <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endif; endforeach; ?>
</head>
<body class="<?= !empty($isHome) ? 'is-home' : '' ?>">
<a class="skip-link" href="#main">Skip to main content</a>

<header class="site-header<?= !empty($isHome) ? ' site-header--overlay' : '' ?>" data-header>
    <nav class="navbar navbar-expand-lg" aria-label="Main">
        <div class="container-xl">
            <a class="navbar-brand brand" href="/" aria-label="<?= e($businessName) ?> — home">
                <?php if ($logo && ($logoUrl = media_url($logo))): ?>
                    <img src="<?= e($logoUrl) ?>" alt="" class="brand__logo">
                <?php else: ?>
                    <img src="/assets/images/brand/wordmark.png" alt="" class="brand__logo brand__logo--dark" width="993" height="276">
                    <img src="/assets/images/brand/wordmark-light.png" alt="" class="brand__logo brand__logo--light" width="993" height="276">
                <?php endif; ?>
            </a>
            <button class="navbar-toggler nav-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#siteNav" aria-controls="siteNav" aria-label="Open menu">
                <?= icon('menu') ?>
            </button>
            <div class="offcanvas offcanvas-end site-offcanvas" tabindex="-1" id="siteNav" aria-labelledby="siteNavLabel">
                <div class="offcanvas-header">
                    <span class="offcanvas-title" id="siteNavLabel"><img src="/assets/images/brand/wordmark.png" alt="<?= e($businessName) ?>" class="brand__logo" width="993" height="276"></span>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
                </div>
                <div class="offcanvas-body">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                        <?php foreach ($nav as [$href, $label]): ?>
                            <li class="nav-item">
                                <a class="nav-link<?= $isActive($href) ? ' active' : '' ?>" href="<?= e($href) ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                            </li>
                        <?php endforeach; ?>
                        <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                            <a class="btn btn-primary btn-pill" href="/book">Book a session</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
</header>

<main id="main" tabindex="-1">
    <?php if ($msg = Session::getFlash('status')): ?>
        <div class="container-xl pt-4"><div class="alert alert-success" role="status"><?= e($msg) ?></div></div>
    <?php endif; ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-4">
                <a class="brand brand--footer" href="/">
                    <img src="/assets/images/brand/logo-light.png" alt="<?= e($businessName) ?> — <?= e(setting('tagline')) ?>" class="footer-logo" width="1003" height="597" loading="lazy">
                </a>
                <p class="mt-3 footer-text"><?= e(setting('footer_text')) ?></p>
                <?php if ($social = social_links()): ?>
                <ul class="social-links list-unstyled d-flex gap-2 mt-3">
                    <?php foreach ($social as $k => $s): ?>
                        <li><a href="<?= e($s['url']) ?>" rel="noopener" target="_blank" aria-label="<?= e($s['label']) ?> (opens in a new tab)"><?= icon($k) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
            <div class="col-6 col-lg-2">
                <h2 class="footer-heading">Explore</h2>
                <ul class="list-unstyled footer-links">
                    <?php foreach ($nav as [$href, $label]): ?><li><a href="<?= e($href) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
                    <li><a href="/faq">FAQ</a></li>
                    <li><a href="/book">Book a session</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h2 class="footer-heading">Policies</h2>
                <ul class="list-unstyled footer-links">
                    <?php foreach ($footerPages as $p): ?><li><a href="/<?= e($p['slug']) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?>
                </ul>
            </div>
            <div class="col-lg-3">
                <h2 class="footer-heading">Get in touch</h2>
                <ul class="list-unstyled footer-contact">
                    <?php if ($em = setting('contact_email')): ?><li><?= icon('mail') ?><a href="mailto:<?= e($em) ?>"><?= e($em) ?></a></li><?php endif; ?>
                    <?php if ($ph = setting('contact_phone')): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $ph)) ?>"><?= e($ph) ?></a></li><?php endif; ?>
                    <li><?= icon('map-pin') ?><span><?= ph(setting('city')) ?><?= setting('region') ? ', ' . e(setting('region')) : '' ?></span></li>
                    <li><?= icon('clock') ?><span><?= e(setting('business_hours_text')) ?></span></li>
                </ul>
            </div>
        </div>
        <div class="footer-disclaimer">
            <p><?= e(setting('policy_wellness_disclaimer')) ?></p>
            <?php if ($la = setting('land_acknowledgement')): ?><p class="mt-2"><?= e($la) ?></p><?php endif; ?>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e($businessName) ?></span>
            <?php if ($ga): ?><button type="button" class="btn btn-link btn-sm p-0 footer-cookie-btn" data-cookie-settings>Cookie preferences</button><?php endif; ?>
        </div>
    </div>
</footer>

<?php if ($ga): ?>
<div class="cookie-banner" role="region" aria-label="Cookie consent" data-cookie-banner hidden>
    <p class="mb-2 mb-md-0">We’d like to use analytics cookies to understand how the site is used. They’re only set if you agree. <a href="/privacy-policy">Privacy policy</a></p>
    <div class="d-flex gap-2 flex-shrink-0">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-cookie-choice="deny">Decline</button>
        <button type="button" class="btn btn-primary btn-sm" data-cookie-choice="accept">Accept</button>
    </div>
</div>
<?php endif; ?>

<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>" defer></script>
<script src="<?= asset('js/site.js') ?>" defer<?= $ga ? ' data-ga="' . e($ga) . '"' : '' ?> id="site-js"></script>
<?php foreach ($scripts ?? [] as $s): ?>
<script src="<?= asset($s) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
