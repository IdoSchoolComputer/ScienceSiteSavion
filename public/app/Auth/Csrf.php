<?php
declare(strict_types=1);

namespace App\Auth;

final class Csrf
{
    public const FIELD = 'csrf';

    public function __construct(private Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf', $token);
        }
        return $token;
    }

    public function isValid(string $given): bool
    {
        $token = $this->session->get('csrf');
        return is_string($token) && $token !== '' && hash_equals($token, $given);
    }

    public function rotate(): void
    {
        $this->session->set('csrf', bin2hex(random_bytes(32)));
    }

    public function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . e($this->token()) . '">';
    }
}
