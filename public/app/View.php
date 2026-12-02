<?php
declare(strict_types=1);

namespace App;

final class View
{
    /** @param array<string,mixed> $data */
    public static function render(string $template, array $data): string
    {
        $data['content'] = self::capture($template, $data);
        return self::capture('layout', $data);
    }

    /** @param array<string,mixed> $data */
    public static function bare(string $template, array $data): string
    {
        return self::capture($template, $data);
    }

    /** @param array<string,mixed> $data */
    private static function capture(string $__template, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_DIR . '/templates/' . $__template . '.php';
        return (string) ob_get_clean();
    }
}
