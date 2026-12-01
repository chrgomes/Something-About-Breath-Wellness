<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small router. Routes look like '/services/{slug}' and map to [ControllerClass, 'method'].
 * Middleware: 'auth' (admin signed in), 'role:admin' (minimum role). CSRF is checked for every POST.
 */
final class Router
{
    private array $routes = [];
    private array $groupStack = [];

    public function get(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    public function group(array $middleware, callable $define): void
    {
        $this->groupStack[] = $middleware;
        $define($this);
        array_pop($this->groupStack);
    }

    private function add(string $method, string $pattern, array|callable $handler, array $middleware): void
    {
        $all = array_merge(...array_merge($this->groupStack, [$middleware]));
        $regex = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[^/]+)', rtrim($pattern, '/') ?: '/') . '$#';
        $this->routes[] = compact('method', 'pattern', 'regex', 'handler') + ['middleware' => $all];
    }

    public function dispatch(Request $request): void
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $m)) {
                continue;
            }
            $method = $request->method === 'HEAD' ? 'GET' : $request->method;
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            // Webhooks from payment providers carry their own signatures instead of a CSRF token.
            if ($request->isPost() && !in_array('nocsrf', $route['middleware'], true)) {
                Csrf::verifyRequest($request);
            }
            foreach ($route['middleware'] as $mw) {
                Middleware::run($mw, $request);
            }

            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $action] = $handler;
                $controller = new $class($request);
                $controller->$action(...array_values($params));
            } else {
                $handler($request, ...array_values($params));
            }
            return;
        }

        throw new HttpException($allowed ? 405 : 404);
    }
}
