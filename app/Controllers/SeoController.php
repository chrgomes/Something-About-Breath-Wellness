<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Settings;

final class SeoController extends Controller
{
    public function sitemap(): void
    {
        $urls = [];
        $add = static function (string $path, ?string $lastmod = null, string $freq = 'monthly', string $priority = '0.6') use (&$urls) {
            $urls[] = ['loc' => absolute_url($path), 'lastmod' => $lastmod ? date('Y-m-d', strtotime($lastmod)) : null, 'freq' => $freq, 'priority' => $priority];
        };
        if (!Settings::bool('seo_noindex')) {
            $noindex = array_column(Database::fetchAll("SELECT route_key FROM seo_settings WHERE robots LIKE 'noindex%'"), 'route_key');
            foreach (['home' => ['/', '1.0', 'weekly'], 'about' => ['/about', '0.8', 'monthly'], 'services' => ['/services', '0.9', 'weekly'],
                      'locations' => ['/locations', '0.7', 'monthly'], 'book' => ['/book', '0.9', 'weekly'], 'events' => ['/events', '0.7', 'weekly'],
                      'journal' => ['/journal', '0.6', 'weekly'], 'faq' => ['/faq', '0.6', 'monthly'], 'testimonials' => ['/testimonials', '0.5', 'monthly'],
                      'contact' => ['/contact', '0.6', 'yearly']] as $key => [$path, $prio, $freq]) {
                if (!in_array($key, $noindex, true)) {
                    $add($path, null, $freq, $prio);
                }
            }
            foreach (Database::fetchAll('SELECT slug, updated_at FROM services WHERE is_active = 1') as $r) {
                $add('/services/' . $r['slug'], $r['updated_at'], 'monthly', '0.8');
            }
            foreach (Database::fetchAll('SELECT slug, updated_at FROM locations WHERE is_active = 1') as $r) {
                $add('/locations/' . $r['slug'], $r['updated_at'], 'monthly', '0.5');
            }
            foreach (Database::fetchAll("SELECT slug, updated_at FROM events WHERE status = 'published' AND ends_at > NOW()") as $r) {
                $add('/events/' . $r['slug'], $r['updated_at'], 'weekly', '0.6');
            }
            foreach (Database::fetchAll("SELECT slug, updated_at FROM blog_posts WHERE status = 'published' AND published_at <= NOW()") as $r) {
                $add('/journal/' . $r['slug'], $r['updated_at'], 'yearly', '0.5');
            }
            foreach (Database::fetchAll("SELECT slug, updated_at FROM pages WHERE is_published = 1 AND (robots IS NULL OR robots NOT LIKE 'noindex%')") as $r) {
                $add('/' . $r['slug'], $r['updated_at'], 'yearly', '0.3');
            }
        }

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo '  <url><loc>' . e($u['loc']) . '</loc>' . ($u['lastmod'] ? '<lastmod>' . $u['lastmod'] . '</lastmod>' : '')
                . '<changefreq>' . $u['freq'] . '</changefreq><priority>' . $u['priority'] . "</priority></url>\n";
        }
        echo '</urlset>';
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        if (Settings::bool('seo_noindex')) {
            echo "User-agent: *\nDisallow: /\n";
            return;
        }
        echo "User-agent: *\nDisallow: /admin\nDisallow: /api/\nDisallow: /booking/manage/\nDisallow: /setup\n\nSitemap: " . absolute_url('/sitemap.xml') . "\n";
    }
}
