<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\Session;
use App\Core\Validator;

final class ClientController extends AdminController
{
    public function index(): void
    {
        [$where, $params, $q, $filter] = $this->filters();
        $total = (int) Database::value("SELECT COUNT(*) FROM clients c WHERE $where", $params);
        $pager = Paginator::fromRequest($total, $this->request, 30);
        $sort = match ((string) $this->request->query('sort', '')) {
            'name' => 'c.last_name, c.first_name',
            'created' => 'c.created_at DESC',
            default => 'COALESCE(c.last_booking_at, c.created_at) DESC',
        };
        $rows = Database::fetchAll(
            "SELECT c.*,
               (SELECT COUNT(*) FROM bookings b WHERE b.client_id = c.id) AS total_bookings,
               (SELECT COUNT(*) FROM bookings b WHERE b.client_id = c.id AND b.status = 'confirmed' AND b.starts_at >= NOW()) AS upcoming,
               (SELECT COUNT(*) FROM event_registrations r WHERE r.client_id = c.id) AS registrations
             FROM clients c WHERE $where ORDER BY $sort" . $pager->limitSql(),
            $params
        );
        $this->render('clients/index', ['pageTitle' => 'Clients', 'rows' => $rows, 'pager' => $pager, 'total' => $total, 'q' => $q, 'filter' => $filter]);
    }

    public function export(): void
    {
        [$where, $params] = $this->filters();
        $rows = Database::fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM bookings b WHERE b.client_id = c.id) AS total_bookings FROM clients c WHERE $where ORDER BY c.last_name, c.first_name",
            $params
        );
        // Export contains contact details only (no notes), to limit data shared outside the system.
        $this->csv('clients-' . date('Y-m-d') . '.csv',
            ['First name', 'Last name', 'Email', 'Phone', 'Preferred contact', 'Marketing consent', 'Bookings', 'Last booking', 'Client since'],
            array_map(static fn ($c) => [$c['first_name'], $c['last_name'], $c['email'], $c['phone'], $c['preferred_contact'], (int) $c['marketing_consent'] ? 'yes' : 'no', $c['total_bookings'], $c['last_booking_at'], $c['created_at']], $rows)
        );
    }

    public function show(string $id): void
    {
        $client = Database::fetch('SELECT * FROM clients WHERE id = ?', [(int) $id]);
        if (!$client) {
            throw new HttpException(404);
        }
        $bookings = Database::fetchAll('SELECT * FROM bookings WHERE client_id = ? ORDER BY starts_at DESC', [$client['id']]);
        $summary = [];
        foreach ($bookings as $b) {
            $summary[$b['status']] = ($summary[$b['status']] ?? 0) + 1;
        }
        $this->render('clients/show', [
            'pageTitle' => $client['first_name'] . ' ' . $client['last_name'],
            'client' => $client,
            'upcoming' => array_values(array_filter($bookings, static fn ($b) => strtotime($b['starts_at']) >= time() && in_array($b['status'], ['pending', 'confirmed', 'reschedule_requested'], true))),
            'bookings' => $bookings,
            'summary' => $summary,
            'registrations' => Database::fetchAll('SELECT r.*, e.title, e.starts_at FROM event_registrations r JOIN events e ON e.id = r.event_id WHERE r.client_id = ? ORDER BY e.starts_at DESC', [$client['id']]),
            'inquiries' => Database::fetchAll('SELECT id, subject, created_at, status FROM contact_inquiries WHERE email = ? ORDER BY created_at DESC', [$client['email']]),
            'notes' => Database::fetchAll('SELECT n.*, u.name AS admin_name FROM client_notes n LEFT JOIN admin_users u ON u.id = n.admin_user_id WHERE n.client_id = ? ORDER BY n.created_at DESC', [$client['id']]),
        ]);
    }

    public function update(string $id): void
    {
        $client = Database::fetch('SELECT * FROM clients WHERE id = ?', [(int) $id]);
        if (!$client) {
            throw new HttpException(404);
        }
        $in = $this->request->all();
        $errors = Validator::make($in, [
            'first_name' => 'required|max:80', 'last_name' => 'required|max:80', 'email' => 'required|email',
            'phone' => 'nullable|phone', 'preferred_contact' => 'required|in:email,phone,text',
        ]);
        $email = mb_strtolower(trim((string) ($in['email'] ?? '')));
        if (!$errors && $email !== $client['email'] && Database::value('SELECT 1 FROM clients WHERE email = ? AND id <> ?', [$email, $client['id']])) {
            $errors['email'] = 'Another client already uses this email.';
        }
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $in);
            redirect('/admin/clients/' . $client['id'] . '#edit');
        }
        Database::update('clients', [
            'first_name' => trim($in['first_name']), 'last_name' => trim($in['last_name']), 'email' => $email,
            'phone' => trim((string) ($in['phone'] ?? '')) ?: null, 'preferred_contact' => $in['preferred_contact'],
            'marketing_consent' => $this->request->bool('marketing_consent') ? 1 : 0,
        ], ['id' => $client['id']]);
        $this->flash('Client updated.');
        redirect('/admin/clients/' . $client['id']);
    }

    public function note(string $id): void
    {
        $note = trim($this->request->str('note'));
        if ($note !== '' && Database::value('SELECT 1 FROM clients WHERE id = ?', [(int) $id])) {
            Database::insert('client_notes', ['client_id' => (int) $id, 'admin_user_id' => Auth::id(), 'note' => mb_substr($note, 0, 5000)]);
            $this->flash('Note added.');
        }
        redirect('/admin/clients/' . (int) $id . '#notes');
    }

    /** @return array{0:string,1:array,2:string,3:string} */
    private function filters(): array
    {
        $q = trim((string) $this->request->query('q', ''));
        $filter = (string) $this->request->query('filter', '');
        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = "(CONCAT(c.first_name, ' ', c.last_name) LIKE :q1 OR c.email LIKE :q2 OR c.phone LIKE :q3)";
            $params += ['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"];
        }
        if ($filter === 'upcoming') {
            $where[] = "EXISTS (SELECT 1 FROM bookings b WHERE b.client_id = c.id AND b.status = 'confirmed' AND b.starts_at >= NOW())";
        } elseif ($filter === 'consent') {
            $where[] = 'c.marketing_consent = 1';
        } elseif ($filter === 'new') {
            $where[] = 'c.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
        }
        return [implode(' AND ', $where), $params, $q, $filter];
    }
}
