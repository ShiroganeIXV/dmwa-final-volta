<?php

declare(strict_types=1);

namespace Volta\Services;

use Volta\Core\Database as Db;

final class SystemInfo
{
    public static function collect(): array
    {
        $status = Db::pdo()->query("SHOW GLOBAL STATUS WHERE Variable_name IN ('Uptime', 'Threads_connected')")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $monitor = self::json('giam-sat.json');
        $backup = self::json('sao-luu.json');
        $fresh = $monitor && time() - (int) ($monitor['epoch'] ?? 0) < 300;
        return [
            'version' => env('APP_VERSION', 'dev'),
            'environment' => env('APP_ENV', 'production'),
            'php' => PHP_VERSION,
            'mysql' => (string) Db::value('SELECT VERSION()'),
            'database_mb' => round((float) Db::value('SELECT SUM(data_length + index_length) / 1048576 FROM information_schema.tables WHERE table_schema = DATABASE()'), 1),
            'mysql_uptime_hours' => round((int) ($status['Uptime'] ?? 0) / 3600, 1),
            'connections' => (int) ($status['Threads_connected'] ?? 0),
            'monitor' => $fresh ? $monitor : null,
            'backup' => $backup,
        ];
    }

    private static function json(string $file): ?array
    {
        $path = OPS_DIR . '/' . $file;
        $data = is_readable($path) ? json_decode((string) file_get_contents($path), true) : null;
        return is_array($data) ? $data : null;
    }
}
