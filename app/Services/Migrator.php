<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Applies database/migrations/*.sql in order, tracking them in schema_migrations. */
final class Migrator
{
    public static function pending(): array
    {
        $files = glob(APP_ROOT . '/database/migrations/*.sql') ?: [];
        sort($files);
        $applied = [];
        try {
            $applied = array_column(Database::fetchAll('SELECT version FROM schema_migrations'), 'version');
        } catch (\PDOException) {
            // Table does not exist yet: nothing applied.
        }
        return array_values(array_filter($files, static fn ($f) => !in_array(basename($f, '.sql'), $applied, true)));
    }

    /** @return string[] applied versions */
    public static function run(?callable $log = null): array
    {
        $done = [];
        foreach (self::pending() as $file) {
            $version = basename($file, '.sql');
            $log && $log("Applying $version ...");
            foreach (self::split((string) file_get_contents($file)) as $statement) {
                Database::pdo()->exec($statement);
            }
            Database::query('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
            $done[] = $version;
        }
        return $done;
    }

    /** Split SQL into statements on semicolons outside quotes and comments. */
    public static function split(string $sql): array
    {
        $out = [];
        $buf = '';
        $len = strlen($sql);
        $quote = null;
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            $next = $sql[$i + 1] ?? '';
            if ($quote === null) {
                if ($c === '-' && $next === '-') {
                    $nl = strpos($sql, "\n", $i);
                    $i = $nl === false ? $len : $nl;
                    $buf .= "\n";
                    continue;
                }
                if ($c === '/' && $next === '*') {
                    $end = strpos($sql, '*/', $i + 2);
                    $i = $end === false ? $len : $end + 1;
                    continue;
                }
                if ($c === "'" || $c === '"' || $c === '`') {
                    $quote = $c;
                } elseif ($c === ';') {
                    if (trim($buf) !== '') {
                        $out[] = trim($buf);
                    }
                    $buf = '';
                    continue;
                }
            } elseif ($c === '\\' && $quote !== '`') {
                $buf .= $c . $next;
                $i++;
                continue;
            } elseif ($c === $quote) {
                if ($next === $quote) { // escaped by doubling
                    $buf .= $c . $next;
                    $i++;
                    continue;
                }
                $quote = null;
            }
            $buf .= $c;
        }
        if (trim($buf) !== '') {
            $out[] = trim($buf);
        }
        return $out;
    }
}
