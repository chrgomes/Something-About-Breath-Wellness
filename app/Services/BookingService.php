<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Validator;
use App\Services\Payments\PaymentService;
use DateTimeImmutable;
use RuntimeException;

/**
 * Request-to-book workflow.
 *
 *   pending ──confirm──▶ confirmed ──complete──▶ completed
 *      │                    │  ▲
 *      │ decline            │  │ reschedule (admin sets new time) / client accepts proposal
 *      ▼                    ▼  │
 *   declined        reschedule_requested  (client asked to move it, or practitioner proposed a new time)
 *
 *   pending / confirmed / reschedule_requested ──cancel──▶ cancelled
 */
final class BookingService
{
    public const SESSION_TYPES = ['individual', 'couples', 'small_group', 'group', 'corporate', 'custom'];
    public const LOCATION_TYPES = ['in_home', 'studio', 'outdoor'];
    public const ACTIVE = ['pending', 'confirmed', 'reschedule_requested'];

    private Notifier $notifier;

    public function __construct(private ?AvailabilityService $availability = null, ?Notifier $notifier = null)
    {
        $this->availability ??= new AvailabilityService();
        $this->notifier = $notifier ?? new Notifier();
    }

    // ------------------------------------------------------------------
    // Catalogue helpers used by the booking page API
    // ------------------------------------------------------------------

    public static function bookableServices(): array
    {
        $rows = Database::fetchAll(
            "SELECT s.*, c.name AS category_name FROM services s
             LEFT JOIN service_categories c ON c.id = s.category_id
             WHERE s.is_active = 1 AND s.booking_enabled = 1
             ORDER BY c.sort_order, c.name, s.sort_order, s.name"
        );
        $out = [];
        foreach ($rows as $s) {
            $locations = self::locationOptions((int) $s['id'], (int) $s['duration_minutes']);
            if (!$locations) {
                continue;
            }
            $out[] = self::publicService($s) + ['locations' => $locations];
        }
        return $out;
    }

    public static function publicService(array $s): array
    {
        return [
            'id' => (int) $s['id'],
            'name' => $s['name'],
            'slug' => $s['slug'],
            'category' => $s['category_name'] ?? null,
            'short_description' => str_replace('[Placeholder]', '', (string) $s['short_description']),
            'duration_minutes' => (int) $s['duration_minutes'],
            'duration_label' => duration_label((int) $s['duration_minutes']),
            'pricing_type' => $s['pricing_type'],
            'price_cents' => $s['price_cents'] !== null ? (int) $s['price_cents'] : null,
            'price_label' => price_label($s['pricing_type'], $s['price_cents'] !== null ? (int) $s['price_cents'] : null),
            'session_types' => array_values(array_filter(explode(',', (string) $s['session_types']))),
            'min_participants' => (int) $s['min_participants'],
            'max_participants' => (int) $s['max_participants'],
            'preparation' => (string) $s['preparation'],
        ];
    }

