<?php
declare(strict_types=1);

namespace App;

use Throwable;

/**
 * A private error log inside uploads/, which visitors cannot open and deploys never touch.
 * Nothing from config.php may reach it: no config values and no parse messages about that file.
 */
final class ErrorLog
{
    private const MAX_BYTES = 200_000;

    public static function describe(Throwable $error, ?Config $config): string
    {
        $file = str_replace('\\', '/', $error->getFile());
        $message = $error->getMessage();
        if ($error instanceof \ParseError || str_contains($file, '/config/')) {
            $message = '(message withheld)';
        } else {
            if ($config !== null) {
                $db = $config->database();
                $secrets = [$db['password'], $config->setupKey(), $db['user'], $db['name'], $db['host']];
                foreach ($secrets as $secret) {
                    if ($secret !== null && $secret !== '') {
                        $message = str_replace($secret, '***', $message);
                    }
                }
            }
            // Database messages quote user and host names; hide anything quoted there.
            if ($error instanceof \PDOException) {
                $message = (string) preg_replace("/'[^']*'/", "'***'", $message);
            }
        }
        $root = str_replace('\\', '/', PUBLIC_DIR);
        return sprintf(
            '%s %s(%s): %s in %s:%d',
            date('Y-m-d H:i:s'),
            $error::class,
            $error->getCode(),
            str_replace(["\r", "\n"], ' ', $message),
            str_replace($root, '', $file),
            $error->getLine()
        );
    }

    public static function record(Throwable $error, ?Config $config, ?string $uploads = null): void
    {
        $line = self::describe($error, $config);
        $uploads ??= PUBLIC_DIR . '/uploads';
        $directory = $uploads . '/private';
        if (!is_dir($directory) && !@mkdir($directory, 0755, true)) {
            error_log($line);
            return;
        }
        if (!is_file($uploads . '/.htaccess')) {
            @file_put_contents($uploads . '/.htaccess', "Require all denied\n");
        }
        $path = $directory . '/errors.log';
        $append = is_file($path) && filesize($path) > self::MAX_BYTES ? 0 : FILE_APPEND;
        @file_put_contents($path, $line . "\n", $append | LOCK_EX);
    }
}
