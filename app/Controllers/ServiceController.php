<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Services\BookingService;
use App\Services\Seo;

final class ServiceController extends Controller
{
    public function index(): void
    {
        $categories = Database::fetchAll('SELECT * FROM service_categories WHERE is_active = 1 ORDER BY sort_order, name');
        $services = Database::fetchAll('SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order, name');
        $byCat = [];
        foreach ($services as $s) {
            $byCat[(int) $s['category_id']][] = $s + ['formats' => self::formats((int) $s['id'])];
        }
        $this->view('public/services', [
            'categories' => $categories,
            'byCat' => $byCat,
            'seo' => Seo::forRoute('services', [
                'title' => 'Yoga & Breathwork Services',
                'breadcrumbs' => [['Home', '/'], ['Services', '/services']],
            ]),
        ]);
    }

    public function show(string $slug): void
    {
        $service = Database::fetch(
            'SELECT s.*, c.name AS category_name, c.slug AS category_slug FROM services s
             LEFT JOIN service_categories c ON c.id = s.category_id WHERE s.slug = ? AND s.is_active = 1',
            [$slug]
        );
        if (!$service) {
            throw new HttpException(404);
        }
        $testimonials = Database::fetchAll(
            "SELECT * FROM testimonials WHERE status = 'approved' AND is_published = 1
             AND (service_id = ? OR (service_id IS NULL AND category_id = ?)) ORDER BY service_id IS NULL, sort_order LIMIT 3",
            [$service['id'], $service['category_id']]
        );
        $related = Database::fetchAll(
            'SELECT * FROM services WHERE is_active = 1 AND id <> ? AND category_id <=> ? ORDER BY sort_order LIMIT 3',
            [$service['id'], $service['category_id']]
        );
        $jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $service['name'],
            'description' => str_limit($service['short_description'] ?: $service['description'], 300),
            'serviceType' => $service['category_name'] ?: 'Wellness',
            'url' => absolute_url('/services/' . $service['slug']),
        ];
        if ($service['price_cents'] !== null && in_array($service['pricing_type'], ['fixed', 'per_person', 'starting'], true)) {
            $jsonld['offers'] = ['@type' => 'Offer', 'price' => number_format($service['price_cents'] / 100, 2, '.', ''), 'priceCurrency' => 'NZD'];
        }

        $this->view('public/service', [
            'service' => $service,
            'formats' => BookingService::locationOptions((int) $service['id'], (int) $service['duration_minutes']),
            'testimonials' => $testimonials,
            'related' => $related,
            'seo' => Seo::build([
                'title' => $service['seo_title'] ?: $service['name'],
                'description' => $service['meta_description'] ?: $service['short_description'],
                'image_id' => $service['image_id'],
                'breadcrumbs' => [['Home', '/'], ['Services', '/services'], [$service['name'], '/services/' . $service['slug']]],
                'jsonld' => [$jsonld],
            ]),
        ]);
    }

    /** @return string[] location types a service supports */
    public static function formats(int $serviceId): array
    {
        return array_column(BookingService::locationOptions($serviceId), 'type');
    }
}
