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
        $topics = $this->db->all('SELECT id, grade_id, name FROM topics WHERE hidden = 0 AND deleted_at IS NULL ORDER BY position, id');
        foreach ($grades as &$grade) {
            $grade['topics'] = array_values(array_filter($topics, static fn (array $t): bool => $t['grade_id'] === $grade['id']));
        }
        return $grades;
    }

    /** @return array<string,mixed>|null */
    public function visibleTopic(int $id): ?array
    {
        return $this->db->one(
            'SELECT t.id, t.name, g.name AS grade_name FROM topics t JOIN grades g ON g.id = t.grade_id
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

    /** @return list<array<string,mixed>> items that are not in the recycle bin */
    public function adminItems(): array
    {
        return $this->db->all(
            'SELECT i.id, i.title, i.status, t.name AS topic_name, g.name AS grade_name
             FROM ' . self::JOINED . ' WHERE i.deleted_at IS NULL
             ORDER BY g.position, g.id, t.position, t.id, i.position, i.id'
        );
    }

    public function topicExists(int $id): bool
    {
        return $this->db->one('SELECT id FROM topics WHERE id = ? AND deleted_at IS NULL', [$id]) !== null;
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

    /** Soft delete: the row stays so that a recycle bin can restore it. */
    public function delete(int $itemId): void
    {
        $this->db->run('UPDATE items SET deleted_at = NOW(), version = version + 1 WHERE id = ?', [$itemId]);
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
