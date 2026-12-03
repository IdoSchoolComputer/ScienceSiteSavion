<?php
declare(strict_types=1);

namespace App\Content;

/**
 * The sticker colour and icon of a topic. Teachers pick from these short lists; anything else is refused.
 * Colours are named tokens in app.css (.c-sky and so on); icons are drawn in helpers.php (icon()).
 */
final class TopicStyle
{
    public const COLORS = ['sky' => 'תכלת', 'mint' => 'מנטה', 'lilac' => 'סגול', 'pink' => 'ורוד', 'lemon' => 'צהוב', 'peach' => 'אפרסק'];

    public const ICONS = [
        'atom' => 'אטום', 'cell' => 'תא', 'heart' => 'לב', 'bolt' => 'ברק', 'book' => 'ספר', 'flask' => 'מבחנה',
        'leaf' => 'עלה', 'planet' => 'כוכב לכת', 'magnet' => 'מגנט', 'dna' => 'גנים', 'drop' => 'טיפה', 'microscope' => 'מיקרוסקופ',
    ];

    /** A sensible default for a topic name, used for topics that existed before colours and icons. @return array{0:string,1:string} */
    public static function guess(string $name, int $index = 0): array
    {
        $rules = [
            ['חלקיק|חומר|אטום|מולקול', 'atom', 'sky'],
            ['תא|תאים', 'cell', 'mint'],
            ['גוף|דם|נשימה|מערכות', 'heart', 'pink'],
            ['חשמל|אנרגיה|מעגל', 'bolt', 'lilac'],
            ['חזרה|סיכום|מבחן', 'book', 'lemon'],
            ['צמח|אקולוג|סביבה', 'leaf', 'mint'],
            ['כוכב|חלל|אסטרונומ', 'planet', 'lilac'],
            ['מגנט', 'magnet', 'peach'],
            ['תורש|גנטי|DNA', 'dna', 'pink'],
            ['מים|נוזל', 'drop', 'sky'],
        ];
        foreach ($rules as [$pattern, $icon, $color]) {
            if (preg_match('/' . $pattern . '/u', $name)) {
                return [$icon, $color];
            }
        }
        $colors = array_keys(self::COLORS);
        return ['flask', $colors[$index % count($colors)]];
    }

    public static function icon(string $icon): string
    {
        return isset(self::ICONS[$icon]) ? $icon : 'flask';
    }

    public static function color(string $color): string
    {
        return isset(self::COLORS[$color]) ? $color : 'sky';
    }
}
