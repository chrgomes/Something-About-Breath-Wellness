<?php
declare(strict_types=1);

namespace App\Core;

/** Fixed-window rate limiter stored in MySQL (works on shared hosting without Redis). */
final class RateLimiter
{
    public static function tooMany(string $key, int $max): bool
    {
        $row = Database::fetch('SELECT hits, reset_at FROM rate_limits WHERE bucket = ?', [$key]);
        if (!$row) {
            return false;
        }
        if (strtotime($row['reset_at']) <= time()) {
            return false;
        }
        return (int) $row['hits'] >= $max;
    }

    public static function hit(string $key, int $windowSeconds): int
    {
        $reset = date('Y-m-d H:i:s', time() + $windowSeconds);
        Database::query(
            'INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (:b, 1, :r)
             ON DUPLICATE KEY UPDATE
               hits = IF(reset_at <= NOW(), 1, hits + 1),
               reset_at = IF(reset_at <= NOW(), VALUES(reset_at), reset_at)',
            ['b' => $key, 'r' => $reset]
        );
        return (int) Database::value('SELECT hits FROM rate_limits WHERE bucket = ?', [$key]);
    }

    /** Hit and report whether the limit is now exceeded. */
    public static function attempt(string $key, int $max, int $windowSeconds): bool
    {
        return self::hit($key, $windowSeconds) <= $max;
    }

    public static function clear(string $key): void
    {
        Database::delete('rate_limits', ['bucket' => $key]);
    }

    public static function purgeExpired(): void
    {
        Database::query('DELETE FROM rate_limits WHERE reset_at < NOW()');
    }
}
