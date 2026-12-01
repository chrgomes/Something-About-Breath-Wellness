<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\Session;
use App\Core\Validator;
use App\Services\Notifier;

final class EmailTemplateController extends AdminController
{
    public const PLACEHOLDERS = [
        'client_first_name', 'client_name', 'reference', 'service_name', 'date', 'time', 'duration', 'location',
        'proposed_time', 'message', 'preparation', 'manage_url', 'business_name', 'practitioner_name', 'contact_email',
        'contact_phone', 'website_url', 'event_title', 'registration_status', 'cancellation_info', 'subject', 'booking_details',
    ];

    public function index(): void
    {
        $this->render('emails/index', [
            'pageTitle' => 'Email templates',
            'rows' => Database::fetchAll('SELECT * FROM email_templates ORDER BY recipient DESC, name'),
        ]);
    }

    public function edit(string $id): void
    {
        $tpl = $this->find((int) $id);
        $old = Session::getFlash('old');
        if (is_array($old)) {
            $tpl = array_merge($tpl, array_intersect_key($old, array_flip(['subject', 'body', 'cta_label'])));
        }
        $this->render('emails/edit', ['pageTitle' => $tpl['name'], 'tpl' => $tpl, 'placeholders' => self::PLACEHOLDERS]);
    }

    public function update(string $id): void
    {
        $tpl = $this->find((int) $id);
        $in = $this->request->all();
        $errors = Validator::make($in, ['subject' => 'required|max:190', 'body' => 'required|max:10000', 'cta_label' => 'nullable|max:80']);
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $in);
            redirect('/admin/email-templates/' . $tpl['id']);
        }
        Database::update('email_templates', [
            'subject' => trim($in['subject']),
            'body' => str_replace("\r\n", "\n", trim($in['body'])),
            'cta_label' => trim((string) ($in['cta_label'] ?? '')) ?: null,
            'is_active' => $this->request->bool('is_active') ? 1 : 0,
        ], ['id' => $tpl['id']]);
        $this->flash('Template saved.');
        redirect('/admin/email-templates/' . $tpl['id']);
    }

    public function test(string $id): void
    {
        $tpl = $this->find((int) $id);
        $me = Auth::user();
        $sample = [
            'client_first_name' => 'Alex', 'client_name' => 'Alex Example', 'client_email' => 'alex@example.com', 'reference' => 'BK-TEST01',
            'service_name' => 'Private Yoga', 'date' => format_date(date('Y-m-d', strtotime('+3 days'))), 'time' => '10:00 am',
            'duration' => '1 hour', 'location' => 'Sample Studio — 123 Example Street', 'proposed_time' => format_datetime(date('Y-m-d 14:00', strtotime('+4 days'))),
            'message' => 'This is a sample message.', 'preparation' => 'Wear comfortable clothing.', 'manage_url' => absolute_url('/'),
            'event_title' => 'Sample Workshop', 'registration_status' => 'Registered', 'cancellation_info' => 'Sample cancellation info.',
            'subject' => 'Sample subject', 'inquiry_type' => 'General question',
        ];
        $details = ['Reference' => 'BK-TEST01', 'Service' => 'Private Yoga', 'Date' => $sample['date'], 'Time' => '10:00 am – 11:00 am', 'Location' => $sample['location']];
        $forced = $tpl['is_active'] ? null : Database::update('email_templates', ['is_active' => 1], ['id' => $tpl['id']]);
        $ok = (new Notifier())->send($tpl['template_key'], $me['email'], $sample, 'test', null, $details, absolute_url('/'));
        if ($forced !== null) {
            Database::update('email_templates', ['is_active' => 0], ['id' => $tpl['id']]);
        }
        $this->flash($ok ? 'Test email sent to ' . $me['email'] . '.' : 'The test email could not be sent. Check the SMTP settings in config/config.php and the notification log.', $ok ? 'status' : 'error');
        redirect('/admin/email-templates/' . $tpl['id']);
    }

    public function log(): void
    {
        $status = (string) $this->request->query('status', '');
        $where = in_array($status, ['sent', 'failed', 'logged', 'skipped'], true) ? 'WHERE status = :s' : '';
        $params = $where ? ['s' => $status] : [];
        $total = (int) Database::value("SELECT COUNT(*) FROM notification_logs $where", $params);
        $pager = Paginator::fromRequest($total, $this->request, 50);
        $this->render('emails/log', [
            'pageTitle' => 'Notification log',
            'rows' => Database::fetchAll("SELECT * FROM notification_logs $where ORDER BY id DESC" . $pager->limitSql(), $params),
            'pager' => $pager, 'status' => $status,
        ]);
    }

    private function find(int $id): array
    {
        return Database::fetch('SELECT * FROM email_templates WHERE id = ?', [$id]) ?? throw new HttpException(404);
    }
}
