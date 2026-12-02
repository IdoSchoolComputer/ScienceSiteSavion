<?php
declare(strict_types=1);

namespace App;

use App\Db\Database;
use App\Files\FileStore;
use App\Games\GameCheck;
use App\Http\Request;

/**
 * What the live host really offers, for the owner (the host's browser check blocks outside probes).
 * Shows versions, limits and yes/no answers only: never config values, paths or credentials.
 */
final class Diagnostics
{
    private const MIN_PHP = '8.1.0';
    private const EXTENSIONS = ['pdo_mysql', 'mbstring', 'json', 'session', 'hash'];

    public function __construct(private Database $db, private Config $config)
    {
    }

    /** @return list<array{label:string,value:string,ok:bool|null,note:string}> ok null = for information */
    public function checks(Request $request): array
    {
        $rows = [];
        $rows[] = self::row('גרסת PHP', PHP_VERSION, version_compare(PHP_VERSION, self::MIN_PHP, '>='), 'נדרשת 8.1 ומעלה.');
        $missing = array_values(array_filter(self::EXTENSIONS, static fn (string $e): bool => !extension_loaded($e)));
        $rows[] = self::row('הרחבות נדרשות', $missing === [] ? implode(', ', self::EXTENSIONS) : 'חסר: ' . implode(', ', $missing), $missing === [], '');
        $rows[] = self::row('הצגת שגיאות למבקרים', ini_get('display_errors') ? 'פעילה' : 'כבויה', !ini_get('display_errors'), 'צריכה להיות כבויה באתר החי.');

        $version = (string) $this->db->value('SELECT VERSION()');
        $rows[] = self::row('מסד הנתונים', $version, null, '');
        $engines = $this->db->all(
            'SELECT TABLE_NAME AS name, ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
        );
        $notInno = array_values(array_filter($engines, static fn (array $t): bool => strcasecmp((string) $t['engine'], 'InnoDB') !== 0));
        $rows[] = self::row(
            'סוג הטבלאות',
            $notInno === [] ? 'InnoDB (' . count($engines) . ')' : 'לא InnoDB: ' . implode(', ', array_column($notInno, 'name')),
            $notInno === [] && $engines !== [],
            'נדרש InnoDB, כדי ששמירות ושחזור יקרו בבת אחת.'
        );
        $rows[] = self::row('גרסת המבנה של מסד הנתונים', (string) (int) $this->db->value('SELECT COALESCE(MAX(version), 0) FROM schema_migrations'), null, '');

        $upload = self::iniBytes('upload_max_filesize');
        $post = self::iniBytes('post_max_size');
        $rows[] = self::row('גודל קובץ מרבי (הגדרת השרת)', self::mb($upload), $upload <= 0 || $upload >= GameCheck::MAX_BYTES, 'משחקים צריכים לפחות 1MB.');
        $rows[] = self::row('גודל שליחה מרבי (הגדרת השרת)', self::mb($post), $post <= 0 || $post >= GameCheck::MAX_BYTES, '');
        $rows[] = self::row('תמונות ו-PDF: הגודל שהאתר מקבל', FileStore::maxText(), null, 'הקטן מבין 10MB (מגבלת האחסון) ושתי ההגדרות שלמעלה.');
        $rows[] = self::row('זמן ריצה מרבי לבקשה', ((int) ini_get('max_execution_time')) . ' שניות', null, '');
        $memory = (string) ini_get('memory_limit');
        $rows[] = self::row('זיכרון מרבי', $memory === '-1' ? 'ללא הגבלה' : $memory, null, '');

        $uploads = $this->config->uploadsDir();
        $writable = is_dir($uploads) ? is_writable($uploads) : is_writable(dirname($uploads));
        $rows[] = self::row('תיקיית הקבצים ניתנת לכתיבה', $writable ? 'כן' : 'לא', $writable, 'בלי זה אי אפשר להעלות תמונות ו-PDF.');

        $https = $request->isHttps();
        $how = match (true) {
            !$https => 'לא',
            strtolower((string) ($request->server['HTTPS'] ?? '')) === 'on' => 'כן (ישירות)',
            default => 'כן (דרך שרת ביניים)',
        };
        $rows[] = self::row('חיבור מאובטח מזוהה', $how, $https || !$this->config->requireHttps(), '');
        $rows[] = self::row('הכתובת שהשרת רואה למכשיר הזה', $request->ip(), null, 'אם כל המכשירים בבית הספר מקבלים את אותה כתובת, נעילת ניסיונות כניסה חלה על כולם, חוץ מדפדפנים שכבר נכנסו בעבר.');
        $rows[] = self::row('שעון השרת', date('d/m/Y H:i'), null, 'שעון ישראל.');
        return $rows;
    }

    /** @return array{label:string,value:string,ok:bool|null,note:string} */
    private static function row(string $label, string $value, ?bool $ok, string $note): array
    {
        return ['label' => $label, 'value' => $value, 'ok' => $ok, 'note' => $note];
    }

    private static function iniBytes(string $name): int
    {
        $value = trim((string) ini_get($name));
        if ($value === '' || $value === '-1' || $value === '0') {
            return 0;
        }
        $number = (int) $value;
        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private static function mb(int $bytes): string
    {
        return $bytes <= 0 ? 'ללא הגבלה' : rtrim(rtrim(number_format($bytes / 1048576, 1, '.', ''), '0'), '.') . 'MB';
    }
}
