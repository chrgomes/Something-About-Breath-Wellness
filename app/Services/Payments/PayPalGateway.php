<?php
declare(strict_types=1);

namespace App\Services\Payments;

use App\Core\Config;
use RuntimeException;

/**
 * PayPal Checkout via the Orders v2 REST API — no SDK needed.
 * Flow: create order → client approves on paypal.com → returns here → we capture the order.
 * Webhooks (PAYMENT.CAPTURE.COMPLETED / REFUNDED) are verified with PayPal's verify-webhook-signature API.
 */
final class PayPalGateway implements PaymentGateway
{
    private ?string $token = null;

    public function __construct(private HttpClient $http, private ?array $config = null)
    {
        $this->config ??= (array) Config::get('payments.paypal', []);
    }

    public function key(): string
    {
        return 'paypal';
    }

    public function label(): string
    {
        return 'PayPal';
    }

    public function isConfigured(): bool
    {
        return trim((string) ($this->config['client_id'] ?? '')) !== '' && trim((string) ($this->config['client_secret'] ?? '')) !== '';
    }

    public function mode(): string
    {
        return ($this->config['mode'] ?? 'sandbox') === 'live' ? 'live' : 'test';
    }

    private function base(): string
    {
        return $this->mode() === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    public function createCheckout(array $payment, array $payable, string $returnUrl, string $cancelUrl): array
    {
        $order = $this->call('POST', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => (string) $payment['id'],
                'custom_id' => (string) $payment['id'],
                'invoice_id' => $payable['reference'] . '-' . $payment['id'],
                'description' => mb_substr($payable['description'], 0, 127),
                'amount' => ['currency_code' => strtoupper($payment['currency']), 'value' => self::money((int) $payment['amount_cents'])],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'brand_name' => mb_substr(trim(str_replace('[Placeholder]', '', (string) setting('business_name'))), 0, 127),
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW',
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
            ]]],
        ], 'order-' . $payment['id']);

        $url = null;
        foreach ($order['links'] ?? [] as $link) {
            if (in_array($link['rel'] ?? '', ['payer-action', 'approve'], true)) {
                $url = $link['href'];
            }
        }
        if (empty($order['id']) || !$url) {
            throw new RuntimeException('PayPal did not return an approval page.');
        }
        return ['url' => (string) $url, 'reference' => (string) $order['id']];
    }

    public function confirmReturn(array $payment, array $query): array
    {
        $orderId = (string) ($query['token'] ?? '');
        if ($orderId === '' || !hash_equals((string) $payment['provider_reference'], $orderId)) {
            return ['status' => 'failed'];
        }
        try {
            $order = $this->call('POST', '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture', null, 'capture-' . $payment['id']);
        } catch (RuntimeException $e) {
            // Already captured (e.g. page refreshed): read the order instead.
            if (!str_contains($e->getMessage(), 'ORDER_ALREADY_CAPTURED')) {
                throw $e;
            }
            $order = $this->call('GET', '/v2/checkout/orders/' . rawurlencode($orderId));
        }
        $capture = $order['purchase_units'][0]['payments']['captures'][0] ?? null;
        if (!$capture) {
            return ['status' => 'pending'];
        }
        $status = match ($capture['status'] ?? '') {
            'COMPLETED' => 'succeeded',
            'PENDING' => 'pending',
            default => 'failed',
        };
        return [
            'status' => $status,
            'amount_cents' => self::cents((string) ($capture['amount']['value'] ?? '0')),
            'provider_payment_id' => $capture['id'] ?? null,
            'receipt_url' => null,
            'payer_email' => $order['payer']['email_address'] ?? null,
        ];
    }

    public function refund(array $payment, int $amountCents, string $reason): array
    {
        if (empty($payment['provider_payment_id'])) {
            throw new RuntimeException('This PayPal payment has no capture to refund.');
        }
        $res = $this->call('POST', '/v2/payments/captures/' . rawurlencode($payment['provider_payment_id']) . '/refund', [
            'amount' => ['value' => self::money($amountCents), 'currency_code' => strtoupper($payment['currency'])],
            'note_to_payer' => mb_substr($reason !== '' ? $reason : 'Refund', 0, 255),
        ], 'refund-' . $payment['id'] . '-' . $amountCents . '-' . bin2hex(random_bytes(4)));
        return ['reference' => (string) ($res['id'] ?? ''), 'status' => ($res['status'] ?? '') === 'COMPLETED' ? 'succeeded' : 'pending'];
    }

    public function parseWebhook(string $payload, array $headers): ?array
    {
        $webhookId = (string) ($this->config['webhook_id'] ?? '');
        $event = json_decode($payload, true);
        if ($webhookId === '' || !is_array($event) || empty($event['id'])) {
            return null;
        }
        $required = ['paypal-auth-algo', 'paypal-cert-url', 'paypal-transmission-id', 'paypal-transmission-sig', 'paypal-transmission-time'];
        foreach ($required as $h) {
            if (empty($headers[$h])) {
                return null;
            }
        }
        $check = $this->call('POST', '/v1/notifications/verify-webhook-signature', [
            'auth_algo' => $headers['paypal-auth-algo'],
            'cert_url' => $headers['paypal-cert-url'],
            'transmission_id' => $headers['paypal-transmission-id'],
            'transmission_sig' => $headers['paypal-transmission-sig'],
            'transmission_time' => $headers['paypal-transmission-time'],
            'webhook_id' => $webhookId,
            'webhook_event' => $event,
        ]);
        if (($check['verification_status'] ?? '') !== 'SUCCESS') {
            return null;
        }

        $type = (string) ($event['event_type'] ?? '');
        $r = $event['resource'] ?? [];
        $base = ['verified' => true, 'event_id' => (string) $event['id'], 'event_type' => $type];
        switch ($type) {
            case 'PAYMENT.CAPTURE.COMPLETED':
                return $base + [
                    'kind' => 'succeeded',
                    'match' => ['provider_reference' => (string) ($r['supplementary_data']['related_ids']['order_id'] ?? '')],
                    'amount_cents' => self::cents((string) ($r['amount']['value'] ?? '0')),
                    'provider_payment_id' => $r['id'] ?? null,
                ];
            case 'PAYMENT.CAPTURE.REFUNDED':
                $captureId = null;
                foreach ($r['links'] ?? [] as $link) {
                    if (($link['rel'] ?? '') === 'up' && preg_match('#/captures/([^/]+)$#', (string) $link['href'], $m)) {
                        $captureId = $m[1];
                    }
                }
                return $base + [
                    'kind' => 'refunded',
                    'match' => ['provider_payment_id' => (string) $captureId],
                    'refund_id' => (string) ($r['id'] ?? ''),
                    'refund_amount_cents' => self::cents((string) ($r['amount']['value'] ?? '0')),
                ];
            case 'PAYMENT.CAPTURE.DENIED':
                return $base + ['kind' => 'expired', 'match' => ['provider_reference' => (string) ($r['supplementary_data']['related_ids']['order_id'] ?? '')]];
        }
        return $base + ['kind' => 'ignored'];
    }

    public static function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function cents(string $value): int
    {
        return (int) round(((float) $value) * 100);
    }

    private function accessToken(): string
    {
        if ($this->token !== null) {
            return $this->token;
        }
        $res = $this->http->request('POST', $this->base() . '/v1/oauth2/token', [
            'Authorization' => 'Basic ' . base64_encode($this->config['client_id'] . ':' . $this->config['client_secret']),
            'Content-Type' => 'application/x-www-form-urlencoded',
        ], 'grant_type=client_credentials');
        if ($res['status'] >= 400 || empty($res['json']['access_token'])) {
            throw new RuntimeException('PayPal: could not sign in with the client ID and secret (check config/config.php and sandbox/live mode).');
        }
        return $this->token = (string) $res['json']['access_token'];
    }

    private function call(string $method, string $path, ?array $json = null, ?string $requestId = null): array
    {
        $headers = ['Authorization' => 'Bearer ' . $this->accessToken(), 'Content-Type' => 'application/json', 'Prefer' => 'return=representation'];
        if ($requestId) {
            $headers['PayPal-Request-Id'] = $requestId;
        }
        $body = $method === 'POST' ? json_encode($json ?? new \stdClass(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
        $res = $this->http->request($method, $this->base() . $path, $headers, $body);
        if ($res['status'] >= 400 || $res['json'] === null) {
            $detail = $res['json']['details'][0]['issue'] ?? ($res['json']['name'] ?? '');
            $msg = $res['json']['message'] ?? ('HTTP ' . $res['status']);
            throw new RuntimeException('PayPal: ' . $msg . ($detail ? " ($detail)" : ''));
        }
        return $res['json'];
    }
}
