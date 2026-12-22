<?php

declare(strict_types=1);

namespace Volta\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('volta_phien');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/quan-tri',
            'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $last = $_SESSION['last_seen'] ?? time();
        if (time() - $last > 7200) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['last_seen'] = time();
    }

    public static function csrfToken(): string
    {
        self::start();
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verifyCsrf(): void
    {
        self::start();
        $sent = $_POST['_token'] ?? '';
        if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent) || $sent === '') {
            Logger::warning('csrf_bi_chan');
            throw new HttpException(419, 'Phiên làm việc đã hết hạn. Hãy tải lại trang rồi gửi lại.');
        }
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function takeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        session_regenerate_id(true);
        session_destroy();
        setcookie('volta_phien', '', ['expires' => 1, 'path' => '/quan-tri']);
    }
}
