<?php

declare(strict_types=1);

namespace Volta\Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler, string $access = 'public'): void
    {
        $regex = '#^' . preg_replace(['/\{id\}/', '/\{slug\}/', '/\{imageId\}/'], ['(\d{1,9})', '([a-z0-9-]{1,200})', '(\d{1,9})'], $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler, $access];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $pathExists = false;
        foreach ($this->routes as [$routeMethod, $regex, $handler, $access]) {
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            $pathExists = true;
            if ($routeMethod !== $method) {
                continue;
            }
            match ($access) {
                'login' => Auth::requireLogin(),
                'admin' => Auth::requireAdmin(),
                default => null,
            };
            if ($method === 'POST') {
                Session::verifyCsrf();
            }
            [$class, $action] = $handler;
            (new $class())->$action(...array_slice($matches, 1));
            return;
        }
        throw new HttpException($pathExists ? 405 : 404, $pathExists ? 'Thao tác này không được hỗ trợ.' : 'Đường dẫn này không tồn tại hoặc sản phẩm đã ngừng hiển thị.');
    }
}
