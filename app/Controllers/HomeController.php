<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Seo;

final class HomeController extends Controller
{
    public function index(): void
    {
        $featured = Database::fetchAll(
            "SELECT s.*, c.name AS category_name FROM services s LEFT JOIN service_categories c ON c.id = s.category_id
             WHERE s.is_active = 1 AND s.is_featured = 1 ORDER BY s.sort_order, s.name LIMIT 6"
        );
        if (!$featured) {
            $featured = Database::fetchAll(
                'SELECT s.*, c.name AS category_name FROM services s LEFT JOIN service_categories c ON c.id = s.category_id
                 WHERE s.is_active = 1 ORDER BY s.sort_order, s.name LIMIT 3'
            );
        }
        $testimonials = Database::fetchAll(
            "SELECT * FROM testimonials WHERE status = 'approved' AND is_published = 1 AND is_featured = 1 ORDER BY sort_order, id DESC LIMIT 6"
        );
        $events = Database::fetchAll(
            "SELECT * FROM events WHERE status = 'published' AND starts_at > NOW() ORDER BY is_featured DESC, starts_at LIMIT 3"
        );
        $faqs = Database::fetchAll('SELECT * FROM faqs WHERE is_published = 1 AND show_on_home = 1 ORDER BY sort_order, id LIMIT 6');
        $studioCount = (int) Database::value("SELECT COUNT(*) FROM locations WHERE type = 'studio' AND is_active = 1");
        $outdoorCount = (int) Database::value("SELECT COUNT(*) FROM locations WHERE type = 'outdoor' AND is_active = 1");

        $this->view('public/home', [
            'featured' => $featured,
            'testimonials' => $testimonials,
            'events' => $events,
            'faqs' => $faqs,
            'studioCount' => $studioCount,
            'outdoorCount' => $outdoorCount,
            'isHome' => true,
            'seo' => Seo::forRoute('home', [
                'title' => setting('seo_default_title'),
                'image_id' => (int) setting('home_hero_image_id') ?: null,
                'jsonld' => array_filter([Seo::businessJsonLd(), self::faqJsonLd($faqs)]),
            ]),
        ]);
    }

    public static function faqJsonLd(array $faqs): array
    {
        if (!$faqs) {
            return [];
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn ($f) => [
                '@type' => 'Question',
                'name' => $f['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']],
            ], $faqs),
        ];
    }
}
