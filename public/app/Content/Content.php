<?php
declare(strict_types=1);

namespace App\Content;

use App\Db\Database;
use App\Slides\SlidesLink;

final class Content
{
    /**
     * The single definition of "a student may see this item". Every student query uses it.
     * Expects the aliases i (items), t (topics), g (grades).
     */
    private const VISIBLE = "i.status = 'published' AND i.hidden = 0 AND i.deleted_at IS NULL
        AND t.hidden = 0 AND t.deleted_at IS NULL AND g.hidden = 0 AND g.deleted_at IS NULL";

    private const JOINED = 'items i JOIN topics t ON t.id = i.topic_id JOIN grades g ON g.id = t.grade_id';

    public function __construct(private Database $db)
    {
    }

    /** @return list<array<string,mixed>> visible grades, each with its visible topics */
    public function tree(): array
    {
        $grades = $this->db->all('SELECT id, name FROM grades WHERE hidden = 0 AND deleted_at IS NULL ORDER BY position, id');
        $topics = $this->db->all('SELECT id, grade_id, name, icon, color FROM topics WHERE hidden = 0 AND deleted_at IS NULL ORDER BY position, id');
        $number = 0;
        foreach ($grades as &$grade) {
            $grade['topics'] = array_values(array_filter($topics, static fn (array $t): bool => $t['grade_id'] === $grade['id']));
            // A running number across the site, shown on each topic sticker.
            foreach ($grade['topics'] as &$topic) {
                $topic['num'] = ++$number;
            }
            unset($topic);
        }
        return $grades;
    }

    /** A visible grade with its visible topics. @return array<string,mixed>|null */
    public function visibleGrade(int $id): ?array
    {
        foreach ($this->tree() as $grade) {
            if ((int) $grade['id'] === $id) {
                return $grade;
            }
        }
        return null;
    }

    /** The newest published materials, for the home page. @return list<array<string,mixed>> */
    public function recent(int $limit = 6): array
    {
        return $this->db->all(
            'SELECT i.id, i.type, i.title, i.published_at, t.id AS topic_id, t.name AS topic_name, g.name AS grade_name
             FROM ' . self::JOINED . ' WHERE ' . self::VISIBLE . '
             ORDER BY i.published_at DESC, i.id DESC LIMIT ' . max(1, min(50, $limit))
        );
    }

    /** The newest published game, for the "חדש באתר" card on the home page. @return array<string,mixed>|null */
    public function featuredGame(): ?array
    {
        return $this->db->one(
            'SELECT i.id, i.title, t.id AS topic_id, t.name AS topic_name, t.icon, t.color, g.name AS grade_name
             FROM ' . self::JOINED . ' WHERE ' . self::VISIBLE . " AND i.type = 'game'
             ORDER BY i.published_at DESC, i.id DESC LIMIT 1"
        );
    }

    /**
     * Visible materials and topics whose title, topic, grade or summary text contains the words.
     * Every word must appear somewhere (title, topic, grade or summary text).
     * @return array{topics:list<array<string,mixed>>,items:list<array<string,mixed>>}
     */
    public function search(string $query): array
    {
        $words = array_slice(array_values(array_filter(preg_split('/\s+/u', trim($query)) ?: [], static fn (string $w): bool => mb_strlen($w) >= 2)), 0, 6);
        if ($words === []) {
            return ['topics' => [], 'items' => []];
        }
        $like = static fn (string $word): string => '%' . addcslashes($word, '%_\\') . '%';
        $itemWhere = [];
        $itemParams = [];
        $topicWhere = [];
        $topicParams = [];
        foreach ($words as $word) {
            $itemWhere[] = "(i.title LIKE ? OR t.name LIKE ? OR g.name LIKE ? OR (i.type = 'summary' AND i.data LIKE ?))";
            // Summary text is stored as JSON, where Hebrew is written as \u escapes unless saved unescaped.
            array_push($itemParams, $like($word), $like($word), $like($word), $like(trim(json_encode($word, JSON_UNESCAPED_UNICODE), '"')));
            $topicWhere[] = '(t.name LIKE ? OR g.name LIKE ?)';
            array_push($topicParams, $like($word), $like($word));
        }
        return [
            'topics' => $this->db->all(
                'SELECT t.id, t.name, t.icon, t.color, g.name AS grade_name FROM topics t JOIN grades g ON g.id = t.grade_id
                 WHERE t.hidden = 0 AND t.deleted_at IS NULL AND g.hidden = 0 AND g.deleted_at IS NULL AND '
                . implode(' AND ', $topicWhere) . ' ORDER BY g.position, g.id, t.position, t.id LIMIT 20',
                $topicParams
            ),
            'items' => $this->db->all(
                'SELECT i.id, i.type, i.title, t.id AS topic_id, t.name AS topic_name, g.name AS grade_name
                 FROM ' . self::JOINED . ' WHERE ' . self::VISIBLE . ' AND ' . implode(' AND ', $itemWhere) . '
                 ORDER BY g.position, g.id, t.position, t.id, i.position, i.id LIMIT 40',
                $itemParams
            ),
        ];
    }

