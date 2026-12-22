<?php

declare(strict_types=1);

namespace Volta\Core;

final class Logger
{
    public static function info(string $event, array $context = []): void
    {
        self::write('app', 'INFO', $event, $context);
    }

    public static function warning(string $event, array $context = []): void
    {
        self::write('app', 'WARNING', $event, $context);
    }

    public static function error(\Throwable $error, array $context = []): void
    {
        self::write('error', 'ERROR', $error->getMessage(), $context + [
            'type' => $error::class,
            'at' => basename($error->getFile()) . ':' . $error->getLine(),
        ]);
    }

    private static function write(string $channel, string $level, string $event, array $context): void
    {
        $line = json_encode([
            'time' => date('c'),
            'level' => $level,
            'event' => $event,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
            'path' => strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?: '',
        ] + $context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        @file_put_contents(STORAGE_DIR . '/logs/' . $channel . '-' . date('Y-m-d') . '.log', $line . "\n", FILE_APPEND | LOCK_EX);
        if ($level === 'ERROR') {
            error_log((string) $line);
        }
    }
}
