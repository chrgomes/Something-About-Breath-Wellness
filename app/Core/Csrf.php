<?php
declare(strict_types=1);

namespace App\Core;

/** Synchronizer-token CSRF protection for every POST request (forms and fetch()). */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function verifyRequest(Request $request): void
    {
        $sent = $request->header('X-CSRF-Token') ?? $request->input('_csrf');
        $known = $_SESSION['_csrf'] ?? '';
        if (!is_string($sent) || $known === '' || !hash_equals($known, $sent)) {
            throw new HttpException(419);
        }
    }
}