    /** @return array<string,mixed>|null */
    public function visibleTopic(int $id): ?array
    {
        return $this->db->one(
            'SELECT t.id, t.name, t.icon, t.color, g.id AS grade_id, g.name AS grade_name FROM topics t JOIN grades g ON g.id = t.grade_id
             WHERE t.id = ? AND t.hidden = 0 AND t.deleted_at IS NULL AND g.hidden = 0 AND g.deleted_at IS NULL',
            [$id]
        );
    }

    /** @return list<array<string,mixed>> */
    public function visibleDecks(int $topicId): array
    {
        $rows = $this->db->all(
            'SELECT i.id, i.title, i.data FROM ' . self::JOINED . ' WHERE ' . self::VISIBLE . "
             AND i.type = 'deck' AND i.topic_id = ? ORDER BY i.position, i.id",
            [$topicId]
        );
        return array_map(self::withDeck(...), $rows);
    }

    /** Published links and files of a topic, with their stored data. @return list<array<string,mixed>> */
    public function visibleResources(int $topicId): array
    {
        $rows = $this->db->all(
            'SELECT i.id, i.type, i.title, i.data, f.mime, f.size FROM ' . self::JOINED . "
             LEFT JOIN files f ON i.type = 'file' AND f.id = CAST(JSON_UNQUOTE(JSON_EXTRACT(i.data, '$.file_id')) AS UNSIGNED)
             WHERE " . self::VISIBLE . " AND i.type IN ('link', 'file') AND i.topic_id = ? ORDER BY i.position, i.id",
            [$topicId]
        );
        foreach ($rows as &$row) {
            $row['data'] = json_decode((string) $row['data'], true) ?: [];
        }
        return $rows;
    }

    /** The stored file behind a file item, if a student (or, for drafts, a teacher) may see it. */
    public function fileOfItem(int $itemId, bool $includeDrafts): ?int
    {
        $visible = $includeDrafts ? 'i.deleted_at IS NULL AND t.deleted_at IS NULL AND g.deleted_at IS NULL' : self::VISIBLE;
        $data = $this->db->value('SELECT i.data FROM ' . self::JOINED . " WHERE $visible AND i.type = 'file' AND i.id = ?", [$itemId]);
        if (!is_string($data)) {
            return null;
        }
        $id = (int) ((json_decode($data, true) ?: [])['file_id'] ?? 0);
        return $id > 0 ? $id : null;
    }

