<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Paginator;
use App\Services\UploadService;
use Throwable;

final class MediaController extends AdminController
{
    public function index(): void
    {
        $total = (int) Database::value('SELECT COUNT(*) FROM media');
        $pager = Paginator::fromRequest($total, $this->request, 36);
        $this->render('media/index', [
            'pageTitle' => 'Media library',
            'items' => Database::fetchAll('SELECT * FROM media ORDER BY created_at DESC' . $pager->limitSql()),
            'pager' => $pager,
            'total' => $total,
        ]);
    }

    public function apiList(): void
    {
        $items = Database::fetchAll('SELECT id, filename, thumb_filename, alt_text, width, height FROM media ORDER BY created_at DESC LIMIT 200');
        $this->json(['ok' => true, 'items' => array_map(static fn ($m) => [
            'id' => (int) $m['id'],
            'url' => '/uploads/' . $m['filename'],
            'thumb' => '/uploads/' . ($m['thumb_filename'] ?: $m['filename']),
            'alt' => (string) $m['alt_text'],
            'size' => $m['width'] . '×' . $m['height'],
        ], $items)]);
    }

    public function upload(): void
    {
        $file = $this->request->file('file');
        try {
            if (!$file) {
                throw new \RuntimeException('Choose an image to upload.');
            }
            $id = (new UploadService())->storeImage($file, $this->request->str('alt_text') ?: null, Auth::id());
        } catch (Throwable $e) {
            if ($this->request->wantsJson()) {
                $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
                return;
            }
            $this->flash($e->getMessage(), 'error');
            redirect('/admin/media');
        }
        if ($this->request->wantsJson()) {
            $m = Database::fetch('SELECT * FROM media WHERE id = ?', [$id]);
            $this->json(['ok' => true, 'item' => ['id' => $id, 'url' => '/uploads/' . $m['filename'], 'thumb' => '/uploads/' . ($m['thumb_filename'] ?: $m['filename']), 'alt' => (string) $m['alt_text']]]);
            return;
        }
        $this->flash('Image uploaded.');
        redirect('/admin/media');
    }

    public function update(string $id): void
    {
        Database::update('media', ['alt_text' => mb_substr($this->request->str('alt_text'), 0, 255) ?: null], ['id' => (int) $id]);
        $this->flash('Alt text saved.');
        redirect('/admin/media?page=' . max(1, (int) $this->request->input('page', 1)));
    }

    public function delete(string $id): void
    {
        $uses = $this->usage((int) $id);
        if ($uses) {
            $this->flash('This image is still used by: ' . implode(', ', $uses) . '. Replace it there first.', 'error');
            redirect('/admin/media');
        }
        (new UploadService())->delete((int) $id);
        $this->flash('Image deleted.');
        redirect('/admin/media');
    }

    /** @return string[] where a media item is used */
    private function usage(int $id): array
    {
        $uses = [];
        foreach (['services' => 'image_id', 'locations' => 'image_id', 'events' => 'image_id', 'blog_posts' => 'image_id', 'pages' => 'og_image_id', 'seo_settings' => 'og_image_id'] as $table => $col) {
            $n = (int) Database::value("SELECT COUNT(*) FROM `$table` WHERE `$col` = ?", [$id]);
            if ($n) {
                $uses[] = "$n " . str_replace('_', ' ', $table);
            }
        }
        $n = (int) Database::value("SELECT COUNT(*) FROM settings WHERE setting_key LIKE '%\\_id' AND setting_value = ?", [(string) $id]);
        if ($n) {
            $uses[] = 'website content';
        }
        foreach (['pages' => 'content', 'blog_posts' => 'content', 'services' => 'description', 'events' => 'description'] as $table => $col) {
            $m = Database::fetch('SELECT filename FROM media WHERE id = ?', [$id]);
            if ($m && (int) Database::value("SELECT COUNT(*) FROM `$table` WHERE `$col` LIKE ?", ['%' . $m['filename'] . '%'])) {
                $uses[] = str_replace('_', ' ', $table) . ' text';
            }
        }
        return array_unique($uses);
    }
}
