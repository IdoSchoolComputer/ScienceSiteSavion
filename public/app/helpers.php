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

/** Hebrew name of a material type (its icon comes from item_icon()). */
function item_type(string $type): string
{
    return ['deck' => 'מצגת', 'game' => 'משחק', 'summary' => 'סיכום', 'link' => 'קישור', 'file' => 'קובץ'][$type] ?? '';
}

/**
 * An inline SVG line icon, drawn for this site (24x24, stroke = currentColor). Decorative unless $label is given.
 * Never the school logo: that is only ever the official file.
 */
function icon(string $name, string $class = 'ic', ?string $label = null): string
{
    static $paths = [
        'atom' => '<circle cx="12" cy="12" r="1.6" fill="currentColor"/><ellipse cx="12" cy="12" rx="10" ry="4"/><ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(120 12 12)"/>',
        'cell' => '<path d="M12 3c5 0 9 3.6 9 8.5S17.5 21 12 21 3 17 3 11.5 7 3 12 3z"/><circle cx="13" cy="10" r="3"/><circle cx="13" cy="10" r=".8" fill="currentColor"/><ellipse cx="7.5" cy="14.5" rx="2" ry="1.1" transform="rotate(-25 7.5 14.5)"/><circle cx="16.5" cy="16" r=".7" fill="currentColor"/>',
        'heart' => '<path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/><path d="M7.5 12h2.5l1-2 2 4 1-2h2.5"/>',
        'bolt' => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M19 19v2H6"/><path d="M8 7h7M8 10h5"/>',
        'flask' => '<path d="M9 3h6M10 3v6l-5.5 9.5A2 2 0 0 0 6.2 21h11.6a2 2 0 0 0 1.7-2.5L14 9V3"/><path d="M7.5 15h9"/>',
        'leaf' => '<path d="M5 19c0-9 6-14 15-14 0 9-5 15-14 15"/><path d="M5 19 13 11"/>',
        'planet' => '<circle cx="12" cy="12" r="5.5"/><path d="M4.5 15.5C1.5 18 2 19.5 5 19c3.5-.6 9-3.6 12.5-7.4C20.6 8.3 21.4 5.7 19 6"/>',
        'magnet' => '<path d="M6 4v8a6 6 0 0 0 12 0V4h-4v8a2 2 0 0 1-4 0V4z"/><path d="M6 8h4M14 8h4"/>',
        'dna' => '<path d="M7 3c0 6 10 6 10 12s-10 6-10 6M17 3c0 6-10 6-10 12"/><path d="M8.5 7h7M8.5 17h7M10 12h4"/>',
        'drop' => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/>',
        'microscope' => '<path d="M6 21h12M9 18h6M12 18a5 5 0 0 0 5-5"/><path d="m8 4 4-1 2 6-4 1.2z"/><path d="M11 10.5 12 14"/><circle cx="12.5" cy="15" r="1"/>',
        'slides' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M12 16v4M8 20h8"/>',
        'game' => '<rect x="2" y="7" width="20" height="11" rx="5.5"/><path d="M7 12.5h4M9 10.5v4"/><circle cx="16" cy="11.5" r=".9" fill="currentColor"/><circle cx="18" cy="13.5" r=".9" fill="currentColor"/>',
        'summary' => '<path d="M6 3h9l4 4v14H6z"/><path d="M9 11h7M9 15h7M9 7h3"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'file' => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 13h6M9 17h4"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
        'folder' => '<path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M12 10v6M9 13h6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'arrow' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'play' => '<path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'expand' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
        'up' => '<path d="m6 15 6-6 6 6"/>',
        'down' => '<path d="m6 9 6 6 6-6"/>',
        'warning' => '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>',
        'spark' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18"/>',
    ];
    $svg = $paths[$name] ?? $paths['flask'];
    $a11y = $label === null ? ' aria-hidden="true"' : ' role="img" aria-label="' . e($label) . '"';
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor"'
        . ' stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"' . $a11y . '>' . $svg . '</svg>';
}

/** The icon name for a material type. */
function item_icon(string $type): string
{
    return ['deck' => 'slides', 'game' => 'game', 'summary' => 'summary', 'link' => 'link', 'file' => 'file'][$type] ?? 'file';
}
