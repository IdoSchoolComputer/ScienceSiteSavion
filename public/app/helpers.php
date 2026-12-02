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

/**
 * Escapes text and wraps runs of Latin letters, digits, units and formulas (V, 5 A, H₂O, -273°C, P = V · I)
 * in a left-to-right isolate, so they never come out reversed inside Hebrew text.
 */
function text_with_ltr(string $text): string
{
    $sub = '\x{2070}-\x{2079}\x{2080}-\x{2089}\x{00B2}\x{00B3}\x{00B9}';
    // A sign only before a digit, and not after a Hebrew letter (ב-273 is "in 273", not minus).
    // Dots, commas and colons only inside a run (5.2, 1:2); a space only before more Latin, digits or operators.
    $pattern = '/(?:(?<![\x{05D0}-\x{05EA}])[+\-](?=\d))?[A-Za-z0-9' . $sub . ']'
        . '(?:[A-Za-z0-9' . $sub . 'ΩΔλμπ°%+\-=×·\/^()\[\]]|[.,:](?=[A-Za-z0-9])|\s(?=[A-Za-z0-9+\-=×·\/(\[]))*/u';
    $out = '';
    $offset = 0;
    if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
        foreach ($matches[0] as [$run, $at]) {
            $run = rtrim($run, " +-=×·/^([");
            while (str_ends_with($run, ')') && substr_count($run, ')') > substr_count($run, '(')) {
                $run = rtrim(substr($run, 0, -1), ' ');
            }
            $out .= e(substr($text, $offset, $at - $offset));
            // A lone number needs no isolate; anything with letters or symbols does.
            $out .= preg_match('/^\d+$/', $run) ? e($run) : '<bdi dir="ltr">' . e($run) . '</bdi>';
            $offset = $at + strlen($run);
        }
    }
    return $out . e(substr($text, $offset));
}

/** "2.4MB" or "350KB", for file lists. */
function file_size_text(int $bytes): string
{
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . 'MB' : max(1, (int) round($bytes / 1024)) . 'KB';
}

/** Where a student opens a material: summaries and files have their own page, the rest live on the topic page. */
function item_url(array $item): string
{
    return match ($item['type']) {
        'summary' => '/summary/' . (int) $item['id'],
        'file' => '/file/' . (int) $item['id'],
        'game' => '/topic/' . (int) $item['topic_id'] . '#game-' . (int) $item['id'],
        'deck' => '/topic/' . (int) $item['topic_id'] . '#decks',
        default => '/topic/' . (int) $item['topic_id'] . '#resources',
    };
}

/** Icon and Hebrew name of a material type. */
function item_type(string $type): string
{
    return ['deck' => '📑 מצגת', 'game' => '🎮 משחק', 'summary' => '📝 סיכום', 'link' => '🔗 קישור', 'file' => '📎 קובץ'][$type] ?? '';
}
