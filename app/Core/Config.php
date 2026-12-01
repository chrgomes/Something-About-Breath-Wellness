<?php
declare(strict_types=1);

namespace App\Core;

/** Read-only access to config/config.php using dot notation: Config::get('db.host'). */
final class Config
{
    private static array $items = [];

    public static function load(array $items): void
    {
        self::$items = $items;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function publicPath(string $suffix = ''): string
    {
        $base = self::get('paths.public') ?: APP_ROOT . '/public';
        return rtrim($base, '/') . ($suffix !== '' ? '/' . ltrim($suffix, '/') : '');
    }

    public static function isProduction(): bool
    {
        return self::get('app.env') === 'production';
    }
}
