<?php

declare(strict_types=1);

namespace Volta\Core;

final class Cache
{
    public static function remember(string $key, callable $load): mixed
    {
        if (env('CACHE_ENABLED', '1') !== '1') {
            return $load();
        }
        $file = STORAGE_DIR . '/cache/' . sha1($key) . '.json';
        $ttl = (int) env('CACHE_TTL', '60');
        if (is_file($file) && @filemtime($file) > time() - $ttl) {
            $stored = json_decode((string) @file_get_contents($file), true);
            if (is_array($stored) && array_key_exists('v', $stored)) {
                return $stored['v'];
            }
        }
        $value = $load();
        if ($value === null) {
            return null;
        }
        $temp = $file . '.' . bin2hex(random_bytes(4));
        if (@file_put_contents($temp, json_encode(['v' => $value], JSON_UNESCAPED_UNICODE)) !== false) {
            @rename($temp, $file);
        }
        return $value;
    }

    public static function flush(): void
    {
        foreach (glob(STORAGE_DIR . '/cache/*') ?: [] as $file) {
            @unlink($file);
        }
    }
}
