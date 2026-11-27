<?php

class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->routes['GET'][$this->normalize($path)] = $handler;
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->routes['POST'][$this->normalize($path)] = $handler;
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = rtrim((string) config('app.base_url', ''), '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        $path = $this->normalize($path);

        $handler = $this->routes[$method][$path] ?? null;

        // Simple dynamic: /clients/{id}, /sales/{id}, /partners/{id}
        if (!$handler) {
            foreach ($this->routes[$method] ?? [] as $route => $h) {
                if (!str_contains($route, '{')) {
                    continue;
                }
                $pattern = preg_replace('#\{[a-zA-Z_]+\}#', '([^/]+)', $route);
                $pattern = '#^' . $pattern . '$#';
                if (preg_match($pattern, $path, $m)) {
                    array_shift($m);
                    $handler = $h;
                    $params = $m;
                    break;
                }
            }
        }

        if (!$handler) {
            http_response_code(404);
            echo 'Страница не найдена';
            return;
        }

        if (is_array($handler)) {
            [$class, $action] = $handler;
            $ctrl = new $class();
            if (isset($params)) {
                $ctrl->$action(...$params);
            } else {
                $ctrl->$action();
            }
            return;
        }

        if (isset($params)) {
            $handler(...$params);
        } else {
            $handler();
        }
    }
}
