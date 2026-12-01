<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\HtmlSanitizer;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\Validator;
use App\Services\Settings;
use App\Services\SettingsSchema;

final class SettingsController extends AdminController
{
    private const CONTENT_GROUPS = ['home', 'about', 'locations', 'policies'];
    private const SETTINGS_GROUPS = ['business', 'booking', 'payments', 'notifications', 'seo'];

    public function contentIndex(): void
    {
        $groups = array_filter(SettingsSchema::groups(), static fn ($g, $k) => in_array($k, self::CONTENT_GROUPS, true) && Auth::hasRole($g['role']), ARRAY_FILTER_USE_BOTH);
        $this->render('settings/content', ['pageTitle' => 'Website content', 'groups' => $groups]);
    }

    public function edit(string $group): void
    {
        $meta = $this->group($group);
        $fields = SettingsSchema::forGroup($group);
        $old = Session::getFlash('old');
        $values = [];
        foreach ($fields as $key => $f) {
            $values[$key] = is_array($old) && array_key_exists($key, $old) ? $old[$key] : Settings::get($key);
            if ($f['type'] === 'bool' && is_array($old) && !array_key_exists($key, $old)) {
                $values[$key] = '0';
            }
        }
        $isContent = in_array($group, self::CONTENT_GROUPS, true);
        $tabs = array_filter(SettingsSchema::groups(), static fn ($g, $k) => in_array($k, $isContent ? self::CONTENT_GROUPS : self::SETTINGS_GROUPS, true) && Auth::hasRole($g['role']), ARRAY_FILTER_USE_BOTH);
        $this->render('settings/edit', [
            'pageTitle' => $meta['title'],
            'group' => $group,
            'meta' => $meta,
            'fields' => $fields,
            'values' => $values,
            'tabs' => $tabs,
            'isContent' => $isContent,
            'payments' => $group === 'payments' ? (function () {
                $svc = new \App\Services\Payments\PaymentService();
                $out = [];
                foreach (['stripe' => 'Stripe', 'paypal' => 'PayPal'] as $k => $label) {
                    $g = $svc->gateway($k);
                    $out[$k] = ['label' => $label, 'configured' => $g->isConfigured(), 'mode' => $g->mode(), 'webhook' => absolute_url('/webhooks/' . $k),
                        'webhook_secret' => $k === 'stripe' ? (string) Config::get('payments.stripe.webhook_secret') !== '' : (string) Config::get('payments.paypal.webhook_id') !== ''];
                }
                return $out;
            })() : null,
            'mail' => $group === 'notifications' ? [
                'driver' => Config::get('mail.driver'), 'host' => Config::get('mail.host'), 'port' => Config::get('mail.port'),
                'from' => Config::get('mail.from_email'), 'user_set' => (string) Config::get('mail.username') !== '',
            ] : null,
            'recentFailures' => $group === 'notifications' ? (int) Database::value("SELECT COUNT(*) FROM notification_logs WHERE status = 'failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)") : 0,
        ]);
    }

    public function update(string $group): void
    {
        $this->group($group);
        $fields = SettingsSchema::forGroup($group);
        $in = $this->request->all();
        $rules = [];
        $labels = [];
        foreach ($fields as $key => $f) {
            $labels[$key] = $f['label'];
            $rules[$key] = match ($f['type']) {
                'email' => 'nullable|email',
                'url' => 'nullable|url|max:500',
                'number' => 'nullable|int|minval:0|maxval:100000',
                'money' => 'nullable|money',
                'tel' => 'nullable|phone',
                'select' => 'nullable|in:' . implode(',', array_keys($f['options'] ?? [])),
                'html' => 'nullable|max:60000',
                'image' => 'nullable|int',
                default => 'nullable|max:' . ($f['type'] === 'text' ? 300 : 20000),
            };
        }
        $errors = Validator::make($in, $rules, $labels);
        if (isset($fields['analytics_ga4_id']) && trim((string) ($in['analytics_ga4_id'] ?? '')) !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/i', trim((string) $in['analytics_ga4_id']))) {
            $errors['analytics_ga4_id'] = 'Measurement IDs look like G-XXXXXXXXXX.';
        }
        if (isset($fields['email_accent_color']) && trim((string) ($in['email_accent_color'] ?? '')) !== '' && !preg_match('/^#[0-9a-f]{6}$/i', trim((string) $in['email_accent_color']))) {
            $errors['email_accent_color'] = 'Use a colour like #6b7a5e.';
        }
        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $in);
            redirect('/admin/settings/' . $group);
        }
        foreach ($fields as $key => $f) {
            $raw = $in[$key] ?? null;
            $val = is_scalar($raw) ? trim((string) $raw) : '';
            $val = match ($f['type']) {
                'bool' => in_array($raw, ['1', 'on'], true) ? '1' : '0',
                'html' => HtmlSanitizer::clean($val),
                'money' => $val === '' ? '0' : number_format((float) $val, 2, '.', ''),
                'image' => ctype_digit($val) && Database::value('SELECT 1 FROM media WHERE id = ?', [(int) $val]) ? $val : '',
                default => str_replace("\r\n", "\n", $val),
            };
            Settings::set($key, $val);
        }
        $this->flash('Saved.');
        redirect('/admin/settings/' . $group);
    }

    private function group(string $group): array
    {
        $meta = SettingsSchema::groups()[$group] ?? throw new HttpException(404);
        if (!Auth::hasRole($meta['role'])) {
            throw new HttpException(403);
        }
        return $meta;
    }
}
