<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Session;

abstract class AdminController extends Controller
{
    protected function render(string $template, array $data = []): void
    {
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow');
        $this->adminView($template, $data + ['admin' => Auth::user()]);
    }

    protected function flash(string $message, string $type = 'status'): void
    {
        Session::flash($type, $message);
    }

    protected function requireRole(string $role): void
    {
        if (!Auth::hasRole($role)) {
            throw new HttpException(403);
        }
    }

    /** Stream rows as a CSV download (UTF-8 with BOM so Excel reads accents correctly). */
    protected function csv(string $filename, array $headers, iterable $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9._-]/i', '-', $filename) . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            // Neutralise spreadsheet formula injection.
            $row = array_map(static fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $row);
            fputcsv($out, $row);
        }
        fclose($out);
    }
}
