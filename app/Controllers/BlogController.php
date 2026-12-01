<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Services\Seo;

final class BlogController extends Controller
{
    public function index(): void
    {
        $cat = (string) $this->request->query('category', '');
        $where = "p.status = 'published' AND p.published_at <= NOW()";
        $params = [];
        if ($cat !== '') {
            $where .= ' AND c.slug = ?';
            $params[] = $cat;
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id WHERE $where", $params);
        $pager = Paginator::fromRequest($total, $this->request, 9);
        $posts = Database::fetchAll(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM blog_posts p
             LEFT JOIN blog_categories c ON c.id = p.category_id WHERE $where ORDER BY p.published_at DESC" . $pager->limitSql(),
            $params
        );
        $this->view('public/journal', [
            'posts' => $posts,
            'pager' => $pager,
            'categories' => Database::fetchAll('SELECT c.* FROM blog_categories c WHERE EXISTS (SELECT 1 FROM blog_posts p WHERE p.category_id = c.id AND p.status = \'published\') ORDER BY c.name'),
            'activeCategory' => $cat,
            'seo' => Seo::forRoute('journal', ['title' => 'Journal', 'breadcrumbs' => [['Home', '/'], ['Journal', '/journal']]]),
        ]);
    }

    public function show(string $slug): void
    {
        $post = Database::fetch(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM blog_posts p
             LEFT JOIN blog_categories c ON c.id = p.category_id
             WHERE p.slug = ? AND p.status = 'published' AND p.published_at <= NOW()",
            [$slug]
        );
        if (!$post) {
            throw new HttpException(404);
        }
        $more = Database::fetchAll(
            "SELECT * FROM blog_posts WHERE status = 'published' AND published_at <= NOW() AND id <> ? ORDER BY published_at DESC LIMIT 3",
            [$post['id']]
        );
        $author = $post['author_name'] ?: trim(str_replace('[Placeholder]', '', setting('practitioner_name')));
        $this->view('public/post', [
            'post' => $post,
            'more' => $more,
            'author' => $author,
            'seo' => Seo::build([
                'title' => $post['seo_title'] ?: $post['title'],
                'description' => $post['meta_description'] ?: ($post['excerpt'] ?: $post['content']),
                'image_id' => $post['image_id'],
                'type' => 'article',
                'breadcrumbs' => [['Home', '/'], ['Journal', '/journal'], [$post['title'], '/journal/' . $post['slug']]],
                'jsonld' => [[
                    '@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post['title'],
                    'datePublished' => date('c', strtotime($post['published_at'])), 'dateModified' => date('c', strtotime($post['updated_at'])),
                    'author' => ['@type' => 'Person', 'name' => $author],
                    'mainEntityOfPage' => absolute_url('/journal/' . $post['slug']),
                ] + ($post['image_id'] ? ['image' => absolute_url((string) media_url((int) $post['image_id']))] : [])],
            ]),
        ]);
    }
}
