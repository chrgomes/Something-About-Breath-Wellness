<?php
declare(strict_types=1);

namespace App\Services\Payments;

/**
 * A hosted-checkout payment provider. Card details are entered on the provider's own page,
 * never on this website (PCI DSS SAQ A).
 */
interface PaymentGateway
{
    /** 'stripe' or 'paypal' */
    public function key(): string;

    /** Name shown to clients, e.g. "Card (Stripe)". */
    public function label(): string;

    /** Are the API credentials present in config/config.php? */
    public function isConfigured(): bool;

    /** 'test' or 'live' */
    public function mode(): string;

    /**
     * Start a hosted checkout.
     * @param array $payment row from `payments` (id, amount_cents, currency)
     * @param array $payable see PaymentService::payable()
     * @return array{url:string, reference:string} provider page to send the client to + provider reference
     */
    public function createCheckout(array $payment, array $payable, string $returnUrl, string $cancelUrl): array;

    /**
     * Called when the client comes back from the provider. Confirms the result with the provider.
     * @return array{status:string, amount_cents?:int, provider_payment_id?:?string, receipt_url?:?string, payer_email?:?string}
     *         status: 'succeeded' | 'pending' | 'failed'
     */
    public function confirmReturn(array $payment, array $query): array;

    /** @return array{reference:string, status:string} status: 'succeeded' | 'pending' */
    public function refund(array $payment, int $amountCents, string $reason): array;

    /**
     * Verify and normalise a webhook notification. Returns null when the signature is invalid.
     * @return array{verified:bool, event_id?:string, event_type?:string, kind?:string, match?:array, ...}
     *   kind: 'succeeded' | 'refunded' | 'expired' | 'ignored'
     */
    public function parseWebhook(string $payload, array $headers): ?array;
}
