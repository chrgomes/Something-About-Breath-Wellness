<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Validator;

/** Workshop / class registration with capacity and an optional waiting list. */
final class EventService
{
    public function __construct(private ?Notifier $notifier = null)
    {
        $this->notifier ??= new Notifier();
    }

    public static function spotsTaken(int $eventId): int
    {
        return (int) Database::value("SELECT COALESCE(SUM(participants), 0) FROM event_registrations WHERE event_id = ? AND status IN ('registered','attended')", [$eventId]);
    }

    public static function isOpen(array $event): bool
    {
        return $event['status'] === 'published'
            && (int) $event['registration_open'] === 1
            && strtotime($event['starts_at']) > time()
            && (!$event['registration_deadline'] || strtotime($event['registration_deadline']) > time());
    }

    /** @return array{ok:bool, errors?:array, error?:string, status?:string, reference?:string} */
    public function register(array $event, array $in): array
    {
        if (!self::isOpen($event)) {
            return ['ok' => false, 'error' => 'Registration for this event is closed.'];
        }
        $maxPer = max(1, (int) $event['max_per_registration']);
        $errors = Validator::make($in, [
            'first_name' => 'required|max:80',
            'last_name' => 'required|max:80',
            'email' => 'required|email',
            'phone' => 'nullable|phone',
            'participants' => "required|int|minval:1|maxval:$maxPer",
            'message' => 'nullable|max:1000',
            'accept_policies' => 'accepted',
        ], ['participants' => 'Number of places', 'accept_policies' => 'the policies and wellness disclaimer']);
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }
        $participants = (int) $in['participants'];

        $result = Database::transaction(function () use ($event, $in, $participants) {
            // Lock the event row so concurrent registrations cannot overfill it.
            $ev = Database::fetch('SELECT id, capacity, waitlist_enabled FROM events WHERE id = ? FOR UPDATE', [$event['id']]);
            $remaining = (int) $ev['capacity'] - self::spotsTaken((int) $ev['id']);
            if ($participants <= $remaining) {
                $status = 'registered';
            } elseif ((int) $ev['waitlist_enabled'] === 1) {
                $status = 'waitlisted';
            } else {
                return ['ok' => false, 'error' => $remaining > 0
                    ? "Only {$remaining} place" . ($remaining === 1 ? ' is' : 's are') . ' left.'
                    : 'Sorry — this event is full.'];
            }
            $clientId = BookingService::upsertClient($in);
            $already = Database::fetch("SELECT reference FROM event_registrations WHERE event_id = ? AND client_id = ? AND status IN ('registered','waitlisted')", [$ev['id'], $clientId]);
            if ($already) {
                return ['ok' => false, 'error' => 'You are already registered for this event (reference ' . $already['reference'] . ').'];
            }
            $reference = Reference::generate('EV', 'event_registrations');
            Database::insert('event_registrations', [
                'reference' => $reference,
                'event_id' => $ev['id'],
                'client_id' => $clientId,
                'participants' => $participants,
                'status' => $status,
                'message' => trim((string) ($in['message'] ?? '')) ?: null,
                'manage_token_hash' => hash('sha256', self::tokenFor($reference)),
            ]);
            return ['ok' => true, 'status' => $status, 'reference' => $reference];
        });

        if ($result['ok']) {
            $regId = (int) Database::value('SELECT id FROM event_registrations WHERE reference = ?', [$result['reference']]);
            \App\Services\Payments\PaymentService::recompute('registration', $regId);
            $payNote = $result['status'] === 'registered' ? (new \App\Services\Payments\PaymentService())->instructions('registration', $regId) : '';
            $vars = self::vars($event) + [
                'payment_instructions' => $payNote,
                'client_first_name' => trim((string) $in['first_name']),
                'client_name' => trim($in['first_name'] . ' ' . $in['last_name']),
                'client_email' => trim((string) $in['email']),
                'reference' => $result['reference'],
                'participants' => (string) $participants,
                'registration_status' => $result['status'] === 'registered' ? 'Registered' : 'Waiting list',
            ];
            $details = self::details($event) + ['Places' => (string) $participants, 'Reference' => $result['reference']];
            $this->notifier->send($result['status'] === 'registered' ? 'event_registration_received' : 'event_waitlisted', trim((string) $in['email']), $vars, 'event', (int) $event['id'], $details);
            $this->notifier->admin('admin_event_registration', $vars, 'event', (int) $event['id'], $details + ['Client' => $vars['client_name'], 'Email' => $vars['client_email'], 'Status' => $vars['registration_status']], absolute_url('/admin/events/' . $event['id'] . '/registrations'));
        }
        return $result;
    }

    public static function tokenFor(string $reference): string
    {
        return substr(hash_hmac('sha256', 'event-manage|' . $reference, (string) Config::get('app.secret')), 0, 48);
    }

    public static function manageUrl(string $reference): string
    {
        return absolute_url('/events/registration/' . rawurlencode($reference) . '?t=' . self::tokenFor($reference));
    }

    /** Registration (with event + client) for a private link, or null if the token is wrong. */
    public static function findRegistrationByToken(string $reference, string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }
        $r = Database::fetch(
            'SELECT r.*, c.first_name, c.last_name, c.email FROM event_registrations r JOIN clients c ON c.id = r.client_id WHERE r.reference = ?',
            [$reference]
        );
        return $r && hash_equals($r['manage_token_hash'], hash('sha256', $token)) ? $r : null;
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT e.*, l.name AS location_name, l.address_line AS location_address, l.city AS location_city, l.map_url AS location_map_url
             FROM events e LEFT JOIN locations l ON l.id = e.location_id WHERE e.id = ?',
            [$id]
        );
    }

    public static function locationText(array $e): string
    {
        if ($e['location_id'] && $e['location_name']) {
            return $e['location_name'] . ($e['location_address'] ? ' — ' . $e['location_address'] . ($e['location_city'] ? ', ' . $e['location_city'] : '') : '');
        }
        return (string) ($e['location_text'] ?: 'Location to be confirmed');
    }

    public static function vars(array $e): array
    {
        return Notifier::globalVars() + [
            'event_title' => $e['title'],
            'date' => format_date($e['starts_at']),
            'time' => format_time($e['starts_at']) . ' – ' . format_time($e['ends_at']),
            'location' => self::locationText($e),
            'cancellation_info' => (string) $e['cancellation_info'],
        ];
    }

    public static function details(array $e): array
    {
        return [
            'Event' => $e['title'],
            'Date' => format_date($e['starts_at']),
            'Time' => format_time($e['starts_at']) . ' – ' . format_time($e['ends_at']),
            'Location' => self::locationText($e),
            'Price' => price_label($e['pricing_type'], $e['price_cents'] !== null ? (int) $e['price_cents'] : null),
        ];
    }
}
