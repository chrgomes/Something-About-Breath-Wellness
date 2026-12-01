<?php
declare(strict_types=1);

namespace App\Core;

final class Middleware
{
    public static function run(string $name, Request $request): void
    {
        [$key, $arg] = array_pad(explode(':', $name, 2), 2, null);
        match ($key) {
            'auth' => self::auth($request),
            'role' => self::role((string) $arg),
            'guest' => self::guest(),
            'nocsrf' => null, // handled by the Router
            default => throw new \LogicException("Unknown middleware: $name"),
        };
    }

    private static function auth(Request $request): void
    {
        if (Auth::check()) {
            return;
        }
        if ($request->wantsJson()) {
            throw new HttpException(401, 'Please sign in again.');
        }
        Session::set('intended', $request->method === 'GET' ? $request->path : '/admin');
        redirect('/admin/login');
    }

    private static function role(string $role): void
    {
        if (!Auth::hasRole($role)) {
            throw new HttpException(403);
        }
    }

    private static function guest(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }
    }
}
