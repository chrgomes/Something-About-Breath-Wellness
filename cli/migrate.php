<?php
declare(strict_types=1);

/**
 * Apply pending database migrations.
 *   php cli/migrate.php
 * On hosting without SSH, import database/install.sql with phpMyAdmin instead.
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

$done = App\Services\Migrator::run(static fn ($m) => print($m . PHP_EOL));
echo $done ? 'Done: ' . implode(', ', $done) . PHP_EOL : 'Database is up to date.' . PHP_EOL;
