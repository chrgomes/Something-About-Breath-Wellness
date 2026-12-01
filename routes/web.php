<?php
declare(strict_types=1);

/** @var App\Core\Router $router */

use App\Controllers\Admin;
use App\Controllers\BlogController;
use App\Controllers\BookingController;
use App\Controllers\ContactController;
use App\Controllers\EventController;
use App\Controllers\HomeController;
use App\Controllers\LocationController;
use App\Controllers\PageController;
use App\Controllers\PaymentController;
use App\Controllers\SeoController;
use App\Controllers\ServiceController;
use App\Controllers\SetupController;
use App\Core\Request;
use App\Services\Resources;

// ---------------------------------------------------------------------
// Public website
// ---------------------------------------------------------------------
$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [PageController::class, 'about']);
$router->get('/services', [ServiceController::class, 'index']);
$router->get('/services/{slug}', [ServiceController::class, 'show']);
$router->get('/locations', [LocationController::class, 'index']);
$router->get('/locations/{slug}', [LocationController::class, 'show']);
$router->get('/faq', [PageController::class, 'faq']);
$router->get('/testimonials', [PageController::class, 'testimonials']);
$router->get('/journal', [BlogController::class, 'index']);
$router->get('/journal/{slug}', [BlogController::class, 'show']);
$router->get('/events', [EventController::class, 'index']);
$router->get('/events/{slug}', [EventController::class, 'show']);
$router->post('/events/{slug}/register', [EventController::class, 'register']);
$router->get('/contact', [ContactController::class, 'show']);
$router->post('/contact', [ContactController::class, 'submit']);
$router->post('/newsletter', [ContactController::class, 'newsletter']);
$router->get('/newsletter/unsubscribe/{token}', [ContactController::class, 'unsubscribe']);
$router->post('/newsletter/unsubscribe/{token}', [ContactController::class, 'unsubscribeConfirm']);

// Booking
$router->get('/book', [BookingController::class, 'index']);
$router->get('/api/booking/services', [BookingController::class, 'apiServices']);
$router->get('/api/booking/dates', [BookingController::class, 'apiDates']);
$router->get('/api/booking/slots', [BookingController::class, 'apiSlots']);
$router->post('/api/booking', [BookingController::class, 'store']);
$router->get('/booking/manage/{reference}', [BookingController::class, 'manage']);
$router->post('/booking/manage/{reference}', [BookingController::class, 'manageAction']);
$router->post('/booking/manage/{reference}/pay', [BookingController::class, 'pay']);

// Workshop registration page (private link) and payment
$router->get('/events/registration/{reference}', [EventController::class, 'registration']);
$router->post('/events/registration/{reference}/pay', [EventController::class, 'pay']);

// Payments: return from Stripe/PayPal, cancel, and signed webhooks (no CSRF token: signatures are verified)
$router->get('/payments/return/{provider}', [PaymentController::class, 'return']);
$router->get('/payments/cancel', [PaymentController::class, 'cancel']);
$router->post('/webhooks/{provider}', [PaymentController::class, 'webhook'], ['nocsrf']);

// SEO
$router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
$router->get('/robots.txt', [SeoController::class, 'robots']);

// First-run setup (creates the first owner account; disabled once one exists)
$router->get('/setup', [SetupController::class, 'show']);
$router->post('/setup', [SetupController::class, 'store']);

// ---------------------------------------------------------------------
// Admin: authentication
// ---------------------------------------------------------------------
$router->group(['guest'], function ($r) {
    $r->get('/admin/login', [Admin\AuthController::class, 'loginForm']);
    $r->post('/admin/login', [Admin\AuthController::class, 'login']);
    $r->get('/admin/forgot-password', [Admin\AuthController::class, 'forgotForm']);
    $r->post('/admin/forgot-password', [Admin\AuthController::class, 'forgot']);
    $r->get('/admin/reset-password/{token}', [Admin\AuthController::class, 'resetForm']);
    $r->post('/admin/reset-password/{token}', [Admin\AuthController::class, 'reset']);
});
$router->post('/admin/logout', [Admin\AuthController::class, 'logout']);

