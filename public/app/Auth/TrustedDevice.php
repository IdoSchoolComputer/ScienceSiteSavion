<?php
declare(strict_types=1);

namespace App\Auth;

use App\Settings;

/**
 * A browser that has signed in before carries a signed token in a cookie. Its failed logins are
 * counted on their own, so guesses from someone else on the school's shared address cannot lock
 * it out. The token grants nothing else: it is not a login.
 */
final class TrustedDevice
{
    public const COOKIE = 'savion-device';
    public const LIFETIME = 365 * 24 * 3600;

    public function __construct(private Settings $settings)
    {
    }

    /** A new signed token for a browser that just signed in. */
    public function issue(): string
    {
        $id = bin2hex(random_bytes(16));
        return $id . '.' . $this->sign($id);
    }

    /** The device ID inside a genuine token, or null. */
    public function verify(string $token): ?string
    {
        if (!preg_match('/^([0-9a-f]{32})\.([0-9a-f]{64})$/', $token, $match)) {
            return null;
        }
        return hash_equals($this->sign($match[1]), $match[2]) ? $match[1] : null;
    }

    /** The cookie name; the __Secure- prefix makes browsers refuse it over plain HTTP. */
    public static function cookieName(bool $secure): string
    {
        return $secure ? '__Secure-' . self::COOKIE : self::COOKIE;
    }

    /** @return array<string,mixed> */
    public static function cookieOptions(bool $secure, ?int $now = null): array
    {
        return [
            'expires' => ($now ?? time()) + self::LIFETIME,
            'path' => '/admin',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    private function sign(string $id): string
    {
        $secret = $this->settings->get('device_secret');
        if ($secret === null) {
            $this->settings->insertIfMissing('device_secret', bin2hex(random_bytes(32)));
            $secret = (string) $this->settings->get('device_secret');
        }
        return hash_hmac('sha256', 'device:' . $id, $secret);
    }
}