    /** Delivery formats a service can be booked in, with selectable locations. */
    public static function locationOptions(int $serviceId, int $durationMinutes = 0): array
    {
        $rows = Database::fetchAll('SELECT location_type, location_id FROM service_location_options WHERE service_id = ?', [$serviceId]);
        $byType = [];
        foreach ($rows as $r) {
            $byType[$r['location_type']][] = $r['location_id'] !== null ? (int) $r['location_id'] : null;
        }
        $out = [];
        foreach (self::LOCATION_TYPES as $type) {
            if (!isset($byType[$type])) {
                continue;
            }
            if ($type === 'in_home') {
                $min = Settings::int('in_home_min_minutes');
                if (!Settings::bool('in_home_enabled') || ($durationMinutes && $min && $durationMinutes < $min)) {
                    continue;
                }
                $out[] = [
                    'type' => 'in_home', 'label' => location_type_label('in_home'), 'locations' => [],
                    'travel_fee_cents' => dollars_to_cents(Settings::get('in_home_travel_fee')) ?? 0,
                    'note' => Settings::get('in_home_travel_note'),
                ];
                continue;
            }
            if ($type === 'outdoor' && !Settings::bool('outdoor_enabled')) {
                continue;
            }
            $ids = $byType[$type];
            if (in_array(null, $ids, true)) {
                $locs = Database::fetchAll('SELECT id, name, address_line, city FROM locations WHERE type = ? AND is_active = 1 ORDER BY sort_order, name', [$type]);
            } else {
                $in = implode(',', array_map('intval', $ids));
                $locs = Database::fetchAll("SELECT id, name, address_line, city FROM locations WHERE type = ? AND is_active = 1 AND id IN ($in) ORDER BY sort_order, name", [$type]);
            }
            if ($type === 'studio' && !$locs) {
                continue; // a studio session needs a studio
            }
            $out[] = [
                'type' => $type,
                'label' => location_type_label($type),
                'locations' => array_map(static fn ($l) => [
                    'id' => (int) $l['id'], 'name' => $l['name'],
                    'address' => trim(implode(', ', array_filter([$l['address_line'], $l['city']]))),
                ], $locs),
                'note' => $type === 'outdoor' ? 'Exact meeting point confirmed by email.' : null,
            ];
        }
        return $out;
    }

    /** @return array{0:?int,1:int} [session estimate in cents (null = quote), travel fee cents] */
    public static function estimate(array $service, int $participants, string $locationType): array
    {
        $price = $service['price_cents'] !== null ? (int) $service['price_cents'] : null;
        $estimate = match ($service['pricing_type']) {
            'free' => 0,
            'quote' => null,
            'per_person' => $price !== null ? $price * max(1, $participants) : null,
            default => $price,
        };
        $travel = $locationType === 'in_home' ? (dollars_to_cents(Settings::get('in_home_travel_fee')) ?? 0) : 0;
        return [$estimate, $travel];
    }

    // ------------------------------------------------------------------
    // Client creates a request
    // ------------------------------------------------------------------

