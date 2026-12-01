<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Loads all settings once per request; falls back to SettingsSchema defaults. */
final class Settings
{
    private static ?array $values = null;

    public static function all(): array
    {
        if (self::$values === null) {
            self::$values = [];
            foreach (Database::fetchAll('SELECT setting_key, setting_value FROM settings') as $row) {
                self::$values[$row['setting_key']] = $row['setting_value'];
            }
        }
        return self::$values;
    }

    public static function get(string $key, ?string $default = null): string
    {
        $all = self::all();
        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return (string) $all[$key];
        }
        return $default ?? (string) (SettingsSchema::field($key)['default'] ?? '');
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    public static function bool(string $key): bool
    {
        return self::get($key) === '1';
    }

    /** Parse a 'lines' setting into [['title' => ..., 'text' => ...], ...]. */
    public static function lines(string $key): array
    {
        $items = [];
        foreach (preg_split('/\R/', self::get($key)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$title, $text] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
            $items[] = ['title' => $title, 'text' => $text];
        }
        return $items;
    }

    public static function set(string $key, ?string $value): void
    {
        $field = SettingsSchema::field($key);
        if ($field === null) {
            throw new \InvalidArgumentException("Unknown setting $key");
        }
        Database::query(
            'INSERT INTO settings (setting_key, setting_group, setting_value) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)',
            [$key, $field['group'], $value]
        );
        if (self::$values !== null) {
            self::$values[$key] = $value;
        }
    }

    public static function flush(): void
    {
        self::$values = null;
    }
}
