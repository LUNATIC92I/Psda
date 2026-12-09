<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small router. Routes: METHOD, pattern with {param}, [Controller::class, 'method'], middleware list.
 * Middleware: 'auth', 'guest', 'csrf', 'perm:<permission>', 'role:<role>'.
 */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $mw = []): void
    {
        $this->add('GET', $path, $handler, $mw);
    }

    public function post(string $path, array $handler, array $mw = []): void
    {
        $this->add('POST', $path, $handler, array_merge(['csrf'], $mw));
    }

    /** POST route without CSRF (webhooks authenticated by signature instead). */
    public function webhook(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler, []);
    }

    private function add(string $method, string $path, array $handler, array $mw): void
    {
        $regex = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[A-Za-z0-9_\-\.]+)', rtrim($path, '/') ?: '/') . '$#';
        $this->routes[] = compact('method', 'path', 'regex', 'handler', 'mw');
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        $base = rtrim((string) Env::get('APP_BASE_PATH', ''), '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        $path = rtrim($path, '/') ?: '/';
        $allowed = false;
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) {
                continue;
            }
            if ($r['method'] !== $method && !($method === 'HEAD' && $r['method'] === 'GET')) {
                $allowed = true;
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            foreach ($r['mw'] as $mw) {
                Middleware::run($mw);
            }
            [$class, $action] = $r['handler'];
            (new $class())->$action(...$params);
            return;
        }
        throw new HttpException($allowed ? 405 : 404);
    }
}
