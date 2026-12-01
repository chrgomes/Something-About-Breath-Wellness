<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message !== '' ? $message : match ($status) {
            400 => 'Bad request.',
            403 => 'You do not have permission to do that.',
            404 => 'The page you were looking for could not be found.',
            405 => 'Method not allowed.',
            419 => 'Your session expired. Please go back, refresh the page and try again.',
            429 => 'Too many requests. Please wait a few minutes and try again.',
            default => 'Something went wrong.',
        });
    }
}
