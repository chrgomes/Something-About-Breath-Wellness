<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use DateTimeImmutable;

final class BookingAdminController extends AdminController
{
    private const STATUSES = ['pending', 'confirmed', 'reschedule_requested', 'completed', 'cancelled', 'declined'];

    public function index(): void
    {
        [$whereSql, $params, $filters] = $this->filters();
        $total = (int) Database::value("SELECT COUNT(*) FROM bookings b JOIN clients c ON c.id = b.client_id WHERE $whereSql", $params);
        $pager = Paginator::fromRequest($total, $this->request, 30);
        $sort = $this->request->query('sort') === 'created' ? 'b.created_at DESC' : ($filters['range'] === 'past' ? 'b.starts_at DESC' : 'b.starts_at ASC');
        $rows = Database::fetchAll(
            "SELECT b.*, c.first_name, c.last_name, c.email, l.name AS location_name FROM bookings b
             JOIN clients c ON c.id = b.client_id LEFT JOIN locations l ON l.id = b.location_id
             WHERE $whereSql ORDER BY $sort" . $pager->limitSql(),
            $params
        );
        $this->render('bookings/index', [
            'pageTitle' => 'Bookings',
            'rows' => $rows,
            'pager' => $pager,
            'total' => $total,
            'filters' => $filters,
            'services' => Database::fetchAll('SELECT id, name FROM services ORDER BY name'),
            'locations' => Database::fetchAll('SELECT id, name FROM locations ORDER BY name'),
            'statuses' => self::STATUSES,
        ]);
    }

    public function export(): void
    {
        [$whereSql, $params] = $this->filters();
        $rows = Database::fetchAll(
            "SELECT b.*, c.first_name, c.last_name, c.email, c.phone, l.name AS location_name FROM bookings b
             JOIN clients c ON c.id = b.client_id LEFT JOIN locations l ON l.id = b.location_id
             WHERE $whereSql ORDER BY b.starts_at",
            $params
        );
        $this->csv('bookings-' . date('Y-m-d') . '.csv',
            ['Reference', 'Status', 'Date', 'Start', 'End', 'Service', 'Session type', 'Location type', 'Location', 'Participants', 'Estimated price', 'Travel fee', 'Client', 'Email', 'Phone', 'Requested on'],
            array_map(static fn ($b) => [
                $b['reference'], booking_status_label($b['status']), date('Y-m-d', strtotime($b['starts_at'])), date('H:i', strtotime($b['starts_at'])), date('H:i', strtotime($b['ends_at'])),
                $b['service_name'], session_type_label($b['session_type']), location_type_label($b['location_type']),
                $b['location_type'] === 'in_home' ? trim($b['address_line'] . ', ' . $b['city'] . ' ' . $b['postal_code']) : (string) $b['location_name'],
                $b['participants'], $b['price_cents'] !== null ? cents_to_dollars((int) $b['price_cents']) : 'quote', cents_to_dollars((int) $b['travel_fee_cents']),
                $b['first_name'] . ' ' . $b['last_name'], $b['email'], $b['phone'], $b['created_at'],
            ], $rows)
        );
    }

    public function show(string $id): void
    {
        $b = BookingService::find((int) $id);
        if (!$b) {
            throw new HttpException(404);
        }
        $start = new DateTimeImmutable($b['starts_at']);
        $end = new DateTimeImmutable($b['ends_at']);
        $conflicts = in_array($b['status'], BookingService::ACTIVE, true)
            ? (new AvailabilityService())->firmConflicts($start, $end, $b['location_type'], (int) $b['id'])
            : [];
        $overlappingPending = Database::fetchAll(
            "SELECT id, reference, starts_at FROM bookings WHERE status = 'pending' AND id <> ? AND starts_at < ? AND ends_at > ?",
            [$b['id'], $b['ends_at'], $b['starts_at']]
        );
        $this->render('bookings/show', [
            'pageTitle' => 'Booking ' . $b['reference'],
            'b' => $b,
            'history' => Database::fetchAll(
                'SELECT h.*, u.name AS admin_name FROM booking_status_history h LEFT JOIN admin_users u ON u.id = h.admin_user_id WHERE h.booking_id = ? ORDER BY h.created_at DESC, h.id DESC',
                [$b['id']]
            ),
            'notes' => Database::fetchAll(
                'SELECT n.*, u.name AS admin_name FROM booking_notes n LEFT JOIN admin_users u ON u.id = n.admin_user_id WHERE n.booking_id = ? ORDER BY n.created_at DESC',
                [$b['id']]
            ),
            'emails' => Database::fetchAll("SELECT * FROM notification_logs WHERE related_type = 'booking' AND related_id = ? ORDER BY id DESC LIMIT 20", [$b['id']]),
            'clientBookings' => (int) Database::value('SELECT COUNT(*) FROM bookings WHERE client_id = ?', [$b['client_id']]),
            'conflicts' => $conflicts,
            'pp' => \App\Services\Payments\PaymentService::payable('booking', (int) $b['id']),
            'payments' => Database::fetchAll("SELECT * FROM payments WHERE booking_id = ? AND status NOT IN ('cancelled') ORDER BY created_at DESC", [$b['id']]),
            'canPay' => (function () use ($b) { $s = new \App\Services\Payments\PaymentService(); return $s->canPayOnline(\App\Services\Payments\PaymentService::payable('booking', (int) $b['id'])); })(),
            'overlappingPending' => $overlappingPending,
        ]);
    }

