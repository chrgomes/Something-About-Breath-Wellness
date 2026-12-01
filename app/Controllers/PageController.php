<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Services\Seo;
use App\Services\Settings;

final class PageController extends Controller
{
    public function about(): void
    {
        $this->view('public/about', [
            'seo' => Seo::forRoute('about', [
                'title' => 'About ' . trim(str_replace('[Placeholder]', '', setting('practitioner_name'))),
                'description' => setting('about_intro'),
                'image_id' => (int) setting('about_photo_id') ?: null,
                'type' => 'profile',
                'breadcrumbs' => [['Home', '/'], ['About', '/about']],
            ]),
            'expectations' => Settings::lines('about_expectations'),
            'yogaTraining' => Settings::lines('about_yoga_training'),
            'breathTraining' => Settings::lines('about_breathwork_training'),
            'certifications' => Settings::lines('about_certifications'),
        ]);
    }

    public function faq(): void
    {
        $faqs = Database::fetchAll('SELECT * FROM faqs WHERE is_published = 1 ORDER BY sort_order, id');
        $grouped = [];
        foreach ($faqs as $f) {
            $grouped[$f['topic'] ?: 'General'][] = $f;
        }
        $this->view('public/faq', [
            'grouped' => $grouped,
            'seo' => Seo::forRoute('faq', [
                'title' => 'Frequently Asked Questions',
                'breadcrumbs' => [['Home', '/'], ['FAQ', '/faq']],
                'jsonld' => array_filter([HomeController::faqJsonLd($faqs)]),
            ]),
        ]);
    }

    public function testimonials(): void
    {
        $items = Database::fetchAll(
            "SELECT t.*, c.name AS category_name FROM testimonials t LEFT JOIN service_categories c ON c.id = t.category_id
             WHERE t.status = 'approved' AND t.is_published = 1 ORDER BY t.sort_order, t.id DESC"
        );
        $this->view('public/testimonials', [
            'items' => $items,
            'seo' => Seo::forRoute('testimonials', ['title' => 'Testimonials', 'breadcrumbs' => [['Home', '/'], ['Testimonials', '/testimonials']]]),
        ]);
    }

    public function show(string $slug): void
    {
        $page = Database::fetch('SELECT * FROM pages WHERE slug = ? AND is_published = 1', [$slug]);
        if (!$page) {
            throw new HttpException(404);
        }
        $this->view('public/page', [
            'page' => $page,
            'seo' => Seo::build([
                'title' => $page['seo_title'] ?: $page['title'],
                'description' => $page['meta_description'] ?: str_limit($page['content'], 160),
                'canonical' => $page['canonical_url'],
                'image_id' => $page['og_image_id'],
                'robots' => $page['robots'],
                'breadcrumbs' => [['Home', '/'], [$page['title'], '/' . $page['slug']]],
            ]),
        ]);
    }
}
