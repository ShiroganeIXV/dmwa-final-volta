<?php

declare(strict_types=1);

namespace Volta\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'shop', int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        $content = self::capture($template, $data);
        echo self::capture('layouts/' . $layout, $data + ['content' => $content]);
    }

    public static function capture(string $template, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_ROOT . '/views/' . $template . '.php';
        return (string) ob_get_clean();
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