    /**
     * @return array{ok:bool, errors?:array, error?:string, booking?:array, token?:string}
     */
    public function create(array $in, string $ip): array
    {
        if (!Settings::bool('booking_enabled')) {
            return ['ok' => false, 'error' => 'Online booking is paused right now. Please get in touch through the contact page.'];
        }

        $errors = Validator::make($in, [
            'service_id' => 'required|int',
            'session_type' => 'required|in:' . implode(',', self::SESSION_TYPES),
            'location_type' => 'required|in:' . implode(',', self::LOCATION_TYPES),
            'location_id' => 'nullable|int',
            'date' => 'required|date',
            'time' => 'required|time',
            'first_name' => 'required|max:80',
            'last_name' => 'required|max:80',
            'email' => 'required|email',
            'phone' => 'required|phone',
            'participants' => 'required|int|minval:1|maxval:500',
            'preferred_contact' => 'nullable|in:email,phone,text',
            'message' => 'nullable|max:2000',
            'preferences' => 'nullable|max:500',
            'accept_policies' => 'accepted',
        ], [
            'service_id' => 'Service', 'session_type' => 'Session type', 'location_type' => 'Location',
            'first_name' => 'First name', 'last_name' => 'Last name', 'participants' => 'Number of participants',
            'accept_policies' => 'the booking and cancellation policies and wellness disclaimer',
        ]);
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        $service = Database::fetch('SELECT * FROM services WHERE id = ? AND is_active = 1 AND booking_enabled = 1', [(int) $in['service_id']]);
        if (!$service) {
            return ['ok' => false, 'errors' => ['service_id' => 'Please choose an available service.']];
        }

        $sessionType = (string) $in['session_type'];
        if (!in_array($sessionType, explode(',', (string) $service['session_types']), true)) {
            return ['ok' => false, 'errors' => ['session_type' => 'That session type is not offered for this service.']];
        }

        // Participants
        $participants = (int) $in['participants'];
        $min = max(1, (int) $service['min_participants']);
        $max = max($min, (int) $service['max_participants']);
        if ($sessionType === 'individual') {
            $participants = 1;
        } elseif ($sessionType === 'couples') {
            $participants = 2;
        }
        if ($participants > $max || ($sessionType !== 'individual' && $participants < $min)) {
            return ['ok' => false, 'errors' => ['participants' => "This service is for {$min}–{$max} participants."]];
        }

        // Location
        $locationType = (string) $in['location_type'];
        $options = self::locationOptions((int) $service['id'], (int) $service['duration_minutes']);
        $option = null;
        foreach ($options as $o) {
            if ($o['type'] === $locationType) {
                $option = $o;
            }
        }
        if (!$option) {
            return ['ok' => false, 'errors' => ['location_type' => 'That location is not available for this service.']];
        }
        $locationId = isset($in['location_id']) && $in['location_id'] !== '' ? (int) $in['location_id'] : null;
        if ($option['locations']) {
            $validIds = array_column($option['locations'], 'id');
            if (count($validIds) === 1 && $locationId === null) {
                $locationId = $validIds[0];
            }
            if (!in_array($locationId, $validIds, true)) {
                return ['ok' => false, 'errors' => ['location_id' => 'Please choose a location.']];
            }
        } else {
            $locationId = null;
        }

        $address = $city = $postal = null;
        if ($locationType === 'in_home') {
            $addrErrors = Validator::make($in, [
                'address_line' => 'required|max:190', 'city' => 'required|max:100', 'postal_code' => 'required|postal',
            ], ['address_line' => 'Street address', 'postal_code' => 'Postcode']);
            if ($addrErrors) {
                return ['ok' => false, 'errors' => $addrErrors];
            }
            $address = trim((string) $in['address_line']);
            $city = trim((string) $in['city']);
            $postal = preg_replace('/\s+/', '', (string) $in['postal_code']);
            if (!self::postalAllowed($postal)) {
                return ['ok' => false, 'errors' => ['postal_code' => 'Sorry — that address is outside the in-home service area. Studio or outdoor sessions may be an option, or get in touch to ask.']];
            }
        }

        $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $in['date'] . ' ' . substr((string) $in['time'], 0, 5));
        if (!$start) {
            return ['ok' => false, 'errors' => ['time' => 'Please choose a time.']];
        }
        $end = $start->modify('+' . (int) $service['duration_minutes'] . ' minutes');
        [$estimate, $travel] = self::estimate($service, $participants, $locationType);

        // Serialise booking creation so two people cannot take the same slot at the same moment.
        $lock = 'wellness_booking_' . Database::value('SELECT DATABASE()');
        if ((int) Database::value('SELECT GET_LOCK(?, 10)', [$lock]) !== 1) {
            return ['ok' => false, 'error' => 'The booking system is busy. Please try again in a moment.'];
        }
        try {
            $reason = $this->availability->checkClientSlot($service, $locationType, $locationId, $start);
            if ($reason !== null) {
                return ['ok' => false, 'errors' => ['time' => $reason]];
            }

            $reference = Reference::generate('BK', 'bookings');
            $token = self::tokenFor($reference);
            $booking = Database::transaction(function () use ($in, $service, $sessionType, $locationType, $locationId, $address, $city, $postal, $participants, $start, $end, $estimate, $travel, $token, $reference, $ip) {
                $clientId = self::upsertClient($in);
                $id = Database::insert('bookings', [
                    'reference' => $reference,
                    'client_id' => $clientId,
                    'service_id' => (int) $service['id'],
                    'service_name' => $service['name'],
                    'session_type' => $sessionType,
                    'location_type' => $locationType,
                    'location_id' => $locationId,
                    'address_line' => $address,
                    'city' => $city,
                    'postal_code' => $postal,
                    'participants' => $participants,
                    'starts_at' => $start->format('Y-m-d H:i:s'),
                    'ends_at' => $end->format('Y-m-d H:i:s'),
                    'status' => 'pending',
                    'pricing_type' => $service['pricing_type'],
                    'price_cents' => $estimate,
                    'travel_fee_cents' => $travel,
                    'client_message' => self::nullIfEmpty($in['message'] ?? null),
                    'preferences' => self::nullIfEmpty($in['preferences'] ?? null),
                    'manage_token_hash' => hash('sha256', $token),
                    'policies_accepted_at' => date('Y-m-d H:i:s'),
                    'source_ip_hash' => ip_hash($ip),
                ]);
                Database::update('clients', ['last_booking_at' => date('Y-m-d H:i:s')], ['id' => $clientId]);
                self::history($id, null, 'pending', 'client', null, 'Booking request submitted');
                return self::find($id);
            });
        } finally {
            Database::query('SELECT RELEASE_LOCK(?)', [$lock]);
        }

