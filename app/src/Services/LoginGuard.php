<?php

declare(strict_types=1);

namespace Volta\Services;

use Volta\Core\Database as Db;

final class LoginGuard
{
    public const MAX_PER_ACCOUNT = 5;
    public const MAX_PER_IP = 20;
    public const WINDOW_MINUTES = 15;

    public static function minutesLocked(string $username, string $ip): int
    {
        $window = self::WINDOW_MINUTES;
        $account = Db::one("SELECT COUNT(*) AS total, MIN(attempted_at) AS first_at FROM login_attempts
            WHERE username = ? AND ip = ? AND attempted_at > NOW() - INTERVAL $window MINUTE", [$username, $ip]);
        $address = Db::one("SELECT COUNT(*) AS total, MIN(attempted_at) AS first_at FROM login_attempts
            WHERE ip = ? AND attempted_at > NOW() - INTERVAL $window MINUTE", [$ip]);
        $wait = 0;
        foreach ([[$account, self::MAX_PER_ACCOUNT], [$address, self::MAX_PER_IP]] as [$row, $limit]) {
            if ((int) $row['total'] >= $limit) {
                $wait = max($wait, (int) ceil((strtotime($row['first_at']) + $window * 60 - time()) / 60), 1);
            }
        }
        return $wait;
    }

    public static function recordFailure(string $username, string $ip): int
    {
        Db::run('INSERT INTO login_attempts (username, ip) VALUES (?, ?)', [$username, $ip]);
        Db::run('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
        $used = (int) Db::value('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND ip = ? AND attempted_at > NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE', [$username, $ip]);
        return max(0, self::MAX_PER_ACCOUNT - $used);
    }

    public static function clear(string $username, string $ip): void
    {
        Db::run('DELETE FROM login_attempts WHERE username = ? AND ip = ?', [$username, $ip]);
    }
}
