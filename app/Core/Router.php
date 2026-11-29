<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Core
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Core;

use App\Http\Middleware\Middleware;
use App\Http\Response;
use Psr\Container\ContainerInterface;

/**
 * Router for BigBang with middleware support and parameterized routes
 */
final class Router
{
    private array $routes = [];
    private array $middleware = [];
    private ContainerInterface $container;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    public function get(string $path, callable|array $handler): self
    {
        $this->routes['GET'][$path] = $handler;
        return $this;
    }

    public function post(string $path, callable|array $handler): self
    {
        $this->routes['POST'][$path] = $handler;
        return $this;
    }

    public function put(string $path, callable|array $handler): self
    {
        $this->routes['PUT'][$path] = $handler;
        return $this;
    }

    public function delete(string $path, callable|array $handler): self
    {
        $this->routes['DELETE'][$path] = $handler;
        return $this;
    }

    /**
     * Add middleware to a route
     */
    public function middleware(string $method, string $path, Middleware $middleware): self
    {
        $this->middleware[$method][$path][] = $middleware;
        return $this;
    }

    /**
     * Add middleware to multiple routes
     */
    public function group(array $methods, array $paths, Middleware $middleware): self
    {
        foreach ($methods as $method) {
            foreach ($paths as $path) {
                $this->middleware[$method][$path][] = $middleware;
            }
        }
        return $this;
    }

    public function dispatch(\App\Http\Request $request, \App\Http\Response $response): void
    {
        $method = $request->method();
        $uri = $request->uri();

        // Remove query string
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        // Remove trailing slash (except for root)
        if ($path !== '/' && substr($path, -1) === '/') {
            $path = rtrim($path, '/');
        }

        // Find matching route
        $route = $this->findRoute($method, $path);

        if ($route !== null) {
            [$handler, $params] = $route;
            $request->setParams($params);
            $middlewares = $this->findMiddleware($method, $path);

            $this->callWithMiddleware($middlewares, $handler, $request, $response);
            $response->send();
            return;
        }

        // 404 Not Found
        $errorHandler = $this->container->get(\App\Support\ErrorHandler::class);
        $errorHandler->render($response, 404, 'Página no encontrada');
        $response->send();
    }

    /**
     * Find a matching route for the given method and path
     */
    private function findRoute(string $method, string $path): ?array
    {
        if (!isset($this->routes[$method])) {
            return null;
        }

        // First try exact match
        if (isset($this->routes[$method][$path])) {
            return [$this->routes[$method][$path], []];
        }

        // Try parameterized routes
        foreach ($this->routes[$method] as $routePath => $handler) {
            $pattern = $this->convertToRegex($routePath);

            if (preg_match($pattern, $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }
                return [$handler, $params];
            }
        }

        return null;
    }

    /**
     * Convert route path to regex pattern
     */
    private function convertToRegex(string $path): string
    {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    /**
     * Find middleware for a given method and path
     */
    private function findMiddleware(string $method, string $path): array
    {
        if (isset($this->middleware[$method][$path])) {
            return $this->middleware[$method][$path];
        }

        // Try parameterized routes
        foreach ($this->middleware[$method] ?? [] as $routePath => $middlewares) {
            $pattern = $this->convertToRegex($routePath);

            if (preg_match($pattern, $path)) {
                return $middlewares;
            }
        }

        return [];
    }

    private function callWithMiddleware(array $middlewares, callable|array $handler, \App\Http\Request $request, \App\Http\Response $response): void
    {
        if (empty($middlewares)) {
            $this->callHandler($handler, $request, $response);
            return;
        }

        $middleware = array_shift($middlewares);
        $middleware->handle($request, $response, function ($req, $res) use ($middlewares, $handler) {
            $this->callWithMiddleware($middlewares, $handler, $req, $res);
        });
    }

    private function callHandler(callable|array $handler, \App\Http\Request $request, \App\Http\Response $response): void
    {
        if (is_callable($handler)) {
            $handler($request, $response, $this->container);
        } elseif (is_array($handler)) {
            [$class, $method] = $handler;
            $instance = $this->container->get($class);
            $instance->$method($request, $response);
        }
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }
}