    /**
     * Which of these file IDs are stored images (summary image blocks may point only at those).
     * @param list<mixed> $ids
     * @return list<int>
     */
    public function imageFileIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', array_filter($ids, 'is_int')), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $rows = $this->db->all(
            'SELECT id FROM files WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ") AND mime LIKE 'image/%'",
            $ids
        );
        return array_map(static fn (array $r): int => (int) $r['id'], $rows);
    }

    /** A link or file item. @param array<string,mixed> $data url, or file_id */
    public function addResource(int $topicId, string $type, string $title, array $data, bool $publish): int
    {
        $position = (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM items WHERE topic_id = ?', [$topicId]);
        $this->db->run(
            "INSERT INTO items (topic_id, type, title, description, data, status, position, created_at, updated_at, published_at)
             VALUES (?, ?, ?, '', ?, ?, ?, NOW(), NOW(), IF(? = 1, NOW(), NULL))",
            [$topicId, $type === 'file' ? 'file' : 'link', $title, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $publish ? 'published' : 'draft', $position, $publish ? 1 : 0]
        );
        return $this->db->lastId();
    }

    /** @return list<array<string,mixed>> published summaries of a topic, with their abstract */
    public function visibleSummaries(int $topicId): array
    {
        $rows = $this->db->all(
            'SELECT i.id, i.title, i.data FROM ' . self::JOINED . ' WHERE ' . self::VISIBLE . "
             AND i.type = 'summary' AND i.topic_id = ? ORDER BY i.position, i.id",
            [$topicId]
        );
        return array_map(static function (array $row): array {
            $row['abstract'] = (string) ((json_decode((string) $row['data'], true) ?: [])['abstract'] ?? '');
            unset($row['data']);
            return $row;
        }, $rows);
    }

    /** A published summary with its topic, for the student page. @return array<string,mixed>|null */
    public function visibleSummary(int $id): ?array
    {
        $row = $this->db->one(
            'SELECT i.id, i.title, i.data, t.id AS topic_id, t.name AS topic_name, g.name AS grade_name FROM '
            . self::JOINED . ' WHERE ' . self::VISIBLE . " AND i.type = 'summary' AND i.id = ?",
            [$id]
        );
        if ($row === null) {
            return null;
        }
        $data = json_decode((string) $row['data'], true) ?: [];
        $row['abstract'] = (string) ($data['abstract'] ?? '');
        $row['blocks'] = is_array($data['blocks'] ?? null) ? $data['blocks'] : [];
        unset($row['data']);
        return $row;
    }

    /**
     * @param array{abstract:string,blocks:list<array{type:string,text:string,definition:string}>} $data
     */
    public function addSummary(int $topicId, string $title, array $data, bool $publish): int
    {
        $position = (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM items WHERE topic_id = ?', [$topicId]);
        $this->db->run(
            "INSERT INTO items (topic_id, type, title, description, data, status, position, created_at, updated_at, published_at)
             VALUES (?, 'summary', ?, '', ?, ?, ?, NOW(), NOW(), IF(? = 1, NOW(), NULL))",
            [$topicId, $title, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $publish ? 'published' : 'draft', $position, $publish ? 1 : 0]
        );
        return $this->db->lastId();
    }

    /** @return list<array<string,mixed>> */
    public function visibleGames(int $topicId): array
    {
        return $this->db->all(
            'SELECT i.id, i.title FROM ' . self::JOINED . ' WHERE ' . self::VISIBLE . "
             AND i.type = 'game' AND i.topic_id = ? ORDER BY i.position, i.id",
            [$topicId]
        );
    }

    /**
     * A game with its source, for the player. Drafts only when $includeDrafts (a signed-in teacher).
     * @return array<string,mixed>|null
     */
    public function game(int $id, bool $includeDrafts): ?array
    {
        $visible = $includeDrafts
            ? 'i.deleted_at IS NULL AND t.deleted_at IS NULL AND g.deleted_at IS NULL'
            : self::VISIBLE;
        $row = $this->db->one(
            'SELECT i.id, i.title, i.topic_id, i.data FROM ' . self::JOINED . " WHERE $visible AND i.type = 'game' AND i.id = ?",
            [$id]
        );
        if ($row === null) {
            return null;
        }
        $data = json_decode((string) $row['data'], true) ?: [];
        $html = $this->db->value('SELECT html FROM game_sources WHERE id = ?', [(int) ($data['source_id'] ?? 0)]);
        if (!is_string($html)) {
            return null;
        }
        $row['html'] = $html;
        $row['group'] = (string) ($data['group'] ?? '');
        return $row;
    }

    /**
     * Topics that have a published game in the same progress group, in site order (across grades).
     * @return list<array<string,mixed>>
     */
    public function gameModules(string $group): array
    {
        if ($group === '') {
            return [];
        }
        $rows = $this->db->all(
            'SELECT t.id, t.name, i.data FROM ' . self::JOINED . ' WHERE ' . self::VISIBLE . "
             AND i.type = 'game' ORDER BY g.position, g.id, t.position, t.id, i.position, i.id"
        );
        $modules = [];
        foreach ($rows as $row) {
            $data = json_decode((string) $row['data'], true) ?: [];
            if (($data['group'] ?? '') === $group && !isset($modules[$row['id']])) {
                $modules[$row['id']] = ['id' => $row['id'], 'name' => $row['name']];
            }
        }
        return array_values($modules);
    }

    public function addGame(int $topicId, string $title, string $html, string $group, bool $publish): int
    {
        return (int) $this->db->transaction(function () use ($topicId, $title, $html, $group, $publish): int {
            $this->db->run(
                'INSERT INTO game_sources (html, size, sha256, created_at) VALUES (?, ?, ?, NOW())',
                [$html, strlen($html), hash('sha256', $html)]
            );
            $sourceId = $this->db->lastId();
            $position = (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM items WHERE topic_id = ?', [$topicId]);
            $this->db->run(
                "INSERT INTO items (topic_id, type, title, description, data, status, position, created_at, updated_at, published_at)
                 VALUES (?, 'game', ?, '', ?, ?, ?, NOW(), NOW(), IF(? = 1, NOW(), NULL))",
                [
                    $topicId,
                    $title,
                    json_encode(['source_id' => $sourceId, 'group' => $group], JSON_THROW_ON_ERROR),
                    $publish ? 'published' : 'draft',
                    $position,
                    $publish ? 1 : 0,
                ]
            );
            return $this->db->lastId();
        });
    }

    /**
     * Everything a teacher manages, including hidden things but not the recycle bin:
     * grades, each with its topics, each with its items.
     * @return list<array<string,mixed>>
     */
    public function adminTree(): array
    {
        $grades = $this->db->all('SELECT id, name, hidden, version FROM grades WHERE deleted_at IS NULL ORDER BY position, id');
        $topics = $this->db->all('SELECT id, grade_id, name, hidden, icon, color, version FROM topics WHERE deleted_at IS NULL ORDER BY position, id');
        $items = $this->db->all(
            'SELECT id, topic_id, type, title, status, hidden FROM items WHERE deleted_at IS NULL ORDER BY position, id'
        );
        foreach ($topics as &$topic) {
            $topic['items'] = array_values(array_filter($items, static fn (array $i): bool => $i['topic_id'] === $topic['id']));
        }
        unset($topic);
        foreach ($grades as &$grade) {
            $grade['topics'] = array_values(array_filter($topics, static fn (array $t): bool => $t['grade_id'] === $grade['id']));
        }
        return $grades;
    }

    /** @return list<array<string,mixed>> items that are not in the recycle bin, in site order */
    public function adminItems(): array
    {
        return $this->db->all(
            'SELECT i.id, i.type, i.title, i.status, i.hidden, t.name AS topic_name, g.name AS grade_name
             FROM ' . self::JOINED . ' WHERE i.deleted_at IS NULL AND t.deleted_at IS NULL AND g.deleted_at IS NULL
             ORDER BY g.position, g.id, t.position, t.id, i.position, i.id'
        );
    }

    /** One item for editing (not in the recycle bin), with its stored data decoded. @return array<string,mixed>|null */
    public function adminItem(int $id): ?array
    {
        $row = $this->db->one(
            'SELECT id, topic_id, type, title, data, status, hidden, version, updated_at FROM items WHERE id = ? AND deleted_at IS NULL',
            [$id]
        );
        if ($row === null) {
            return null;
        }
        $row['data'] = json_decode((string) $row['data'], true) ?: [];
        if ($row['type'] === 'deck') {
            $row['deck'] = SlidesLink::fromStored((string) ($row['data']['slides_id'] ?? ''), (bool) ($row['data']['published'] ?? false));
        }
        return $row;
    }

    /** The grade a topic belongs to, or 0. */
    public function gradeOfTopic(int $topicId): int
    {
        return (int) $this->db->value('SELECT grade_id FROM topics WHERE id = ?', [$topicId]);
    }

    /**
     * Saves an edit, but only over the version the teacher started from. Everyone shares one login,
     * so a false result means another teacher saved in between and the caller must ask first.
     * @param array<string,mixed> $changes title, topic_id, data (merged into the stored data), and for a game an
     *        optional game_html. A new source row is written so copies made with "שכפול" keep the old game; the old
     *        source stays in the database (nothing is ever deleted for good).
     */
    public function updateItem(int $id, int $expectedVersion, array $changes): bool
    {
        return (bool) $this->db->transaction(function () use ($id, $expectedVersion, $changes): bool {
            $item = $this->db->one('SELECT topic_id, data, version FROM items WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$id]);
            if ($item === null || (int) $item['version'] !== $expectedVersion) {
                return false;
            }
            $topicId = (int) $changes['topic_id'];
            $data = array_merge(json_decode((string) $item['data'], true) ?: [], $changes['data'] ?? []);
            $html = $changes['game_html'] ?? null;
            if (is_string($html)) {
                $this->db->run(
                    'INSERT INTO game_sources (html, size, sha256, created_at) VALUES (?, ?, ?, NOW())',
                    [$html, strlen($html), hash('sha256', $html)]
                );
                $data['source_id'] = $this->db->lastId();
            }
            $position = $topicId === (int) $item['topic_id']
                ? null
                : (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM items WHERE topic_id = ?', [$topicId]);
            $this->db->run(
                'UPDATE items SET title = ?, topic_id = ?, data = ?, position = COALESCE(?, position),
                 updated_at = NOW(), version = version + 1 WHERE id = ?',
                [(string) $changes['title'], $topicId, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $position, $id]
            );
            return true;
        });
    }

    /** A copy saved as a draft at the end of the same topic. Games share the stored source. */
    public function duplicate(int $id): ?int
    {
        return $this->db->transaction(function () use ($id): ?int {
            $item = $this->db->one('SELECT topic_id, type, title, description, data FROM items WHERE id = ? AND deleted_at IS NULL', [$id]);
            if ($item === null) {
                return null;
            }
            $title = mb_substr($item['title'] . ' (עותק)', 0, 200);
            $position = (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM items WHERE topic_id = ?', [$item['topic_id']]);
            $this->db->run(
                "INSERT INTO items (topic_id, type, title, description, data, status, position, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, 'draft', ?, NOW(), NOW())",
                [$item['topic_id'], $item['type'], $title, $item['description'], $item['data'], $position]
            );
            return $this->db->lastId();
        });
    }

    /** @return array{grades:list<array<string,mixed>>,topics:list<array<string,mixed>>,items:list<array<string,mixed>>} */
    public function recycleBin(): array
    {
        return [
            'grades' => $this->db->all('SELECT id, name, deleted_at FROM grades WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'),
            'topics' => $this->db->all(
                'SELECT t.id, t.name, t.deleted_at, g.name AS grade_name, g.deleted_at IS NOT NULL AS parent_deleted
                 FROM topics t JOIN grades g ON g.id = t.grade_id WHERE t.deleted_at IS NOT NULL ORDER BY t.deleted_at DESC'
            ),
            'items' => $this->db->all(
                'SELECT i.id, i.type, i.title, i.deleted_at, t.name AS topic_name, g.name AS grade_name,
                 (t.deleted_at IS NOT NULL OR g.deleted_at IS NOT NULL) AS parent_deleted
                 FROM ' . self::JOINED . ' WHERE i.deleted_at IS NOT NULL ORDER BY i.deleted_at DESC'
            ),
        ];
    }

    /** @return list<array<string,mixed>> grades that are not in the recycle bin, including hidden ones */
    public function adminGrades(): array
    {
        return $this->db->all('SELECT id, name, hidden FROM grades WHERE deleted_at IS NULL ORDER BY position, id');
    }

    public function addGrade(string $name): int
    {
        $position = (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM grades');
        $this->db->run('INSERT INTO grades (name, position) VALUES (?, ?)', [$name, $position]);
        return $this->db->lastId();
    }

    /**
     * Renames a grade, but only over the version the teacher saw ($expectedVersion; null skips the check).
     * False means another teacher changed it in between.
     */
    public function renameGrade(int $id, string $name, ?int $expectedVersion = null): bool
    {
        return $this->db->run(
            'UPDATE grades SET name = ?, version = version + 1 WHERE id = ? AND deleted_at IS NULL AND (? IS NULL OR version = ?)',
            [$name, $id, $expectedVersion, $expectedVersion]
        )->rowCount() === 1;
    }

    /**
     * Renames a topic and, if the grade changed, moves it to the end of the new grade. Only over the version the
     * teacher saw ($expectedVersion; null skips the check); false means another teacher changed it in between.
     */
    public function updateTopic(int $id, int $gradeId, string $name, ?int $expectedVersion = null): bool
    {
        return (bool) $this->db->transaction(function () use ($id, $gradeId, $name, $expectedVersion): bool {
            $version = $this->db->value('SELECT version FROM topics WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$id]);
            if ($version === null || ($expectedVersion !== null && (int) $version !== $expectedVersion)) {
                return false;
            }
            if ($this->gradeOfTopic($id) !== $gradeId) {
                $position = (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM topics WHERE grade_id = ?', [$gradeId]);
                $this->db->run('UPDATE topics SET grade_id = ?, position = ? WHERE id = ?', [$gradeId, $position, $id]);
            }
            $this->db->run('UPDATE topics SET name = ?, version = version + 1 WHERE id = ? AND deleted_at IS NULL', [$name, $id]);
            return true;
        });
    }

    public function gradeName(int $id): ?string
    {
        $name = $this->db->value('SELECT name FROM grades WHERE id = ? AND deleted_at IS NULL', [$id]);
        return is_string($name) ? $name : null;
    }

    public function topicName(int $id): ?string
    {
        $name = $this->db->value('SELECT name FROM topics WHERE id = ? AND deleted_at IS NULL', [$id]);
        return is_string($name) ? $name : null;
    }

    /** @return array{icon:string,color:string} */
    public function topicStyle(int $id): array
    {
        $row = $this->db->one('SELECT icon, color FROM topics WHERE id = ?', [$id]);
        return ['icon' => TopicStyle::icon((string) ($row['icon'] ?? '')), 'color' => TopicStyle::color((string) ($row['color'] ?? ''))];
    }

    /** Sets a topic's sticker colour and icon (values outside TopicStyle's lists fall back to the defaults). */
    public function setTopicStyle(int $id, string $icon, string $color): void
    {
        $this->db->run(
            'UPDATE topics SET icon = ?, color = ?, version = version + 1 WHERE id = ? AND deleted_at IS NULL',
            [TopicStyle::icon($icon), TopicStyle::color($color), $id]
        );
    }

    /** @param 'grades'|'topics'|'items' $table */
    public function setHidden(string $table, int $id, bool $hidden): void
    {
        $this->db->run(
            'UPDATE ' . self::table($table) . ' SET hidden = ?, version = version + 1 WHERE id = ? AND deleted_at IS NULL',
            [$hidden ? 1 : 0, $id]
        );
    }

    /**
     * Soft delete into the recycle bin. Children stay as they are, so restoring a topic brings its items back.
     * @param 'grades'|'topics'|'items' $table
     */
    public function remove(string $table, int $id): void
    {
        $this->db->run(
            'UPDATE ' . self::table($table) . ' SET deleted_at = NOW(), version = version + 1 WHERE id = ? AND deleted_at IS NULL',
            [$id]
        );
    }

    /** Takes something out of the recycle bin, at the end of its list. @param 'grades'|'topics'|'items' $table */
    public function restore(string $table, int $id): void
    {
        $table = self::table($table);
        $this->db->transaction(function () use ($table, $id): void {
            $scope = self::scope($table);
            $where = $scope === null ? '' : " WHERE $scope = (SELECT $scope FROM (SELECT $scope FROM $table WHERE id = ?) AS s)";
            $position = (int) $this->db->value(
                "SELECT COALESCE(MAX(position), 0) + 1 FROM $table" . $where,
                $scope === null ? [] : [$id]
            );
            $this->db->run(
                "UPDATE $table SET deleted_at = NULL, position = ?, version = version + 1 WHERE id = ? AND deleted_at IS NOT NULL",
                [$position, $id]
            );
        });
    }

    /**
     * Swaps a grade, topic or item with its neighbour among its siblings (items within a topic,
     * topics within a grade). Positions are renumbered, so old duplicates cannot get stuck.
     * @param 'grades'|'topics'|'items' $table
     */
    public function move(string $table, int $id, int $direction): void
    {
        $table = self::table($table);
        $this->db->transaction(function () use ($table, $id, $direction): void {
            $scope = self::scope($table);
            $params = [];
            $where = 'deleted_at IS NULL';
            if ($scope !== null) {
                $parent = $this->db->value("SELECT $scope FROM $table WHERE id = ?", [$id]);
                if ($parent === null) {
                    return;
                }
                $where .= " AND $scope = ?";
                $params[] = $parent;
            }
            $ids = array_map(
                static fn (array $row): int => (int) $row['id'],
                $this->db->all("SELECT id FROM $table WHERE $where ORDER BY position, id FOR UPDATE", $params)
            );
            $index = array_search($id, $ids, true);
            $target = $index === false ? -1 : $index + ($direction < 0 ? -1 : 1);
            if ($target < 0 || $target >= count($ids)) {
                return;
            }
            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
            foreach ($ids as $position => $rowId) {
                $this->db->run("UPDATE $table SET position = ? WHERE id = ?", [$position + 1, $rowId]);
            }
        });
    }

    private static function table(string $table): string
    {
        if (!in_array($table, ['grades', 'topics', 'items'], true)) {
            throw new \InvalidArgumentException('Unknown table');
        }
        return $table;
    }

    private static function scope(string $table): ?string
    {
        return ['grades' => null, 'topics' => 'grade_id', 'items' => 'topic_id'][$table];
    }

    public function topicExists(int $id): bool
    {
        return $this->db->one(
            'SELECT t.id FROM topics t JOIN grades g ON g.id = t.grade_id WHERE t.id = ? AND t.deleted_at IS NULL AND g.deleted_at IS NULL',
            [$id]
        ) !== null;
    }

    public function gradeExists(int $id): bool
    {
        return $this->db->one('SELECT id FROM grades WHERE id = ? AND deleted_at IS NULL', [$id]) !== null;
    }

    public function addDeck(int $topicId, string $title, SlidesLink $deck, bool $publish): int
    {
        $position = (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM items WHERE topic_id = ?', [$topicId]);
        $this->db->run(
            "INSERT INTO items (topic_id, type, title, description, data, status, position, created_at, updated_at, published_at)
             VALUES (?, 'deck', ?, '', ?, ?, ?, NOW(), NOW(), IF(? = 1, NOW(), NULL))",
            [
                $topicId,
                $title,
                json_encode(['slides_id' => $deck->id, 'published' => $deck->published], JSON_THROW_ON_ERROR),
                $publish ? 'published' : 'draft',
                $position,
                $publish ? 1 : 0,
            ]
        );
        return $this->db->lastId();
    }

    public function publish(int $itemId): void
    {
        $this->db->run(
            "UPDATE items SET status = 'published', published_at = COALESCE(published_at, NOW()),
             updated_at = NOW(), version = version + 1 WHERE id = ? AND deleted_at IS NULL",
            [$itemId]
        );
    }

    public function addTopic(int $gradeId, string $name): int
    {
        $position = (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM topics WHERE grade_id = ?', [$gradeId]);
        $this->db->run(
            "INSERT INTO topics (grade_id, name, description, position) VALUES (?, ?, '', ?)",
            [$gradeId, $name, $position]
        );
        return $this->db->lastId();
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function withDeck(array $row): array
    {
        $data = json_decode((string) $row['data'], true) ?: [];
        $row['deck'] = SlidesLink::fromStored((string) ($data['slides_id'] ?? ''), (bool) ($data['published'] ?? false));
        return $row;
    }
}
