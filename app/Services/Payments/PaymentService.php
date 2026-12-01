<?php
declare(strict_types=1);

namespace App\Services\Payments;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Services\BookingService;
use App\Services\EventService;
use App\Services\Notifier;
use App\Services\Settings;
use RuntimeException;
use Throwable;

/**
 * Payments for bookings and workshop registrations.
 *
 * - "Payables" are confirmed bookings and registered workshop places.
 * - Amount owed: booking → amount_due_cents override, else price estimate + travel fee (quotes need an amount set
 *   by the practitioner); registration → event price (× places for per-person pricing).
 * - Optional deposit: the first online payment for a booking can be a percentage; later payments pay the balance.
 * - Status is always recomputed from the `payments` table, so repeated webhooks/returns can't double count.
 */
final class PaymentService
{
    public const TYPES = ['booking', 'registration'];
    public const MANUAL_METHODS = ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'eftpos' => 'EFTPOS', 'other' => 'Other'];

    /** @var array<string,PaymentGateway> */
    private array $gateways;
    private Notifier $notifier;

    /** @param PaymentGateway[]|null $gateways */
    public function __construct(?array $gateways = null, ?Notifier $notifier = null)
    {
        if ($gateways === null) {
            $http = new CurlHttpClient();
            $gateways = [new StripeGateway($http), new PayPalGateway($http)];
        }
        foreach ($gateways as $g) {
            $this->gateways[$g->key()] = $g;
        }
        $this->notifier = $notifier ?? new Notifier();
    }

    // ------------------------------------------------------------------ availability

    public static function enabled(): bool
    {
        return Settings::bool('payments_enabled');
    }

    /** Gateways that are switched on in Settings AND have keys in config. Stripe first. */
    public function activeGateways(): array
    {
        if (!self::enabled()) {
            return [];
        }
        $out = [];
        foreach (['stripe', 'paypal'] as $key) {
            $g = $this->gateways[$key] ?? null;
            if ($g && Settings::bool('payments_' . $key . '_enabled') && $g->isConfigured()) {
                $out[$key] = $g;
            }
        }
        return $out;
    }

    public function gateway(string $key): ?PaymentGateway
    {
        return $this->gateways[$key] ?? null;
    }

    // ------------------------------------------------------------------ payables

    /**
     * Normalised view of something that can be paid for.
     * @return array{type:string,id:int,reference:string,description:string,email:string,first_name:string,name:string,
     *   status:string,payable_status:bool,total_cents:?int,paid_cents:int,balance_cents:?int,payment_status:string,manage_url:string,
     *   vars:array,details:array,admin_url:string}|null
     */
    public static function payable(string $type, int $id): ?array
    {
        if ($type === 'booking') {
            $b = BookingService::find($id);
            if (!$b) {
                return null;
            }
            $total = self::bookingTotal($b);
            $paid = self::paidCents('booking', $id);
            return [
                'type' => 'booking', 'id' => $id, 'reference' => $b['reference'],
                'description' => $b['service_name'] . ' — ' . format_date($b['starts_at'], 'D j M Y, g:i a'),
                'email' => $b['email'], 'first_name' => $b['first_name'], 'name' => $b['first_name'] . ' ' . $b['last_name'],
                'status' => $b['status'],
                'payable_status' => in_array($b['status'], ['confirmed', 'reschedule_requested', 'completed'], true),
                'total_cents' => $total, 'paid_cents' => $paid,
                'balance_cents' => $total === null ? null : max(0, $total - $paid),
                'payment_status' => $b['payment_status'],
                'manage_url' => BookingService::manageUrl($b, BookingService::tokenFor($b['reference'])),
                'vars' => BookingService::vars($b), 'details' => BookingService::details($b),
                'admin_url' => absolute_url('/admin/bookings/' . $id),
            ];
        }
        if ($type === 'registration') {
            $r = Database::fetch(
                'SELECT r.*, c.first_name, c.last_name, c.email FROM event_registrations r JOIN clients c ON c.id = r.client_id WHERE r.id = ?',
                [$id]
            );
            $e = $r ? EventService::find((int) $r['event_id']) : null;
            if (!$r || !$e) {
                return null;
            }
            $total = self::registrationTotal($e, (int) $r['participants']);
            $paid = self::paidCents('registration', $id);
            return [
                'type' => 'registration', 'id' => $id, 'reference' => $r['reference'],
                'description' => $e['title'] . ' — ' . format_date($e['starts_at'], 'D j M Y') . ' (' . (int) $r['participants'] . ' place' . ((int) $r['participants'] === 1 ? '' : 's') . ')',
                'email' => $r['email'], 'first_name' => $r['first_name'], 'name' => $r['first_name'] . ' ' . $r['last_name'],
                'status' => $r['status'],
                'payable_status' => in_array($r['status'], ['registered', 'attended'], true) && $e['status'] !== 'cancelled',
                'total_cents' => $total, 'paid_cents' => $paid,
                'balance_cents' => $total === null ? null : max(0, $total - $paid),
                'payment_status' => $r['payment_status'],
                'manage_url' => EventService::manageUrl($r['reference']),
                'vars' => EventService::vars($e) + ['client_first_name' => $r['first_name'], 'client_name' => $r['first_name'] . ' ' . $r['last_name'], 'reference' => $r['reference'], 'service_name' => $e['title']],
                'details' => EventService::details($e) + ['Places' => (string) $r['participants'], 'Reference' => $r['reference']],
                'admin_url' => absolute_url('/admin/events/' . $e['id'] . '/registrations'),
            ];
        }
        return null;
    }

    public static function bookingTotal(array $b): ?int
    {
        if ($b['amount_due_cents'] !== null) {
            return (int) $b['amount_due_cents'];
        }
        if ($b['pricing_type'] === 'free') {
            return 0;
        }
        if ($b['price_cents'] === null || $b['pricing_type'] === 'quote') {
            return null; // needs an amount set by the practitioner
        }
        return (int) $b['price_cents'] + (int) $b['travel_fee_cents'];
    }

    public static function registrationTotal(array $e, int $places): ?int
    {
        if ($e['pricing_type'] === 'free') {
            return 0;
        }
        if ($e['price_cents'] === null || $e['pricing_type'] === 'quote') {
            return null;
        }
        return $e['pricing_type'] === 'per_person' ? (int) $e['price_cents'] * max(1, $places) : (int) $e['price_cents'];
    }

    /** Money received and kept (succeeded payments minus refunds). */
    public static function paidCents(string $type, int $id): int
    {
        return (int) Database::value(
            "SELECT COALESCE(SUM(amount_cents - refunded_cents), 0) FROM payments
             WHERE " . self::column($type) . " = ? AND status IN ('succeeded','partially_refunded','refunded')",
            [$id]
        );
    }

    /** How much an online payment would charge right now (deposit first, if configured). */
    public static function amountDueNow(array $p): int
    {
        if ($p['balance_cents'] === null || $p['balance_cents'] <= 0) {
            return 0;
        }
        $pct = max(0, min(100, Settings::int('payments_deposit_percent')));
        $anyPayment = (int) Database::value(
            "SELECT COUNT(*) FROM payments WHERE " . self::column($p['type']) . " = ? AND status IN ('succeeded','partially_refunded','refunded')",
            [$p['id']]
        ) > 0;
        if ($p['type'] === 'booking' && $pct > 0 && $pct < 100 && !$anyPayment) {
            return max(100, (int) round($p['total_cents'] * $pct / 100));
        }
        return (int) $p['balance_cents'];
    }

    public function canPayOnline(array $p): bool
    {
        return $p['payable_status'] && $this->activeGateways() && self::amountDueNow($p) > 0;
    }

    // ------------------------------------------------------------------ checkout

    /** @return array{ok:bool, url?:string, error?:string} */
    public function startCheckout(string $type, int $id, string $provider): array
    {
        $p = self::payable($type, $id);
        $gateway = $this->activeGateways()[$provider] ?? null;
        if (!$p || !$gateway) {
            return ['ok' => false, 'error' => 'Online payment is not available right now. Please contact us.'];
        }
        if (!$p['payable_status']) {
            return ['ok' => false, 'error' => 'Payment opens once your booking is confirmed.'];
        }
        $amount = self::amountDueNow($p);
        if ($amount <= 0) {
            return ['ok' => false, 'error' => $p['balance_cents'] === null ? 'The amount for this booking has not been set yet — we will be in touch.' : 'Nothing is owing — thank you!'];
        }
        if ($amount < 100) {
            return ['ok' => false, 'error' => 'This amount is too small to pay online. Please contact us.'];
        }
        $kind = $p['paid_cents'] > 0 ? 'balance' : ($amount < (int) $p['total_cents'] ? 'deposit' : 'full');

        $paymentId = Database::insert('payments', [
            self::column($type) => $id, 'kind' => $kind, 'amount_cents' => $amount, 'currency' => 'NZD',
            'provider' => $provider, 'status' => 'pending',
        ]);
        $payment = Database::fetch('SELECT * FROM payments WHERE id = ?', [$paymentId]);
        try {
            $checkout = $gateway->createCheckout($payment, $p, self::returnUrl($provider, $paymentId), self::cancelUrl($paymentId));
        } catch (Throwable $e) {
            Logger::error('Checkout could not start', ['provider' => $provider, 'payment_id' => $paymentId, 'error' => $e->getMessage()]);
            Database::update('payments', ['status' => 'failed', 'note' => mb_substr($e->getMessage(), 0, 480)], ['id' => $paymentId]);
            return ['ok' => false, 'error' => 'We could not start the payment just now. Please try again or choose another payment method.'];
        }
        Database::update('payments', ['provider_reference' => $checkout['reference']], ['id' => $paymentId]);
        return ['ok' => true, 'url' => $checkout['url']];
    }

    /** Client returned from Stripe/PayPal. @return array{ok:bool, message:string, redirect:string} */
    public function handleReturn(string $provider, int $paymentId, string $sig, array $query): array
    {
        $payment = $this->verifiedPayment($paymentId, $sig, $provider);
        if (!$payment) {
            return ['ok' => false, 'message' => 'This payment link is not valid.', 'redirect' => '/'];
        }
        $p = self::payable($payment['booking_id'] ? 'booking' : 'registration', (int) ($payment['booking_id'] ?: $payment['event_registration_id']));
        $back = $p ? $p['manage_url'] : '/';
        if ($payment['status'] === 'succeeded') {
            return ['ok' => true, 'message' => 'Thank you — your payment has been received.', 'redirect' => $back];
        }
        try {
            $result = $this->gateways[$provider]->confirmReturn($payment, $query);
        } catch (Throwable $e) {
            Logger::error('Payment confirmation failed', ['provider' => $provider, 'payment_id' => $paymentId, 'error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'We could not confirm your payment yet. If you were charged, it will be confirmed shortly — please check your email.', 'redirect' => $back];
        }
        if ($result['status'] === 'succeeded') {
            $this->markSucceeded($payment, $result);
            return ['ok' => true, 'message' => 'Thank you — your payment of ' . money((int) $result['amount_cents']) . ' has been received. A receipt is on its way.', 'redirect' => $back];
        }
        if ($result['status'] === 'pending') {
            return ['ok' => true, 'message' => 'Your payment is processing. We will email you as soon as it is confirmed.', 'redirect' => $back];
        }
        Database::update('payments', ['status' => 'failed'], ['id' => $paymentId]);
        return ['ok' => false, 'message' => 'The payment was not completed. You have not been charged — please try again.', 'redirect' => $back];
    }

    /** Client cancelled on the provider's page. */
    public function handleCancel(int $paymentId, string $sig): string
    {
        $payment = $this->verifiedPayment($paymentId, $sig, null);
        if (!$payment) {
            return '/';
        }
        if ($payment['status'] === 'pending') {
            Database::update('payments', ['status' => 'cancelled'], ['id' => $paymentId]);
        }
        $p = self::payable($payment['booking_id'] ? 'booking' : 'registration', (int) ($payment['booking_id'] ?: $payment['event_registration_id']));
        return $p ? $p['manage_url'] : '/';
    }

    // ------------------------------------------------------------------ webhooks

    /** @return int HTTP status for the provider (2xx = processed or safely ignored) */
    public function handleWebhook(string $provider, string $payload, array $headers): int
    {
        $gateway = $this->gateways[$provider] ?? null;
        if (!$gateway || !$gateway->isConfigured()) {
            return 404;
        }
        try {
            $event = $gateway->parseWebhook($payload, $headers);
        } catch (Throwable $e) {
            Logger::error('Webhook verification error', ['provider' => $provider, 'error' => $e->getMessage()]);
            return 500; // provider will retry
        }
        if (!$event || empty($event['verified'])) {
            Logger::warning('Rejected unverified payment webhook', ['provider' => $provider]);
            return 400;
        }
        // Idempotency: each provider event is processed once.
        if (Database::value('SELECT 1 FROM payment_transactions WHERE provider = ? AND provider_event_id = ?', [$provider, $event['event_id']])) {
            return 200;
        }
        $payment = null;
        foreach ($event['match'] ?? [] as $col => $value) {
            if ($value !== '' && in_array($col, ['provider_reference', 'provider_payment_id'], true)) {
                $payment = Database::fetch("SELECT * FROM payments WHERE provider = ? AND `$col` = ?", [$provider, $value]);
            }
        }
        try {
            if ($payment) {
                match ($event['kind']) {
                    'succeeded' => $this->markSucceeded($payment, $event),
                    'refunded' => $this->syncProviderRefund($payment, $event),
                    'expired' => $payment['status'] === 'pending' ? Database::update('payments', ['status' => 'cancelled'], ['id' => $payment['id']]) : null,
                    default => null,
                };
            }
            Database::insert('payment_transactions', [
                'payment_id' => $payment['id'] ?? null, 'provider' => $provider, 'event_type' => mb_substr((string) $event['event_type'], 0, 80),
                'provider_event_id' => mb_substr((string) $event['event_id'], 0, 120),
                'summary' => $payment ? null : 'No matching payment on this site',
            ]);
        } catch (Throwable $e) {
            Logger::error('Webhook processing failed', ['provider' => $provider, 'error' => $e->getMessage()]);
            return 500;
        }
        return 200;
    }

    // ------------------------------------------------------------------ state changes

    /** Idempotent: record a successful payment, update status, send receipts. */
    public function markSucceeded(array $payment, array $result): void
    {
        $changed = Database::transaction(function () use ($payment, $result) {
            $row = Database::fetch('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$payment['id']]);
            if (!$row || $row['status'] === 'succeeded' || in_array($row['status'], ['refunded', 'partially_refunded'], true)) {
                return false;
            }
            $amount = (int) ($result['amount_cents'] ?? 0) ?: (int) $row['amount_cents'];
            if ($amount !== (int) $row['amount_cents']) {
                Logger::warning('Provider amount differs from requested amount', ['payment_id' => $row['id'], 'requested' => $row['amount_cents'], 'received' => $amount]);
            }
            Database::update('payments', [
                'status' => 'succeeded', 'amount_cents' => $amount, 'paid_at' => date('Y-m-d H:i:s'),
                'provider_payment_id' => $result['provider_payment_id'] ?? $row['provider_payment_id'],
                'receipt_url' => $result['receipt_url'] ?? $row['receipt_url'],
                'payer_email' => isset($result['payer_email']) ? mb_substr((string) $result['payer_email'], 0, 190) : $row['payer_email'],
            ], ['id' => $row['id']]);
            return true;
        });
        if (!$changed) {
            return;
        }
        $fresh = Database::fetch('SELECT * FROM payments WHERE id = ?', [$payment['id']]);
        [$type, $id] = self::owner($fresh);
        self::recompute($type, $id);
        $this->afterPayment($fresh, $type, $id);
    }

    public function recordManual(string $type, int $id, int $amountCents, string $method, string $note, ?int $adminId): array
    {
        if (!self::payable($type, $id)) {
            return ['ok' => false, 'error' => 'Not found.'];
        }
        if ($amountCents <= 0 || !array_key_exists($method, self::MANUAL_METHODS)) {
            return ['ok' => false, 'error' => 'Enter an amount and how it was paid.'];
        }
        $pid = Database::insert('payments', [
            self::column($type) => $id, 'kind' => 'manual', 'amount_cents' => $amountCents, 'currency' => 'NZD',
            'provider' => $method, 'status' => 'succeeded', 'note' => mb_substr($note, 0, 500) ?: null,
            'admin_user_id' => $adminId, 'paid_at' => date('Y-m-d H:i:s'),
        ]);
        self::recompute($type, $id);
        $this->afterPayment(Database::fetch('SELECT * FROM payments WHERE id = ?', [$pid]), $type, $id, false);
        return ['ok' => true, 'message' => money($amountCents) . ' recorded.'];
    }

    /** Refund through the provider (or record a manual refund for cash/bank payments). */
    public function refund(int $paymentId, int $amountCents, string $reason, ?int $adminId, bool $notify = true): array
    {
        $payment = Database::fetch('SELECT * FROM payments WHERE id = ?', [$paymentId]);
        if (!$payment || !in_array($payment['status'], ['succeeded', 'partially_refunded'], true)) {
            return ['ok' => false, 'error' => 'Only completed payments can be refunded.'];
        }
        $refundable = (int) $payment['amount_cents'] - (int) $payment['refunded_cents'];
        if ($amountCents <= 0 || $amountCents > $refundable) {
            return ['ok' => false, 'error' => 'The refund must be between $0.01 and ' . money($refundable) . '.'];
        }
        $reference = null;
        $status = 'succeeded';
        if (isset($this->gateways[$payment['provider']])) {
            try {
                $r = $this->gateways[$payment['provider']]->refund($payment, $amountCents, $reason);
                $reference = $r['reference'] ?: null;
                $status = $r['status'];
            } catch (Throwable $e) {
                Logger::error('Refund failed', ['payment_id' => $paymentId, 'error' => $e->getMessage()]);
                return ['ok' => false, 'error' => 'The refund could not be processed: ' . $e->getMessage()];
            }
        }
        Database::transaction(function () use ($payment, $amountCents, $reason, $adminId, $reference, $status) {
            Database::insert('refunds', [
                'payment_id' => $payment['id'], 'amount_cents' => $amountCents, 'reason' => mb_substr($reason, 0, 300) ?: null,
                'provider_reference' => $reference, 'status' => $status === 'succeeded' ? 'succeeded' : 'pending', 'admin_user_id' => $adminId,
            ]);
            self::applyRefundTotal((int) $payment['id']);
        });
        [$type, $id] = self::owner($payment);
        self::recompute($type, $id);
        if ($notify) {
            $p = self::payable($type, $id);
            $this->notifier->send('payment_refunded', $p['email'], $p['vars'] + [
                'amount' => money($amountCents), 'payment_method' => self::methodLabel($payment['provider']), 'message' => $reason,
            ], $type, $id);
        }
        return ['ok' => true, 'message' => 'Refund of ' . money($amountCents) . ($status === 'succeeded' ? ' issued.' : ' requested — the provider is processing it.')];
    }

    /** Refund made in the provider's dashboard (or our own refund echoed back): keep totals in sync. */
    private function syncProviderRefund(array $payment, array $event): void
    {
        if (isset($event['refund_id'])) { // PayPal: one event per refund
            if ($event['refund_id'] === '' || Database::value('SELECT 1 FROM refunds WHERE provider_reference = ?', [$event['refund_id']])) {
                return;
            }
            Database::insert('refunds', ['payment_id' => $payment['id'], 'amount_cents' => (int) $event['refund_amount_cents'], 'provider_reference' => $event['refund_id'], 'reason' => 'Refunded in PayPal']);
        } elseif (isset($event['refunded_total_cents'])) { // Stripe: cumulative total
            $recorded = (int) Database::value("SELECT COALESCE(SUM(amount_cents),0) FROM refunds WHERE payment_id = ? AND status <> 'failed'", [$payment['id']]);
            $missing = (int) $event['refunded_total_cents'] - $recorded;
            if ($missing <= 0) {
                Database::query("UPDATE refunds SET status = 'succeeded' WHERE payment_id = ? AND status = 'pending'", [$payment['id']]);
            } else {
                Database::insert('refunds', ['payment_id' => $payment['id'], 'amount_cents' => $missing, 'reason' => 'Refunded in Stripe']);
            }
        }
        self::applyRefundTotal((int) $payment['id']);
        [$type, $id] = self::owner($payment);
        self::recompute($type, $id);
    }

    private static function applyRefundTotal(int $paymentId): void
    {
        $p = Database::fetch('SELECT amount_cents FROM payments WHERE id = ?', [$paymentId]);
        $refunded = min((int) $p['amount_cents'], (int) Database::value("SELECT COALESCE(SUM(amount_cents),0) FROM refunds WHERE payment_id = ? AND status <> 'failed'", [$paymentId]));
        Database::update('payments', [
            'refunded_cents' => $refunded,
            'status' => $refunded <= 0 ? 'succeeded' : ($refunded >= (int) $p['amount_cents'] ? 'refunded' : 'partially_refunded'),
        ], ['id' => $paymentId]);
    }

    /** Recalculate payment_status on the booking / registration. */
    public static function recompute(string $type, int $id): string
    {
        $p = self::payable($type, $id);
        if (!$p) {
            return 'not_required';
        }
        $received = (int) Database::value("SELECT COALESCE(SUM(amount_cents),0) FROM payments WHERE " . self::column($type) . " = ? AND status IN ('succeeded','partially_refunded','refunded')", [$id]);
        $refunded = (int) Database::value("SELECT COALESCE(SUM(refunded_cents),0) FROM payments WHERE " . self::column($type) . " = ?", [$id]);
        $kept = $received - $refunded;
        $total = $p['total_cents'];

        $status = match (true) {
            $received > 0 && $kept <= 0 => 'refunded',
            $refunded > 0 => 'partially_refunded',
            $total !== null && $total > 0 && $kept >= $total => 'paid',
            $kept > 0 => 'deposit_paid',
            ($total === null || $total > 0) && self::enabled() && $p['payable_status'] => 'unpaid',
            default => 'not_required',
        };
        Database::update($type === 'booking' ? 'bookings' : 'event_registrations', ['payment_status' => $status], ['id' => $id]);
        return $status;
    }

    private function afterPayment(array $payment, string $type, int $id, bool $emailClient = true): void
    {
        $p = self::payable($type, $id);
        $vars = $p['vars'] + [
            'amount' => money((int) $payment['amount_cents']),
            'payment_method' => self::methodLabel($payment['provider']),
            'balance' => $p['balance_cents'] === null ? 'to be confirmed' : money((int) $p['balance_cents']),
        ];
        if ($type === 'booking') {
            BookingService::addNote($id, $payment['admin_user_id'] ? (int) $payment['admin_user_id'] : null, 'Payment received: ' . $vars['amount'] . ' by ' . $vars['payment_method'] . '.');
        }
        if ($emailClient) {
            $this->notifier->send('payment_received', $p['email'], $vars, $type, $id, $p['details'], $p['manage_url']);
        }
        $this->notifier->admin('admin_payment_received', $vars, $type, $id, $p['details'] + ['Client' => $p['name'], 'Email' => $p['email']], $p['admin_url']);
    }

    /** Email the client a link to pay. */
    public function sendPaymentRequest(string $type, int $id): array
    {
        $p = self::payable($type, $id);
        if (!$p || !$this->canPayOnline($p)) {
            return ['ok' => false, 'error' => $p && $p['balance_cents'] === null ? 'Set the amount owed first.' : 'Online payment is not available for this (check status, amount owed and Settings → Payments).'];
        }
        $ok = $this->notifier->send('payment_request', $p['email'], $p['vars'] + [
            'amount_due' => money(self::amountDueNow($p)),
            'bank_transfer' => self::bankTransferText($p),
        ], $type, $id, $p['details'], $p['manage_url']);
        return $ok ? ['ok' => true, 'message' => 'Payment link emailed to ' . $p['email'] . '.'] : ['ok' => false, 'error' => 'The email could not be sent — check the notification log.'];
    }

    // ------------------------------------------------------------------ text for emails & pages

    /** Paragraph for confirmation emails ({{payment_instructions}}). Empty when nothing is owed. */
    public function instructions(string $type, int $id): string
    {
        $p = self::payable($type, $id);
        if (!$p || !$p['payable_status'] || ($p['balance_cents'] !== null && $p['balance_cents'] <= 0)) {
            return '';
        }
        $lines = [];
        $due = self::amountDueNow($p);
        if ($due > 0 && $this->activeGateways()) {
            $deposit = $due < (int) $p['balance_cents'];
            $lines[] = ($deposit ? 'A deposit of ' . money($due) . ' is due now (total ' . money((int) $p['total_cents']) . ').' : 'Amount due: ' . money($due) . '.')
                . ' You can pay securely online by card or PayPal from your booking page: ' . $p['manage_url'];
        } elseif ($p['balance_cents'] === null) {
            $lines[] = 'We will confirm the amount for this booking separately.';
        }
        if ($bank = self::bankTransferText($p)) {
            $lines[] = $bank;
        }
        return implode("\n\n", $lines);
    }

    public static function bankTransferText(array $p): string
    {
        $details = trim(Settings::get('payments_bank_details'));
        return $details === '' ? '' : "Prefer bank transfer? " . $details . ' Please use ' . $p['reference'] . ' as the reference.';
    }

    public static function methodLabel(string $provider): string
    {
        return ['stripe' => 'card (Stripe)', 'paypal' => 'PayPal'][$provider] ?? strtolower(self::MANUAL_METHODS[$provider] ?? $provider);
    }

    // ------------------------------------------------------------------ helpers

    public static function returnUrl(string $provider, int $paymentId): string
    {
        return absolute_url('/payments/return/' . $provider . '?p=' . $paymentId . '&s=' . self::sign($paymentId));
    }

    public static function cancelUrl(int $paymentId): string
    {
        return absolute_url('/payments/cancel?p=' . $paymentId . '&s=' . self::sign($paymentId));
    }

    public static function sign(int $paymentId): string
    {
        return substr(hash_hmac('sha256', 'payment|' . $paymentId, (string) Config::get('app.secret')), 0, 32);
    }

    private function verifiedPayment(int $paymentId, string $sig, ?string $provider): ?array
    {
        if (!hash_equals(self::sign($paymentId), $sig)) {
            return null;
        }
        $payment = Database::fetch('SELECT * FROM payments WHERE id = ?', [$paymentId]);
        if (!$payment || ($provider !== null && $payment['provider'] !== $provider) || !isset($this->gateways[$payment['provider']])) {
            return null;
        }
        return $payment;
    }

    /** @return array{0:string,1:int} */
    private static function owner(array $payment): array
    {
        return $payment['booking_id'] ? ['booking', (int) $payment['booking_id']] : ['registration', (int) $payment['event_registration_id']];
    }

    private static function column(string $type): string
    {
        return match ($type) {
            'booking' => 'booking_id',
            'registration' => 'event_registration_id',
            default => throw new RuntimeException('Unknown payable type'),
        };
    }
}
