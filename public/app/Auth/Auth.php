<?php
declare(strict_types=1);

namespace App\Auth;

use App\Config;
use App\Settings;

/** One shared teacher password. */
final class Auth
{
    public const IDLE_LIFETIME = 8 * 3600;
    public const ABSOLUTE_LIFETIME = 24 * 3600;
    public const MIN_PASSWORD_LENGTH = 8;
    private const MAX_PASSWORD_BYTES = 72; // bcrypt ignores anything longer
    /** Failed logins per hour from all unknown browsers together, before everyone unknown waits. */
    public const GLOBAL_FREE_ATTEMPTS = 50;

    public function __construct(
        private Settings $settings,
        private Session $session,
        private RateLimiter $limiter,
        private Config $config,
    ) {
    }

    public function isSetUp(): bool
    {
        return $this->settings->get('password_hash') !== null;
    }

    /** First-time setup. @return string|null Hebrew error, or null on success */
    public function setUp(string $setupKey, string $password, string $confirm, string $ip, ?int $now = null): ?string
    {
        if ($this->isSetUp()) {
            return 'הסיסמה כבר הוגדרה.';
        }
        $expected = $this->config->setupKey();
        if ($expected === null) {
            return 'לא הוגדר מפתח התקנה תקין בקובץ ההגדרות.';
        }
        $bucket = 'setup:' . hash('sha256', $ip);
        $wait = $this->limiter->attempt($bucket, $now);
        if ($wait > 0) {
            return self::waitMessage($wait);
        }
        if (!hash_equals($expected, $setupKey)) {
            return 'מפתח ההתקנה שגוי.';
        }
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            return 'הסיסמה צריכה לכלול לפחות ' . self::MIN_PASSWORD_LENGTH . ' תווים.';
        }
        if (strlen($password) > self::MAX_PASSWORD_BYTES) {
            return 'הסיסמה ארוכה מדי.';
        }
        if ($password !== $confirm) {
            return 'שתי הסיסמאות אינן זהות.';
        }
        // A new generation first, so sessions from before a password reset stay invalid.
        $this->settings->set('session_generation', bin2hex(random_bytes(16)));
        if (!$this->settings->insertIfMissing('password_hash', password_hash($password, PASSWORD_DEFAULT))) {
            return 'הסיסמה כבר הוגדרה.';
        }
        $this->limiter->clear($bucket);
        return null;
    }

    /**
     * A browser that signed in before ($device, from TrustedDevice) has its own counter, so guesses
     * from others on a shared school address cannot lock it out. Unknown browsers are counted per
     * address and, against guessing from many addresses, all together.
     * @return string|null Hebrew error, or null on success
     */
    public function logIn(string $password, string $ip, ?string $device = null, ?int $now = null): ?string
    {
        $now ??= time();
        $hash = $this->settings->get('password_hash');
        if ($hash === null) {
            return 'המערכת עדיין לא הוגדרה.';
        }
        $bucket = $device !== null ? 'device:' . hash('sha256', $device) : 'ip:' . hash('sha256', $ip);
        $wait = $this->limiter->attempt($bucket, $now);
        if ($wait === 0 && $device === null) {
            $wait = $this->limiter->attempt('global', $now, self::GLOBAL_FREE_ATTEMPTS);
        }
        if ($wait > 0) {
            return self::waitMessage($wait);
        }
        if (strlen($password) > self::MAX_PASSWORD_BYTES || !password_verify($password, $hash)) {
            return 'הסיסמה שגויה.';
        }
        $this->limiter->clear($bucket);
        $this->session->regenerate();
        $this->session->set('auth', [
            'generation' => $this->settings->get('session_generation'),
            'since' => $now,
            'seen' => $now,
        ]);
        return null;
    }

    /**
     * Needs the current password. Every other signed-in device is signed out; this one stays signed in.
     * @return string|null Hebrew error, or null on success
     */
    public function changePassword(string $current, string $password, string $confirm, string $ip, ?int $now = null): ?string
    {
        $hash = $this->settings->get('password_hash');
        if ($hash === null) {
            return 'המערכת עדיין לא הוגדרה.';
        }
        $bucket = 'change:' . hash('sha256', $ip);
        $wait = $this->limiter->attempt($bucket, $now);
        if ($wait > 0) {
            return self::waitMessage($wait);
        }
        if (strlen($current) > self::MAX_PASSWORD_BYTES || !password_verify($current, $hash)) {
            return 'הסיסמה הנוכחית שגויה.';
        }
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            return 'הסיסמה החדשה צריכה לכלול לפחות ' . self::MIN_PASSWORD_LENGTH . ' תווים.';
        }
        if (strlen($password) > self::MAX_PASSWORD_BYTES) {
            return 'הסיסמה החדשה ארוכה מדי.';
        }
        if ($password !== $confirm) {
            return 'שתי הסיסמאות החדשות אינן זהות.';
        }
        if ($password === $current) {
            return 'הסיסמה החדשה זהה לישנה.';
        }
        $this->limiter->clear($bucket);
        $generation = bin2hex(random_bytes(16));
        $this->settings->set('password_hash', password_hash($password, PASSWORD_DEFAULT));
        $this->settings->set('session_generation', $generation);
        $this->session->regenerate();
        $auth = $this->session->get('auth');
        if (is_array($auth)) {
            $auth['generation'] = $generation;
            $this->session->set('auth', $auth);
        }
        return null;
    }

    public function check(?int $now = null): bool
    {
        $now ??= time();
        $auth = $this->session->get('auth');
        if (!is_array($auth) || !$this->isSetUp()) {
            return false;
        }
        if (
            ($auth['generation'] ?? null) !== $this->settings->get('session_generation')
            || $now - (int) ($auth['seen'] ?? 0) > self::IDLE_LIFETIME
            || $now - (int) ($auth['since'] ?? 0) > self::ABSOLUTE_LIFETIME
        ) {
            $this->session->destroy();
            return false;
        }
        $auth['seen'] = $now;
        $this->session->set('auth', $auth);
        return true;
    }

    public function logOut(): void
    {
        $this->session->destroy();
    }

    private static function waitMessage(int $seconds): string
    {
        $minutes = (int) ceil($seconds / 60);
        return $minutes <= 1
            ? 'היו יותר מדי ניסיונות. נסו שוב בעוד דקה.'
            : 'היו יותר מדי ניסיונות. נסו שוב בעוד ' . $minutes . ' דקות.';
    }
}
