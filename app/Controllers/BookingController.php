<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\Seo;
use App\Services\Settings;
use DateTimeImmutable;

final class BookingController extends Controller
{
    public function index(): void
    {
        $this->view('public/book', [
            'preselect' => (string) $this->request->query('service', ''),
            'bookingEnabled' => Settings::bool('booking_enabled'),
            'seo' => Seo::forRoute('book', [
                'title' => 'Book a Session',
                'breadcrumbs' => [['Home', '/'], ['Book', '/book']],
            ]),
        ]);
    }

    public function apiServices(): void
    {
        $this->json(['ok' => true, 'services' => BookingService::bookableServices(), 'csrf' => csrf_token()]);
    }

    public function apiDates(): void
    {
        [$service, $type, $locId] = $this->selection();
        $month = (string) $this->request->query('month', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }
        $first = new DateTimeImmutable($month . '-01');
        $from = max($first->format('Y-m-d'), date('Y-m-d'));
        $to = $first->modify('last day of this month')->format('Y-m-d');
        $maxDay = (new DateTimeImmutable('today'))->modify('+' . max(1, Settings::int('booking_max_advance_days')) . ' days')->format('Y-m-d');

        $dates = $from <= $to ? (new AvailabilityService())->availableDates($service, $type, $locId, $from, min($to, $maxDay)) : [];
        $this->json([
            'ok' => true,
            'month' => $month,
            'dates' => $dates,
            'min_month' => date('Y-m'),
            'max_month' => substr($maxDay, 0, 7),
        ]);
    }

    public function apiSlots(): void
    {
        [$service, $type, $locId] = $this->selection();
        $date = (string) $this->request->query('date', '');
        if (!DateTimeImmutable::createFromFormat('!Y-m-d', $date)) {
            $this->json(['ok' => false, 'error' => 'Invalid date.'], 422);
            return;
        }
        $slots = (new AvailabilityService())->slotsForDate($service, $type, $locId, $date);
        $duration = (int) $service['duration_minutes'];
        $this->json(['ok' => true, 'date' => $date, 'slots' => array_map(static fn ($t) => [
            'value' => $t,
            'label' => date('g:i a', strtotime("$date $t")),
            'end' => date('g:i a', strtotime("$date $t") + $duration * 60),
        ], $slots)]);
    }

    public function store(): void
    {
        $in = $this->request->all();
        // Honeypot: real visitors never fill the hidden "website" field.
        if (trim((string) ($in['website'] ?? '')) !== '') {
            $this->json(['ok' => true, 'reference' => 'BK-RECEIVED', 'message' => Settings::get('booking_success_message')]);
            return;
        }
        $ip = $this->request->ip();
        if (!RateLimiter::attempt('booking:' . ip_hash($ip), 8, 3600)) {
            $this->json(['ok' => false, 'error' => 'You have sent several requests recently. Please wait a while or contact us directly.'], 429);
            return;
        }

        $result = (new BookingService())->create($in, $ip);
        if (!$result['ok']) {
            $this->json(['ok' => false, 'errors' => $result['errors'] ?? [], 'error' => $result['error'] ?? 'Please check the highlighted details.'], 422);
            return;
        }
        $b = $result['booking'];
        $this->json([
            'ok' => true,
            'reference' => $b['reference'],
            'message' => Settings::get('booking_success_message'),
            'manage_url' => BookingService::manageUrl($b, $result['token']),
            'email' => $b['email'],
        ]);
    }

    public function manage(string $reference): void
    {
        $b = $this->authorisedBooking($reference);
        $this->view('public/manage-booking', [
            'b' => $b,
            'token' => (string) $this->request->query('t'),
            'canCancel' => BookingService::clientCanCancel($b),
            'seo' => Seo::build(['title' => 'Your booking ' . $b['reference'], 'robots' => 'noindex, nofollow']),
        ]);
    }

    public function manageAction(string $reference): void
    {
        $b = $this->authorisedBooking($reference);
        $token = (string) $this->request->input('t');
        $result = (new BookingService())->clientAction($b, $this->request->str('action'), $this->request->all());
        Session::flash($result['ok'] ? 'status' : 'error', $result['message'] ?? $result['error']);
        redirect('/booking/manage/' . rawurlencode($reference) . '?t=' . rawurlencode($token));
    }

    private function authorisedBooking(string $reference): array
    {
        header('X-Robots-Tag: noindex');
        $token = (string) ($this->request->input('t') ?? '');
        if (!RateLimiter::attempt('manage:' . ip_hash($this->request->ip()), 60, 600)) {
            throw new HttpException(429);
        }
        $b = BookingService::findByToken($reference, $token);
        if (!$b) {
            throw new HttpException(404, 'This booking link is not valid. Please use the link from your most recent email, or contact us.');
        }
        return $b;
    }

    /** @return array{0:array,1:string,2:?int} */
    private function selection(): array
    {
        $service = Database::fetch('SELECT * FROM services WHERE id = ? AND is_active = 1 AND booking_enabled = 1', [(int) $this->request->query('service_id')]);
        $type = (string) $this->request->query('location_type', '');
        if (!$service || !in_array($type, BookingService::LOCATION_TYPES, true)) {
            $this->json(['ok' => false, 'error' => 'Choose a service and location first.'], 422);
            exit;
        }
        $loc = $this->request->query('location_id');
        return [$service, $type, is_numeric($loc) ? (int) $loc : null];
    }
}
