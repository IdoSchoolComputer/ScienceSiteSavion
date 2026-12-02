<?php
declare(strict_types=1);

namespace App\Auth;

use App\Db\Database;

/** Started lazily, so student pages never create a session or set a cookie. */
final class PhpSession implements Session
{
    private bool $started = false;

    public function __construct(private Database $db, private bool $secureCookie)
    {
    }

    public function get(string $key): mixed
    {
        $this->start();
        return $_SESSION[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function exists(): bool
    {
        return $this->started || isset($_COOKIE[$this->name()]);
    }

    public function regenerate(): void
    {
        $this->start();
        session_regenerate_id(true);
    }

    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];
        session_regenerate_id(true);
    }

    private function start(): void
    {
        if ($this->started) {
            return;
        }
        $lifetime = Auth::ABSOLUTE_LIFETIME;
        session_set_save_handler(new DatabaseSessionHandler($this->db, $lifetime), true);
        session_name($this->name());
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $this->secureCookie,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start([
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'gc_maxlifetime' => $lifetime,
            'gc_probability' => 1,
            'gc_divisor' => 50,
            'cache_limiter' => '',
        ]);
        $this->started = true;
    }

    private function name(): string
    {
        return $this->secureCookie ? '__Host-savion' : 'savion';
    }
}
