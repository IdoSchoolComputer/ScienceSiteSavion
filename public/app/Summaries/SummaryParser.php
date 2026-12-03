<?php
declare(strict_types=1);

namespace App\Summaries;

/**
 * Reads a summary written in the plain-text format of docs/gemini-formats.md, as pasted from a chatbot.
 *
 * It tolerates the usual chatbot habits (code fences, an opening or closing sentence, markdown bold,
 * headings, numbering, bullets, odd quotes, dashes and colons, invisible direction marks) but never
 * guesses: every line it cannot place is returned in `unrecognized`, and every gap becomes a Hebrew
 * problem the teacher sees next to the item.
 */
final class SummaryParser
{
    public const MAX_BLOCKS = 200;
    public const MAX_TEXT = 5000;

    /** Hebrew label => block type. כותרת and תקציר are fields of the summary, not blocks. */
    private const LABELS = [
        'כותרת' => 'title',
        'תקציר' => 'abstract',
        'חלק' => 'heading',
        'פסקה' => 'paragraph',
        'נקודה' => 'bullet',
        'מושג' => 'term',
    ];

    /**
     * `outside` holds what the chatbot wrote around the markers (shown to the teacher, not part of the summary);
     * `unrecognized` holds lines inside the summary that fit no label (the teacher must place or delete them).
     * @return array{title:string,abstract:string,blocks:list<array{type:string,text:string,definition:string}>,unrecognized:list<string>,outside:list<string>}
     */
    public static function parse(string $text): array
    {
        $lines = explode("\n", self::normalize($text));

        // With the markers, only what is between them is the summary; the rest is the chatbot talking.
        $start = self::findMarker($lines, 'סיכום');
        $end = $start === null ? null : self::findMarker($lines, 'סוף', $start + 1);
        $result = ['title' => '', 'abstract' => '', 'blocks' => [], 'unrecognized' => [], 'outside' => []];
        $last = null;          // where a continuation line would be joined: 'title', 'abstract' or a block index
        $afterBlank = false;

        foreach ($lines as $number => $raw) {
            $outside = $start !== null && ($number <= $start || ($end !== null && $number >= $end));
            $line = self::clean($raw);
            if ($outside) {
                if ($line !== '' && !self::isMarker($line)) {
                    $result['outside'][] = $line;
                }
                continue;
            }
            if ($line === '' || self::isMarker($line)) {
                $afterBlank = true;
                continue;
            }

            $labelled = self::label($line);
            if ($labelled === null) {
                // A line that only continues the previous one (a wrapped paragraph) is joined to it.
                if ($last !== null && !$afterBlank && self::append($result, $last, $line)) {
                    $afterBlank = false;
                    continue;
                }
                $result['unrecognized'][] = $line;
                $last = null;
                $afterBlank = false;
                continue;
            }
            $afterBlank = false;
            [$type, $value] = $labelled;

            if ($type === 'title' || $type === 'abstract') {
                if ($result[$type] !== '') {
                    // A second title or abstract is not merged or guessed at: the teacher decides.
                    $result['unrecognized'][] = $line;
                    $last = null;
                    continue;
                }
                $result[$type] = $value;
                $last = $type;
                continue;
            }
            if (count($result['blocks']) >= self::MAX_BLOCKS) {
                $result['unrecognized'][] = $line;
                $last = null;
                continue;
            }
            $block = ['type' => $type, 'text' => $value, 'definition' => ''];
            if ($type === 'term') {
                [$block['text'], $block['definition']] = self::splitTerm($value);
            }
            $result['blocks'][] = $block;
            $last = count($result['blocks']) - 1;
        }
        return $result;
    }

    /**
     * Keeps only known block types and fields, as plain trimmed strings.
     * @param array<mixed> $blocks
     * @return list<array{type:string,text:string,definition:string,file_id?:int}>
     */
    public static function cleanBlocks(array $blocks): array
    {
        $clean = [];
        foreach ($blocks as $block) {
            if (!is_array($block) || !in_array($block['type'] ?? '', ['heading', 'paragraph', 'bullet', 'term', 'image'], true)) {
                continue;
            }
            $row = [
                'type' => $block['type'],
                'text' => trim(str_replace(["\r", "\n"], ' ', (string) ($block['text'] ?? ''))),
                'definition' => $block['type'] === 'term' ? trim(str_replace(["\r", "\n"], ' ', (string) ($block['definition'] ?? ''))) : '',
            ];
            if ($block['type'] === 'image') {
                // Added in the editor only (Gemini cannot send images). The text is the image's description.
                $file = $block['file_id'] ?? 0;
                $row['file_id'] = is_int($file) && $file > 0 ? $file : (is_string($file) && preg_match('/^[1-9]\d{0,8}$/', $file) ? (int) $file : 0);
            }
            $clean[] = $row;
        }
        return $clean;
    }

