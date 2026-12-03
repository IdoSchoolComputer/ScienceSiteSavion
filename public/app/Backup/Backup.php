<?php
declare(strict_types=1);

namespace App\Backup;

use App\Db\Database;
use App\Content\TopicStyle;
use App\Files\FileStore;
use App\Games\GameCheck;
use App\Slides\SlidesLink;
use App\Summaries\SummaryParser;

/**
 * Backup and restore of all teacher content: grades, topics, items (including drafts and the recycle bin),
 * game sources and uploaded files. Never the password, sessions or config.
 *
 * The ZIP is built and read in the teacher's browser (assets/js/zip.js), so the server needs no ZipArchive,
 * no big uploads and no long scripts. A restore arrives in pieces into staging, is validated exactly like
 * normal editing, is previewed, and is applied in one transaction. Files it replaces are left in place.
 */
final class Backup
{
    public const FORMAT = 'savion-backup';
    public const VERSION = 1;
    public const MAX_JSON_BYTES = 40 * 1024 * 1024;
    public const MAX_CHUNK_BYTES = 512 * 1024;
    private const DATE = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/';

    public function __construct(private Database $db, private string $uploads)
    {
    }

    /** @return array<string,mixed> */
    public function export(): array
    {
        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'created_at' => date('Y-m-d H:i:s'),
            'grades' => $this->db->all('SELECT id, name, position, hidden, deleted_at FROM grades ORDER BY id'),
            'topics' => $this->db->all('SELECT id, grade_id, name, description, position, hidden, deleted_at, icon, color FROM topics ORDER BY id'),
            'items' => array_map(static function (array $row): array {
                $row['data'] = json_decode((string) $row['data'], true) ?: new \stdClass();
                return $row;
            }, $this->db->all(
                'SELECT id, topic_id, type, title, description, data, status, hidden, position,
                 created_at, updated_at, published_at, deleted_at FROM items ORDER BY id'
            )),
            'game_sources' => $this->db->all('SELECT id, html FROM game_sources ORDER BY id'),
            'files' => $this->db->all('SELECT id, stored_name, original_name, mime, size, sha256, created_at FROM files ORDER BY id'),
        ];
    }

    /** @return array<string,int> */
    public function counts(): array
    {
        $count = fn (string $sql): int => (int) $this->db->value($sql);
        return [
            'grades' => $count('SELECT COUNT(*) FROM grades WHERE deleted_at IS NULL'),
            'topics' => $count('SELECT COUNT(*) FROM topics WHERE deleted_at IS NULL'),
            'items' => $count('SELECT COUNT(*) FROM items WHERE deleted_at IS NULL'),
            'bin' => $count('SELECT (SELECT COUNT(*) FROM grades WHERE deleted_at IS NOT NULL) + (SELECT COUNT(*) FROM topics WHERE deleted_at IS NOT NULL) + (SELECT COUNT(*) FROM items WHERE deleted_at IS NOT NULL)'),
            'files' => $count('SELECT COUNT(*) FROM files'),
        ];
    }

    public function startJob(): string
    {
        $this->cleanUp();
        $id = bin2hex(random_bytes(16));
        $this->db->run("INSERT INTO restore_jobs (id, status, created_at) VALUES (?, 'upload', NOW())", [$id]);
        return $id;
    }

    public function jobExists(string $job): bool
    {
        return preg_match('/^[0-9a-f]{32}$/', $job) === 1
            && $this->db->value("SELECT id FROM restore_jobs WHERE id = ? AND status = 'upload'", [$job]) !== null;
    }

    /** @return string|null Hebrew error */
    public function addChunk(string $job, int $seq, string $data): ?string
    {
        if (!$this->jobExists($job) || $seq < 0 || $seq > 1000 || strlen($data) > self::MAX_CHUNK_BYTES) {
            return 'חלק מהגיבוי לא התקבל. התחילו את השחזור מחדש.';
        }
        $this->db->run('REPLACE INTO restore_rows (job_id, seq, data) VALUES (?, ?, ?)', [$job, $seq, $data]);
        return null;
    }

    /**
     * One file from the backup, checked by content; its checksum is compared with content.json at preview time.
     * @param array<string,mixed> $upload
     * @return string|null Hebrew error
     */
    public function addFile(string $job, string $storedName, array $upload): ?string
    {
        if (!$this->jobExists($job) || !self::validStoredName($storedName)) {
            return 'קובץ בגיבוי לא תקין: ' . mb_substr($storedName, 0, 60);
        }
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_file((string) ($upload['tmp_name'] ?? ''))) {
            return 'קובץ מהגיבוי לא עלה (ייתכן שהוא גדול מדי לשרת): ' . $storedName;
        }
        $bytes = (string) file_get_contents((string) $upload['tmp_name']);
        $expected = FileStore::TYPES[pathinfo($storedName, PATHINFO_EXTENSION)] ?? null;
        if ($expected === null || FileStore::sniff($bytes) !== $expected || strlen($bytes) > FileStore::maxBytes()) {
            return 'קובץ בגיבוי פגום או מסוג לא מותר: ' . $storedName;
        }
        $folder = $this->stagingFolder($job);
        if ($folder === null || @file_put_contents($folder . '/' . $storedName, $bytes, LOCK_EX) !== strlen($bytes)) {
            return 'אי אפשר לשמור קבצים כרגע. ייתכן שהאחסון מלא.';
        }
        return null;
    }

    /**
     * Assembles and validates the staged backup.
     * @return array{errors:list<string>,data:array<string,mixed>|null,counts:array<string,int>,missing:list<string>}
     */
    public function preview(string $job): array
    {
        $empty = ['errors' => [], 'data' => null, 'counts' => [], 'missing' => []];
        if (!$this->jobExists($job)) {
            return ['errors' => ['השחזור פג תוקף. התחילו מחדש.']] + $empty;
        }
        $rows = $this->db->all('SELECT seq, data FROM restore_rows WHERE job_id = ? ORDER BY seq', [$job]);
        $json = '';
        foreach ($rows as $index => $row) {
            if ((int) $row['seq'] !== $index) {
                return ['errors' => ['חלק מהגיבוי חסר. התחילו את השחזור מחדש.']] + $empty;
            }
            $json .= $row['data'];
            if (strlen($json) > self::MAX_JSON_BYTES) {
                return ['errors' => ['הגיבוי גדול מדי.']] + $empty;
            }
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return ['errors' => ['זה לא קובץ גיבוי של האתר, או שהוא פגום.']] + $empty;
        }
        [$errors, $data] = self::validate($decoded);
        if ($errors !== []) {
            return ['errors' => $errors] + $empty;
        }
        $missing = [];
        $folder = $this->uploads . '/restore/' . $job;
        foreach ($data['files'] as $file) {
            $path = $folder . '/' . $file['stored_name'];
            if (!is_file($path) || hash_file('sha256', $path) !== $file['sha256']) {
                $missing[] = $file['original_name'];
            }
        }
        $live = static fn (array $rows): int => count(array_filter($rows, static fn (array $r): bool => $r['deleted_at'] === null));
        return [
            'errors' => [],
            'data' => $data,
            'missing' => $missing,
            'counts' => [
                'grades' => $live($data['grades']),
                'topics' => $live($data['topics']),
                'items' => $live($data['items']),
                'bin' => count($data['grades']) + count($data['topics']) + count($data['items']) - $live($data['grades']) - $live($data['topics']) - $live($data['items']),
                'files' => count($data['files']),
            ],
        ];
    }

    /**
     * Replaces all content with the staged backup, in one transaction. Files are copied in first and old
     * files are never deleted, so a failure leaves the site as it was.
     * @return string|null Hebrew error
     */
    public function apply(string $job): ?string
    {
        $preview = $this->preview($job);
        if ($preview['errors'] !== [] || $preview['data'] === null) {
            return $preview['errors'][0] ?? 'הגיבוי לא תקין.';
        }
        if ($preview['missing'] !== []) {
            return 'חסרים קבצים מהגיבוי: ' . implode(', ', array_slice($preview['missing'], 0, 5));
        }
        $data = $preview['data'];
        $target = $this->uploads . '/files';
        if (!is_dir($target) && !@mkdir($target, 0755, true)) {
            return 'אי אפשר לשמור קבצים כרגע.';
        }
        foreach ($data['files'] as $file) {
            $to = $target . '/' . $file['stored_name'];
            if (is_file($to)) {
                if (hash_file('sha256', $to) !== $file['sha256']) {
                    return 'קובץ באתר מתנגש בקובץ מהגיבוי. השחזור בוטל, ולא שונה דבר.';
                }
                continue;
            }
            if (!@copy($this->uploads . '/restore/' . $job . '/' . $file['stored_name'], $to)) {
                return 'העתקת הקבצים נכשלה. השחזור בוטל, ולא שונה דבר.';
            }
        }

        $this->db->transaction(function () use ($data, $job): void {
            if ($this->db->value("SELECT status FROM restore_jobs WHERE id = ? FOR UPDATE", [$job]) !== 'upload') {
                throw new \RuntimeException('Restore job already used');
            }
            foreach (['items', 'topics', 'grades', 'game_sources', 'files'] as $table) {
                $this->db->exec("DELETE FROM $table");
            }
            foreach ($data['grades'] as $r) {
                $this->db->run('INSERT INTO grades (id, name, position, hidden, deleted_at) VALUES (?, ?, ?, ?, ?)',
                    [$r['id'], $r['name'], $r['position'], $r['hidden'], $r['deleted_at']]);
            }
            foreach ($data['topics'] as $r) {
                $this->db->run('INSERT INTO topics (id, grade_id, name, description, position, hidden, deleted_at, icon, color) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$r['id'], $r['grade_id'], $r['name'], $r['description'], $r['position'], $r['hidden'], $r['deleted_at'], $r['icon'], $r['color']]);
            }
            foreach ($data['game_sources'] as $r) {
                $this->db->run('INSERT INTO game_sources (id, html, size, sha256, created_at) VALUES (?, ?, ?, ?, NOW())',
                    [$r['id'], $r['html'], strlen($r['html']), hash('sha256', $r['html'])]);
            }
            foreach ($data['files'] as $r) {
                $this->db->run('INSERT INTO files (id, stored_name, original_name, mime, size, sha256, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$r['id'], $r['stored_name'], $r['original_name'], $r['mime'], $r['size'], $r['sha256'], $r['created_at']]);
            }
            foreach ($data['items'] as $r) {
                $this->db->run(
                    'INSERT INTO items (id, topic_id, type, title, description, data, status, hidden, position, version,
                     created_at, updated_at, published_at, deleted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)',
                    [$r['id'], $r['topic_id'], $r['type'], $r['title'], $r['description'],
                        json_encode($r['data'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $r['status'], $r['hidden'], $r['position'],
                        $r['created_at'], $r['updated_at'], $r['published_at'], $r['deleted_at']]
                );
            }
            $this->db->run("UPDATE restore_jobs SET status = 'done' WHERE id = ?", [$job]);
        });
        $this->discard($job);
        return null;
    }

    public function discard(string $job): void
    {
        if (preg_match('/^[0-9a-f]{32}$/', $job) !== 1) {
            return;
        }
        $this->db->run('DELETE FROM restore_rows WHERE job_id = ?', [$job]);
        $this->db->run('DELETE FROM restore_jobs WHERE id = ?', [$job]);
        $folder = $this->uploads . '/restore/' . $job;
        foreach (glob($folder . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($folder);
    }

    /**
     * Checks a decoded backup with the same rules as normal editing, and returns clean rows.
     * @param array<mixed> $in
     * @return array{0:list<string>,1:array<string,mixed>}
     */
    public static function validate(array $in): array
    {
        $errors = [];
        if (($in['format'] ?? null) !== self::FORMAT || !is_int($in['version'] ?? null)) {
            return [['זה לא קובץ גיבוי של האתר.'], []];
        }
        if ($in['version'] > self::VERSION) {
            return [['הגיבוי נוצר בגרסה חדשה יותר של האתר. עדכנו את האתר ונסו שוב.'], []];
        }
        foreach (['grades', 'topics', 'items', 'game_sources', 'files'] as $key) {
            if (!is_array($in[$key] ?? null) || !array_is_list($in[$key])) {
                return [['קובץ הגיבוי פגום (חסר: ' . $key . ').'], []];
            }
        }
        $out = ['grades' => [], 'topics' => [], 'items' => [], 'game_sources' => [], 'files' => []];
        $bad = static function (string $what, mixed $id) use (&$errors): void {
            if (count($errors) < 20) {
                $errors[] = 'פריט פגום בגיבוי (' . $what . ' ' . (is_scalar($id) ? (string) $id : '?') . ').';
            }
        };

        foreach ($in['grades'] as $r) {
            $c = self::common($r, ['name' => 100]);
            $c === null ? $bad('כיתה', $r['id'] ?? null) : $out['grades'][$c['id']] = $c;
        }
        foreach ($in['topics'] as $r) {
            $c = self::common($r, ['name' => 150, 'description' => 5000]);
            if ($c === null || !isset($out['grades'][self::int($r['grade_id'] ?? null)])) {
                $bad('נושא', $r['id'] ?? null);
                continue;
            }
            $c['grade_id'] = self::int($r['grade_id']);
            // Older backups have no colour or icon: guess from the name, as the migration did.
            [$guessIcon, $guessColor] = TopicStyle::guess($c['name'], $c['id']);
            $c['icon'] = is_string($r['icon'] ?? null) && isset(TopicStyle::ICONS[$r['icon']]) ? $r['icon'] : $guessIcon;
            $c['color'] = is_string($r['color'] ?? null) && isset(TopicStyle::COLORS[$r['color']]) ? $r['color'] : $guessColor;
            $out['topics'][$c['id']] = $c;
        }
        foreach ($in['game_sources'] as $r) {
            $id = self::int($r['id'] ?? null);
            $html = $r['html'] ?? null;
            if ($id < 1 || !is_string($html) || $html === '' || strlen($html) > GameCheck::MAX_BYTES || !mb_check_encoding($html, 'UTF-8')) {
                $bad('משחק', $r['id'] ?? null);
                continue;
            }
            $out['game_sources'][$id] = ['id' => $id, 'html' => $html];
        }
        foreach ($in['files'] as $r) {
            $id = self::int($r['id'] ?? null);
            $name = $r['stored_name'] ?? null;
            if (
                $id < 1 || !is_string($name) || !self::validStoredName($name)
                || ($r['mime'] ?? null) !== FileStore::TYPES[pathinfo($name, PATHINFO_EXTENSION)]
                || !is_string($r['sha256'] ?? null) || preg_match('/^[0-9a-f]{64}$/', $r['sha256']) !== 1
                || self::int($r['size'] ?? null) < 1 || !is_string($r['original_name'] ?? null)
                || !self::dateOrNull($r['created_at'] ?? null) || ($r['created_at'] ?? null) === null
            ) {
                $bad('קובץ', $r['id'] ?? null);
                continue;
            }
            $out['files'][$id] = [
                'id' => $id, 'stored_name' => $name, 'original_name' => mb_substr(FileStore::cleanName($r['original_name']), 0, 255),
                'mime' => $r['mime'], 'size' => self::int($r['size']), 'sha256' => $r['sha256'], 'created_at' => $r['created_at'],
            ];
        }
        foreach ($in['items'] as $r) {
            $c = self::common($r, ['title' => 200, 'description' => 5000]);
            $data = is_array($r['data'] ?? null) ? self::itemData((string) ($r['type'] ?? ''), $r['data'], $out) : null;
            if (
                $c === null || $data === null || !isset($out['topics'][self::int($r['topic_id'] ?? null)])
                || !in_array($r['status'] ?? null, ['draft', 'published'], true)
                || !self::dateOrNull($r['published_at'] ?? null)
                || !self::dateOrNull($r['created_at'] ?? null) || ($r['created_at'] ?? null) === null
                || !self::dateOrNull($r['updated_at'] ?? null) || ($r['updated_at'] ?? null) === null
            ) {
                $bad('חומר', $r['id'] ?? null);
                continue;
            }
            $out['items'][$c['id']] = $c + [
                'topic_id' => self::int($r['topic_id']), 'type' => $r['type'], 'data' => $data, 'status' => $r['status'],
                'created_at' => $r['created_at'], 'updated_at' => $r['updated_at'], 'published_at' => $r['published_at'],
            ];
        }
        foreach ($out as $key => $rows) {
            $out[$key] = array_values($rows);
        }
        return [$errors, $out];
    }

    /**
     * Fields every grade, topic and item has. Null when anything is off.
     * @param array<string,int> $texts field => max length
     * @return array<string,mixed>|null
     */
    private static function common(mixed $r, array $texts): ?array
    {
        if (!is_array($r) || self::int($r['id'] ?? null) < 1 || !self::dateOrNull($r['deleted_at'] ?? null)
            || !in_array($r['hidden'] ?? null, [0, 1, true, false], true) || !is_int($r['position'] ?? null)) {
            return null;
        }
        $c = ['id' => self::int($r['id']), 'position' => $r['position'], 'hidden' => (int) $r['hidden'], 'deleted_at' => $r['deleted_at']];
        foreach ($texts as $field => $max) {
            $value = $r[$field] ?? ($field === 'description' ? '' : null);
            if (!is_string($value) || mb_strlen($value) > $max || ($field !== 'description' && trim($value) === '')) {
                return null;
            }
            $c[$field] = $value;
        }
        return $c;
    }

    /**
     * @param array<mixed> $data
     * @param array<string,array<int,mixed>> $out rows validated so far (game sources and files come first)
     * @return array<string,mixed>|null
     */
    private static function itemData(string $type, array $data, array $out): ?array
    {
        switch ($type) {
            case 'deck':
                $id = $data['slides_id'] ?? null;
                $published = (bool) ($data['published'] ?? false);
                $link = is_string($id) ? SlidesLink::parse('https://docs.google.com/presentation/d/' . ($published ? 'e/' : '') . $id . '/edit') : null;
                return $link === null || $link->id !== $id ? null : ['slides_id' => $id, 'published' => $published];
            case 'game':
                $group = $data['group'] ?? '';
                return isset($out['game_sources'][self::int($data['source_id'] ?? null)]) && is_string($group) && preg_match('/^[a-z0-9_-]{0,40}$/', $group)
                    ? ['source_id' => self::int($data['source_id']), 'group' => $group] : null;
            case 'summary':
                $blocks = is_array($data['blocks'] ?? null) ? $data['blocks'] : null;
                $abstract = $data['abstract'] ?? '';
                if ($blocks === null || count($blocks) > SummaryParser::MAX_BLOCKS || !is_string($abstract) || mb_strlen($abstract) > SummaryParser::MAX_TEXT) {
                    return null;
                }
                $clean = SummaryParser::cleanBlocks($blocks);
                foreach ($clean as $block) {
                    // An image block must point at an image in this same backup.
                    if ($block['type'] === 'image' && !str_starts_with((string) ($out['files'][$block['file_id']]['mime'] ?? ''), 'image/')) {
                        return null;
                    }
                }
                return count($clean) === count($blocks) ? ['abstract' => $abstract, 'blocks' => $clean] : null;
            case 'link':
                $url = $data['url'] ?? null;
                $parts = is_string($url) ? parse_url($url) : false;
                return is_array($parts) && strtolower($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') !== ''
                    && !isset($parts['user']) && strlen($url) <= 2000 && !preg_match('/\s/', $url) ? ['url' => $url] : null;
            case 'file':
                return isset($out['files'][self::int($data['file_id'] ?? null)]) ? ['file_id' => self::int($data['file_id'])] : null;
        }
        return null;
    }

    private static function int(mixed $value): int
    {
        return is_int($value) ? $value : (is_string($value) && preg_match('/^\d{1,9}$/', $value) ? (int) $value : 0);
    }

    private static function dateOrNull(mixed $value): bool
    {
        return $value === null || (is_string($value) && preg_match(self::DATE, $value) === 1);
    }

    private static function validStoredName(string $name): bool
    {
        return preg_match('/^[0-9a-f]{32}\.(jpg|png|webp|gif|pdf)$/', $name) === 1;
    }

    private function stagingFolder(string $job): ?string
    {
        $folder = $this->uploads . '/restore/' . $job;
        if (!is_dir($folder) && !@mkdir($folder, 0755, true)) {
            return null;
        }
        if (!is_file($this->uploads . '/.htaccess')) {
            @file_put_contents($this->uploads . '/.htaccess', "Require all denied\n");
        }
        return $folder;
    }

    /** Removes restore jobs older than a day, and their staged files. */
    private function cleanUp(): void
    {
        foreach ($this->db->all('SELECT id FROM restore_jobs WHERE created_at < NOW() - INTERVAL 1 DAY') as $row) {
            $this->discard((string) $row['id']);
        }
    }
}
