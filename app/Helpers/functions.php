<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Services\Settings;

/** Escape for HTML output. Use everywhere user or admin data is printed. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape plain text and keep line breaks as paragraphs. */
function nl2p(?string $text): string
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }
    $paras = preg_split('/\R{2,}/', $text);
    return implode('', array_map(static fn ($p) => '<p>' . nl2br(e(trim($p))) . '</p>', $paras));
}

function base_url(): string
{
    return rtrim((string) Config::get('app.url', ''), '/');
}

function url(string $path = '/', array $query = []): string
{
    $path = '/' . ltrim($path, '/');
    return $path . ($query ? '?' . http_build_query($query) : '');
}

function absolute_url(string $path = '/'): string
{
    return preg_match('#^https?://#', $path) ? $path : base_url() . '/' . ltrim($path, '/');
}

/** Asset URL with cache-busting version based on file modification time. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = Config::publicPath('assets/' . $path);
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '1';
    return '/assets/' . $path . '?v=' . $v;
}

function redirect(string $to, int $status = 303): never
{
    if (!preg_match('#^(https?:)?//#', $to)) {
        $to = '/' . ltrim($to, '/');
    }
    header('Location: ' . $to, true, $status);
    exit;
}

function csrf_field(): string
{
    return Csrf::field();
}

function csrf_token(): string
{
    return Csrf::token();
}

function setting(string $key, ?string $default = null): string
{
    return Settings::get($key, $default);
}

/** Old form input after a validation redirect. */
function old(string $key, mixed $default = ''): mixed
{
    $old = Session::getFlash('old', []);
    return $old[$key] ?? $default;
}

function errors(): array
{
    return Session::getFlash('errors', []);
}

function field_error(string $key): string
{
    $err = errors()[$key] ?? null;
    return $err ? '<div class="invalid-feedback d-block" id="' . e($key) . '-error">' . e($err) . '</div>' : '';
}

function invalid(string $key): string
{
    return isset(errors()[$key]) ? ' is-invalid' : '';
}

function aria_invalid(string $key): string
{
    return isset(errors()[$key]) ? ' aria-invalid="true" aria-describedby="' . e($key) . '-error"' : '';
}

function money(?int $cents, bool $showZero = true): string
{
    if ($cents === null) {
        return '';
    }
    if ($cents === 0 && !$showZero) {
        return 'Free';
    }
    $amount = $cents / 100;
    return '$' . (fmod($amount, 1.0) === 0.0 ? number_format($amount, 0) : number_format($amount, 2));
}

/** Human description of a price, e.g. "From $90", "$40 per person", "Custom quote". */
function price_label(string $pricingType, ?int $cents): string
{
    return match ($pricingType) {
        'free' => 'Complimentary',
        'quote' => 'Custom quote',
        'starting' => $cents !== null ? 'From ' . money($cents) : 'Contact for pricing',
        'per_person' => $cents !== null ? money($cents) . ' per person' : 'Contact for pricing',
        default => $cents !== null ? money($cents) : 'Contact for pricing',
    };
}

function dollars_to_cents(string|int|float|null $v): ?int
{
    if ($v === null || $v === '') {
        return null;
    }
    return (int) round(((float) str_replace([',', '$'], '', (string) $v)) * 100);
}

function cents_to_dollars(?int $cents): string
{
    return $cents === null ? '' : number_format($cents / 100, 2, '.', '');
}

function format_date(?string $value, string $format = 'l j F Y'): string
{
    if (!$value) {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date($format, $ts) : '';
}

function format_time(?string $value): string
{
    return $value ? date('g:i a', strtotime($value)) : '';
}

function format_datetime(?string $value): string
{
    return $value ? date('D j M Y · g:i a', strtotime($value)) : '';
}

function duration_label(int $minutes): string
{
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h . ($h === 1 ? ' hour' : ' hours') . ($m ? ' ' . $m . ' min' : '');
}

function slugify(string $text): string
{
    $text = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text) ?: strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string) $text, '-') ?: 'item';
}

/** Ensure a slug is unique in $table, appending -2, -3 ... */
function unique_slug(string $table, string $slug, ?int $ignoreId = null): string
{
    $base = $slug;
    $i = 2;
    while (true) {
        $sql = "SELECT COUNT(*) FROM `$table` WHERE slug = ?" . ($ignoreId ? ' AND id <> ?' : '');
        $params = $ignoreId ? [$slug, $ignoreId] : [$slug];
        if ((int) Database::value($sql, $params) === 0) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

function str_limit(?string $text, int $limit = 160): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)));
    return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit - 1)) . '…' : $text;
}

/** Short, non-reversible hash of an IP for abuse tracking without storing raw IPs. */
function ip_hash(string $ip): string
{
    return substr(hash_hmac('sha256', $ip, (string) Config::get('app.secret', 'x')), 0, 16);
}

/** Public URL of a media item (or its thumbnail), or null. */
function media_url(?int $mediaId, bool $thumb = false): ?string
{
    if (!$mediaId) {
        return null;
    }
    $m = media_row($mediaId);
    if (!$m) {
        return null;
    }
    $file = $thumb && $m['thumb_filename'] ? $m['thumb_filename'] : $m['filename'];
    return '/uploads/' . $file;
}