    /**
     * Hebrew problems for a summary (parsed or edited), each tied to a block index or null for the whole summary.
     * @param list<array{type:string,text:string,definition:string}> $blocks
     * @param list<string> $unrecognized
     * @return list<array{block:int|null,text:string,local?:bool}>
     */
    public static function problems(string $title, array $blocks, array $unrecognized = []): array
    {
        $problems = [];
        if ($title === '') {
            $problems[] = ['block' => null, 'text' => 'חסרה כותרת לסיכום.'];
        } elseif (mb_strlen($title) > 200) {
            $problems[] = ['block' => null, 'text' => 'הכותרת ארוכה מ-200 תווים.'];
        }
        if ($blocks === []) {
            $problems[] = ['block' => null, 'text' => 'לא נמצא תוכן לסיכום (חלק, פסקה, נקודה או מושג).'];
        }
        $names = ['heading' => 'בחלק', 'paragraph' => 'בפסקה', 'bullet' => 'בנקודה', 'term' => 'במושג', 'image' => 'בתמונה'];
        $counts = [];
        foreach ($blocks as $index => $block) {
            $counts[$block['type']] = ($counts[$block['type']] ?? 0) + 1;
            $where = $names[$block['type']] . ' ' . $counts[$block['type']];
            if ($block['type'] === 'image') {
                // Fixed in the editor, never by Gemini: 'local' keeps these out of the correction request.
                if (($block['file_id'] ?? 0) === 0) {
                    $problems[] = ['block' => $index, 'local' => true, 'text' => $where . ' חסר קובץ, או שהקובץ לא נמצא. מחקו אותה והוסיפו את התמונה שוב.'];
                }
                if (trim($block['text']) === '') {
                    $problems[] = ['block' => $index, 'local' => true, 'text' => $where . ' חסר תיאור. כתבו במשפט קצר מה רואים בה, בשביל תלמידים שלא רואים את התמונה.'];
                } elseif (mb_strlen($block['text']) > 300) {
                    $problems[] = ['block' => $index, 'local' => true, 'text' => $where . ' התיאור ארוך מ-300 תווים.'];
                }
                continue;
            }
            if (trim($block['text']) === '') {
                $problems[] = ['block' => $index, 'text' => $where . ($block['type'] === 'term' ? ' חסר המושג עצמו.' : ' אין טקסט.')];
            }
            if ($block['type'] === 'term' && trim($block['definition']) === '') {
                $problems[] = ['block' => $index, 'text' => $where . ' חסר הסבר. כותבים: מושג - הסבר.'];
            }
            if (mb_strlen($block['text']) > self::MAX_TEXT || mb_strlen($block['definition']) > self::MAX_TEXT) {
                $problems[] = ['block' => $index, 'text' => $where . ' הטקסט ארוך מ-' . self::MAX_TEXT . ' תווים.'];
            }
        }
        if ($unrecognized !== []) {
            // block -1: about the unrecognized text box, not something to tell Gemini as is.
            $problems[] = ['block' => -1, 'text' => 'יש ' . (count($unrecognized) === 1 ? 'שורה אחת' : count($unrecognized) . ' שורות')
                . ' שלא זוהו. הן מופיעות בתיבה "טקסט שלא זוהה": העבירו אותן לסיכום או מחקו אותן.'];
        }
        return $problems;
    }

    /**
     * The message a teacher pastes back into Gemini to get a corrected version.
     * @param list<array{block:int|null,text:string}> $problems
     * @param list<string> $unrecognized
     */
    public static function correctionRequest(array $problems, array $unrecognized = []): string
    {
        $lines = ['בסיכום ששלחת יש כמה בעיות. תקן אותן והחזר את כל הסיכום מחדש, באותו פורמט בדיוק,'
            . ' בין השורה "=== סיכום ===" לשורה "=== סוף ===", בלי שום טקסט לפני או אחרי:'];
        foreach ($problems as $problem) {
            if ($problem['block'] !== -1 && !($problem['local'] ?? false)) {
                $lines[] = '- ' . $problem['text'];
            }
        }
        foreach ($unrecognized as $line) {
            $lines[] = '- השורה "' . mb_substr($line, 0, 120) . '" לא מתחילה באף אחת מהתוויות.';
        }
        $lines[] = 'זכור: כל שורה מתחילה באחת התוויות כותרת:, תקציר:, חלק:, פסקה:, נקודה:, מושג: (מושג - הסבר).';
        return implode("\n", $lines);
    }

