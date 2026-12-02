<?php
declare(strict_types=1);

/** Escapes any value for HTML text or attribute context. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** URL of a static asset, versioned by modification time so it can be cached for a long time. */
function asset(string $path): string
{
    $file = PUBLIC_DIR . '/assets/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '0';
    return '/assets/' . $path . '?v=' . $version;
}

/** Path (under assets/) of the official school logo, or null while it has not been provided. */
function logo_asset(string $variant = 'logo'): ?string
{
    foreach (['svg', 'png', 'webp'] as $extension) {
        $path = 'img/' . $variant . '.' . $extension;
        if (is_file(PUBLIC_DIR . '/assets/' . $path)) {
            return $path;
        }
    }
    return null;
}

/** A database date-time as Hebrew text, for example "2 בדצמבר 2026, 14:05". */
function hebrew_date(string $dateTime): string
{
    $time = strtotime($dateTime);
    if ($time === false) {
        return '';
    }
    $months = ['בינואר', 'בפברואר', 'במרץ', 'באפריל', 'במאי', 'ביוני', 'ביולי', 'באוגוסט', 'בספטמבר', 'באוקטובר', 'בנובמבר', 'בדצמבר'];
    return date('j', $time) . ' ' . $months[(int) date('n', $time) - 1] . ' ' . date('Y, H:i', $time);
}
