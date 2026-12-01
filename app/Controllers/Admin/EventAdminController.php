<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\HttpException;
use App\Services\EventService;
use App\Services\Notifier;

final class EventAdminController extends AdminController
{
    public function registrations(string $id): void
    {
        $event = EventService::find((int) $id) ?? throw new HttpException(404);
        $rows = Database::fetchAll(
            'SELECT r.*, c.first_name, c.last_name, c.email, c.phone FROM event_registrations r JOIN clients c ON c.id = r.client_id
             WHERE r.event_id = ? ORDER BY FIELD(r.status, "registered", "attended", "waitlisted", "cancelled"), r.created_at',
            [$event['id']]
        );
        $this->render('events/registrations', [
            'pageTitle' => 'Registrations',
            'event' => $event,
            'rows' => $rows,
            'taken' => EventService::spotsTaken((int) $event['id']),
            'waitlisted' => array_sum(array_map(static fn ($r) => $r['status'] === 'waitlisted' ? (int) $r['participants'] : 0, $rows)),
        ]);
    }

    public function export(string $id): void
    {
        $event = EventService::find((int) $id) ?? throw new HttpException(404);
        $rows = Database::fetchAll('SELECT r.*, c.first_name, c.last_name, c.email, c.phone FROM event_registrations r JOIN clients c ON c.id = r.client_id WHERE r.event_id = ? ORDER BY r.created_at', [$event['id']]);
        $this->csv(slugify($event['title']) . '-registrations.csv',
            ['Reference', 'Status', 'Places', 'First name', 'Last name', 'Email', 'Phone', 'Message', 'Registered'],
            array_map(static fn ($r) => [$r['reference'], $r['status'], $r['participants'], $r['first_name'], $r['last_name'], $r['email'], $r['phone'], $r['message'], $r['created_at']], $rows)
        );
    }

    public function updateRegistration(string $id, string $rid): void
    {
        $event = EventService::find((int) $id) ?? throw new HttpException(404);
        $reg = Database::fetch('SELECT r.*, c.first_name, c.last_name, c.email FROM event_registrations r JOIN clients c ON c.id = r.client_id WHERE r.id = ? AND r.event_id = ?', [(int) $rid, $event['id']]);
        if (!$reg) {
            throw new HttpException(404);
        }
        $status = $this->request->str('status');
        if (!in_array($status, ['registered', 'waitlisted', 'cancelled', 'attended'], true)) {
            $this->flash('Invalid status.', 'error');
            redirect("/admin/events/{$event['id']}/registrations");
        }
        if ($status === 'registered' && $reg['status'] !== 'registered' && $reg['status'] !== 'attended') {
            $remaining = (int) $event['capacity'] - EventService::spotsTaken((int) $event['id']);
            if ((int) $reg['participants'] > $remaining) {
                $this->flash("Only {$remaining} place(s) left — increase the capacity first.", 'error');
                redirect("/admin/events/{$event['id']}/registrations");
            }
        }
        Database::update('event_registrations', ['status' => $status], ['id' => $reg['id']]);
        \App\Services\Payments\PaymentService::recompute('registration', (int) $reg['id']);

        // Let a waitlisted person know they now have a place.
        if ($status === 'registered' && $reg['status'] === 'waitlisted') {
            $vars = EventService::vars($event) + ['client_first_name' => $reg['first_name'], 'client_name' => $reg['first_name'] . ' ' . $reg['last_name'], 'reference' => $reg['reference'], 'registration_status' => 'Registered'];
            (new Notifier())->send('event_registration_received', $reg['email'], $vars, 'event', (int) $event['id'], EventService::details($event) + ['Places' => (string) $reg['participants'], 'Reference' => $reg['reference']]);
        }
        $this->flash('Registration updated.');
        redirect("/admin/events/{$event['id']}/registrations");
    }
}
