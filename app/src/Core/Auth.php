<?php

declare(strict_types=1);

namespace Volta\Core;

use Volta\Repositories\UserRepository;

final class Auth
{
    private static ?array $user = null;

    public static function user(): ?array
    {
        Session::start();
        if (self::$user !== null || empty($_SESSION['user_id'])) {
            return self::$user;
        }
        $user = UserRepository::find((int) $_SESSION['user_id']);
        $valid = $user && (int) $user['is_active'] === 1
            && hash_equals($_SESSION['auth_mark'] ?? '', self::mark($user));
        if (!$valid) {
            Session::destroy();
            return null;
        }
        return self::$user = $user;
    }

    public static function login(array $user): void
    {
        Session::start();
        session_regenerate_id(true);
        unset($_SESSION['csrf']);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['auth_mark'] = self::mark($user);
        self::$user = $user;
    }

    public static function mark(array $user): string
    {
        return hash('sha256', $user['password_hash']);
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function requireLogin(): void
    {
        if (!self::user()) {
            header('Location: /quan-tri/dang-nhap', true, 303);
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            Logger::warning('tu_choi_quyen', ['user' => self::user()['username']]);
            throw new HttpException(403, 'Chỉ quản trị viên được xem trang này.');
        }
    }
}
