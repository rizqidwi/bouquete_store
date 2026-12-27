<?php
declare(strict_types=1);

namespace App\Core;

use App\Middlewares\MiddlewareInterface;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:callable|array, middlewares:array}> */
    private array $routes = [];
    private array $globalMiddlewares = [];
    private string $groupPrefix = '';
    private array $groupMiddlewares = [];

    public function use(string|array|callable|MiddlewareInterface $middleware): void
    {
        $this->globalMiddlewares[] = $middleware;
    }

    public function group(string $prefix, array $middlewares, callable $callback): void
    {
        $prevPrefix = $this->groupPrefix;
        $prevMiddlewares = $this->groupMiddlewares;

        $cleanPrefix = '/' . trim($prefix, '/');
        $this->groupPrefix = rtrim($prevPrefix, '/') . ($cleanPrefix === '/' ? '' : $cleanPrefix);
        $this->groupMiddlewares = array_merge($prevMiddlewares, $middlewares);

        $callback($this);

        $this->groupPrefix = $prevPrefix;
        $this->groupMiddlewares = $prevMiddlewares;
    }

    public function get(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('GET', $pattern, $handler, $middlewares);
    }

    public function post(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('POST', $pattern, $handler, $middlewares);
    }

    public function put(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('PUT', $pattern, $handler, $middlewares);
    }

    public function delete(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('DELETE', $pattern, $handler, $middlewares);
    }

    public function add(string $method, string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $sub = '/' . trim($pattern, '/');
        $full = rtrim($this->groupPrefix, '/') . ($sub === '/' ? '' : $sub);
        $normalized = $full === '' ? '/' : $full;

        $this->routes[] = [
            'method'      => strtoupper($method),
            'pattern'     => $normalized,
            'handler'     => $handler,
            'middlewares' => array_merge($this->groupMiddlewares, $middlewares),
        ];
    }

    public function dispatch(Request $request): void
    {
        $path = $request->path();
        $method = $request->method();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $route['pattern']);
            $regex = '#^' . $regex . '$#';
            if (preg_match($regex, $path, $matches)) {
                $params = array_filter($matches, static fn($k) => is_string($k), ARRAY_FILTER_USE_KEY);
                $request->setParams($params);

                $stack = array_merge($this->globalMiddlewares, $route['middlewares']);
                $destination = static function (Request $req) use ($route): void {
                    $handler = $route['handler'];
                    if (is_array($handler)) {
                        [$class, $action] = $handler;
                        $controller = new $class();
                        $controller->$action($req);
                        return;
                    }
                    $handler($req);
                };

                $this->runPipeline($request, $stack, $destination);
                return;
            }
        }

        // Apply global middlewares (security headers, rate limit/payload guard) even on 404
        $notFound = static function (Request $req): void {
            if (str_starts_with($req->path(), '/api/')) {
                Response::json(['ok' => false, 'message' => 'Endpoint not found'], 404);
                return;
            }
            Response::html('<h1>404 - Halaman tidak ditemukan</h1>', 404);
        };
        $this->runPipeline($request, $this->globalMiddlewares, $notFound);
    }

    private function runPipeline(Request $request, array $middlewares, callable $destination): void
    {
        $pipeline = array_reduce(
            array_reverse($middlewares),
            function (callable $next, mixed $mw): callable {
                return function (Request $req) use ($mw, $next): mixed {
                    if ($mw instanceof MiddlewareInterface) {
                        return $mw->handle($req, $next);
                    }
                    if (is_string($mw) && class_exists($mw)) {
                        $instance = new $mw();
                        return $instance->handle($req, $next);
                    }
                    if (is_array($mw) && isset($mw[0]) && is_string($mw[0]) && class_exists($mw[0])) {
                        $class = $mw[0];
                        $args = array_slice($mw, 1);
                        $instance = new $class(...$args);
                        return $instance->handle($req, $next);
                    }
                    if (is_callable($mw)) {
                        $res = $mw($req, $next);
                        if ($res === false) {
                            return false;
                        }
                        return $next($req);
                    }
                    return $next($req);
                };
            },
            $destination
        );

        $pipeline($request);
    }
}