    public function action(string $id): void
    {
        $result = (new BookingService())->adminAction((int) $id, $this->request->str('action'), $this->request->all(), (int) Auth::id());
        $this->flash($result['ok'] ? $result['message'] : $result['error'], $result['ok'] ? 'status' : 'error');
        redirect('/admin/bookings/' . (int) $id);
    }

    public function note(string $id): void
    {
        $note = trim($this->request->str('note'));
        if ($note === '' || !Database::value('SELECT 1 FROM bookings WHERE id = ?', [(int) $id])) {
            $this->flash('Write a note first.', 'error');
        } else {
            BookingService::addNote((int) $id, Auth::id(), $note);
            $this->flash('Note added.');
        }
        redirect('/admin/bookings/' . (int) $id . '#notes');
    }

    public function calendar(): void
    {
        $month = (string) $this->request->query('month', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }
        $first = new DateTimeImmutable($month . '-01');
        $gridStart = $first->modify('-' . ((int) $first->format('N') - 1) . ' days');
        $gridEnd = $first->modify('last day of this month');
        $gridEnd = $gridEnd->modify('+' . (7 - (int) $gridEnd->format('N')) . ' days')->modify('+1 day');

        $where = ['b.starts_at >= ?', 'b.starts_at < ?'];
        $params = [$gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d')];
        $status = (string) $this->request->query('status', 'active');
        if ($status === 'active') {
            $where[] = "b.status IN ('pending','confirmed','reschedule_requested')";
        } elseif (in_array($status, self::STATUSES, true)) {
            $where[] = 'b.status = ?';
            $params[] = $status;
        }
        if ($sid = (int) $this->request->query('service_id', 0)) {
            $where[] = 'b.service_id = ?';
            $params[] = $sid;
        }
        $lt = (string) $this->request->query('location_type', '');
        if (in_array($lt, BookingService::LOCATION_TYPES, true)) {
            $where[] = 'b.location_type = ?';
            $params[] = $lt;
        }
        $rows = Database::fetchAll(
            'SELECT b.id, b.reference, b.starts_at, b.ends_at, b.status, b.service_name, b.location_type, c.first_name, c.last_name
             FROM bookings b JOIN clients c ON c.id = b.client_id WHERE ' . implode(' AND ', $where) . ' ORDER BY b.starts_at',
            $params
        );
        $events = Database::fetchAll(
            "SELECT id, title, starts_at, ends_at FROM events WHERE status = 'published' AND starts_at >= ? AND starts_at < ? ORDER BY starts_at",
            [$gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d')]
        );
        $blocked = Database::fetchAll(
            'SELECT start_date, end_date, start_time, end_time, label, kind FROM availability_exceptions WHERE end_date >= ? AND start_date < ?',
            [$gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d')]
        );
        $byDay = [];
        foreach ($rows as $r) {
            $byDay[substr($r['starts_at'], 0, 10)][] = ['kind' => 'booking'] + $r;
        }
        foreach ($events as $ev) {
            $byDay[substr($ev['starts_at'], 0, 10)][] = ['kind' => 'event'] + $ev;
        }
        foreach ($byDay as &$items) {
            usort($items, static fn ($a, $b) => strcmp($a['starts_at'], $b['starts_at']));
        }
        unset($items);

        $this->render('bookings/calendar', [
            'pageTitle' => 'Calendar',
            'first' => $first,
            'gridStart' => $gridStart,
            'gridEnd' => $gridEnd,
            'byDay' => $byDay,
            'blocked' => $blocked,
            'filters' => ['status' => $status, 'service_id' => $sid, 'location_type' => $lt],
            'services' => Database::fetchAll('SELECT id, name FROM services ORDER BY name'),
        ]);
    }

    /** JSON feed of bookings and events in a date range (for integrations / future calendar widgets). */
    public function calendarFeed(): void
    {
        $from = (string) $this->request->query('from', date('Y-m-01'));
        $to = (string) $this->request->query('to', date('Y-m-t'));
        if (!DateTimeImmutable::createFromFormat('!Y-m-d', $from) || !DateTimeImmutable::createFromFormat('!Y-m-d', $to)) {
            $this->json(['ok' => false, 'error' => 'Invalid range'], 422);
            return;
        }
        $items = [];
        foreach (Database::fetchAll(
            "SELECT b.id, b.reference, b.starts_at, b.ends_at, b.status, b.service_name, c.first_name, c.last_name FROM bookings b JOIN clients c ON c.id = b.client_id
             WHERE b.starts_at >= ? AND b.starts_at < DATE_ADD(?, INTERVAL 1 DAY) AND b.status IN ('pending','confirmed','reschedule_requested','completed')",
            [$from, $to]
        ) as $b) {
            $items[] = ['type' => 'booking', 'id' => (int) $b['id'], 'title' => $b['service_name'] . ' — ' . $b['first_name'] . ' ' . $b['last_name'], 'start' => date('c', strtotime($b['starts_at'])), 'end' => date('c', strtotime($b['ends_at'])), 'status' => $b['status'], 'url' => '/admin/bookings/' . $b['id']];
        }
        foreach (Database::fetchAll("SELECT id, title, starts_at, ends_at FROM events WHERE status = 'published' AND starts_at >= ? AND starts_at < DATE_ADD(?, INTERVAL 1 DAY)", [$from, $to]) as $e) {
            $items[] = ['type' => 'event', 'id' => (int) $e['id'], 'title' => $e['title'], 'start' => date('c', strtotime($e['starts_at'])), 'end' => date('c', strtotime($e['ends_at'])), 'url' => '/admin/events/' . $e['id'] . '/registrations'];
        }
        $this->json(['ok' => true, 'items' => $items]);
    }

    /** @return array{0:string,1:array,2:array} */
    private function filters(): array
    {
        $q = $this->request;
        $where = ['1=1'];
        $params = [];
        $f = [
            'status' => (string) $q->query('status', ''),
            'service_id' => (int) $q->query('service_id', 0),
            'location_type' => (string) $q->query('location_type', ''),
            'location_id' => (int) $q->query('location_id', 0),
            'client_id' => (int) $q->query('client_id', 0),
            'q' => trim((string) $q->query('q', '')),
            'from' => (string) $q->query('from', ''),
            'to' => (string) $q->query('to', ''),
            'range' => (string) $q->query('range', ''),
        ];
        if (in_array($f['status'], self::STATUSES, true)) {
            $where[] = 'b.status = :status';
            $params['status'] = $f['status'];
        } elseif ($f['status'] === 'active') {
            $where[] = "b.status IN ('pending','confirmed','reschedule_requested')";
        }
        if ($f['service_id']) {
            $where[] = 'b.service_id = :sid';
            $params['sid'] = $f['service_id'];
        }
        if (in_array($f['location_type'], BookingService::LOCATION_TYPES, true)) {
            $where[] = 'b.location_type = :lt';
            $params['lt'] = $f['location_type'];
        }
        if ($f['location_id']) {
            $where[] = 'b.location_id = :lid';
            $params['lid'] = $f['location_id'];
        }
        if ($f['client_id']) {
            $where[] = 'b.client_id = :cid';
            $params['cid'] = $f['client_id'];
        }
        if ($f['q'] !== '') {
            $where[] = "(b.reference LIKE :q1 OR c.email LIKE :q2 OR CONCAT(c.first_name, ' ', c.last_name) LIKE :q3 OR b.service_name LIKE :q4)";
            foreach (['q1', 'q2', 'q3', 'q4'] as $k) {
                $params[$k] = '%' . $f['q'] . '%';
            }
        }
        if (DateTimeImmutable::createFromFormat('!Y-m-d', $f['from'])) {
            $where[] = 'b.starts_at >= :from';
            $params['from'] = $f['from'];
        }
        if (DateTimeImmutable::createFromFormat('!Y-m-d', $f['to'])) {
            $where[] = 'b.starts_at < DATE_ADD(:to, INTERVAL 1 DAY)';
            $params['to'] = $f['to'];
        }
        switch ($f['range']) {
            case 'today':
                $where[] = 'DATE(b.starts_at) = CURDATE()';
                break;
            case 'week':
                $where[] = 'b.starts_at >= :wk1 AND b.starts_at < :wk2';
                $params['wk1'] = date('Y-m-d', strtotime('monday this week'));
                $params['wk2'] = date('Y-m-d', strtotime('monday next week'));
                break;
            case 'upcoming':
                $where[] = 'b.starts_at >= NOW()';
                break;
            case 'past':
                $where[] = 'b.starts_at < NOW()';
                break;
        }
        return [implode(' AND ', $where), $params, $f];
    }
}
