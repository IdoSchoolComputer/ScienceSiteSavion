<?php
declare(strict_types=1);

namespace App\Files;

use App\Db\Database;

/**
 * Teacher uploads: images and PDF only. Checked by content as well as by name, renamed at random,
 * kept in a folder the web server never serves (uploads/ is blocked), and sent only through PHP.
 */
final class FileStore
{
    public const TYPES = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'pdf' => 'application/pdf',
    ];

    /** The host deletes files over 10 MB, and PHP may allow less. */
    public static function maxBytes(): int
    {
        $limit = 10 * 1024 * 1024;
        foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
            $value = self::iniBytes((string) ini_get($setting));
            if ($value > 0) {
                $limit = min($limit, $value);
            }
        }
        return $limit;
    }

    public static function maxText(): string
    {
        $mb = self::maxBytes() / (1024 * 1024);
        return ($mb >= 1 ? rtrim(rtrim(number_format($mb, 1, '.', ''), '0'), '.') : '1') . 'MB';
    }

    public function __construct(private Database $db, private string $directory)
    {
    }

    /**
     * Saves an uploaded file. Returns the new file ID, or a Hebrew error.
     * @param array<string,mixed> $upload one entry of $_FILES
     * @return array{id:int}|array{error:string}
     */
    public function store(array $upload): array
    {
        $error = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || (int) ($upload['size'] ?? 0) > self::maxBytes()) {
            return ['error' => 'הקובץ גדול מדי. אפשר להעלות קובץ עד ' . self::maxText() . '. נסו להקטין את התמונה או לשמור את ה-PDF בגודל קטן יותר.'];
        }
        if ($error !== UPLOAD_ERR_OK || !is_file((string) ($upload['tmp_name'] ?? ''))) {
            return ['error' => 'הקובץ לא עלה. נסו שוב.'];
        }
        $name = (string) ($upload['name'] ?? '');
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $bytes = (string) file_get_contents((string) $upload['tmp_name']);
        $sniffed = self::sniff($bytes);
        if (!isset(self::TYPES[$extension]) || $sniffed === null || $sniffed !== self::TYPES[$extension]) {
            return ['error' => 'אפשר להעלות רק תמונות (JPG, PNG, WEBP, GIF) או קובץ PDF. הקובץ שנבחר הוא מסוג אחר, או שהוא פגום.'];
        }
        if (strlen($bytes) === 0 || strlen($bytes) > self::maxBytes()) {
            return ['error' => 'הקובץ ריק או גדול מדי.'];
        }

        $folder = $this->folder();
        if ($folder === null) {
            return ['error' => 'אי אפשר לשמור קבצים כרגע. פנו למנהל האתר.'];
        }
        $stored = bin2hex(random_bytes(16)) . '.' . ($extension === 'jpeg' ? 'jpg' : $extension);
        if (@file_put_contents($folder . '/' . $stored, $bytes, LOCK_EX) !== strlen($bytes)) {
            @unlink($folder . '/' . $stored);
            return ['error' => 'שמירת הקובץ נכשלה. ייתכן שהאחסון מלא. פנו למנהל האתר.'];
        }
        $this->db->run(
            'INSERT INTO files (stored_name, original_name, mime, size, sha256, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$stored, mb_substr(self::cleanName($name), 0, 255), $sniffed, strlen($bytes), hash('sha256', $bytes)]
        );
        return ['id' => $this->db->lastId()];
    }

    /** @return array{path:string,mime:string,name:string,size:int}|null */
    public function find(int $id): ?array
    {
        $row = $this->db->one('SELECT stored_name, original_name, mime, size FROM files WHERE id = ?', [$id]);
        if ($row === null || !preg_match('/^[0-9a-f]{32}\.(jpg|png|webp|gif|pdf)$/', (string) $row['stored_name'])) {
            return null;
        }
        $path = $this->directory . '/files/' . $row['stored_name'];
        if (!is_file($path)) {
            return null;
        }
        return ['path' => $path, 'mime' => (string) $row['mime'], 'name' => (string) $row['original_name'], 'size' => (int) $row['size']];
    }

    /** The real type of a file from its first bytes, or null if it is not one we accept. */
    public static function sniff(string $bytes): ?string
    {
        return match (true) {
            str_starts_with($bytes, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($bytes, "\x89PNG\r\n\x1A\n") => 'image/png',
            str_starts_with($bytes, 'GIF87a'), str_starts_with($bytes, 'GIF89a') => 'image/gif',
            str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP' => 'image/webp',
            str_starts_with($bytes, '%PDF-') => 'application/pdf',
            default => null,
        };
    }

    /** A display name without paths or control characters. */
    public static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $name));
        return $name === '' ? 'קובץ' : $name;
    }

    /** Creates uploads/files with a deny rule in uploads/, in case the main .htaccess is ever lost. */
    private function folder(): ?string
    {
        $folder = $this->directory . '/files';
        if (!is_dir($folder) && !@mkdir($folder, 0755, true)) {
            return null;
        }
        if (!is_file($this->directory . '/.htaccess')) {
            @file_put_contents($this->directory . '/.htaccess', "Require all denied\n");
        }
        return $folder;
    }

    private static function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || !preg_match('/^(\d+)\s*([kmg]?)/i', $value, $match)) {
            return 0;
        }
        return (int) $match[1] * match (strtolower($match[2])) { 'g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10, default => 1 };
    }
}
