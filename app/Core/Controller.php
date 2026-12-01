<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    public function __construct(protected Request $request)
    {
    }

    protected function view(string $template, array $data = [], string $layout = 'layouts/public'): void
    {
        echo View::render($template, $data, $layout);
    }

    protected function adminView(string $template, array $data = []): void
    {
        echo View::render('admin/' . $template, $data, 'layouts/admin');
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** Validate, and on failure redirect back with errors + old input (or JSON 422). */
    protected function validate(array $data, array $rules, array $labels = []): array
    {
        $errors = Validator::make($data, $rules, $labels);
        if ($errors) {
            if ($this->request->wantsJson()) {
                $this->json(['ok' => false, 'errors' => $errors, 'error' => 'Please correct the highlighted fields.'], 422);
                exit;
            }
            Session::flash('errors', $errors);
            Session::flash('old', $data);
            $this->back();
        }
        return $data;
    }

    protected function back(string $fallback = '/'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $base = rtrim((string) Config::get('app.url'), '/');
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $refHost = parse_url($ref, PHP_URL_HOST);
        // Only follow same-site referrers.
        if ($ref !== '' && ($refHost === $host || str_starts_with($ref, $base))) {
            $path = parse_url($ref, PHP_URL_PATH) ?: $fallback;
            $q = parse_url($ref, PHP_URL_QUERY);
            redirect($path . ($q ? '?' . $q : ''));
        }
        redirect($fallback);
    }
}
