<?php
declare(strict_types=1);

namespace App\Auth;

use App\Db\Database;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;

/**
 * Sessions live in the database: on shared hosting the default session folder is cleaned
 * after a few idle minutes, which would sign teachers out in the middle of their work.
 */
final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public function __construct(private Database $db, private int $lifetime)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string
    {
        $row = $this->db->one(
            'SELECT data FROM sessions WHERE id = ? AND updated_at >= ?',
            [self::key($id), time() - $this->lifetime]
        );
        return $row === null ? '' : (string) $row['data'];
    }

    public function write(string $id, string $data): bool
    {
        $this->db->run(
            'INSERT INTO sessions (id, data, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)',
            [self::key($id), $data, time()]
        );
        return true;
    }

    public function destroy(string $id): bool
    {
        $this->db->run('DELETE FROM sessions WHERE id = ?', [self::key($id)]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->db->run('DELETE FROM sessions WHERE updated_at < ?', [time() - $this->lifetime])
            ->rowCount();
    }

    /** Used by strict mode: an ID we never issued is rejected. */
    public function validateId(string $id): bool
    {
        return $this->db->one('SELECT id FROM sessions WHERE id = ?', [self::key($id)]) !== null;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    /** Only a hash is stored, so a copy of the table cannot be used to sign in. */
    private static function key(string $id): string
    {
        return hash('sha256', $id);
    }
}
