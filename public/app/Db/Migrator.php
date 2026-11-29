<?php
declare(strict_types=1);

namespace App\Db;

use PDOException;

/**
 * Applies app/migrations/NNN_name.php files in order. Runs on the first request after a
 * deploy, because the host's browser check stops any outside service from triggering it.
 * Migrations must only add things and must be safe to run again after a partial failure.
 */
final class Migrator
{
    private const STALE_LOCK_SECONDS = 120;

    public function __construct(private Database $db, private string $directory)
    {
    }

    /** @return array<int,string> version => file path */
    public function available(): array
    {
        $found = [];
        foreach (glob($this->directory . '/*.php') ?: [] as $file) {
            if (preg_match('/^(\d+)_/', basename($file), $match)) {
                $found[(int) $match[1]] = $file;
            }
        }
        ksort($found);
        return $found;
    }

    public function currentVersion(): int
    {
        try {
            return (int) $this->db->value('SELECT COALESCE(MAX(version), 0) FROM schema_migrations');
        } catch (PDOException $error) {
            if ($error->getCode() === '42S02') { // table does not exist yet
                return 0;
            }
            throw $error;
        }
    }

    /** @return bool false when another request is migrating right now */
    public function migrate(): bool
    {
        $available = $this->available();
        if ($available === [] || $this->currentVersion() >= array_key_last($available)) {
            return true;
        }

        $this->db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
            version INT UNSIGNED NOT NULL PRIMARY KEY,
            applied_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->db->exec('CREATE TABLE IF NOT EXISTS migration_lock (
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            locked_at INT UNSIGNED NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (!$this->lock()) {
            return false;
        }
        try {
            $current = $this->currentVersion();
            foreach ($available as $version => $file) {
                if ($version <= $current) {
                    continue;
                }
                $apply = require $file;
                $apply($this->db);
                $this->db->run(
                    'INSERT INTO schema_migrations (version, applied_at) VALUES (?, NOW())',
                    [$version]
                );
            }
        } finally {
            $this->db->run('DELETE FROM migration_lock WHERE id = 1');
        }
        return true;
    }

    private function lock(): bool
    {
        $this->db->run('DELETE FROM migration_lock WHERE locked_at < ?', [time() - self::STALE_LOCK_SECONDS]);
        return $this->db->run('INSERT IGNORE INTO migration_lock (id, locked_at) VALUES (1, ?)', [time()])
            ->rowCount() === 1;
    }
}
