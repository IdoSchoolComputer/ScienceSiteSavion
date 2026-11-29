<?php
declare(strict_types=1);

if (!defined('APP_DIR')) {
    define('APP_DIR', __DIR__);
    define('PUBLIC_DIR', dirname(__DIR__));
}

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $path = APP_DIR . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require APP_DIR . '/helpers.php';

date_default_timezone_set('Asia/Jerusalem');
mb_internal_encoding('UTF-8');
