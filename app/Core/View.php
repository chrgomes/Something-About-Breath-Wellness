<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Plain-PHP templates in app/Views. Templates must escape output with e().
 * A template may set $layout data through View::share() / the $data array.
 */
final class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $data = array_merge(self::$shared, $data);
        $content = self::renderFile($template, $data);
        if ($layout === null) {
            return $content;
        }
        // Templates may View::share() values (e.g. extra scripts) for the layout while rendering.
        return self::renderFile($layout, array_merge($data, self::$shared, ['content' => $content]));
    }

    public static function partial(string $template, array $data = []): string
    {
        return self::renderFile($template, array_merge(self::$shared, $data));
    }

    private static function renderFile(string $template, array $data): string
    {
        if (!preg_match('#^[a-z0-9/_-]+$#i', $template)) {
            throw new \InvalidArgumentException('Invalid template name');
        }
        $file = APP_ROOT . '/app/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
