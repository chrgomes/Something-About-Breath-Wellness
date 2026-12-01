<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/** Logs exceptions and shows a safe error page. Details are shown only when app.debug is true. */
final class ErrorHandler
{
    public static function handle(Throwable $e): void
    {
        $status = $e instanceof HttpException ? $e->status : 500;

        if ($status >= 500) {
            Logger::error($e->getMessage(), [
                'type' => get_class($e),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'uri'  => $_SERVER['REQUEST_URI'] ?? 'cli',
                'trace' => $e->getTraceAsString(),
            ]);
        }

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n");
            exit(1);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code($status);
        }

        $debug = (bool) Config::get('app.debug');
        $wantsJson = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'error' => $status >= 500 ? 'Something went wrong. Please try again.' : $e->getMessage(),
                'debug' => $debug ? $e->getMessage() : null,
            ]);
            return;
        }

        try {
            echo View::render('errors/error', [
                'status' => $status,
                'message' => $status >= 500 ? null : $e->getMessage(),
                'debug' => $debug ? (string) $e : null,
                'pageTitle' => $status === 404 ? 'Page not found' : 'Something went wrong',
            ], 'layouts/minimal');
        } catch (Throwable) {
            echo '<!doctype html><title>Error</title><p>Something went wrong. Please try again later.</p>';
        }
    }
}
