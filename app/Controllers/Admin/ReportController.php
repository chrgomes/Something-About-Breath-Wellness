<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use DateTimeImmutable;

final class ReportController extends AdminController
{
    public function index(): void
    {
        [$from, $to] = $this->range();
        $p = [$from, $to];
        $base = 'starts_at >= ? AND starts_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $this->render('reports/index', [
            'pageTitle' => 'Reports',
            'from' => $from,
            'to' => $to,
            'byStatus' => Database::fetchAll("SELECT status, COUNT(*) n FROM bookings WHERE $base GROUP BY status ORDER BY n DESC", $p),
            'byService' => Database::fetchAll("SELECT service_name, COUNT(*) n, SUM(status IN ('confirmed','completed')) kept, COALESCE(SUM(CASE WHEN status IN ('confirmed','completed') THEN COALESCE(price_cents,0) + travel_fee_cents END),0) est FROM bookings WHERE $base GROUP BY service_name ORDER BY n DESC", $p),
            'byLocation' => Database::fetchAll("SELECT location_type, COUNT(*) n FROM bookings WHERE $base AND status IN ('confirmed','completed') GROUP BY location_type ORDER BY n DESC", $p),
            'byMonth' => Database::fetchAll("SELECT DATE_FORMAT(starts_at, '%Y-%m') m, COUNT(*) n, SUM(status IN ('confirmed','completed')) kept, SUM(status IN ('cancelled','declined')) lost, COALESCE(SUM(CASE WHEN status IN ('confirmed','completed') THEN COALESCE(price_cents,0) + travel_fee_cents END),0) est FROM bookings WHERE $base GROUP BY m ORDER BY m", $p),
            'byWeekday' => Database::fetchAll("SELECT WEEKDAY(starts_at) d, COUNT(*) n FROM bookings WHERE $base AND status IN ('confirmed','completed') GROUP BY d ORDER BY d", $p),
            'newClients' => (int) Database::value('SELECT COUNT(*) FROM clients WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)', $p),
            'repeatClients' => (int) Database::value("SELECT COUNT(*) FROM (SELECT client_id FROM bookings WHERE status IN ('confirmed','completed') AND $base GROUP BY client_id HAVING COUNT(*) > 1) t", $p),
            'events' => Database::fetchAll("SELECT e.title, e.starts_at, e.capacity, (SELECT COALESCE(SUM(participants),0) FROM event_registrations r WHERE r.event_id = e.id AND r.status IN ('registered','attended')) taken FROM events e WHERE $base ORDER BY e.starts_at", $p),
            'inquiries' => Database::fetchAll('SELECT inquiry_type, COUNT(*) n FROM contact_inquiries WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY) GROUP BY inquiry_type ORDER BY n DESC', $p),
        ]);
    }

    public function export(): void
    {
        [$from, $to] = $this->range();
        $rows = Database::fetchAll(
            "SELECT DATE_FORMAT(starts_at, '%Y-%m') m, service_name, location_type, status, COUNT(*) n, SUM(participants) people,
                    COALESCE(SUM(COALESCE(price_cents,0) + travel_fee_cents),0) est
             FROM bookings WHERE starts_at >= ? AND starts_at < DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY m, service_name, location_type, status ORDER BY m, service_name",
            [$from, $to]
        );
        $this->csv("booking-report-$from-to-$to.csv", ['Month', 'Service', 'Format', 'Status', 'Bookings', 'Participants', 'Estimated value'],
            array_map(static fn ($r) => [$r['m'], $r['service_name'], location_type_label($r['location_type']), booking_status_label($r['status']), $r['n'], $r['people'], cents_to_dollars((int) $r['est'])], $rows));
    }

    /** @return array{0:string,1:string} */
    private function range(): array
    {
        $from = (string) $this->request->query('from', date('Y-m-01', strtotime('-5 months')));
        $to = (string) $this->request->query('to', date('Y-m-t'));
        if (!DateTimeImmutable::createFromFormat('!Y-m-d', $from)) {
            $from = date('Y-m-01', strtotime('-5 months'));
        }
        if (!DateTimeImmutable::createFromFormat('!Y-m-d', $to) || $to < $from) {
            $to = date('Y-m-t');
        }
        return [$from, $to];
    }
}
