<?php
declare(strict_types=1);

namespace App\Services\Payments;

/**
 * Extension point for online payments (future phase — not active).
 *
 * Plan: after the practitioner CONFIRMS a booking, BookingService can call
 * PaymentGateway::createPaymentLink() and include the hosted link (e.g. Stripe Checkout) in the
 * confirmation email. A webhook endpoint then records the result in `payments` / `payment_transactions`
 * (database/optional/payments.sql) and updates bookings.payment_status.
 *
 * Card details never touch this server: the provider hosts the payment page.
 */
interface PaymentGateway
{
    /** @return array{url:string, reference:string} hosted payment page for the amount */
    public function createPaymentLink(int $amountCents, string $currency, string $description, array $metadata): array;

    /** Verify a webhook signature and return a normalised event, or null if invalid. */
    public function parseWebhook(string $payload, string $signatureHeader): ?array;

    /** @return array{reference:string, status:string} */
    public function refund(string $paymentReference, int $amountCents, string $reason): array;
}
