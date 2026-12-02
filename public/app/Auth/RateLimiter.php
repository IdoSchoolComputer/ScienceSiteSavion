<?php
declare(strict_types=1);

namespace App\Auth;

use App\Db\Database;

/**
 * Short, growing waits after repeated failures, never longer than MAX_WAIT.
 * An attempt is counted before the password is checked, so parallel guesses cannot slip through.
 */
final class RateLimiter
{
    private const FREE_ATTEMPTS = 5;
    private const FIRST_WAIT = 30;
    public const MAX_WAIT = 300;
    private const FORGET_AFTER = 3600;

    public function __construct(private Database $db)
    {
    }

    /**
     * @param int $freeAttempts attempts allowed within FORGET_AFTER before waits begin
     * @return int 0 when the attempt may proceed, otherwise seconds to wait
     */
    public function attempt(string $bucket, ?int $now = null, int $freeAttempts = self::FREE_ATTEMPTS): int
    {
        $now ??= time();
        return $this->db->transaction(function () use ($bucket, $now, $freeAttempts): int {
            $this->db->run(
                'INSERT IGNORE INTO login_attempts (bucket, failures, locked_until, updated_at) VALUES (?, 0, 0, ?)',
                [$bucket, $now]
            );
            $row = $this->db->one(
                'SELECT failures, locked_until, updated_at FROM login_attempts WHERE bucket = ? FOR UPDATE',
                [$bucket]
            );
            if ((int) $row['locked_until'] > $now) {
                return (int) $row['locked_until'] - $now;
            }
            $failures = $now - (int) $row['updated_at'] > self::FORGET_AFTER ? 0 : (int) $row['failures'];
            $failures++;
            $lockedUntil = 0;
            if ($failures >= $freeAttempts) {
                $wait = self::FIRST_WAIT * (2 ** min(10, $failures - $freeAttempts));
                $lockedUntil = $now + min(self::MAX_WAIT, $wait);
            }
            $this->db->run(
                'UPDATE login_attempts SET failures = ?, locked_until = ?, updated_at = ? WHERE bucket = ?',
                [$failures, $lockedUntil, $now, $bucket]
            );
            return 0;
        });
    }

    public function clear(string $bucket): void
    {
        $this->db->run('DELETE FROM login_attempts WHERE bucket = ?', [$bucket]);
    }
}
