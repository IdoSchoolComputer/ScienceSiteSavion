<?php
declare(strict_types=1);

namespace App\Auth;

interface Session
{
    public function get(string $key): mixed;

    public function set(string $key, mixed $value): void;

    /** New session ID, same content. Called whenever privileges change. */
    public function regenerate(): void;

    public function destroy(): void;
}