        $vars = self::vars($booking) + ['manage_url' => self::manageUrl($booking, $token)];
        $this->notifier->send('booking_received', $booking['email'], $vars, 'booking', (int) $booking['id'], self::details($booking), $vars['manage_url']);
        $this->notifier->admin('admin_new_booking', $vars + ['client_message' => (string) $booking['client_message']], 'booking', (int) $booking['id'], self::details($booking, true), absolute_url('/admin/bookings/' . $booking['id']));

        return ['ok' => true, 'booking' => $booking, 'token' => $token];
    }

    // ------------------------------------------------------------------
    // Practitioner actions
    // ------------------------------------------------------------------

    /** @return array{ok:bool,error?:string,message?:string} */
    public function adminAction(int $bookingId, string $action, array $in, int $adminId): array
    {
        $b = self::find($bookingId);
        if (!$b) {
            return ['ok' => false, 'error' => 'Booking not found.'];
        }
        $status = $b['status'];
        $notify = !empty($in['notify_client']);
        $comment = trim((string) ($in['comment'] ?? ''));
        $manageUrl = null;

        switch ($action) {
            case 'confirm':
                if (!in_array($status, ['pending', 'reschedule_requested'], true)) {
                    return ['ok' => false, 'error' => 'Only pending bookings can be confirmed.'];
                }
                $conflicts = $this->availability->firmConflicts(new DateTimeImmutable($b['starts_at']), new DateTimeImmutable($b['ends_at']), $b['location_type'], $bookingId);
                if ($conflicts) {
                    return ['ok' => false, 'error' => 'This time conflicts with ' . $conflicts[0]['label'] . ' (' . format_datetime($conflicts[0]['starts_at']) . '), including buffer time. Reschedule one of them first.'];
                }
                $this->setStatus($b, 'confirmed', 'admin', $adminId, $comment ?: null, ['confirmed_at' => date('Y-m-d H:i:s'), 'proposed_starts_at' => null, 'reschedule_note' => null]);
                $template = 'booking_confirmed';
                $notify = true;
                break;

            case 'decline':
                if (!in_array($status, ['pending', 'reschedule_requested'], true)) {
                    return ['ok' => false, 'error' => 'Only pending bookings can be declined.'];
                }
                $this->setStatus($b, 'declined', 'admin', $adminId, $comment ?: null, ['cancellation_reason' => $comment ?: null]);
                $template = 'booking_declined';
                break;

            case 'cancel':
                if (!in_array($status, self::ACTIVE, true)) {
                    return ['ok' => false, 'error' => 'This booking is not active.'];
                }
                $this->setStatus($b, 'cancelled', 'admin', $adminId, $comment ?: null, ['cancelled_at' => date('Y-m-d H:i:s'), 'cancellation_reason' => $comment ?: null]);
                $template = 'booking_cancelled';
                break;

            case 'complete':
                if ($status !== 'confirmed') {
                    return ['ok' => false, 'error' => 'Only confirmed bookings can be marked completed.'];
                }
                $this->setStatus($b, 'completed', 'admin', $adminId, $comment ?: null);
                $template = null;
                $notify = false;
                break;

            case 'propose':
            case 'reschedule':
                if (!in_array($status, self::ACTIVE, true)) {
                    return ['ok' => false, 'error' => 'This booking is not active.'];
                }
                $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i', trim(($in['date'] ?? '') . ' ' . substr((string) ($in['time'] ?? ''), 0, 5)));
                if (!$start) {
                    return ['ok' => false, 'error' => 'Choose a valid date and time.'];
                }
                $duration = (strtotime($b['ends_at']) - strtotime($b['starts_at'])) / 60;
                $end = $start->modify('+' . (int) $duration . ' minutes');
                $conflicts = $this->availability->firmConflicts($start, $end, $b['location_type'], $bookingId);
                if ($conflicts) {
                    return ['ok' => false, 'error' => 'That time conflicts with ' . $conflicts[0]['label'] . ' (' . format_datetime($conflicts[0]['starts_at']) . ').'];
                }
                if ($action === 'propose') {
                    $this->setStatus($b, 'reschedule_requested', 'admin', $adminId, 'Proposed ' . $start->format('Y-m-d H:i') . ($comment ? " — $comment" : ''), ['proposed_starts_at' => $start->format('Y-m-d H:i:s')]);
                    $template = 'booking_reschedule_proposed';
                    $notify = true;
                    // The manage link lets the client accept the proposed time.
                    $manageUrl = $this->manageLink($bookingId);
                } else {
                    $this->setStatus($b, 'confirmed', 'admin', $adminId, 'Rescheduled from ' . $b['starts_at'] . ($comment ? " — $comment" : ''), [
                        'starts_at' => $start->format('Y-m-d H:i:s'), 'ends_at' => $end->format('Y-m-d H:i:s'),
                        'proposed_starts_at' => null, 'reschedule_note' => null, 'reminder_sent_at' => null,
                        'confirmed_at' => $b['confirmed_at'] ?: date('Y-m-d H:i:s'),
                    ]);
                    $template = 'booking_rescheduled';
                }
                break;

            case 'request_info':
                if ($comment === '') {
                    return ['ok' => false, 'error' => 'Write the question you would like to ask the client.'];
                }
                self::addNote($bookingId, $adminId, 'Asked client: ' . $comment);
                $template = 'booking_info_requested';
                $notify = true;
                break;

            default:
                return ['ok' => false, 'error' => 'Unknown action.'];
        }

        PaymentService::recompute('booking', $bookingId);
        if ($template && $notify) {
            $fresh = self::find($bookingId);
            $manageUrl ??= in_array($fresh['status'], self::ACTIVE, true) ? $this->manageLink($bookingId) : null;
            $vars = self::vars($fresh) + ['message' => $comment, 'manage_url' => (string) $manageUrl,
                'payment_instructions' => in_array($template, ['booking_confirmed', 'booking_rescheduled'], true) ? (new PaymentService())->instructions('booking', $bookingId) : ''];
            $this->notifier->send($template, $fresh['email'], $vars, 'booking', $bookingId, self::details($fresh), $manageUrl);
        }
        return ['ok' => true, 'message' => self::actionMessage($action, $notify)];
    }

    // ------------------------------------------------------------------
    // Client self-service (via the private manage link)
    // ------------------------------------------------------------------

    public static function findByToken(string $reference, string $token): ?array
    {
        if ($token === '' || !preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }
        $b = Database::fetch('SELECT id, manage_token_hash FROM bookings WHERE reference = ?', [$reference]);
        if (!$b || !hash_equals($b['manage_token_hash'], hash('sha256', $token))) {
            return null;
        }
        return self::find((int) $b['id']);
    }

    public static function clientCanCancel(array $b): bool
    {
        if (!in_array($b['status'], self::ACTIVE, true)) {
            return false;
        }
        if ($b['status'] === 'pending') {
            return true;
        }
        $hours = Settings::int('booking_client_cancel_hours');
        return strtotime($b['starts_at']) - time() >= $hours * 3600;
    }

    /** @return array{ok:bool,error?:string,message?:string} */
    public function clientAction(array $b, string $action, array $in): array
    {
        $id = (int) $b['id'];
        $vars = self::vars($b);
        switch ($action) {
            case 'cancel':
                if (!self::clientCanCancel($b)) {
                    return ['ok' => false, 'error' => 'This booking can no longer be cancelled online. Please contact us directly.'];
                }
                $reason = mb_substr(trim((string) ($in['reason'] ?? '')), 0, 500);
                $this->setStatus($b, 'cancelled', 'client', null, $reason ?: 'Cancelled by client', ['cancelled_at' => date('Y-m-d H:i:s'), 'cancellation_reason' => $reason ?: null]);
                $this->notifier->send('booking_cancelled', $b['email'], $vars + ['message' => ''], 'booking', $id, self::details($b));
                PaymentService::recompute('booking', $id);
                $paid = PaymentService::paidCents('booking', $id);
                $this->notifier->admin('admin_booking_cancelled', $vars + ['message' => $reason . ($paid > 0 ? "\n\nThis client has paid " . money($paid) . ' — review a refund in Admin → Payments.' : '')], 'booking', $id, self::details($b, true), absolute_url('/admin/bookings/' . $id));
                return ['ok' => true, 'message' => 'Your booking has been cancelled. A confirmation email is on its way.'];

            case 'reschedule':
                if (!in_array($b['status'], ['pending', 'confirmed'], true)) {
                    return ['ok' => false, 'error' => 'A reschedule request is already open for this booking.'];
                }
                $note = mb_substr(trim((string) ($in['note'] ?? '')), 0, 1000);
                if ($note === '') {
                    return ['ok' => false, 'error' => 'Please tell us which days and times would suit you.'];
                }
                $this->setStatus($b, 'reschedule_requested', 'client', null, 'Client asked to reschedule', ['reschedule_note' => $note, 'proposed_starts_at' => null]);
                $this->notifier->admin('admin_reschedule_requested', $vars + ['message' => $note], 'booking', $id, self::details($b, true), absolute_url('/admin/bookings/' . $id));
                return ['ok' => true, 'message' => 'Thanks — your reschedule request has been sent. You’ll hear back by email.'];

            case 'accept':
                if ($b['status'] !== 'reschedule_requested' || !$b['proposed_starts_at']) {
                    return ['ok' => false, 'error' => 'There is no proposed time to accept.'];
                }
                $start = new DateTimeImmutable($b['proposed_starts_at']);
                $duration = (strtotime($b['ends_at']) - strtotime($b['starts_at'])) / 60;
                $end = $start->modify('+' . (int) $duration . ' minutes');
                if ($this->availability->firmConflicts($start, $end, $b['location_type'], $id)) {
                    return ['ok' => false, 'error' => 'Sorry — the proposed time is no longer available. We’ll be in touch with another option.'];
                }
                $this->setStatus($b, 'confirmed', 'client', null, 'Client accepted proposed time', [
                    'starts_at' => $start->format('Y-m-d H:i:s'), 'ends_at' => $end->format('Y-m-d H:i:s'),
                    'proposed_starts_at' => null, 'reschedule_note' => null, 'reminder_sent_at' => null, 'confirmed_at' => date('Y-m-d H:i:s'),
                ]);
                $fresh = self::find($id);
                $this->notifier->send('booking_rescheduled', $fresh['email'], self::vars($fresh) + ['message' => ''], 'booking', $id, self::details($fresh));
                $this->notifier->admin('admin_reschedule_requested', self::vars($fresh) + ['message' => 'The client accepted your proposed time. The booking is now confirmed for ' . format_datetime($fresh['starts_at']) . '.'], 'booking', $id, self::details($fresh, true), absolute_url('/admin/bookings/' . $id));
                return ['ok' => true, 'message' => 'Thank you — your new time is confirmed.'];
        }
        return ['ok' => false, 'error' => 'Unknown action.'];
    }

    // ------------------------------------------------------------------
    // Reminders (run by cli/cron.php)
    // ------------------------------------------------------------------

    public function sendReminders(): int
    {
        $hours = Settings::int('booking_reminder_hours');
        if ($hours <= 0) {
            return 0;
        }
        $rows = Database::fetchAll(
            "SELECT id FROM bookings WHERE status = 'confirmed' AND reminder_sent_at IS NULL
             AND starts_at > NOW() AND starts_at <= DATE_ADD(NOW(), INTERVAL ? HOUR)",
            [$hours]
        );
        $sent = 0;
        foreach ($rows as $r) {
            $b = self::find((int) $r['id']);
            $url = $this->manageLink((int) $b['id']);
            $vars = self::vars($b) + ['manage_url' => $url];
            if ($this->notifier->send('booking_reminder', $b['email'], $vars, 'booking', (int) $b['id'], self::details($b), $url)) {
                $sent++;
            }
            Database::update('bookings', ['reminder_sent_at' => date('Y-m-d H:i:s')], ['id' => $b['id']]);
        }
        return $sent;
    }

    // ------------------------------------------------------------------
    // Shared helpers
    // ------------------------------------------------------------------

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT b.*, c.first_name, c.last_name, c.email, c.phone, c.preferred_contact,
                    l.name AS location_name, l.address_line AS location_address, l.city AS location_city, l.map_url AS location_map_url,
                    s.preparation AS service_preparation, s.slug AS service_slug
             FROM bookings b
             JOIN clients c ON c.id = b.client_id
             LEFT JOIN locations l ON l.id = b.location_id
             LEFT JOIN services s ON s.id = b.service_id
             WHERE b.id = ?',
            [$id]
        );
    }

    public static function locationText(array $b, bool $forAdmin = false): string
    {
        return match ($b['location_type']) {
            'in_home' => 'In-home: ' . trim(implode(', ', array_filter([$b['address_line'], $b['city'], $forAdmin ? $b['postal_code'] : null]))),
            'studio' => trim(($b['location_name'] ?? 'Studio') . ($b['location_address'] ? ' — ' . $b['location_address'] . ($b['location_city'] ? ', ' . $b['location_city'] : '') : '')),
            'outdoor' => 'Outdoors: ' . ($b['location_name'] ?: 'location to be confirmed by email'),
            default => '',
        };
    }

    public static function priceText(array $b): string
    {
        $base = match ($b['pricing_type']) {
            'quote' => 'Custom quote — to be confirmed',
            'free' => 'Complimentary',
            'starting' => $b['price_cents'] !== null ? 'From ' . money((int) $b['price_cents']) : 'To be confirmed',
            default => $b['price_cents'] !== null ? money((int) $b['price_cents']) : 'To be confirmed',
        };
        return $base . ((int) $b['travel_fee_cents'] > 0 ? ' + ' . money((int) $b['travel_fee_cents']) . ' travel fee' : '');
    }

    public static function vars(array $b): array
    {
        return Notifier::globalVars() + [
            'client_first_name' => $b['first_name'],
            'client_name' => $b['first_name'] . ' ' . $b['last_name'],
            'client_email' => $b['email'],
            'client_phone' => (string) $b['phone'],
            'reference' => $b['reference'],
            'service_name' => $b['service_name'],
            'date' => format_date($b['starts_at']),
            'time' => format_time($b['starts_at']),
            'duration' => duration_label((int) ((strtotime($b['ends_at']) - strtotime($b['starts_at'])) / 60)),
            'location' => self::locationText($b),
            'proposed_time' => $b['proposed_starts_at'] ? format_datetime($b['proposed_starts_at']) : '',
            'preparation' => trim((string) ($b['service_preparation'] ?? '')),
            'admin_url' => absolute_url('/admin/bookings/' . $b['id']),
        ];
    }

    public static function details(array $b, bool $forAdmin = false): array
    {
        $d = [
            'Reference' => $b['reference'],
            'Service' => $b['service_name'],
            'Session type' => session_type_label($b['session_type']),
            'Date' => format_date($b['starts_at']),
            'Time' => format_time($b['starts_at']) . ' – ' . format_time($b['ends_at']),
            'Location' => self::locationText($b, $forAdmin),
            'Participants' => (string) $b['participants'],
            'Price' => self::priceText($b),
        ];
        if (($b['payment_status'] ?? 'not_required') !== 'not_required') {
            $d['Payment'] = payment_status_label($b['payment_status']);
        }
        if ($forAdmin) {
            $d['Client'] = $b['first_name'] . ' ' . $b['last_name'];
            $d['Email'] = $b['email'];
            $d['Phone'] = (string) $b['phone'];
            $d['Message'] = (string) $b['client_message'];
            $d['Preferences'] = (string) $b['preferences'];
        }
        return $d;
    }

    public static function manageUrl(array $b, string $token): string
    {
        return absolute_url('/booking/manage/' . rawurlencode($b['reference']) . '?t=' . $token);
    }

    /**
     * The private manage-link token is derived from the reference with the app secret (HMAC),
     * so every email can carry the same working link. Only its SHA-256 is stored.
     */
    public static function tokenFor(string $reference): string
    {
        return substr(hash_hmac('sha256', 'booking-manage|' . $reference, (string) \App\Core\Config::get('app.secret')), 0, 48);
    }

    private function manageLink(int $bookingId): string
    {
        $ref = (string) Database::value('SELECT reference FROM bookings WHERE id = ?', [$bookingId]);
        return self::manageUrl(['reference' => $ref], self::tokenFor($ref));
    }

    public static function upsertClient(array $in): int
    {
        $email = mb_strtolower(trim((string) $in['email']));
        $existing = Database::fetch('SELECT id FROM clients WHERE email = ?', [$email]);
        $data = [
            'first_name' => mb_substr(trim((string) $in['first_name']), 0, 80),
            'last_name' => mb_substr(trim((string) ($in['last_name'] ?? '')), 0, 80),
        ];
        if (!empty($in['phone'])) {
            $data['phone'] = mb_substr(trim((string) $in['phone']), 0, 30);
        }
        if (!empty($in['preferred_contact']) && in_array($in['preferred_contact'], ['email', 'phone', 'text'], true)) {
            $data['preferred_contact'] = $in['preferred_contact'];
        }
        if ($existing) {
            Database::update('clients', $data, ['id' => $existing['id']]);
            return (int) $existing['id'];
        }
        return Database::insert('clients', $data + ['email' => $email]);
    }

    public static function addNote(int $bookingId, ?int $adminId, string $note): void
    {
        Database::insert('booking_notes', ['booking_id' => $bookingId, 'admin_user_id' => $adminId, 'note' => mb_substr($note, 0, 5000)]);
    }

    public static function history(int $bookingId, ?string $from, string $to, string $by, ?int $adminId, ?string $comment): void
    {
        Database::insert('booking_status_history', [
            'booking_id' => $bookingId, 'from_status' => $from, 'to_status' => $to,
            'changed_by' => $by, 'admin_user_id' => $adminId, 'comment' => $comment !== null ? mb_substr($comment, 0, 500) : null,
        ]);
    }

    private function setStatus(array $b, string $to, string $by, ?int $adminId, ?string $comment, array $extra = []): void
    {
        Database::transaction(function () use ($b, $to, $by, $adminId, $comment, $extra) {
            Database::update('bookings', ['status' => $to] + $extra, ['id' => $b['id']]);
            self::history((int) $b['id'], $b['status'], $to, $by, $adminId, $comment);
        });
    }

    private static function postalAllowed(string $postal): bool
    {
        $prefixes = array_filter(array_map(static fn ($p) => strtoupper(trim($p)), explode(',', Settings::get('in_home_postal_prefixes'))));
        if (!$prefixes) {
            return true;
        }
        $compact = str_replace([' ', '-'], '', $postal);
        foreach ($prefixes as $p) {
            if (str_starts_with($compact, str_replace(' ', '', $p))) {
                return true;
            }
        }
        return false;
    }

    private static function actionMessage(string $action, bool $notified): string
    {
        $m = [
            'confirm' => 'Booking confirmed.', 'decline' => 'Booking declined.', 'cancel' => 'Booking cancelled.',
            'complete' => 'Booking marked as completed.', 'propose' => 'New time proposed.',
            'reschedule' => 'Booking rescheduled.', 'request_info' => 'Question sent.',
        ][$action] ?? 'Saved.';
        return $m . ($notified ? ' The client has been emailed.' : '');
    }

    private static function nullIfEmpty(mixed $v): ?string
    {
        $v = is_scalar($v) ? trim((string) $v) : '';
        return $v === '' ? null : $v;
    }
}