// ---------------------------------------------------------------------
// Admin: dashboard (any signed-in role)
// ---------------------------------------------------------------------
$router->group(['auth'], function ($r) {
    $r->get('/admin', [Admin\DashboardController::class, 'index']);
    $r->get('/admin/account', [Admin\UserController::class, 'account']);
    $r->post('/admin/account', [Admin\UserController::class, 'updateAccount']);

    // Editors and above: content
    $r->get('/admin/content', [Admin\SettingsController::class, 'contentIndex']);
    $r->get('/admin/settings/{group}', [Admin\SettingsController::class, 'edit']);
    $r->post('/admin/settings/{group}', [Admin\SettingsController::class, 'update']);
    $r->get('/admin/media', [Admin\MediaController::class, 'index']);
    $r->get('/admin/api/media', [Admin\MediaController::class, 'apiList']);
    $r->post('/admin/media', [Admin\MediaController::class, 'upload']);
    $r->post('/admin/media/{id}', [Admin\MediaController::class, 'update']);
    $r->post('/admin/media/{id}/delete', [Admin\MediaController::class, 'delete']);
    $r->get('/admin/inquiries', [Admin\InquiryController::class, 'index']);
    $r->get('/admin/inquiries/{id}', [Admin\InquiryController::class, 'show']);
    $r->post('/admin/inquiries/{id}/status', [Admin\InquiryController::class, 'status']);
    $r->post('/admin/inquiries/{id}/reply', [Admin\InquiryController::class, 'reply']);
    $r->post('/admin/inquiries/{id}/delete', [Admin\InquiryController::class, 'delete']);
    $r->get('/admin/newsletter', [Admin\InquiryController::class, 'newsletter']);
    $r->get('/admin/newsletter/export', [Admin\InquiryController::class, 'newsletterExport']);
    $r->post('/admin/newsletter/{id}/delete', [Admin\InquiryController::class, 'newsletterDelete']);

    // Generic CRUD resources (services, locations, testimonials, FAQs, posts, pages, events, ...)
    foreach (Resources::all() as $key => $def) {
        $mw = ['role:' . $def['role']];
        $c = static fn (Request $req) => new Admin\ResourceController($req);
        $r->get("/admin/$key", static fn (Request $req) => $c($req)->index($key), $mw);
        $r->get("/admin/$key/create", static fn (Request $req) => $c($req)->create($key), $mw);
        $r->post("/admin/$key", static fn (Request $req) => $c($req)->store($key), $mw);
        $r->get("/admin/$key/{id}/edit", static fn (Request $req, $id) => $c($req)->edit($key, (int) $id), $mw);
        $r->post("/admin/$key/{id}", static fn (Request $req, $id) => $c($req)->update($key, (int) $id), $mw);
        $r->post("/admin/$key/{id}/delete", static fn (Request $req, $id) => $c($req)->destroy($key, (int) $id), $mw);
        $r->post("/admin/$key/{id}/toggle", static fn (Request $req, $id) => $c($req)->toggle($key, (int) $id), $mw);
    }

    // Admins and owners: bookings and business operations
    $r->group(['role:admin'], function ($r) {
        $r->get('/admin/calendar', [Admin\BookingAdminController::class, 'calendar']);
        $r->get('/admin/api/calendar', [Admin\BookingAdminController::class, 'calendarFeed']);
        $r->get('/admin/bookings', [Admin\BookingAdminController::class, 'index']);
        $r->get('/admin/bookings/export', [Admin\BookingAdminController::class, 'export']);
        $r->get('/admin/bookings/{id}', [Admin\BookingAdminController::class, 'show']);
        $r->post('/admin/bookings/{id}/action', [Admin\BookingAdminController::class, 'action']);
        $r->post('/admin/bookings/{id}/note', [Admin\BookingAdminController::class, 'note']);
        $r->get('/admin/clients', [Admin\ClientController::class, 'index']);
        $r->get('/admin/clients/export', [Admin\ClientController::class, 'export']);
        $r->get('/admin/clients/{id}', [Admin\ClientController::class, 'show']);
        $r->post('/admin/clients/{id}', [Admin\ClientController::class, 'update']);
        $r->post('/admin/clients/{id}/note', [Admin\ClientController::class, 'note']);
        $r->get('/admin/availability', [Admin\AvailabilityController::class, 'index']);
        $r->post('/admin/availability/rules', [Admin\AvailabilityController::class, 'addRule']);
        $r->post('/admin/availability/rules/{id}/delete', [Admin\AvailabilityController::class, 'deleteRule']);
        $r->post('/admin/availability/exceptions', [Admin\AvailabilityController::class, 'addException']);
        $r->post('/admin/availability/exceptions/{id}/delete', [Admin\AvailabilityController::class, 'deleteException']);
        $r->get('/admin/events/{id}/registrations', [Admin\EventAdminController::class, 'registrations']);
        $r->get('/admin/events/{id}/registrations/export', [Admin\EventAdminController::class, 'export']);
        $r->post('/admin/events/{id}/registrations/{rid}', [Admin\EventAdminController::class, 'updateRegistration']);
        $r->get('/admin/payments', [Admin\PaymentAdminController::class, 'index']);
        $r->get('/admin/payments/export', [Admin\PaymentAdminController::class, 'export']);
        $r->post('/admin/payments/record', [Admin\PaymentAdminController::class, 'record']);
        $r->post('/admin/payments/request', [Admin\PaymentAdminController::class, 'request']);
        $r->post('/admin/payments/amount', [Admin\PaymentAdminController::class, 'amount']);
        $r->post('/admin/payments/{id}/refund', [Admin\PaymentAdminController::class, 'refund']);
        $r->get('/admin/reports', [Admin\ReportController::class, 'index']);
        $r->get('/admin/reports/export', [Admin\ReportController::class, 'export']);
    });

    // Owners: business settings, templates, users
    $r->group(['role:owner'], function ($r) {
        $r->get('/admin/email-templates', [Admin\EmailTemplateController::class, 'index']);
        $r->get('/admin/email-templates/{id}', [Admin\EmailTemplateController::class, 'edit']);
        $r->post('/admin/email-templates/{id}', [Admin\EmailTemplateController::class, 'update']);
        $r->post('/admin/email-templates/{id}/test', [Admin\EmailTemplateController::class, 'test']);
        $r->get('/admin/notification-log', [Admin\EmailTemplateController::class, 'log']);
        $r->get('/admin/users', [Admin\UserController::class, 'index']);
        $r->get('/admin/users/create', [Admin\UserController::class, 'create']);
        $r->post('/admin/users', [Admin\UserController::class, 'store']);
        $r->get('/admin/users/{id}/edit', [Admin\UserController::class, 'edit']);
        $r->post('/admin/users/{id}', [Admin\UserController::class, 'update']);
    });
});

// ---------------------------------------------------------------------
// CMS pages by slug (privacy-policy, terms-of-service, ...). Keep last.
// ---------------------------------------------------------------------
$router->get('/{slug}', [PageController::class, 'show']);
