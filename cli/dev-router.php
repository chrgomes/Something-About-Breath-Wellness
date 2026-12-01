<?php
// Router for PHP's built-in server (development only):
//   php -S localhost:8080 -t public cli/dev-router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . '/../public' . $path)) {
    return false; // serve static file
}
require __DIR__ . '/../public/index.php';
