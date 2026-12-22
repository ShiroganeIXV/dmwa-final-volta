<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('STORAGE_DIR', getenv('STORAGE_DIR') ?: '/var/www/storage');
define('OPS_DIR', getenv('OPS_DIR') ?: '/var/www/ops');
define('DATABASE_DIR', getenv('DATABASE_DIR') ?: dirname(APP_ROOT) . '/database');

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Volta\\')) {
        $file = APP_ROOT . '/src/' . str_replace('\\', '/', substr($class, 6)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require APP_ROOT . '/src/helpers.php';

set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $level)) {
        return false;
    }
    throw new ErrorException($message, 0, $level, $file, $line);
});
