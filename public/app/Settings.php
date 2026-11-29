<?php
declare(strict_types=1);

namespace App;

use App\Db\Database;

final class Settings
{
    public function __construct(private Database $db)
    {
    }

    public function get(string $name): ?string
    {
        $value = $this->db->value('SELECT value FROM settings WHERE name = ?', [$name]);
        return $value === null ? null : (string) $value;
    }

    public function set(string $name, string $value): void
    {
        $this->db->run(
            'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
            [$name, $value]
        );
    }

    /** Atomic "create if missing": false when someone else already stored a value. */
    public function insertIfMissing(string $name, string $value): bool
    {
        return $this->db->run('INSERT IGNORE INTO settings (name, value) VALUES (?, ?)', [$name, $value])
            ->rowCount() === 1;
    }
}