function media_row(?int $mediaId): ?array
{
    static $cache = [];
    if (!$mediaId) {
        return null;
    }
    if (!array_key_exists($mediaId, $cache)) {
        $cache[$mediaId] = Database::fetch('SELECT * FROM media WHERE id = ?', [$mediaId]);
    }
    return $cache[$mediaId];
}

/**
 * Responsive <img> for a media item, or a decorative placeholder when none is set.
 * $variant chooses the placeholder artwork (blush, sand, rose, mist, pounamu, harbour).
 */
function picture(?int $mediaId, string $alt = '', string $class = '', bool $lazy = true, string $variant = 'blush', string $sizes = '100vw'): string
{
    $m = media_row($mediaId);
    if (!$m) {
        return '<div class="img-placeholder img-placeholder--' . e($variant) . ' ' . e($class) . '" role="img" aria-label="' . e($alt ?: 'Image coming soon') . '"><span class="img-placeholder__hint">Image placeholder</span></div>';
    }
    $src = '/uploads/' . $m['filename'];
    $srcset = '';
    if ($m['thumb_filename']) {
        $srcset = ' srcset="/uploads/' . e($m['thumb_filename']) . ' 800w, ' . e($src) . ' ' . (int) ($m['width'] ?: 1600) . 'w" sizes="' . e($sizes) . '"';
    }
    $dims = $m['width'] && $m['height'] ? ' width="' . (int) $m['width'] . '" height="' . (int) $m['height'] . '"' : '';
    return '<img src="' . e($src) . '"' . $srcset . $dims . ' alt="' . e($alt !== '' ? $alt : (string) $m['alt_text']) . '" class="' . e($class) . '"' . ($lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"') . '>';
}

function is_placeholder_text(?string $text): bool
{
    return $text !== null && str_contains($text, '[Placeholder]');
}

/** Render text that may contain a [Placeholder] marker with a visible badge. */
function ph(?string $text): string
{
    $text = (string) $text;
    if (!is_placeholder_text($text)) {
        return e($text);
    }
    return '<span class="placeholder-flag" title="Placeholder content — replace in the admin dashboard">' . e(trim(str_replace('[Placeholder]', '', $text))) . '</span>';
}

function ph_html(?string $html): string
{
    $html = (string) $html;
    return str_replace('[Placeholder]', '<span class="placeholder-badge">Placeholder</span>', $html);
}

function nl2p_ph(?string $text): string
{
    return ph_html(nl2p($text));
}

function session_type_label(string $type): string
{
    return [
        'individual' => 'Individual', 'couples' => 'Couples', 'small_group' => 'Small group',
        'group' => 'Group class', 'corporate' => 'Corporate', 'custom' => 'Custom session',
    ][$type] ?? ucfirst(str_replace('_', ' ', $type));
}

function location_type_label(string $type): string
{
    return ['in_home' => 'In your home', 'studio' => 'Studio', 'outdoor' => 'Outdoors'][$type] ?? ucfirst($type);
}

function booking_status_label(string $status): string
{
    return [
        'pending' => 'Pending', 'confirmed' => 'Confirmed', 'reschedule_requested' => 'Reschedule requested',
        'completed' => 'Completed', 'cancelled' => 'Cancelled', 'declined' => 'Declined',
    ][$status] ?? ucfirst($status);
}

function status_badge(string $status): string
{
    $cls = [
        'pending' => 'warning', 'confirmed' => 'success', 'reschedule_requested' => 'info', 'completed' => 'secondary',
        'cancelled' => 'dark', 'declined' => 'danger', 'new' => 'warning', 'read' => 'info', 'responded' => 'success',
        'archived' => 'secondary', 'registered' => 'success', 'waitlisted' => 'warning', 'attended' => 'secondary',
        'published' => 'success', 'draft' => 'secondary', 'approved' => 'success', 'subscribed' => 'success',
        'unsubscribed' => 'secondary', 'sent' => 'success', 'failed' => 'danger', 'logged' => 'info', 'skipped' => 'secondary',
    ][$status] ?? 'secondary';
    $label = booking_status_label($status);
    return '<span class="badge rounded-pill status-badge text-bg-' . $cls . '">' . e($label) . '</span>';
}

function payment_status_label(string $status): string
{
    return [
        'not_required' => 'No payment needed', 'unpaid' => 'Unpaid', 'deposit_paid' => 'Deposit paid', 'paid' => 'Paid',
        'refunded' => 'Refunded', 'partially_refunded' => 'Partly refunded', 'pending' => 'Pending', 'succeeded' => 'Paid',
        'failed' => 'Failed', 'cancelled' => 'Cancelled',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function payment_status_badge(string $status): string
{
    $cls = [
        'not_required' => 'light text-muted border', 'unpaid' => 'warning', 'deposit_paid' => 'info', 'paid' => 'success', 'succeeded' => 'success',
        'refunded' => 'secondary', 'partially_refunded' => 'secondary', 'pending' => 'light text-muted border', 'failed' => 'danger', 'cancelled' => 'light text-muted border',
    ][$status] ?? 'secondary';
    return '<span class="badge rounded-pill status-badge text-bg-' . $cls . '">' . e(payment_status_label($status)) . '</span>';
}

function social_links(): array
{
    $out = [];
    foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok'] as $k => $label) {
        $u = setting($k . '_url');
        if ($u !== '') {
            $out[$k] = ['url' => $u, 'label' => $label];
        }
    }
    return $out;
}

function icon(string $name, string $class = ''): string
{
    return App\Helpers\Icons::svg($name, $class);
}
