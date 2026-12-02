<?php
declare(strict_types=1);

namespace App\Auth;

/** In-memory session used by the tests. */
final class ArraySession implements Session
{
    /** @var array<string,mixed> */
    public array $data = [];

    public int $generation = 0;

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function exists(): bool
    {
        return $this->data !== [];
    }

    public function regenerate(): void
    {
        $this->generation++;
    }

    public function destroy(): void
    {
        $this->data = [];
        $this->generation++;
    }
}
