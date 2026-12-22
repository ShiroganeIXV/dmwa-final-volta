<?php

declare(strict_types=1);

namespace Volta\Repositories;

use Volta\Core\Database as Db;

final class UserRepository
{
    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByUsername(string $username): ?array
    {
        return Db::one('SELECT * FROM users WHERE username = ?', [$username]);
    }

    public static function all(): array
    {
        return Db::all('SELECT id, username, full_name, email, role, is_active, last_login_at, created_at FROM users ORDER BY role, username');
    }

    public static function taken(string $username, string $email, int $exceptId = 0): ?string
    {
        $row = Db::one('SELECT username FROM users WHERE (username = ? OR email = ?) AND id <> ?', [$username, $email, $exceptId]);
        return $row === null ? null : (mb_strtolower($row['username']) === mb_strtolower($username) ? 'username' : 'email');
    }

    public static function create(array $data): int
    {
        return Db::insert(
            'INSERT INTO users (username, full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?, ?)',
            [$data['username'], $data['full_name'], $data['email'], self::hash($data['password']), $data['role'], $data['is_active']]
        );
    }

    public static function update(int $id, array $data): void
    {
        Db::run('UPDATE users SET full_name = ?, email = ?, role = ?, is_active = ? WHERE id = ?', [$data['full_name'], $data['email'], $data['role'], $data['is_active'], $id]);
    }

    public static function setPassword(int $id, string $password): void
    {
        Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [self::hash($password), $id]);
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID);
    }

    public static function otherActiveAdmins(int $exceptId): int
    {
        return (int) Db::value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id <> ?", [$exceptId]);
    }

    public static function touchLogin(int $id): void
    {
        Db::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Db::run('DELETE FROM users WHERE id = ?', [$id]);
    }

    public static function statistics(): array
    {
        return Db::one("SELECT COUNT(*) AS total, COALESCE(SUM(role = 'admin'), 0) AS admins, COALESCE(SUM(role = 'staff'), 0) AS staff, COALESCE(SUM(is_active = 0), 0) AS locked FROM users");
    }
}
