<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Builds the <head> SEO data for a page: title, description, canonical, robots, Open Graph,
 * breadcrumbs and JSON-LD. Per-route overrides come from seo_settings; content records
 * (services, posts, events, pages) pass their own fields.
 */
final class Seo
{
    public static function forRoute(string $routeKey, array $defaults = []): array
    {
        $row = Database::fetch('SELECT * FROM seo_settings WHERE route_key = ?', [$routeKey]) ?? [];
        return self::build([
            'title' => $row['seo_title'] ?? null ?: ($defaults['title'] ?? null),
            'description' => $row['meta_description'] ?? null ?: ($defaults['description'] ?? null),
            'canonical' => $row['canonical_url'] ?? null ?: ($defaults['canonical'] ?? null),
            'image_id' => $row['og_image_id'] ?? null ?: ($defaults['image_id'] ?? null),
            'robots' => $row['robots'] ?? null ?: ($defaults['robots'] ?? null),
            'type' => $defaults['type'] ?? 'website',
            'breadcrumbs' => $defaults['breadcrumbs'] ?? [],
            'jsonld' => $defaults['jsonld'] ?? [],
        ]);
    }

    public static function build(array $m): array
    {
        $business = self::clean(Settings::get('business_name'));
        $suffix = Settings::get('seo_title_suffix') ?: $business;
        $title = trim((string) ($m['title'] ?? '')) ?: Settings::get('seo_default_title');
        $fullTitle = $suffix && !str_contains($title, $suffix) ? "$title | $suffix" : $title;
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        $robots = $m['robots'] ?? null ?: 'index, follow';
        if (Settings::bool('seo_noindex')) {
            $robots = 'noindex, nofollow';
        }
        $imageId = $m['image_id'] ?? null ?: (int) Settings::get('seo_og_image_id');
        $image = ($imageId ? media_url((int) $imageId) : null) ?: '/assets/images/brand/og-default.jpg';

        $jsonld = $m['jsonld'] ?? [];
        if (!empty($m['breadcrumbs'])) {
            $items = [];
            foreach (array_values($m['breadcrumbs']) as $i => [$label, $url]) {
                $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => absolute_url($url)];
            }
            $jsonld[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
        }

        return [
            'title' => $fullTitle,
            'og_title' => $title,
            'description' => self::clean(str_limit((string) ($m['description'] ?? '') ?: Settings::get('seo_default_description'), 300)),
            'canonical' => $m['canonical'] ?? null ?: absolute_url($path),
            'robots' => $robots,
            'image' => $image ? absolute_url($image) : null,
            'type' => $m['type'] ?? 'website',
            'site_name' => $business,
            'breadcrumbs' => $m['breadcrumbs'] ?? [],
            'jsonld' => $jsonld,
        ];
    }

    /**
     * ProfessionalService structured data from business settings.
     * Only fields the owner has filled in (and not marked [Placeholder]) are included.
     */
    public static function businessJsonLd(): array
    {
        $name = Settings::get('business_name');
        if (is_placeholder_text($name)) {
            return [];
        }
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'ProfessionalService',
            'name' => $name,
            'url' => base_url() . '/',
        ];
        $optional = [
            'telephone' => Settings::get('contact_phone'),
            'email' => Settings::get('contact_email'),
            'priceRange' => Settings::get('seo_price_range'),
            'description' => Settings::get('seo_default_description'),
        ];
        foreach ($optional as $k => $v) {
            if ($v !== '' && !is_placeholder_text($v) && $v !== 'hello@example.com') {
                $data[$k] = $v;
            }
        }
        $city = Settings::get('city');
        if ($city !== '' && !is_placeholder_text($city)) {
            $data['address'] = array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => $city,
                'addressRegion' => Settings::get('region'),
                'addressCountry' => Settings::get('country'),
            ]);
        }
        $areas = Settings::get('service_areas');
        if ($areas !== '' && !is_placeholder_text($areas)) {
            $data['areaServed'] = array_values(array_filter(array_map('trim', explode(',', $areas))));
        }
        $data['logo'] = absolute_url(media_url((int) Settings::get('logo_id')) ?: '/assets/images/brand/logo.png');
        $data['image'] = absolute_url('/assets/images/brand/og-default.jpg');
        $same = array_column(social_links(), 'url');
        if ($same) {
            $data['sameAs'] = $same;
        }
        return $data;
    }

    private static function clean(string $v): string
    {
        return trim(str_replace('[Placeholder]', '', $v));
    }
}
