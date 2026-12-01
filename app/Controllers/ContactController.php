<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\Validator;
use App\Services\Notifier;
use App\Services\Seo;

final class ContactController extends Controller
{
    public const TYPES = [
        'general' => 'General question', 'private_session' => 'Private session', 'group_booking' => 'Group booking',
        'corporate' => 'Corporate wellness', 'workshop' => 'Workshop', 'studio' => 'Studio inquiry', 'other' => 'Other',
    ];

    public function show(): void
    {
        Session::set('contact_form_time', time());
        $this->view('public/contact', [
            'types' => self::TYPES,
            'preType' => (string) $this->request->query('type', ''),
            'seo' => Seo::forRoute('contact', ['title' => 'Contact', 'breadcrumbs' => [['Home', '/'], ['Contact', '/contact']]]),
        ]);
    }

    public function submit(): void
    {
        $in = $this->request->all();
        // Spam protection: honeypot field + minimum time on page + rate limit.
        $elapsed = time() - (int) Session::get('contact_form_time', 0);
        if (trim((string) ($in['website'] ?? '')) !== '' || $elapsed < 3) {
            Session::flash('status', 'Thank you — your message has been sent.');
            redirect('/contact');
        }
        if (!RateLimiter::attempt('contact:' . ip_hash($this->request->ip()), 5, 3600)) {
            throw new HttpException(429);
        }

        $data = $this->validate($in, [
            'name' => 'required|max:120',
            'email' => 'required|email',
            'phone' => 'nullable|phone',
            'subject' => 'required|max:190',
            'inquiry_type' => 'required|in:' . implode(',', array_keys(self::TYPES)),
            'message' => 'required|min:10|max:5000',
            'consent' => 'accepted',
        ], ['inquiry_type' => 'Inquiry type', 'consent' => 'consent to be contacted']);

        $id = Database::insert('contact_inquiries', [
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'subject' => trim($data['subject']),
            'inquiry_type' => $data['inquiry_type'],
            'message' => trim($data['message']),
            'consent_at' => date('Y-m-d H:i:s'),
            'source_ip_hash' => ip_hash($this->request->ip()),
        ]);

        (new Notifier())->admin('admin_new_inquiry', [
            'client_name' => trim($data['name']),
            'client_email' => trim($data['email']),
            'subject' => trim($data['subject']),
            'inquiry_type' => self::TYPES[$data['inquiry_type']],
            'message' => trim($data['message']) . (trim((string) ($data['phone'] ?? '')) ? "\n\nPhone: " . trim($data['phone']) : ''),
            'reply_to' => trim($data['email']),
        ], 'inquiry', $id, [], absolute_url('/admin/inquiries/' . $id));

        Session::flash('status', 'Thank you — your message has been sent. I’ll reply as soon as I can, usually within one business day.');
        redirect('/contact');
    }

    public function newsletter(): void
    {
        if (trim($this->request->str('website')) !== '') {
            $this->back();
        }
        if (!RateLimiter::attempt('newsletter:' . ip_hash($this->request->ip()), 5, 3600)) {
            throw new HttpException(429);
        }
        $in = $this->request->all();
        $errors = Validator::make($in, ['email' => 'required|email', 'first_name' => 'nullable|max:80', 'consent' => 'accepted'], ['consent' => 'consent to receive emails']);
        if ($errors) {
            Session::flash('newsletter_error', reset($errors));
            $this->back();
        }
        $email = mb_strtolower(trim((string) $in['email']));
        $existing = Database::fetch('SELECT id FROM newsletter_subscribers WHERE email = ?', [$email]);
        if ($existing) {
            Database::update('newsletter_subscribers', ['status' => 'subscribed', 'consent_at' => date('Y-m-d H:i:s')], ['id' => $existing['id']]);
        } else {
            Database::insert('newsletter_subscribers', [
                'email' => $email,
                'first_name' => trim((string) ($in['first_name'] ?? '')) ?: null,
                'consent_at' => date('Y-m-d H:i:s'),
                'unsubscribe_token' => bin2hex(random_bytes(16)),
            ]);
        }
        Session::flash('newsletter_status', 'Thank you for subscribing.');
        $this->back();
    }

    public function unsubscribe(string $token): void
    {
        $sub = $this->subscriber($token);
        $this->view('public/unsubscribe', ['sub' => $sub, 'token' => $token, 'seo' => Seo::build(['title' => 'Unsubscribe', 'robots' => 'noindex, nofollow'])]);
    }

    public function unsubscribeConfirm(string $token): void
    {
        $sub = $this->subscriber($token);
        Database::update('newsletter_subscribers', ['status' => 'unsubscribed'], ['id' => $sub['id']]);
        Session::flash('status', 'You have been unsubscribed.');
        redirect('/newsletter/unsubscribe/' . $token);
    }

    private function subscriber(string $token): array
    {
        $sub = preg_match('/^[a-f0-9]{32}$/', $token) ? Database::fetch('SELECT * FROM newsletter_subscribers WHERE unsubscribe_token = ?', [$token]) : null;
        if (!$sub) {
            throw new HttpException(404);
        }
        return $sub;
    }
}