    private static function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        // Invisible direction marks, zero-width characters and the byte-order mark.
        $text = (string) preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}\x{00AD}]/u', '', $text);
        $text = strtr($text, [
            "\u{00A0}" => ' ', "\u{2007}" => ' ', "\u{202F}" => ' ', "\t" => ' ',
            '：' => ':', '﹕' => ':', '׃' => ':',
            '“' => '"', '”' => '"', '„' => '"', '״' => '"', '‘' => "'", '’' => "'", '׳' => "'",
            '–' => '-', '—' => '-', '‒' => '-', '−' => '-', '־' => '-',
        ]);
        return $text;
    }

    /** Removes markdown decoration and list numbering from one line. */
    private static function clean(string $line): string
    {
        $line = trim($line);
        if (preg_match('/^(```|~~~)/', $line)) {
            return '';
        }
        $line = str_replace(['**', '__'], '', $line);
        // Headings, quotes, bullets and numbering such as "3.", "3)", "(3)", "א." at the start.
        $line = (string) preg_replace('/^(?:#{1,6}\s*|>\s*|[-*•·▪◦]\s+|\(?\d{1,3}[.)](?=\s|[א-ת])\s*|[א-ת][.)]\s+)+/u', '', $line);
        $line = trim($line);
        // Single-star emphasis around the whole line, or around the label: "*פסקה:* טקסט".
        $line = (string) preg_replace('/^\*([^*]+)\*$/u', '$1', $line);
        $line = (string) preg_replace('/^\*(\S+:)\*/u', '$1', $line);
        return trim($line);
    }

    /** @return array{0:string,1:string}|null */
    private static function label(string $line): ?array
    {
        if (!preg_match('/^(' . implode('|', array_keys(self::LABELS)) . ')\s*:\s*(.*)$/u', $line, $match)) {
            return null;
        }
        return [self::LABELS[$match[1]], trim($match[2])];
    }

    /** "ממברנה - הקרום שעוטף את התא" => ["ממברנה", "הקרום שעוטף את התא"]. A hyphen inside a word is not a separator. */
    private static function splitTerm(string $value): array
    {
        if (preg_match('/^(.+?)\s+-\s+(.+)$/u', $value, $match) || preg_match('/^([^:]+?)\s*:\s*(.+)$/u', $value, $match)) {
            return [trim($match[1]), trim($match[2])];
        }
        if (preg_match('/^(.+?)\s*-\s*$/u', $value, $match)) {
            return [trim($match[1]), ''];
        }
        return [$value, ''];
    }

    private static function isMarker(string $line): bool
    {
        return preg_match('/^=+\s*(?:סיכום|סוף)\s*=+$/u', $line) === 1;
    }

    /** @param list<string> $lines */
    private static function findMarker(array $lines, string $word, int $from = 0): ?int
    {
        for ($i = $from, $n = count($lines); $i < $n; $i++) {
            if (preg_match('/^=+\s*' . $word . '\s*=+$/u', self::clean(self::normalize($lines[$i])))) {
                return $i;
            }
        }
        return null;
    }

    /**
     * Joins a continuation line where text can wrap: an abstract, paragraph, bullet or a term's explanation,
     * or any label whose text was left for the next line ("פסקה:" then the text). Anything else is not guessed at.
     * @param array<string,mixed> $result
     */
    private static function append(array &$result, string|int $last, string $line): bool
    {
        if (is_string($last)) {
            if ($last === 'title' && $result['title'] !== '') {
                return false;
            }
            $result[$last] = trim($result[$last] . ' ' . $line);
            return true;
        }
        $block = &$result['blocks'][$last];
        if ($block['text'] === '') {
            if ($block['type'] === 'term') {
                [$block['text'], $block['definition']] = self::splitTerm($line);
            } else {
                $block['text'] = $line;
            }
            return true;
        }
        if ($block['type'] === 'term') {
            if ($block['definition'] === '') {
                return false;
            }
            $block['definition'] = trim($block['definition'] . ' ' . $line);
            return true;
        }
        if ($block['type'] === 'heading') {
            return false;
        }
        $block['text'] = trim($block['text'] . ' ' . $line);
        return true;
    }
}
