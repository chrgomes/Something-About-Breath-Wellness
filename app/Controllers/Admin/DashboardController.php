<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;

final class DashboardController extends AdminController
{
    public function index(): void
    {
        $data = ['pageTitle' => 'Dashboard'];
        if (Auth::hasRole('admin')) {
            $weekStart = date('Y-m-d', strtotime('monday this week'));
            $weekEnd = date('Y-m-d', strtotime($weekStart . ' +7 days'));
            $data['stats'] = [
                'pending' => (int) Database::value("SELECT COUNT(*) FROM bookings WHERE status = 'pending'"),
                'reschedule' => (int) Database::value("SELECT COUNT(*) FROM bookings WHERE status = 'reschedule_requested'"),
                'today' => (int) Database::value("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND DATE(starts_at) = CURDATE()"),
                'week' => (int) Database::value("SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','completed') AND starts_at >= ? AND starts_at < ?", [$weekStart, $weekEnd]),
                'upcoming' => (int) Database::value("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND starts_at >= NOW()"),
                'completed_30' => (int) Database::value("SELECT COUNT(*) FROM bookings WHERE status = 'completed' AND starts_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
                'cancelled_30' => (int) Database::value("SELECT COUNT(*) FROM bookings WHERE status IN ('cancelled','declined') AND updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
                'clients' => (int) Database::value('SELECT COUNT(*) FROM clients'),
                'est_month' => (int) Database::value("SELECT COALESCE(SUM(COALESCE(price_cents,0) + travel_fee_cents),0) FROM bookings WHERE status IN ('confirmed','completed') AND starts_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND starts_at < DATE_ADD(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH)"),
            ];
            $data['needsAction'] = Database::fetchAll(
                "SELECT b.*, c.first_name, c.last_name FROM bookings b JOIN clients c ON c.id = b.client_id
                 WHERE b.status IN ('pending','reschedule_requested') ORDER BY b.starts_at LIMIT 8"
            );
            $data['todayList'] = Database::fetchAll(
                "SELECT b.*, c.first_name, c.last_name, l.name AS location_name FROM bookings b JOIN clients c ON c.id = b.client_id
                 LEFT JOIN locations l ON l.id = b.location_id
                 WHERE b.status = 'confirmed' AND b.starts_at >= CURDATE() AND b.starts_at < DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY b.starts_at LIMIT 10"
            );
            $data['popular'] = Database::fetchAll(
                "SELECT service_name, COUNT(*) AS n FROM bookings WHERE status IN ('confirmed','completed') AND starts_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
                 GROUP BY service_name ORDER BY n DESC LIMIT 5"
            );
            $data['events'] = Database::fetchAll(
                "SELECT e.id, e.title, e.starts_at, e.capacity,
                  (SELECT COALESCE(SUM(participants),0) FROM event_registrations r WHERE r.event_id = e.id AND r.status IN ('registered','attended')) AS taken
                 FROM events e WHERE e.status = 'published' AND e.starts_at >= NOW() ORDER BY e.starts_at LIMIT 4"
            );
        }
        $data['inquiries'] = Database::fetchAll("SELECT id, name, subject, inquiry_type, created_at FROM contact_inquiries WHERE status = 'new' ORDER BY created_at DESC LIMIT 5");
        $data['placeholders'] = [
            'services' => (int) Database::value('SELECT COUNT(*) FROM services WHERE is_placeholder = 1 AND is_active = 1'),
            'testimonials' => (int) Database::value('SELECT COUNT(*) FROM testimonials WHERE is_placeholder = 1 AND is_published = 1'),
            'pages' => (int) Database::value('SELECT COUNT(*) FROM pages WHERE is_placeholder = 1 AND is_published = 1'),
            'settings' => is_placeholder_text(setting('business_name')) || is_placeholder_text(setting('about_intro')),
            'smtp' => \App\Core\Config::get('mail.driver') !== 'smtp',
        ];
        $this->render('dashboard', $data);
    }
}
