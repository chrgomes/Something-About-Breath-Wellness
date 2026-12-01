<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Human-friendly unique references such as BK-7F3K9Q (no 0/O/1/I to avoid confusion). */
final class Reference
{
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public static function generate(string $prefix, string $table): string
    {
        for ($i = 0; $i < 10; $i++) {
            $code = '';
            for ($c = 0; $c < 6; $c++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $ref = $prefix . '-' . $code;
            if (!Database::value("SELECT 1 FROM `$table` WHERE reference = ?", [$ref])) {
                return $ref;
            }
        }
        throw new \RuntimeException('Could not generate a unique reference.');
    }
}
