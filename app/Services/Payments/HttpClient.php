<?php
declare(strict_types=1);

namespace App\Services\Payments;

/** Minimal HTTP client used by the payment gateways (swappable in tests). */
interface HttpClient
{
    /**
     * @param array<string,string> $headers
     * @return array{status:int, body:string, json:?array}
     */
    public function request(string $method, string $url, array $headers = [], ?string $body = null): array;
}
