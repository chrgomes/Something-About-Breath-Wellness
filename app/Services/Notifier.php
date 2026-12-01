<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\View;
use Throwable;

/**
 * Sends templated emails and logs every attempt in notification_logs.
 * Templates (email_templates) are plain text with {{placeholders}}; the text is escaped and wrapped in
 * the branded HTML layout (app/Views/emails/layout.php). {{booking_details}} inserts a details table.
 * A failed email never breaks the request that triggered it.
 */
final class Notifier
{
    public function __construct(private ?Mailer $mailer = null)
    {
        $this->mailer ??= new Mailer();
    }

    public function send(string $templateKey, string $to, array $vars, ?string $relatedType = null, ?int $relatedId = null, array $details = [], ?string $ctaUrl = null): bool
    {
        $tpl = Database::fetch('SELECT * FROM email_templates WHERE template_key = ?', [$templateKey]);
        if (!$tpl || !(int) $tpl['is_active']) {
            $this->log($templateKey, $to, $tpl['subject'] ?? $templateKey, 'skipped', 'Template missing or turned off', $relatedType, $relatedId);
            return false;
        }

        $vars += self::globalVars();
        $subject = $this->fill($tpl['subject'], $vars);
        $bodyText = $this->fill($tpl['body'], $vars);

        $html = View::partial('emails/layout', [
            'subject' => $subject,
            'bodyHtml' => $this->textToHtml($bodyText, $details),
            'ctaLabel' => $tpl['cta_label'] ? $this->fill($tpl['cta_label'], $vars) : null,
            'ctaUrl' => $ctaUrl,
            'vars' => $vars,
        ]);
        $text = str_replace('{{booking_details}}', $this->detailsText($details), $bodyText)
            . ($ctaUrl ? "\n\n" . ($tpl['cta_label'] ?: 'Open') . ': ' . $ctaUrl : '')
            . "\n\n— " . $vars['business_name'] . "\n" . Settings::get('email_footer');

        try {
            $replyTo = $tpl['recipient'] === 'client' ? (Settings::get('notify_reply_to') ?: Settings::get('contact_email')) : ($vars['reply_to'] ?? null);
            $driver = $this->mailer->send($to, $subject, $html, $text, $replyTo ?: null);
            $this->log($templateKey, $to, $subject, $driver === 'log' ? 'logged' : 'sent', null, $relatedType, $relatedId);
            return true;
        } catch (Throwable $e) {
            Logger::error('Email failed', ['template' => $templateKey, 'error' => $e->getMessage()]);
            $this->log($templateKey, $to, $subject, 'failed', mb_substr($e->getMessage(), 0, 480), $relatedType, $relatedId);
            return false;
        }
    }

    /** Send to the practitioner's notification address. */
    public function admin(string $templateKey, array $vars, ?string $relatedType = null, ?int $relatedId = null, array $details = [], ?string $ctaUrl = null): bool
    {
        $to = Settings::get('notify_admin_email') ?: Settings::get('contact_email');
        return $to ? $this->send($templateKey, $to, $vars, $relatedType, $relatedId, $details, $ctaUrl) : false;
    }

    public static function globalVars(): array
    {
        $clean = static fn (string $v) => trim(str_replace('[Placeholder]', '', $v));
        return [
            'business_name' => $clean(Settings::get('business_name')),
            'practitioner_name' => $clean(Settings::get('practitioner_name')),
            'contact_email' => Settings::get('contact_email'),
            'contact_phone' => Settings::get('contact_phone'),
            'website_url' => base_url(),
        ];
    }

    private function fill(string $text, array $vars): string
    {
        return preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', static function ($m) use ($vars) {
            if ($m[1] === 'booking_details') {
                return $m[0];
            }
            $v = $vars[$m[1]] ?? '';
            return is_scalar($v) ? (string) $v : '';
        }, $text);
    }

    private function textToHtml(string $text, array $details): string
    {
        $parts = explode('{{booking_details}}', $text);
        $html = '';
        foreach ($parts as $i => $part) {
            if ($i > 0) {
                $html .= $this->detailsHtml($details);
            }
            $html .= nl2p($part);
        }
        return $html;
    }

    private function detailsHtml(array $details): string
    {
        if (!$details) {
            return '';
        }
        $rows = '';
        foreach ($details as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $rows .= '<tr><td style="padding:8px 12px 8px 0;color:#6f6a60;font-size:14px;vertical-align:top;white-space:nowrap">' . e($label)
                . '</td><td style="padding:8px 0;color:#2f3a2f;font-size:15px;font-weight:600">' . nl2br(e((string) $value)) . '</td></tr>';
        }
        return '<table role="presentation" style="width:100%;border-collapse:collapse;margin:16px 0;border-top:1px solid #e6dfd2;border-bottom:1px solid #e6dfd2">' . $rows . '</table>';
    }

    private function detailsText(array $details): string
    {
        $out = '';
        foreach ($details as $label => $value) {
            if ($value !== null && $value !== '') {
                $out .= $label . ': ' . $value . "\n";
            }
        }
        return $out;
    }

    private function log(string $key, string $to, string $subject, string $status, ?string $error, ?string $type, ?int $id): void
    {
        try {
            Database::insert('notification_logs', [
                'template_key' => $key, 'recipient_email' => mb_substr($to, 0, 190), 'subject' => mb_substr($subject, 0, 190),
                'status' => $status, 'error' => $error, 'related_type' => $type, 'related_id' => $id,
            ]);
        } catch (Throwable $e) {
            Logger::error('Could not log notification', ['error' => $e->getMessage()]);
        }
    }
}
