<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\ContactController;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Services\Notifier;

final class InquiryController extends AdminController
{
    public function index(): void
    {
        $status = (string) $this->request->query('status', 'open');
        $type = (string) $this->request->query('type', '');
        $q = trim((string) $this->request->query('q', ''));
        $where = ['1=1'];
        $params = [];
        if ($status === 'open') {
            $where[] = "status IN ('new','read')";
        } elseif (in_array($status, ['new', 'read', 'responded', 'archived'], true)) {
            $where[] = 'status = :s';
            $params['s'] = $status;
        }
        if (array_key_exists($type, ContactController::TYPES)) {
            $where[] = 'inquiry_type = :t';
            $params['t'] = $type;
        }
        if ($q !== '') {
            $where[] = '(name LIKE :q1 OR email LIKE :q2 OR subject LIKE :q3 OR message LIKE :q4)';
            $params += ['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%", 'q4' => "%$q%"];
        }
        $w = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM contact_inquiries WHERE $w", $params);
        $pager = Paginator::fromRequest($total, $this->request, 30);
        $this->render('inquiries/index', [
            'pageTitle' => 'Contact inquiries',
            'rows' => Database::fetchAll("SELECT * FROM contact_inquiries WHERE $w ORDER BY created_at DESC" . $pager->limitSql(), $params),
            'pager' => $pager, 'total' => $total, 'status' => $status, 'type' => $type, 'q' => $q, 'types' => ContactController::TYPES,
        ]);
    }

    public function show(string $id): void
    {
        $inq = $this->find((int) $id);
        if ($inq['status'] === 'new') {
            Database::update('contact_inquiries', ['status' => 'read'], ['id' => $inq['id']]);
            $inq['status'] = 'read';
        }
        $this->render('inquiries/show', [
            'pageTitle' => 'Inquiry',
            'inq' => $inq,
            'types' => ContactController::TYPES,
            'client' => Database::fetch('SELECT id FROM clients WHERE email = ?', [$inq['email']]),
        ]);
    }

    public function status(string $id): void
    {
        $inq = $this->find((int) $id);
        $status = $this->request->str('status');
        if (in_array($status, ['new', 'read', 'responded', 'archived'], true)) {
            Database::update('contact_inquiries', ['status' => $status] + ($status === 'responded' && !$inq['responded_at'] ? ['responded_at' => date('Y-m-d H:i:s')] : []), ['id' => $inq['id']]);
            $this->flash('Marked as ' . $status . '.');
        }
        redirect($status === 'archived' ? '/admin/inquiries' : '/admin/inquiries/' . $inq['id']);
    }

    public function reply(string $id): void
    {
        $inq = $this->find((int) $id);
        $message = trim($this->request->str('message'));
        if (mb_strlen($message) < 2) {
            $this->flash('Write a reply first.', 'error');
            redirect('/admin/inquiries/' . $inq['id']);
        }
        $first = explode(' ', trim($inq['name']))[0];
        $ok = (new Notifier())->send('inquiry_reply', $inq['email'], [
            'client_first_name' => $first, 'client_name' => $inq['name'], 'subject' => $inq['subject'], 'message' => $message,
        ], 'inquiry', (int) $inq['id']);
        Database::update('contact_inquiries', [
            'status' => 'responded', 'responded_at' => date('Y-m-d H:i:s'),
            'reply_message' => trim(($inq['reply_message'] ? $inq['reply_message'] . "\n\n---\n" : '') . date('Y-m-d H:i') . "\n" . $message),
        ], ['id' => $inq['id']]);
        $this->flash($ok ? 'Reply sent.' : 'The reply was saved but the email could not be sent — check the notification log.', $ok ? 'status' : 'error');
        redirect('/admin/inquiries/' . $inq['id']);
    }

    public function delete(string $id): void
    {
        $inq = $this->find((int) $id);
        Database::delete('contact_inquiries', ['id' => $inq['id']]);
        $this->flash('Inquiry deleted.');
        redirect('/admin/inquiries');
    }

    public function newsletter(): void
    {
        $total = (int) Database::value('SELECT COUNT(*) FROM newsletter_subscribers');
        $pager = Paginator::fromRequest($total, $this->request, 50);
        $this->render('inquiries/newsletter', [
            'pageTitle' => 'Newsletter',
            'rows' => Database::fetchAll('SELECT * FROM newsletter_subscribers ORDER BY created_at DESC' . $pager->limitSql()),
            'pager' => $pager, 'total' => $total,
            'active' => (int) Database::value("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'"),
        ]);
    }

    public function newsletterExport(): void
    {
        $rows = Database::fetchAll("SELECT email, first_name, consent_at, unsubscribe_token FROM newsletter_subscribers WHERE status = 'subscribed' ORDER BY created_at");
        $this->csv('newsletter-subscribers-' . date('Y-m-d') . '.csv', ['Email', 'First name', 'Consent given', 'Unsubscribe link'],
            array_map(static fn ($r) => [$r['email'], $r['first_name'], $r['consent_at'], absolute_url('/newsletter/unsubscribe/' . $r['unsubscribe_token'])], $rows));
    }

    public function newsletterDelete(string $id): void
    {
        Database::delete('newsletter_subscribers', ['id' => (int) $id]);
        $this->flash('Subscriber removed.');
        redirect('/admin/newsletter');
    }

    private function find(int $id): array
    {
        return Database::fetch('SELECT * FROM contact_inquiries WHERE id = ?', [$id]) ?? throw new HttpException(404);
    }
}
