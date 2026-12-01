<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Services\Seo;

final class LocationController extends Controller
{
    public function index(): void
    {
        $this->view('public/locations', [
            'studios' => Database::fetchAll("SELECT * FROM locations WHERE type = 'studio' AND is_active = 1 ORDER BY sort_order, name"),
            'outdoors' => Database::fetchAll("SELECT * FROM locations WHERE type = 'outdoor' AND is_active = 1 ORDER BY sort_order, name"),
            'seo' => Seo::forRoute('locations', [
                'title' => 'Session Locations',
                'breadcrumbs' => [['Home', '/'], ['Locations', '/locations']],
            ]),
        ]);
    }

    public function show(string $slug): void
    {
        $loc = Database::fetch('SELECT * FROM locations WHERE slug = ? AND is_active = 1', [$slug]);
        if (!$loc) {
            throw new HttpException(404);
        }
        $services = Database::fetchAll(
            'SELECT DISTINCT s.* FROM services s JOIN service_location_options o ON o.service_id = s.id
             WHERE s.is_active = 1 AND o.location_type = ? AND (o.location_id IS NULL OR o.location_id = ?)
             ORDER BY s.sort_order, s.name',
            [$loc['type'], $loc['id']]
        );
        $jsonld = [];
        if ($loc['type'] === 'studio' && $loc['address_line'] && !is_placeholder_text($loc['name'])) {
            $jsonld[] = [
                '@context' => 'https://schema.org',
                '@type' => 'Place',
                'name' => $loc['name'],
                'address' => array_filter([
                    '@type' => 'PostalAddress', 'streetAddress' => $loc['address_line'], 'addressLocality' => $loc['city'],
                    'addressRegion' => $loc['region'], 'postalCode' => $loc['postal_code'], 'addressCountry' => setting('country'),
                ]),
            ];
        }
        $this->view('public/location', [
            'loc' => $loc,
            'services' => $services,
            'seo' => Seo::build([
                'title' => $loc['name'] . ' — ' . ($loc['type'] === 'studio' ? 'Studio sessions' : 'Outdoor sessions'),
                'description' => $loc['description'],
                'image_id' => $loc['image_id'],
                'breadcrumbs' => [['Home', '/'], ['Locations', '/locations'], [$loc['name'], '/locations/' . $loc['slug']]],
                'jsonld' => $jsonld,
            ]),
        ]);
    }
}
