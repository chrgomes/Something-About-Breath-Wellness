<?php
declare(strict_types=1);

namespace App\Services\Payments;

use App\Core\Config;
use RuntimeException;

/**
 * Stripe Checkout (hosted payment page) via the REST API — no SDK needed.
 * Docs: Checkout Sessions, Refunds, webhook signatures (Stripe-Signature header, HMAC-SHA256).
 */
final class StripeGateway implements PaymentGateway
{
    private const API = 'https://api.stripe.com/v1';
    private const TOLERANCE = 300; // seconds allowed between Stripe signing and us receiving

    public function __construct(private HttpClient $http, private ?array $config = null)
    {
        $this->config ??= (array) Config::get('payments.stripe', []);
    }

    public function key(): string
    {
        return 'stripe';
    }

    public function label(): string
    {
        return 'Card (Stripe)';
    }

    public function isConfigured(): bool
    {
        return preg_match('/^(sk|rk)_(test|live)_/', (string) ($this->config['secret_key'] ?? '')) === 1;
    }

    public function mode(): string
    {
        return str_contains((string) ($this->config['secret_key'] ?? ''), '_live_') ? 'live' : 'test';
    }

    public function createCheckout(array $payment, array $payable, string $returnUrl, string $cancelUrl): array
    {
        $params = [
            'mode' => 'payment',
            'success_url' => $returnUrl . (str_contains($returnUrl, '?') ? '&' : '?') . 'session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $cancelUrl,
            'client_reference_id' => (string) $payment['id'],
            'customer_email' => $payable['email'],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payment['currency']),
                    'unit_amount' => (int) $payment['amount_cents'],
                    'product_data' => ['name' => mb_substr($payable['description'], 0, 250)],
                ],
            ]],
            'metadata' => ['payment_id' => (string) $payment['id'], 'reference' => $payable['reference']],
            'payment_intent_data' => [
                'description' => mb_substr($payable['description'] . ' — ' . $payable['reference'], 0, 500),
                'metadata' => ['payment_id' => (string) $payment['id'], 'reference' => $payable['reference']],
            ],
        ];
        $res = $this->call('POST', '/checkout/sessions', $params, 'checkout-' . $payment['id']);
        if (empty($res['id']) || empty($res['url'])) {
            throw new RuntimeException('Stripe did not return a checkout page.');
        }
        return ['url' => (string) $res['url'], 'reference' => (string) $res['id']];
    }

    public function confirmReturn(array $payment, array $query): array
    {
        $sessionId = (string) ($query['session_id'] ?? '');
        if ($sessionId === '' || !hash_equals((string) $payment['provider_reference'], $sessionId)) {
            return ['status' => 'failed'];
        }
        $s = $this->call('GET', '/checkout/sessions/' . rawurlencode($sessionId) . '?expand%5B%5D=payment_intent.latest_charge');
        if (($s['payment_status'] ?? '') !== 'paid') {
            return ['status' => ($s['status'] ?? '') === 'expired' ? 'failed' : 'pending'];
        }
        $pi = $s['payment_intent'] ?? null;
        return [
            'status' => 'succeeded',
            'amount_cents' => (int) ($s['amount_total'] ?? 0),
            'provider_payment_id' => is_array($pi) ? ($pi['id'] ?? null) : $pi,
            'receipt_url' => is_array($pi) ? ($pi['latest_charge']['receipt_url'] ?? null) : null,
            'payer_email' => $s['customer_details']['email'] ?? null,
        ];
    }

    public function refund(array $payment, int $amountCents, string $reason): array
    {
        if (empty($payment['provider_payment_id'])) {
            throw new RuntimeException('This Stripe payment has no payment reference to refund.');
        }
        $res = $this->call('POST', '/refunds', [
            'payment_intent' => $payment['provider_payment_id'],
            'amount' => $amountCents,
            'reason' => 'requested_by_customer',
            'metadata' => ['payment_id' => (string) $payment['id'], 'note' => mb_substr($reason, 0, 400)],
        ], 'refund-' . $payment['id'] . '-' . $amountCents . '-' . bin2hex(random_bytes(4)));
        return ['reference' => (string) ($res['id'] ?? ''), 'status' => ($res['status'] ?? '') === 'succeeded' ? 'succeeded' : 'pending'];
    }

    public function parseWebhook(string $payload, array $headers): ?array
    {
        $secret = (string) ($this->config['webhook_secret'] ?? '');
        $sigHeader = (string) ($headers['stripe-signature'] ?? '');
        if ($secret === '' || !self::verifySignature($payload, $sigHeader, $secret, time())) {
            return null;
        }
        $event = json_decode($payload, true);
        if (!is_array($event) || empty($event['id'])) {
            return null;
        }
        $type = (string) ($event['type'] ?? '');
        $obj = $event['data']['object'] ?? [];
        $base = ['verified' => true, 'event_id' => (string) $event['id'], 'event_type' => $type];

        switch ($type) {
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
                if (($obj['payment_status'] ?? '') !== 'paid') {
                    return $base + ['kind' => 'ignored'];
                }
                return $base + [
                    'kind' => 'succeeded',
                    'match' => ['provider_reference' => (string) ($obj['id'] ?? '')],
                    'amount_cents' => (int) ($obj['amount_total'] ?? 0),
                    'provider_payment_id' => is_string($obj['payment_intent'] ?? null) ? $obj['payment_intent'] : null,
                    'payer_email' => $obj['customer_details']['email'] ?? null,
                ];
            case 'checkout.session.expired':
            case 'checkout.session.async_payment_failed':
                return $base + ['kind' => 'expired', 'match' => ['provider_reference' => (string) ($obj['id'] ?? '')]];
            case 'charge.refunded':
                return $base + [
                    'kind' => 'refunded',
                    'match' => ['provider_payment_id' => (string) ($obj['payment_intent'] ?? '')],
                    'refunded_total_cents' => (int) ($obj['amount_refunded'] ?? 0),
                ];
        }
        return $base + ['kind' => 'ignored'];
    }

    /** Stripe-Signature: t=timestamp,v1=hex(hmac_sha256(secret, "t.payload")) */
    public static function verifySignature(string $payload, string $header, string $secret, int $now): bool
    {
        $t = null;
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $t = ctype_digit($v) ? (int) $v : null;
            } elseif ($k === 'v1') {
                $sigs[] = $v;
            }
        }
        if ($t === null || !$sigs || abs($now - $t) > self::TOLERANCE) {
            return false;
        }
        $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
        foreach ($sigs as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }
        return false;
    }

    private function call(string $method, string $path, array $params = [], ?string $idempotencyKey = null): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->config['secret_key'],
            'Stripe-Version' => '2024-06-20',
        ];
        $body = null;
        if ($method === 'POST') {
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
            $body = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
            if ($idempotencyKey) {
                $headers['Idempotency-Key'] = $idempotencyKey;
            }
        }
        $res = $this->http->request($method, self::API . $path, $headers, $body);
        if ($res['status'] >= 400 || $res['json'] === null) {
            $msg = $res['json']['error']['message'] ?? ('HTTP ' . $res['status']);
            throw new RuntimeException('Stripe: ' . $msg);
        }
        return $res['json'];
    }
}
