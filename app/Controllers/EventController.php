<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Services\EventService;
use App\Services\Seo;

final class EventController extends Controller
{
    public function index(): void
    {
        $upcoming = Database::fetchAll(
            "SELECT e.*, l.name AS location_name FROM events e LEFT JOIN locations l ON l.id = e.location_id
             WHERE e.status IN ('published','cancelled') AND e.ends_at > NOW() ORDER BY e.starts_at"
        );
        foreach ($upcoming as &$e) {
            $e['spots_left'] = max(0, (int) $e['capacity'] - EventService::spotsTaken((int) $e['id']));
        }
        unset($e);
        $this->view('public/events', [
            'events' => $upcoming,
            'seo' => Seo::forRoute('events', ['title' => 'Workshops & Events', 'breadcrumbs' => [['Home', '/'], ['Events', '/events']]]),
        ]);
    }

    public function show(string $slug): void
    {
        $row = Database::fetch("SELECT id FROM events WHERE slug = ? AND status IN ('published','cancelled','completed')", [$slug]);
        if (!$row) {
            throw new HttpException(404);
        }
        $event = EventService::find((int) $row['id']);
        $spotsLeft = max(0, (int) $event['capacity'] - EventService::spotsTaken((int) $event['id']));

        $jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event['title'],
            'startDate' => date('c', strtotime($event['starts_at'])),
            'endDate' => date('c', strtotime($event['ends_at'])),
            'eventStatus' => $event['status'] === 'cancelled' ? 'https://schema.org/EventCancelled' : 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'description' => str_limit($event['summary'] ?: $event['description'], 300),
            'location' => ['@type' => 'Place', 'name' => EventService::locationText($event)],
        ];
        if ($event['price_cents'] !== null) {
            $jsonld['offers'] = [
                '@type' => 'Offer', 'price' => number_format($event['price_cents'] / 100, 2, '.', ''), 'priceCurrency' => 'CAD',
                'availability' => $spotsLeft > 0 ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
                'url' => absolute_url('/events/' . $event['slug']),
            ];
        }
        if ($event['image_id']) {
            $jsonld['image'] = absolute_url((string) media_url((int) $event['image_id']));
        }

        $this->view('public/event', [
            'event' => $event,
            'spotsLeft' => $spotsLeft,
            'isOpen' => EventService::isOpen($event),
            'seo' => Seo::build([
                'title' => $event['seo_title'] ?: $event['title'],
                'description' => $event['meta_description'] ?: ($event['summary'] ?: $event['description']),
                'image_id' => $event['image_id'],
                'breadcrumbs' => [['Home', '/'], ['Events', '/events'], [$event['title'], '/events/' . $event['slug']]],
                'jsonld' => [$jsonld],
            ]),
        ]);
    }

    public function register(string $slug): void
    {
        $row = Database::fetch("SELECT id FROM events WHERE slug = ? AND status = 'published'", [$slug]);
        if (!$row) {
            throw new HttpException(404);
        }
        if (trim($this->request->str('website')) !== '') {
            redirect('/events/' . $slug); // honeypot
        }
        if (!RateLimiter::attempt('event:' . ip_hash($this->request->ip()), 10, 3600)) {
            throw new HttpException(429);
        }
        $event = EventService::find((int) $row['id']);
        $result = (new EventService())->register($event, $this->request->all());
        if (!$result['ok']) {
            if (!empty($result['errors'])) {
                Session::flash('errors', $result['errors']);
            }
            Session::flash('error', $result['error'] ?? 'Please check the highlighted fields.');
            Session::flash('old', $this->request->all());
            redirect('/events/' . $slug . '#register');
        }
        Session::flash('registered', ['status' => $result['status'], 'reference' => $result['reference']]);
        redirect('/events/' . $slug . '#register');
    }
}
