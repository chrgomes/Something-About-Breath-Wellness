<?php
declare(strict_types=1);

/*
 * Front controller. Every request that is not a real file is routed here by .htaccess.
 *
 * Recommended layout on GoDaddy (see docs/DEPLOYMENT.md):
 *   /home/USER/wellness_app/        ← app/, config/, database/, storage/, cli/ (NOT web-accessible)
 *   /home/USER/public_html/         ← the contents of this public/ folder
 * Then set the path below (or the WELLNESS_APP_ROOT environment variable) to the app folder.
 */
$appRoot = getenv('WELLNESS_APP_ROOT') ?: dirname(__DIR__);
// $appRoot = '/home/USERNAME/wellness_app';

define('APP_ROOT', $appRoot);
require APP_ROOT . '/app/bootstrap.php';

use App\Core\Config;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

$request = Request::capture();

// Force HTTPS in production.
if (Config::get('app.force_https') && !$request->isSecure()) {
    redirect('https://' . ($_SERVER['HTTP_HOST'] ?? parse_url((string) Config::get('app.url'), PHP_URL_HOST)) . ($_SERVER['REQUEST_URI'] ?? '/'), 301);
}

// Security headers.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; font-src 'self'; script-src 'self' https://www.googletagmanager.com; connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self' https://checkout.stripe.com https://www.paypal.com https://www.sandbox.paypal.com; object-src 'none'");
if ($request->isSecure()) {
    header('Strict-Transport-Security: max-age=31536000');
}
header_remove('X-Powered-By');

// Sessions only where needed: forms and admin. Static-ish public pages still get one for CSRF tokens.
Session::start($request->isSecure());

$router = new Router();
require APP_ROOT . '/routes/web.php';
$router->dispatch($request);
